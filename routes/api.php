<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BlockController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\PublicUserController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\UploadController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok']));
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}/products', [ProductController::class, 'categoryProducts']);
    Route::get('/products/search', [ProductController::class, 'search']);
    Route::get('/products/nearby', [ProductController::class, 'nearby']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);
    Route::get('/users/{user}', [PublicUserController::class, 'show']);
    Route::get('/users/{user}/reviews', [ReviewController::class, 'index']);

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:register');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::put('/user', [AuthController::class, 'update']);

        Route::get('/my-products', [ProductController::class, 'myProducts']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
        Route::post('/products/{product}/publish', [ProductController::class, 'publish']);
        Route::post('/products/{product}/sold', [ProductController::class, 'markSold']);
        Route::post('/admin/products/{product}/approve', [ProductController::class, 'approve']);
        Route::post('/admin/products/{product}/reject', [ProductController::class, 'reject']);

        Route::get('/favorites', [FavoriteController::class, 'index']);
        Route::put('/favorites/{product}', [FavoriteController::class, 'store']);
        Route::delete('/favorites/{product}', [FavoriteController::class, 'destroy']);

        Route::get('/conversations', [ConversationController::class, 'index']);
        Route::post('/conversations', [ConversationController::class, 'store'])
            ->middleware('throttle:20,1');
        Route::get('/conversations/{conversation}/messages', [ConversationController::class, 'messages']);
        Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'send'])
            ->middleware('throttle:30,1');
        Route::post('/conversations/{conversation}/read', [ConversationController::class, 'markRead']);
        Route::post('/conversations/{conversation}/delivered', [ConversationController::class, 'markDelivered']);

        Route::post('/users/{user}/block', [BlockController::class, 'store']);
        Route::delete('/users/{user}/block', [BlockController::class, 'destroy']);
        Route::get('/blocked-users', [BlockController::class, 'index']);
        Route::post('/users/{user}/reviews', [ReviewController::class, 'store'])
            ->middleware('throttle:5,1');
        Route::post('/reports', [ReportController::class, 'store'])
            ->middleware('throttle:5,1');

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
        Route::post('/devices/token', [DeviceTokenController::class, 'store']);
        Route::delete('/devices/token', [DeviceTokenController::class, 'destroy']);
        Route::post('/uploads/images', [UploadController::class, 'storeImage'])
            ->middleware('throttle:30,1');
        Route::post('/uploads/avatar', [UploadController::class, 'storeAvatar'])
            ->middleware('throttle:10,1');
    });
});
