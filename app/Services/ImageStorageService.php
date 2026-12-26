<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImageStorageService
{
    public const LOSSLESS_WEBP = 101;

    public function __construct(private LotusStorage $storage) {}

    public function storeWebp(UploadedFile $file, string $directory, string $field, int $maxDimension = 1500, int $quality = 82): string
    {
        $stored = $this->storeOptimized($file, $directory, 'public', $maxDimension, $quality);
        if ($stored['mime_type'] !== 'image/webp') {
            Storage::disk('public')->delete($stored['path']);
            throw ValidationException::withMessages([$field => 'Gambar gagal dikonversi ke WebP. Coba unggah file PNG atau JPG yang valid.']);
        }

        return $stored['path'];
    }

    public function storeOptimized(UploadedFile $file, string $directory, string $disk = 'local', int $maxDimension = 1800, int $quality = 82): array
    {
        $mime = strtolower((string) $file->getMimeType());
        if (!str_starts_with($mime, 'image/')) {
            $path = $file->store($directory, $disk);
            return ['path' => $path, 'mime_type' => $mime ?: 'application/octet-stream', 'size' => Storage::disk($disk)->size($path)];
        }

        $sourcePath = $file->getRealPath();
        $image = $this->open($sourcePath, $mime);
        if (!$image || !function_exists('imagewebp')) {
            $path = $file->store($directory, $disk);
            return ['path' => $path, 'mime_type' => $mime, 'size' => Storage::disk($disk)->size($path)];
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxDimension / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        $tmp = tempnam(sys_get_temp_dir(), 'gbukr-img-');
        if ($tmp === false || !imagewebp($canvas, $tmp, $quality)) {
            if ($tmp !== false) @unlink($tmp);
            if (is_resource($image) || $image instanceof \GdImage) imagedestroy($image);
            if (is_resource($canvas) || $canvas instanceof \GdImage) imagedestroy($canvas);
            $path = $file->store($directory, $disk);
            return ['path' => $path, 'mime_type' => $mime, 'size' => Storage::disk($disk)->size($path)];
        }

        $filename = Str::uuid() . '.webp';
        $path = trim($directory, '/') . '/' . $filename;
        try {
            $content = file_get_contents($tmp);
            if ($content === false) {
                throw new \RuntimeException('Gambar gagal dibaca setelah konversi.');
            }
            $this->storage->assertFits(strlen($content));
            if (!Storage::disk($disk)->put($path, $content)) {
                throw new \RuntimeException('Gambar gagal disimpan.');
            }
        } finally {
            @unlink($tmp);
            imagedestroy($image);
            imagedestroy($canvas);
        }

        return ['path' => $path, 'mime_type' => 'image/webp', 'size' => Storage::disk($disk)->size($path)];
    }

    private function open(string $path, string $mime): \GdImage|false
    {
        return match ($mime) {
            'image/jpeg', 'image/jpg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($path) : false,
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
    }
}
