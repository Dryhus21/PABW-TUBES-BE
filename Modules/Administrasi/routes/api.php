<?php

use Illuminate\Support\Facades\Route;
use Modules\Administrasi\Http\Controllers\KeterampilanController;
use Modules\Administrasi\Http\Controllers\LogAktivitasController;
use Modules\Administrasi\Http\Controllers\MasterDataController;
use Modules\Administrasi\Http\Controllers\PenggunaController;
use Modules\Administrasi\Http\Controllers\RubrikController;
use Modules\Administrasi\Http\Controllers\SekolahController;

Route::middleware(['auth:sanctum', 'role:dinas'])
    ->prefix('v1/admin')
    ->name('administrasi.')
    ->group(function () {
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::get('/pengguna/{id}', [PenggunaController::class, 'show'])->whereNumber('id')->name('pengguna.show');
        Route::put('/pengguna/{id}', [PenggunaController::class, 'update'])->whereNumber('id')->name('pengguna.update');
        Route::patch('/pengguna/{id}/status', [PenggunaController::class, 'ubahStatus'])->whereNumber('id')->name('pengguna.status');
        Route::post('/pengguna/{id}/reset-password', [PenggunaController::class, 'resetPassword'])->whereNumber('id')->name('pengguna.reset-password');

        Route::get('/sekolah', [SekolahController::class, 'index'])->name('sekolah.index');
        Route::post('/sekolah', [SekolahController::class, 'store'])->name('sekolah.store');
        Route::put('/sekolah/{id}', [SekolahController::class, 'update'])->whereNumber('id')->name('sekolah.update');
        Route::patch('/sekolah/{id}/verifikasi', [SekolahController::class, 'verifikasi'])->whereNumber('id')->name('sekolah.verifikasi');

        Route::get('/master/{kategori}', [MasterDataController::class, 'index'])
            ->where('kategori', '[A-Za-z0-9_-]{1,50}')
            ->name('master.index');
        Route::post('/master/{kategori}', [MasterDataController::class, 'store'])
            ->where('kategori', '[A-Za-z0-9_-]{1,50}')
            ->name('master.store');
        Route::put('/master/{kategori}/{id}', [MasterDataController::class, 'update'])
            ->where('kategori', '[A-Za-z0-9_-]{1,50}')
            ->whereNumber('id')
            ->name('master.update');
        Route::delete('/master/{kategori}/{id}', [MasterDataController::class, 'destroy'])
            ->where('kategori', '[A-Za-z0-9_-]{1,50}')
            ->whereNumber('id')
            ->name('master.destroy');
        Route::post('/master/{kategori}/impor', [MasterDataController::class, 'impor'])
            ->where('kategori', '[A-Za-z0-9_-]{1,50}')
            ->name('master.impor');

        Route::get('/keterampilan', [KeterampilanController::class, 'index'])->name('keterampilan.index');
        Route::post('/keterampilan', [KeterampilanController::class, 'store'])->name('keterampilan.store');
        Route::put('/keterampilan/{id}', [KeterampilanController::class, 'update'])->whereNumber('id')->name('keterampilan.update');

        Route::get('/rubrik', [RubrikController::class, 'index'])->name('rubrik.index');
        Route::post('/rubrik', [RubrikController::class, 'store'])->name('rubrik.store');
        Route::put('/rubrik/{id}', [RubrikController::class, 'update'])->whereNumber('id')->name('rubrik.update');

        Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log-aktivitas.index');
    });
