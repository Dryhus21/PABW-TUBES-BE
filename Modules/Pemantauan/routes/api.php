<?php

use Illuminate\Support\Facades\Route;
use Modules\Pemantauan\Http\Controllers\PemantauanController;

Route::middleware(['auth:sanctum', 'role:orang_tua'])->prefix('orangtua')->group(function () {
    Route::get('/dashboard', [PemantauanController::class, 'dashboard']);
    Route::get('/anak', [PemantauanController::class, 'anakIndex']);
    Route::get('/anak/{id}', [PemantauanController::class, 'anakShow']);
    Route::get('/feed', [PemantauanController::class, 'feed']);
    Route::get('/galeri', [PemantauanController::class, 'galeri']);
    Route::get('/jalur', [PemantauanController::class, 'jalur']);
    Route::get('/laporan', [PemantauanController::class, 'laporan']);
    Route::get('/laporan/{id}', [PemantauanController::class, 'laporanDetail']);
    Route::get('/modul', [PemantauanController::class, 'modulIndex']);
    Route::get('/modul/{id}', [PemantauanController::class, 'modulShow']);
    Route::get('/modul-ortu', [PemantauanController::class, 'modulOrtuIndex']);
    Route::get('/modul-ortu/{id}', [PemantauanController::class, 'modulOrtuShow']);
    Route::get('/latihan', [PemantauanController::class, 'latihanIndex']);
    Route::post('/latihan', [PemantauanController::class, 'latihanStore']);
});
