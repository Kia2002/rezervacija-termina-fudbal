<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PitchController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SportsCenterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WeatherController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::apiResource('sports-centers', SportsCenterController::class)->only(['index', 'show']);
Route::apiResource('sports-centers.pitches', PitchController::class)->shallow()->only(['index', 'show']);
Route::get('/pitches/{pitch}/busy-slots', [ReservationController::class, 'busySlots']);
Route::get('/pitches/{pitch}/reviews', [ReviewController::class, 'index']);
Route::get('/pitches/{pitch}/weather', [WeatherController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('sports-centers', SportsCenterController::class)->except(['index', 'show']);
    Route::apiResource('sports-centers.pitches', PitchController::class)->shallow()->except(['index', 'show']);

    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::post('/pitches/{pitch}/reservations', [ReservationController::class, 'store']);
    Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);

    Route::post('/reservations/{reservation}/review', [ReviewController::class, 'store']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);

    Route::get('/users', [UserController::class, 'index']);
    Route::patch('/users/{user}/role', [UserController::class, 'updateRole']);
});
