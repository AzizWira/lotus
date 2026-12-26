<?php

namespace App\Http\Middleware;

use App\Services\LotusStorage;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class CheckUploadCapacity
{
    public function __construct(private LotusStorage $storage) {}

    public function handle(Request $request, Closure $next): Response
    {
        $uploads = Arr::flatten($request->allFiles());
        if (!$uploads || !$request->user()) {
            return $next($request);
        }

        $bytes = array_sum(array_map(
            fn ($file) => $file instanceof UploadedFile && $file->isValid() ? (int) $file->getSize() : 0,
            $uploads,
        ));

        try {
            return Cache::lock(LotusStorage::UPLOAD_LOCK, 600)->block(5, function () use ($bytes, $request, $next) {
                $this->storage->assertFits($bytes);

                return $next($request);
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['storage' => 'Unggahan lain masih diproses. Coba kembali sebentar lagi.']);
        }
    }
}
