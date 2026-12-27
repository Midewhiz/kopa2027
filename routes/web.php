<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ListingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->file(public_path('index.html')));
Route::get('/login', fn () => redirect('/account.html'))->name('login');
Route::get('/forgot-password', fn () => redirect('/account.html?tab=forgot'))->name('password.request');
Route::get('/reset-password/{token}', fn (string $token) => redirect('/account.html?'.http_build_query(['tab' => 'reset', 'token' => $token, 'email' => request('email')])))->name('password.reset');
Route::get('/email/verify', fn () => redirect('/account.html?notice=verification-required'))->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::get('/media/{media}', [ListingController::class, 'media'])->whereUuid('media');

// Session-based, same-origin API: Laravel's web middleware enforces cookies and CSRF on every write.
Route::prefix('api/v1')->group(function () {
    Route::get('session', [AuthController::class, 'session']);
    Route::get('metadata', [ListingController::class, 'metadata']);
    Route::get('listings', [ListingController::class, 'index']);
    Route::get('listings/{listing}', [ListingController::class, 'show'])->whereUuid('listing');
    Route::post('auth/register', [AuthController::class, 'register'])->middleware(['guest', 'throttle:registration']);
    Route::post('auth/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:login']);
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password-reset');
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset');
    Route::middleware('auth')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/verification', [AuthController::class, 'resendVerification'])->middleware('throttle:email');
        Route::patch('me', [AuthController::class, 'updateProfile']);
        Route::put('me/password', [AuthController::class, 'changePassword'])->middleware('throttle:email');
        Route::get('me/listings', [ListingController::class, 'mine']);
        Route::get('me/listings/{listing}', [ListingController::class, 'own'])->whereUuid('listing');
        Route::get('me/saved', [ListingController::class, 'saved']);
        Route::put('me/saved/{listing}', [ListingController::class, 'save'])->whereUuid('listing');
        Route::delete('me/saved/{listing}', [ListingController::class, 'unsave'])->whereUuid('listing');
        Route::middleware(['verified', 'throttle:listing-write'])->group(function () {
            Route::post('me/listings', [ListingController::class, 'store']);
            Route::put('me/listings/{listing}', [ListingController::class, 'update'])->whereUuid('listing');
            Route::patch('me/listings/{listing}/status', [ListingController::class, 'close'])->whereUuid('listing');
        });
    });
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'staff', 'throttle:120,1'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('listings', [AdminController::class, 'listings'])->name('listings');
    Route::get('listings/{listing}', [AdminController::class, 'listing'])->whereUuid('listing')->name('listing');
    Route::post('listings/{listing}/moderate', [AdminController::class, 'moderate'])->whereUuid('listing')->name('moderate');
    Route::get('members', [AdminController::class, 'members'])->name('members');
    Route::post('members/{user}/status', [AdminController::class, 'memberStatus'])->name('member-status');
    Route::get('categories', [AdminController::class, 'categories'])->name('categories');
    Route::post('categories/{category}', [AdminController::class, 'category'])->name('category');
    Route::get('activity', [AdminController::class, 'activity'])->name('activity');
});

Route::fallback(fn () => request()->is('api/*') ? response()->json(['message' => 'Not found.'], 404) : response()->file(public_path('404.html'), ['Content-Type' => 'text/html'])->setStatusCode(404));
