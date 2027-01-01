<?php

use Illuminate\Support\Facades\Route;
use Modules\PortofolioValidasi\Http\Controllers\PortofolioController;
use Modules\PortofolioValidasi\Http\Controllers\ValidasiController;

// Modul PortofolioValidasi: UC-06 Unggah Bukti dan Ajukan Validasi Kompetensi,
// UC-08 Lihat Portofolio Digital ABK, UC-09 Verifikasi Data dan Kompetensi.
// URL akhir: /api/v1/...

Route::middleware(['auth:sanctum'])->prefix('v1')->whereNumber(['id', 'idAbk'])->group(function () {
    // Portofolio dan bukti kompetensi
    Route::middleware('role:guru,orang_tua,dinas')->group(function () {
        Route::get('/abk/{idAbk}/portofolio', [PortofolioController::class, 'portofolio']);
        Route::get('/abk/{idAbk}/bukti', [PortofolioController::class, 'indexBukti']);
        Route::get('/bukti/{id}', [PortofolioController::class, 'showBukti']);
    });
    Route::middleware('role:guru')->group(function () {
        Route::post('/abk/{idAbk}/bukti', [PortofolioController::class, 'storeBukti']);
        // Ganti berkas lewat multipart: kirim POST dengan field _method=PUT
        Route::put('/bukti/{id}', [PortofolioController::class, 'updateBukti']);
        Route::delete('/bukti/{id}', [PortofolioController::class, 'destroyBukti']);
        Route::post('/bukti/{id}/ajukan', [PortofolioController::class, 'ajukan']);
        Route::post('/validasi/{id}/tarik', [PortofolioController::class, 'tarik']);
    });

    // Verifikasi kompetensi oleh Disnaker
    Route::middleware('role:dinas')->group(function () {
        Route::get('/validasi', [ValidasiController::class, 'index']);
        Route::get('/validasi/{id}', [ValidasiController::class, 'show']);
        Route::post('/validasi/{id}/putuskan', [ValidasiController::class, 'putuskan']);
    });
});
