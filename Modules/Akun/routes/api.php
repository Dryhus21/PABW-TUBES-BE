<?php

use Illuminate\Support\Facades\Route;
use Modules\Akun\Http\Controllers\AuthController;

// Route publik (tanpa token).
Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:akun-login');
});

// Route yang wajib login.
Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
});
