<?php

use Illuminate\Support\Facades\Route;
use Modules\Penyaluran\Http\Controllers\PenyaluranController;

Route::middleware(['auth:sanctum', 'role:guru'])->prefix('guru')->group(function () {
    Route::get('/pengajuan', [PenyaluranController::class, 'pengajuanGuruIndex']);
    Route::post('/pengajuan', [PenyaluranController::class, 'pengajuanGuruStore']);
    Route::get('/pengajuan/{id}', [PenyaluranController::class, 'pengajuanGuruShow']);
});

Route::middleware(['auth:sanctum', 'role:dinas'])->prefix('dinas')->group(function () {
    Route::get('/pengajuan', [PenyaluranController::class, 'pengajuanDinasIndex']);
    Route::get('/pengajuan/{id}', [PenyaluranController::class, 'pengajuanDinasShow']);
    Route::post('/pengajuan/{id}/review', [PenyaluranController::class, 'pengajuanReview']);

    Route::get('/pipeline', [PenyaluranController::class, 'pipelineIndex']);
    Route::post('/pipeline', [PenyaluranController::class, 'pipelineStore']);
    Route::get('/pipeline/{id}', [PenyaluranController::class, 'pipelineShow']);
    Route::post('/pipeline/{id}/update', [PenyaluranController::class, 'pipelineUpdate']);

    Route::get('/penyaluran', [PenyaluranController::class, 'penyaluranIndex']);
    Route::post('/penyaluran', [PenyaluranController::class, 'ajukanPenyaluran']);
    Route::get('/penyaluran/{id}', [PenyaluranController::class, 'penyaluranShow']);

    Route::get('/mitra/{id}/kandidat', [PenyaluranController::class, 'kandidatByMitra']);
});
