<?php

use Illuminate\Support\Facades\Route;
use Modules\Validasi\Http\Controllers\ValidasiController;

Route::middleware(['auth:sanctum', 'role:dinas'])->prefix('dinas')->group(function () {
    Route::get('/validasi-profil', [ValidasiController::class, 'profilIndex']);
    Route::get('/validasi-profil/{id}', [ValidasiController::class, 'profilShow']);
    Route::post('/validasi-profil/{id}', [ValidasiController::class, 'profilVerifikasi']);
});
