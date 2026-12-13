<?php

namespace App\Providers;

use App\Models\Listing;
use App\Observers\ListingObserver;
use App\Support\ProductionEnvironment;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        ProductionEnvironment::assertSafe();

        // Error pages and non-prefixed routes still need a language for route() links.
        URL::defaults(['locale' => config('marketplace.default_locale')]);

        Listing::observe(ListingObserver::class);

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Public listing URLs look like /az/listings/123-iphone-12. Only the id
        // matters; a stale slug is redirected to the canonical URL by the controller.
        Route::bind('listing', function (string $value) {
            $id = (int) $value;
            abort_if($id < 1, 404);

            return Listing::query()->with(['city', 'images'])->findOrFail($id);
        });

        RateLimiter::for('login', function (Request $request): array {
            $login = Str::lower(trim((string) $request->input('login')));
            $account = $login === '' ? $request->ip() : hash('sha256', $login);

            return [
                Limit::perMinute(5)->by('login:'.$account.'|'.$request->ip()),
                Limit::perMinute(30)->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('register', fn (Request $request) => [
            Limit::perHour(10)->by('register:'.$request->ip()),
        ]);

        RateLimiter::for('forms', fn (Request $request) => [
            Limit::perHour(8)->by('forms:'.$request->ip()),
        ]);

        RateLimiter::for('listing-write', fn (Request $request) => [
            Limit::perHour(40)->by('listing-write:'.($request->user()?->id ?? $request->ip())),
        ]);

        RateLimiter::for('beacon', fn (Request $request) => [
            Limit::perMinute(60)->by('beacon:'.($request->user()?->id ?? $request->ip())),
        ]);
    }
}
