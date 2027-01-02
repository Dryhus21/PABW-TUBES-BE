<?php

use Illuminate\Support\Facades\Route;
use Modules\Penyaluran\Http\Controllers\PenempatanController;
use Modules\Penyaluran\Http\Controllers\PenyaluranController;

// Modul Penyaluran: UC-19 Salurkan Kandidat dan Catat Penempatan.
// URL akhir: /api/v1/...
Route::middleware(['auth:sanctum'])->prefix('v1')->whereNumber(['id', 'idAbk'])->group(function () {
    Route::middleware('role:dinas')->group(function () {
        Route::get('/penyaluran', [PenyaluranController::class, 'index']);
        Route::post('/penyaluran', [PenyaluranController::class, 'store']);
        Route::get('/penyaluran/{id}', [PenyaluranController::class, 'show']);
        Route::patch('/penyaluran/{id}/status', [PenyaluranController::class, 'ubahStatus']);
        Route::post('/penyaluran/{id}/penempatan', [PenempatanController::class, 'store']);
        Route::patch('/penempatan/{id}/batal', [PenempatanController::class, 'batal']);
    });

    Route::middleware('role:guru,orang_tua')->group(function () {
        Route::get('/abk/{id}/penyaluran', [PenyaluranController::class, 'riwayatAbk']);
    });
});
