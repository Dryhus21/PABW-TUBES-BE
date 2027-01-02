<?php

use Illuminate\Support\Facades\Route;
use Modules\Pelatihan\Http\Controllers\JadwalPelatihanController;
use Modules\Pelatihan\Http\Controllers\ModulOrtuController;
use Modules\Pelatihan\Http\Controllers\ModulPelatihanController;

// Modul Pelatihan: UC-13 Catat Pelaksanaan dan Hasil Pelatihan, UC-14 Kelola Modul Pelatihan dan Jalur Kemandirian.
// URL akhir: /api/v1/...

Route::middleware(['auth:sanctum'])->prefix('v1')->whereNumber(['id', 'idAbk'])->group(function () {
    // Modul pelatihan
    Route::middleware('role:guru,dinas')->group(function () {
        Route::get('/modul-pelatihan', [ModulPelatihanController::class, 'index']);
        Route::post('/modul-pelatihan', [ModulPelatihanController::class, 'store']);
        Route::put('/modul-pelatihan/{id}', [ModulPelatihanController::class, 'update']);
        Route::post('/modul-pelatihan/{id}/materi', [ModulPelatihanController::class, 'unggahMateri']);
        Route::post('/modul-pelatihan/{id}/terbitkan', [ModulPelatihanController::class, 'terbitkan']);
    });
    Route::get('/modul-pelatihan/{id}', [ModulPelatihanController::class, 'show'])->middleware('role:guru,dinas,orang_tua');
    Route::post('/modul-pelatihan/{id}/arsipkan', [ModulPelatihanController::class, 'arsipkan'])->middleware('role:dinas');

    // Kebutuhan TNA (Disnaker)
    Route::middleware('role:dinas')->group(function () {
        Route::get('/kebutuhan-tna', [ModulPelatihanController::class, 'indexTna']);
        Route::post('/kebutuhan-tna', [ModulPelatihanController::class, 'storeTna']);
    });

    // Jadwal dan hasil pelatihan
    Route::get('/jadwal-pelatihan', [JadwalPelatihanController::class, 'index'])->middleware('role:guru,dinas,orang_tua');
    Route::middleware('role:guru,dinas')->group(function () {
        Route::post('/jadwal-pelatihan', [JadwalPelatihanController::class, 'store']);
        Route::put('/jadwal-pelatihan/{id}', [JadwalPelatihanController::class, 'update']);
    });
    Route::middleware('role:guru')->group(function () {
        Route::get('/jadwal-pelatihan/{id}/peserta', [JadwalPelatihanController::class, 'peserta']);
        Route::put('/jadwal-pelatihan/{id}/hasil', [JadwalPelatihanController::class, 'simpanHasil']);
        Route::post('/hasil-pelatihan/{id}/dokumentasi', [JadwalPelatihanController::class, 'unggahDokumentasi']);
    });

    // Panduan latihan di rumah
    Route::get('/abk/{idAbk}/modul-ortu', [ModulOrtuController::class, 'index'])->middleware('role:guru,orang_tua');
    Route::post('/abk/{idAbk}/modul-ortu', [ModulOrtuController::class, 'store'])->middleware('role:guru');
    Route::patch('/modul-ortu/{id}/status', [ModulOrtuController::class, 'ubahStatus'])->middleware('role:guru');
    Route::get('/modul-ortu/{id}/log', [ModulOrtuController::class, 'indexLog'])->middleware('role:guru,orang_tua');
    Route::post('/modul-ortu/{id}/log', [ModulOrtuController::class, 'storeLog'])->middleware('role:orang_tua');
});
