<?php

use Illuminate\Support\Facades\Route;
use Modules\Dinas\Http\Controllers\DinasController;

Route::middleware(['auth:sanctum', 'role:dinas'])->prefix('dinas')->group(function () {
    Route::get('/dashboard', [DinasController::class, 'dashboard']);
    Route::get('/peta-sebaran', [DinasController::class, 'petaSebaran']);
    Route::get('/siswa', [DinasController::class, 'siswaIndex']);
    Route::get('/siswa/{id}', [DinasController::class, 'siswaShow']);
    Route::get('/sekolah', [DinasController::class, 'sekolahIndex']);
    Route::post('/sekolah', [DinasController::class, 'sekolahStore']);
    Route::get('/sekolah/{id}', [DinasController::class, 'sekolahShow']);
    Route::put('/sekolah/{id}', [DinasController::class, 'sekolahUpdate']);
    Route::delete('/sekolah/{id}', [DinasController::class, 'sekolahDestroy']);
    Route::get('/log-sistem', [DinasController::class, 'logSistemIndex']);
    Route::get('/laporan', [DinasController::class, 'laporan']);

    Route::get('/keterampilan', [DinasController::class, 'keterampilanIndex']);
    Route::post('/keterampilan', [DinasController::class, 'keterampilanStore']);
    Route::put('/keterampilan/{id}', [DinasController::class, 'keterampilanUpdate']);
    Route::post('/keterampilan/{id}/delete', [DinasController::class, 'keterampilanDestroy']);
    Route::delete('/keterampilan/{id}', [DinasController::class, 'keterampilanDestroy']);
});
