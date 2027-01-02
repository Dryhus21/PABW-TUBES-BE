<?php

use Illuminate\Support\Facades\Route;
use Modules\Akun\Http\Controllers\AuthController;
use Modules\Akun\Http\Controllers\NotifikasiController;
use Modules\Akun\Http\Controllers\ProfilController;

// Route publik (tanpa token).
Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:akun-login');
    Route::post('auth/aktivasi', [AuthController::class, 'aktivasi']);
    Route::post('auth/lupa-password', [AuthController::class, 'lupaPassword']);
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);
});

// Route yang wajib login.
Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::get('me', [ProfilController::class, 'show']);
    Route::put('me', [ProfilController::class, 'update']);
    Route::post('me/foto', [ProfilController::class, 'foto']);
    Route::put('me/password', [ProfilController::class, 'password']);

    Route::get('notifikasi', [NotifikasiController::class, 'index']);
    Route::get('notifikasi/jumlah-belum-dibaca', [NotifikasiController::class, 'jumlah']);
    Route::patch('notifikasi/dibaca-semua', [NotifikasiController::class, 'dibacaSemua']);
    Route::patch('notifikasi/{id}/dibaca', [NotifikasiController::class, 'dibaca'])->whereNumber('id');
});
