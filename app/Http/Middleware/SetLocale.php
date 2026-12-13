<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every public page lives under /az/... or /en/.... The locale segment is
 * consumed here (so controllers never see it) and registered as a URL default,
 * which makes route('listings.index') automatically stay in the same language.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) $request->route('locale');
        abort_unless(in_array($locale, config('marketplace.locales'), true), 404);

        app()->setLocale($locale);
        Carbon::setLocale($locale);
        URL::defaults(['locale' => $locale]);
        $request->route()->forgetParameter('locale');

        if ($request->cookie('mp_locale') !== $locale) {
            Cookie::queue(Cookie::make('mp_locale', $locale, 60 * 24 * 365, '/', null, null, true, false, 'lax'));
        }

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }
}
