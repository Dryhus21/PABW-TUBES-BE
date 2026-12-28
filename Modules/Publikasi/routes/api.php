<?php

use Illuminate\Support\Facades\Route;
use Modules\Publikasi\Http\Controllers\PublikasiController;

Route::middleware(['auth:sanctum', 'role:dinas'])->prefix('dinas')->group(function () {
    Route::get('/program', [PublikasiController::class, 'programIndex']);
    Route::post('/program', [PublikasiController::class, 'programStore']);
    Route::get('/program/{id}', [PublikasiController::class, 'programShow']);
    Route::put('/program/{id}', [PublikasiController::class, 'programUpdate']);
    Route::get('/program/{id}/evaluasi', [PublikasiController::class, 'programEvaluasi']);

    Route::get('/pelatihan', [PublikasiController::class, 'pelatihanIndex']);
    Route::post('/pelatihan', [PublikasiController::class, 'pelatihanStore']);
});

Route::middleware(['auth:sanctum', 'role:guru'])->prefix('guru')->group(function () {
    Route::get('/notifikasi', [PublikasiController::class, 'notifikasiIndex']);
    Route::post('/notifikasi', [PublikasiController::class, 'notifikasiStore']);
});

Route::middleware(['auth:sanctum', 'role:orang_tua'])->prefix('orangtua')->group(function () {
    Route::get('/notifikasi', [PublikasiController::class, 'notifikasiIndex']);
    Route::post('/notifikasi', [PublikasiController::class, 'notifikasiStore']);
});

Route::middleware(['auth:sanctum', 'role:dinas'])->prefix('dinas')->group(function () {
    Route::get('/notifikasi', [PublikasiController::class, 'notifikasiIndex']);
    Route::post('/notifikasi', [PublikasiController::class, 'notifikasiStore']);
});
