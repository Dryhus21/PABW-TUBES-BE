<?php

use Illuminate\Support\Facades\Route;
use Modules\Perkembangan\Http\Controllers\PerkembanganController;

Route::middleware(['auth:sanctum', 'role:guru'])->prefix('guru')->group(function () {
    Route::get('/dashboard', [PerkembanganController::class, 'dashboard']);
    Route::get('/siswa', [PerkembanganController::class, 'siswaIndex']);
    Route::post('/siswa', [PerkembanganController::class, 'siswaStore']);
    Route::get('/siswa/{id}', [PerkembanganController::class, 'siswaShow']);
    Route::put('/siswa/{id}', [PerkembanganController::class, 'siswaUpdate']);
    Route::delete('/siswa/{id}', [PerkembanganController::class, 'siswaDestroy']);
    Route::get('/log', [PerkembanganController::class, 'logIndex']);
    Route::post('/log', [PerkembanganController::class, 'logStore']);
    Route::put('/log/{id}', [PerkembanganController::class, 'logUpdate']);
    Route::post('/media', [PerkembanganController::class, 'mediaStore']);
    Route::get('/heatmap', [PerkembanganController::class, 'heatmap']);
    Route::get('/modul', [PerkembanganController::class, 'modulIndex']);
    Route::post('/modul', [PerkembanganController::class, 'modulStore']);
    Route::get('/modul/{id}', [PerkembanganController::class, 'modulShow']);
    Route::put('/modul/{id}', [PerkembanganController::class, 'modulUpdate']);
    Route::delete('/modul/{id}', [PerkembanganController::class, 'modulDestroy']);

    Route::get('/modul-ortu', [PerkembanganController::class, 'modulOrtuIndex']);
    Route::post('/modul-ortu', [PerkembanganController::class, 'modulOrtuStore']);
    Route::put('/modul-ortu/{id}', [PerkembanganController::class, 'modulOrtuUpdate']);
    Route::delete('/modul-ortu/{id}', [PerkembanganController::class, 'modulOrtuDestroy']);
    Route::get('/keterampilan', [PerkembanganController::class, 'keterampilan']);
});
