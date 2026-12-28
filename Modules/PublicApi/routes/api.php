<?php

use Illuminate\Support\Facades\Route;
use Modules\PublicApi\Http\Controllers\PublicController;

Route::prefix('public')->group(function () {
    Route::get('/stats', [PublicController::class, 'stats']);
    Route::get('/sekolah', [PublicController::class, 'sekolah']);
    Route::get('/siswa', [PublicController::class, 'siswa']);
    Route::get('/kategori-disabilitas', [PublicController::class, 'kategoriDisabilitas']);
    Route::get('/pelatihan', [PublicController::class, 'pelatihan']);
    Route::get('/lowongan', [PublicController::class, 'lowongan']);
});
