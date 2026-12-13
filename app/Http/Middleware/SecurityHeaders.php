<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Strict CSP for the public site (the Filament admin panel is not covered). */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $imageSources = array_filter(["'self'", 'data:', 'blob:', $this->origin(upload_url('x'))]);
        $script = ["'self'"];
        $style = ["'self'", "'unsafe-inline'"];
        $connect = ["'self'"];
        $fonts = ["'self'", 'data:'];

        if (! app()->environment('production')) {
            foreach (['http://localhost:5173', 'http://127.0.0.1:5173'] as $dev) {
                $script[] = $style[] = $fonts[] = $dev;
                $connect[] = $dev;
                $connect[] = str_replace('http', 'ws', $dev);
            }
            $imageSources[] = 'http://localhost:5173';
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
            'script-src '.implode(' ', $script),
            "script-src-attr 'none'",
            'style-src '.implode(' ', $style),
            'img-src '.implode(' ', array_unique($imageSources)),
            'connect-src '.implode(' ', array_unique($connect)),
            'font-src '.implode(' ', $fonts),
            "worker-src 'self'",
            "manifest-src 'self'",
        ];

        if (app()->environment('production')) {
            $directives[] = 'upgrade-insecure-requests';
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $directives));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function origin(?string $url): ?string
    {
        $parts = parse_url((string) $url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
