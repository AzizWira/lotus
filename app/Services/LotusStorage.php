<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LotusStorage
{
    public const CAPACITY = 1_000_000_000;
    public const LOW_SPACE = 100_000_000;
    public const UPLOAD_LOCK = 'lotus-storage-upload';

    private const CATEGORIES = [
        'products' => 'Foto produk',
        'lotus-proofs' => 'Galeri Proof',
        'payment-proofs' => 'Bukti pembayaran',
        'testimonials' => 'Foto testimoni',
        'lotus-qris' => 'QRIS',
        'lotus-events' => 'Banner event',
    ];

    public function usage(): array
    {
        $sizes = array_fill_keys(array_keys(self::CATEGORIES), 0) + ['other' => 0];

        foreach (['public', 'local'] as $disk) {
            foreach (Storage::disk($disk)->getDriver()->listContents('', true) as $entry) {
                if ($entry->isDir() || basename($entry->path()) === '.gitignore') {
                    continue;
                }

                $directory = explode('/', $entry->path(), 2)[0];
                $sizes[array_key_exists($directory, self::CATEGORIES) ? $directory : 'other'] += $entry->fileSize() ?? 0;
            }
        }

        $used = array_sum($sizes);

        return [
            'used' => $used,
            'remaining' => max(0, self::CAPACITY - $used),
            'categories' => array_combine([...array_values(self::CATEGORIES), 'Rekap dan file lain'], array_values($sizes)),
        ];
    }

    public function assertFits(int $bytes): void
    {
        $remaining = $this->usage()['remaining'];
        if ($bytes > $remaining) {
            throw ValidationException::withMessages([
                'storage' => 'Unggahan gagal karena ruang penyimpanan tidak cukup. Sisa ruang: '.self::format($remaining).'. Kurangi ukuran file atau kosongkan ruang.',
            ]);
        }
    }

    public static function format(int $bytes): string
    {
        if ($bytes >= 1_000_000_000) return number_format($bytes / 1_000_000_000, 2, ',', '.').' GB';
        if ($bytes >= 1_000_000) return number_format($bytes / 1_000_000, 2, ',', '.').' MB';
        if ($bytes >= 1000) return number_format($bytes / 1000, 1, ',', '.').' KB';

        return $bytes.' B';
    }
}
