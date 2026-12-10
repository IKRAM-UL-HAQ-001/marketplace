<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);
        $imageOrigin = $this->origin(Storage::disk(config('services.marketplace_upload_disk'))->url(''));
        $connectSources = ["'self'", 'https://*.googleapis.com'];
        $reverb = config('broadcasting.connections.reverb', []);
        $reverbHost = $reverb['options']['host'] ?? null;

        if (is_string($reverbHost) && $reverbHost !== '') {
            $scheme = ($reverb['options']['scheme'] ?? 'https') === 'https' ? 'wss' : 'ws';
            $port = (int) ($reverb['options']['port'] ?? ($scheme === 'wss' ? 443 : 80));
            $connectSources[] = $scheme.'://'.$reverbHost.':'.$port;
        }

        $imageSources = array_filter(["'self'", 'blob:', $imageOrigin]);
        $scriptSources = ["'self'", 'https://www.gstatic.com'];
        $styleSources = ["'self'", "'unsafe-inline'"];

        if (! app()->environment('production')) {
            $scriptSources[] = 'http://localhost:5173';
            $scriptSources[] = 'http://127.0.0.1:5173';
            $styleSources[] = 'http://localhost:5173';
            $styleSources[] = 'http://127.0.0.1:5173';
            $connectSources[] = 'http://localhost:5173';
            $connectSources[] = 'http://127.0.0.1:5173';
            $connectSources[] = 'ws://localhost:5173';
            $connectSources[] = 'ws://127.0.0.1:5173';
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
            'script-src '.implode(' ', $scriptSources),
            "script-src-attr 'none'",
            'style-src '.implode(' ', $styleSources),
            'img-src '.implode(' ', $imageSources),
            'connect-src '.implode(' ', array_unique($connectSources)),
            "font-src 'self' data:",
            "media-src 'self' blob:",
            "worker-src 'self' blob:",
            "manifest-src 'self'",
        ];

        if (app()->environment('production')) {
            $directives[] = 'upgrade-insecure-requests';
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $directives));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function origin(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
