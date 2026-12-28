<?php

use Illuminate\Support\Facades\Route;
use Modules\Mitra\Http\Controllers\MitraController;

Route::middleware(['auth:sanctum', 'role:dinas'])->prefix('dinas')->group(function () {
    Route::get('/mitra', [MitraController::class, 'index']);
    Route::post('/mitra', [MitraController::class, 'store']);
    Route::get('/mitra/{id}', [MitraController::class, 'show']);
    Route::put('/mitra/{id}', [MitraController::class, 'update']);
    Route::delete('/mitra/{id}', [MitraController::class, 'destroy']);
});
