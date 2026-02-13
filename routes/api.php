<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::get('events', [EventController::class, 'index']);
Route::get('events/{event}', [EventController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);

    Route::middleware('role:organizer,admin')->group(function () {
        Route::post('events', [EventController::class, 'store']);
        Route::put('events/{event}', [EventController::class, 'update']);
        Route::delete('events/{event}', [EventController::class, 'destroy']);

        Route::post('events/{event}/tickets', [TicketController::class, 'store']);
        Route::put('tickets/{ticket}', [TicketController::class, 'update']);
        Route::delete('tickets/{ticket}', [TicketController::class, 'destroy']);
    });

    Route::middleware(['role:customer', 'prevent.double.booking'])->group(function () {
        Route::post('tickets/{ticket}/bookings', [BookingController::class, 'store']);
    });

    Route::middleware('role:customer')->group(function () {
        Route::get('bookings', [BookingController::class, 'index']);
        Route::put('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
        Route::post('bookings/{booking}/payment', [PaymentController::class, 'store']);
    });

    Route::middleware('role:customer,admin')->group(function () {
        Route::get('payments/{payment}', [PaymentController::class, 'show']);
    });
});
