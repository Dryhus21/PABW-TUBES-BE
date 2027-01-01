<?php

use Illuminate\Support\Facades\Route;
use Modules\Karier\Http\Controllers\LowonganController;
use Modules\Karier\Http\Controllers\MitraIndustriController;
use Modules\Karier\Http\Controllers\RekomendasiController;

// Modul Karier: UC-15, UC-16, UC-17, UC-18.
// URL akhir: /api/v1/...
Route::middleware(['auth:sanctum'])->prefix('v1')->whereNumber(['id', 'idAbk'])->group(function () {
    // Detail lowongan dapat dilihat semua pengguna yang sudah login.
    Route::get('/lowongan/{id}', [LowonganController::class, 'show']);

    // Pengelolaan mitra industri, lowongan, kriteria, kandidat, dan shortlist (Disnaker).
    Route::middleware('role:dinas')->group(function () {
        Route::get('/mitra-industri', [MitraIndustriController::class, 'index']);
        Route::post('/mitra-industri', [MitraIndustriController::class, 'store']);
        Route::get('/mitra-industri/{id}', [MitraIndustriController::class, 'show']);
        Route::put('/mitra-industri/{id}', [MitraIndustriController::class, 'update']);
        Route::patch('/mitra-industri/{id}/status', [MitraIndustriController::class, 'ubahStatus']);

        Route::get('/lowongan', [LowonganController::class, 'index']);
        Route::post('/lowongan', [LowonganController::class, 'store']);
        Route::put('/lowongan/{id}', [LowonganController::class, 'update']);
        Route::delete('/lowongan/{id}', [LowonganController::class, 'destroy']);
        Route::post('/lowongan/{id}/terbitkan', [LowonganController::class, 'terbitkan']);
        Route::post('/lowongan/{id}/tutup', [LowonganController::class, 'tutup']);
        Route::put('/lowongan/{id}/kriteria', [LowonganController::class, 'simpanKriteria']);
        Route::get('/lowongan/{id}/kandidat', [LowonganController::class, 'kandidat']);
        Route::get('/lowongan/{id}/shortlist', [LowonganController::class, 'shortlistIndex']);
        Route::post('/lowongan/{id}/shortlist', [LowonganController::class, 'shortlistStore']);
        Route::delete('/lowongan/{id}/shortlist/{idAbk}', [LowonganController::class, 'shortlistDestroy']);
    });

    // Rekomendasi dan minat pekerjaan ABK untuk guru dan orang tua.
    Route::middleware('role:guru,orang_tua')->group(function () {
        Route::get('/abk/{id}/rekomendasi-pekerjaan', [RekomendasiController::class, 'rekomendasi']);
        Route::get('/abk/{id}/minat-pekerjaan', [RekomendasiController::class, 'minatIndex']);
        Route::post('/abk/{id}/minat-pekerjaan', [RekomendasiController::class, 'minatStore']);
    });
});
