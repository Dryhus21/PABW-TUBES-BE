<?php

use Illuminate\Support\Facades\Route;
use Modules\ProfilAsesmen\Http\Controllers\AbkController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::get('abk', [AbkController::class, 'index']);
    Route::get('abk/{id}', [AbkController::class, 'show'])->whereNumber('id');
    Route::post('abk', [AbkController::class, 'store'])->middleware('role:guru');
    Route::put('abk/{id}', [AbkController::class, 'update'])->whereNumber('id')->middleware('role:guru');
    Route::patch('abk/{id}/status', [AbkController::class, 'status'])->whereNumber('id')->middleware('role:guru');
    Route::post('abk/{id}/dokumen', [AbkController::class, 'dokumen'])->whereNumber('id')->middleware('role:guru');
});
