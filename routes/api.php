<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BuildingController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\UserController;

// ==============================
// PUBLIC ROUTES (Bisa diakses tanpa login)
// ==============================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
Route::post('/resend-verification-otp', [AuthController::class, 'resendVerificationOtp']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Google Auth (Biasanya di luar middleware, tapi jika butuh token biarkan di sini)
Route::get('/auth/google/redirect', [AuthController::class, 'getGoogleRedirectUrl']);
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);


// Akses Gedung untuk Public / Customer
Route::get('/buildings', [BuildingController::class, 'index']);
Route::get('/buildings/{slug}', [BuildingController::class, 'showBySlug']);

Route::get('/calendar-events', [ReservationController::class, 'calendarEvents']);


Route::get('/reviews', [ReviewController::class, 'index']);


// ==============================
// PROTECTED ROUTES (Wajib Login / Ada Token)
// ==============================
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/change-password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // User profile routes - accessible by all authenticated users
    Route::get('/user/profile', [UserController::class, 'profile']);
    Route::put('/user/profile', [UserController::class, 'updateProfile']);

    // Customer Routes
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::get('/my-reservations', [ReservationController::class, 'myReservations']);

    // ==============================
    // ADMIN ROUTES (Bisa tambahkan middleware role:admin nanti)
    // ==============================
    Route::prefix('admin')->group(function () {
        // --- CRUD BUILDINGS ---
        Route::get('/buildings', [BuildingController::class, 'adminIndex']);
        Route::post('/buildings', [BuildingController::class, 'store']);
        Route::get('/buildings/{id}', [BuildingController::class, 'show']);
        Route::put('/buildings/{id}', [BuildingController::class, 'update']);
        Route::delete('/buildings/{id}', [BuildingController::class, 'delete']); // Atau 'destroy' jika sudah diubah

        // --- RESERVATIONS ---
        Route::get('/reservations', [ReservationController::class, 'adminIndex']);
        Route::get('/reservations/{id}', [ReservationController::class, 'show']);
        Route::put('/reservations/{id}/approve', [ReservationController::class, 'approve']); // Tanpa '/admin' lagi
        Route::put('/reservations/{id}/reject', [ReservationController::class, 'reject']);
        Route::put('/reservations/{id}/reschedule', [ReservationController::class, 'reschedule']);
        Route::put('/payments/{id}/confirm', [ReservationController::class, 'confirmPayment']); // Tanpa '/admin' lagi

        // --- CUSTOMERS ---
        Route::apiResource('/customers', UserController::class);
    });
});
