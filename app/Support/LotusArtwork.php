<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LotusArtwork
{
    public const EVENT = 'images/lotus/wishlist-festival.webp';
    public const PARCEL = 'images/lotus/parcel.webp';
    public const LEGACY_EVENT = 'images/lotus-event.svg';

    public static function product(Product $product): string
    {
        $name = Str::lower($product->name);
        $artwork = match (true) {
            $product->slug === 'demo-cortis-photocard-po', str_contains($name, 'photocard') => 'photocards',
            str_contains($name, 'keyring'), str_contains($name, 'keychain') => 'keyrings',
            str_contains($name, 'acrylic'), str_contains($name, 'standee') => 'acrylic-stand',
            str_contains($name, 'season greetings'), str_contains($name, 'calendar') => 'season-greetings',
            $product->type === 'po', str_contains($name, 'album') => 'photo-album',
            default => 'parcel',
        };

        return 'images/lotus/'.$artwork.'.webp';
    }

    public static function url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (str_starts_with($path, 'images/')) {
            return is_file(public_path($path)) ? asset($path) : null;
        }

        return Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }
}
