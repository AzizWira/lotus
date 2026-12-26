<?php

namespace App\Console\Commands;

use App\Services\{ImageStorageService, LotusStorage};
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Cache, DB, Storage};

class MaintainLotusMedia extends Command
{
    protected $signature = 'lotus:media {--prune : Remove unreferenced media older than 48 hours}';
    protected $description = 'Convert QRIS and testimonials to WebP or clean up unreferenced uploads';

    public function handle(ImageStorageService $images): int
    {
        $lock = Cache::lock(LotusStorage::UPLOAD_LOCK, 600);
        if (!$lock->get()) {
            $this->warn('Penyimpanan sedang digunakan. Coba kembali setelah unggahan selesai.');

            return self::FAILURE;
        }

        try {
            if ($this->option('prune')) {
                $this->prune();

                return self::SUCCESS;
            }

            $qris = DB::table('lotus_settings')->where('key', 'qris_image');
            $converted = $this->convert($images, $qris, 'value', $qris->value('value'), 'lotus-qris', 4096, ImageStorageService::LOSSLESS_WEBP);
            foreach (DB::table('testimonials')->whereNotNull('photo_path')->lazyById() as $review) {
                $row = DB::table('testimonials')->where('id', $review->id);
                $converted += $this->convert($images, $row, 'photo_path', $review->photo_path, 'testimonials');
            }
            $this->info("File dikonversi ke WebP: {$converted}");

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    private function convert(ImageStorageService $images, Builder $row, string $column, ?string $old, string $directory, int $dimension = 1500, int $quality = 82): int
    {
        $disk = Storage::disk('public');
        if (!$old || !str_starts_with($old, $directory.'/') || str_ends_with(strtolower($old), '.webp') || !$disk->exists($old)) {
            return 0;
        }

        $file = new UploadedFile($disk->path($old), basename($old), null, null, true);
        $path = $images->storeWebp($file, $directory, $column, $dimension, $quality);
        try {
            $updated = $row->where($column, $old)->update([$column => $path]);
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        if (!$updated) {
            $disk->delete($path);
        } elseif (!DB::table($row->from)->where($column, $old)->exists()) {
            $disk->delete($old);
        }

        return $updated;
    }

    private function prune(): void
    {
        // Raw queries include archived rows whose attachments must remain restorable.
        $references = [
            ['public', 'products', DB::table('products'), 'image_path'],
            ['public', 'lotus-proofs', DB::table('lotus_proofs'), 'image_path'],
            ['public', 'lotus-events', DB::table('lotus_events'), 'image_path'],
            ['public', 'lotus-qris', DB::table('lotus_settings')->where('key', 'qris_image'), 'value'],
            ['public', 'testimonials', DB::table('testimonials'), 'photo_path'],
            ['local', 'payment-proofs', DB::table('payment_proofs'), 'path'],
        ];
        $cutoff = now()->subHours(48)->timestamp;
        $removed = 0;

        foreach ($references as [$diskName, $directory, $query, $column]) {
            $disk = Storage::disk($diskName);
            $referenced = $query->whereNotNull($column)->pluck($column)->flip();
            foreach ($disk->getDriver()->listContents($directory, true) as $file) {
                if ($file->isFile() && $file->lastModified() < $cutoff && !$referenced->has($file->path())) {
                    $removed += (int) $disk->delete($file->path());
                }
            }
        }

        $this->info("File tanpa referensi dihapus: {$removed}");
    }
}
