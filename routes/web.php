<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Middleware\SecurityHeaders;

Route::view('/', 'app')->middleware(SecurityHeaders::class);
Route::get('/runtime-config.js', function () {
    return response()
        ->view('runtime-config', [
            'imageBaseUrl' => rtrim(Storage::disk(config('services.marketplace_upload_disk'))->url(''), '/').'/',
        ])
        ->header('Content-Type', 'application/javascript; charset=UTF-8')
        ->header('Cache-Control', 'no-store, private');
})->middleware(SecurityHeaders::class);
Route::get('/firebase-messaging-config.js', function () {
    return response()->view('firebase-messaging-config')->header('Content-Type', 'application/javascript');
});
Route::view('/{path}', 'app')
    ->where('path', '^(?!api|admin|livewire|storage|build|firebase-messaging-config\.js|runtime-config\.js).*$')
    ->middleware(SecurityHeaders::class);
