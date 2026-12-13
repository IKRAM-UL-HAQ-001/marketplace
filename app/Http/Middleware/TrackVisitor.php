<?php

namespace App\Http\Middleware;

use App\Support\Consent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/** Issues the anonymous visitor id — only after the visitor accepted cookies. */
class TrackVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Consent::personalisation($request) && Consent::visitorId($request) === null) {
            Cookie::queue(Cookie::make(
                Consent::VISITOR_COOKIE, bin2hex(random_bytes(8)),
                60 * 24 * 365, '/', null, null, true, false, 'lax',
            ));
        }

        return $next($request);
    }
}
