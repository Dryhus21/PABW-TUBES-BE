<?php

use Illuminate\Support\Facades\Route;
use Modules\Lowongan\Http\Controllers\LowonganController;

Route::middleware(['auth:sanctum', 'role:dinas'])->prefix('dinas')->group(function () {
    Route::get('/lowongan', [LowonganController::class, 'index']);
    Route::post('/lowongan', [LowonganController::class, 'store']);
    Route::get('/lowongan/{id}', [LowonganController::class, 'show']);
    Route::put('/lowongan/{id}', [LowonganController::class, 'update']);
});
