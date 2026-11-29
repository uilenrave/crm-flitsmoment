<?php

use App\Http\Controllers\Api\BoothApiController;
use App\Http\Controllers\Api\SocialApiController;
use App\Http\Controllers\Api\SocialMediaController;
use App\Http\Middleware\SocialApiToken;
use Illuminate\Support\Facades\Route;

// API voor photobooth-machines. Per-token auth + rate limiting.
Route::middleware(['auth.booth', 'throttle:booth'])->prefix('booth')->group(function () {
    Route::get('bookings', [BoothApiController::class, 'bookings']);
    Route::get('bookings/{id}/production-file', [BoothApiController::class, 'productionFile'])->whereNumber('id');
    Route::get('bookings/{id}/production-file/{index}', [BoothApiController::class, 'productionFile'])->whereNumber(['id', 'index']);
    Route::put('bookings/{id}/settings', [BoothApiController::class, 'saveSettings'])->whereNumber('id');
    Route::get('bookings/{id}/stats', [BoothApiController::class, 'stats'])->whereNumber('id');
    Route::post('ai', [BoothApiController::class, 'aiPhoto']);
    Route::get('bookings/{id}/logo', [BoothApiController::class, 'logo'])->whereNumber('id');
    Route::get('config', [BoothApiController::class, 'config']);
    Route::post('heartbeat', [BoothApiController::class, 'heartbeat']);
    Route::get('update/latest.yml', [BoothApiController::class, 'updateFeed']);
    Route::get('update/v/{version}/latest.yml', [BoothApiController::class, 'updateFeed'])->where('version', '[0-9A-Za-z.+\-]+');
    Route::get('update/files/{filename}', [BoothApiController::class, 'updateFile'])->where('filename', '[A-Za-z0-9._\-]+');
    Route::post('sessions', [BoothApiController::class, 'storeSession']);
    Route::post('events', [BoothApiController::class, 'event']);
});

// Read-only Sociana-API (bearer-token + rate limit 60/min)
Route::middleware([SocialApiToken::class, 'throttle:60,1'])->prefix('social')->group(function () {
    Route::get('bookings', [SocialApiController::class, 'listBookings']);
    Route::get('bookings/{booking_number}', [SocialApiController::class, 'showBooking']);
    Route::post('posts', [SocialApiController::class, 'storePost']);
    Route::patch('posts/{id}', [SocialApiController::class, 'patchPost'])->whereNumber('id');
});

// Media: toegankelijk met getekende URL (24u) óf met bearer-token (zie controller).
Route::prefix('social/media')->group(function () {
    Route::get('photo/{photo}', [SocialMediaController::class, 'photo'])->whereNumber('photo')->name('api.social.media.photo');
    Route::get('strip/{booking}', [SocialMediaController::class, 'strip'])->whereNumber('booking')->name('api.social.media.strip');
    Route::get('strip/{booking}/{index}', [SocialMediaController::class, 'stripExtra'])->whereNumber(['booking', 'index'])->name('api.social.media.strip-extra');
});
