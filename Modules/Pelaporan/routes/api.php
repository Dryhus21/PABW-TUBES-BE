<?php

use Illuminate\Support\Facades\Route;
use Modules\Pelaporan\Http\Controllers\AnalitikController;
use Modules\Pelaporan\Http\Controllers\PelaporanController;

Route::middleware(['auth:sanctum'])->prefix('v1')->name('pelaporan.')->group(function () {
    Route::middleware('role:orang_tua,guru')->group(function () {
        Route::get('/abk/{id}/progres', [PelaporanController::class, 'progres'])
            ->whereNumber('id')
            ->name('abk.progres');
    });

    Route::middleware('role:guru,orang_tua,dinas')->group(function () {
        Route::post('/abk/{id}/laporan', [PelaporanController::class, 'store'])
            ->whereNumber('id')
            ->name('abk.store');
        Route::get('/abk/{id}/laporan', [PelaporanController::class, 'index'])
            ->whereNumber('id')
            ->name('abk.index');
        Route::get('/laporan/{id}', [PelaporanController::class, 'show'])
            ->whereNumber('id')
            ->name('show');
        Route::get('/laporan/{id}/unduh', [PelaporanController::class, 'unduh'])
            ->whereNumber('id')
            ->name('unduh');
        Route::post('/laporan/{id}/jadwal', [PelaporanController::class, 'tambahJadwal'])
            ->whereNumber('id')
            ->name('jadwal.store');
        Route::delete('/laporan/{id}/jadwal/{idJadwal}', [PelaporanController::class, 'hapusJadwal'])
            ->whereNumber(['id', 'idJadwal'])
            ->name('jadwal.destroy');
    });

    Route::middleware('role:dinas')->prefix('analitik')->name('analitik.')->group(function () {
        Route::get('/ringkasan', [AnalitikController::class, 'ringkasan'])->name('ringkasan');
        Route::get('/sebaran', [AnalitikController::class, 'sebaran'])->name('sebaran');
        Route::get('/ekspor', [AnalitikController::class, 'ekspor'])->name('ekspor');
    });
});
