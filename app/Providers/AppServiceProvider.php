<?php

namespace App\Providers;

use App\Support\ProductionEnvironment;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $identifier = Str::lower(trim((string) $request->input('emailOrPhone')));
            $account = $identifier === '' ? $request->ip() : hash('sha256', $identifier);

            return [
                Limit::perMinute(5)->by('login-account-ip:'.$account.':'.$request->ip()),
                Limit::perMinute(10)->by('login-account:'.$account),
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('register', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $emailKey = $email === '' ? $request->ip() : hash('sha256', $email);

            return [
                Limit::perHour(5)->by('register-ip:'.$request->ip()),
                Limit::perHour(2)->by('register-email-ip:'.$emailKey.':'.$request->ip()),
            ];
        });

        ProductionEnvironment::assertSafe();
    }
}
