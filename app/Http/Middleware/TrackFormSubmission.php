<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackFormSubmission
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-Lotus-Submission');
        if ($request->isMethodSafe() || !is_string($token) || !preg_match('/\A[a-f0-9]{32}\z/', $token)) {
            return $next($request);
        }

        $actor = $request->user() ? 'user-'.$request->user()->getAuthIdentifier() : $request->session()->getId();
        $key = 'form-submission:'.hash('sha256', implode('|', [$actor, $request->method(), $request->path(), $token]));
        $ttl = now()->addMinutes(15);

        if (!Cache::add($key, true, $ttl)) {
            $redirect = Cache::get($key);

            return is_string($redirect)
                ? response()->json(['redirect' => $redirect])
                : response()->json([], 409);
        }

        $response = $next($request);
        if ($response->isRedirection() && $redirect = $response->headers->get('Location')) {
            Cache::put($key, $redirect, $ttl);

            // The browser follows the URL itself so Laravel can show flash messages and validation errors.
            return response()->json(['redirect' => $redirect]);
        }

        if ($response->isClientError()) {
            Cache::forget($key);
        }

        return $response;
    }
}
