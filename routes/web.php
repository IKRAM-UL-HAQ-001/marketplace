<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\SavedController;
use App\Http\Controllers\Account\SellerListingController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\ConsentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TrackVisitor;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Language-neutral endpoints
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'root'])->name('root');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/manifest.webmanifest', [SeoController::class, 'manifest'])->name('manifest');
Route::post('/consent', [ConsentController::class, 'store'])->name('consent')->middleware('web');

/*
|--------------------------------------------------------------------------
| Public site and member area — /az/... and /en/...
|--------------------------------------------------------------------------
*/
Route::prefix('{locale}')
    ->where(['locale' => 'az|en'])
    ->middleware([SetLocale::class, TrackVisitor::class, SecurityHeaders::class])
    ->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');

        // Browse
        Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');
        Route::get('/c/{category:slug}', [ListingController::class, 'index'])->name('categories.show');
        Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');

        // Static / legal pages
        foreach (['about', 'safety', 'privacy', 'terms', 'cookies', 'compliance'] as $page) {
            Route::get('/'.$page, [PageController::class, 'show'])->defaults('page', $page)->name('pages.'.$page);
        }

        // Contact and complaints (also used to report a listing)
        Route::get('/contact', [ContactController::class, 'show'])->defaults('type', 'contact')->name('contact');
        Route::post('/contact', [ContactController::class, 'store'])->defaults('type', 'contact')
            ->middleware('throttle:forms')->name('contact.store');
        Route::get('/complaint', [ContactController::class, 'show'])->defaults('type', 'complaint')->name('complaint');
        Route::post('/complaint', [ContactController::class, 'store'])->defaults('type', 'complaint')
            ->middleware('throttle:forms')->name('complaint.store');

        // Guests only
        Route::middleware('guest')->group(function () {
            Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
            Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
            Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
            Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
            Route::get('/forgot-password', [PasswordController::class, 'showForgot'])->name('password.request');
            Route::post('/forgot-password', [PasswordController::class, 'sendLink'])->middleware('throttle:forms')->name('password.email');
            Route::get('/reset-password/{token}', [PasswordController::class, 'showReset'])->name('password.reset');
            Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:forms')->name('password.update');
        });

        // Signed-in members (buyers and sellers)
        Route::middleware('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

            Route::get('/saved', [SavedController::class, 'index'])->name('saved');
            Route::post('/listings/{listing}/save', [SavedController::class, 'toggle'])->name('listings.save');
            Route::post('/listings/{listing}/contact', [ListingController::class, 'contact'])
                ->middleware('throttle:beacon')->name('listings.contact');

            Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
            Route::put('/account', [AccountController::class, 'update'])->name('account.update');
            Route::put('/account/password', [AccountController::class, 'password'])->name('account.password');
            Route::post('/account/seller', [AccountController::class, 'becomeSeller'])->name('account.seller');
            Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');

            // Seller area
            Route::middleware('seller')->prefix('dashboard')->group(function () {
                Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
                Route::get('/listings/create', [SellerListingController::class, 'create'])->name('seller.listings.create');
                Route::post('/listings', [SellerListingController::class, 'store'])
                    ->middleware('throttle:listing-write')->name('seller.listings.store');
                Route::get('/listings/{listing}/edit', [SellerListingController::class, 'edit'])->name('seller.listings.edit');
                Route::put('/listings/{listing}', [SellerListingController::class, 'update'])
                    ->middleware('throttle:listing-write')->name('seller.listings.update');
                Route::post('/listings/{listing}/sold', [SellerListingController::class, 'sold'])->name('seller.listings.sold');
                Route::post('/listings/{listing}/renew', [SellerListingController::class, 'renew'])->name('seller.listings.renew');
                Route::delete('/listings/{listing}', [SellerListingController::class, 'destroy'])->name('seller.listings.destroy');
            });
        });
    });

// Anything else: a localized 404 in the default language.
Route::fallback(function () {
    app()->setLocale(config('marketplace.default_locale'));

    return response()->view('errors.404', [], 404);
});
