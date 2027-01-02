<?php

use Illuminate\Support\Facades\Route;
use Modules\ProfilAsesmen\Http\Controllers\AbkController;
use Modules\ProfilAsesmen\Http\Controllers\AsesmenController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::get('abk', [AbkController::class, 'index']);
    Route::get('abk/{id}', [AbkController::class, 'show'])->whereNumber('id');
    Route::post('abk', [AbkController::class, 'store'])->middleware('role:guru');
    Route::put('abk/{id}', [AbkController::class, 'update'])->whereNumber('id')->middleware('role:guru');
    Route::patch('abk/{id}/status', [AbkController::class, 'status'])->whereNumber('id')->middleware('role:guru');
    Route::post('abk/{id}/dokumen', [AbkController::class, 'dokumen'])->whereNumber('id')->middleware('role:guru');

    Route::get('rubrik', [AsesmenController::class, 'rubrik'])->middleware('role:guru,dinas');
    Route::get('abk/{id}/asesmen', [AsesmenController::class, 'index'])->whereNumber('id');
    Route::post('abk/{id}/asesmen', [AsesmenController::class, 'store'])->whereNumber('id')->middleware('role:guru');
    Route::get('asesmen/{id}', [AsesmenController::class, 'show'])->whereNumber('id');
    Route::put('asesmen/{id}', [AsesmenController::class, 'update'])->whereNumber('id')->middleware('role:guru');
    Route::post('asesmen/{id}/detail/{idDetail}/bukti', [AsesmenController::class, 'bukti'])->whereNumber(['id', 'idDetail'])->middleware('role:guru');
    Route::post('asesmen/{id}/kirim', [AsesmenController::class, 'kirim'])->whereNumber('id')->middleware('role:guru');
});
