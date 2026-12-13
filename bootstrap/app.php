<?php

use App\Http\Middleware\EnsureSeller;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Behind a load balancer / reverse proxy: TRUSTED_PROXIES="*" or "10.0.0.1,10.0.0.2".
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        $middleware->alias(['seller' => EnsureSeller::class]);

        // Send guests to the login page of the language they were browsing.
        $middleware->redirectGuestsTo(function (Request $request) {
            $first = $request->segment(1);
            $locale = in_array($first, config('marketplace.locales'), true) ? $first : config('marketplace.default_locale');

            return url('/'.$locale.'/login');
        });
        $middleware->redirectUsersTo(fn (Request $request) => url('/'.app()->getLocale().'/dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
