<?php

use Illuminate\Support\Facades\Route;
use Modules\Persetujuan\Http\Controllers\PersetujuanController;

Route::middleware(['auth:sanctum'])->prefix('v1')->name('persetujuan.')->group(function () {
    Route::middleware('role:guru')->group(function () {
        Route::post('/abk/{id}/persetujuan', [PersetujuanController::class, 'store'])
            ->whereNumber('id')
            ->name('abk.store');
    });

    Route::middleware('role:orang_tua')->group(function () {
        Route::get('/persetujuan', [PersetujuanController::class, 'index'])->name('index');
        Route::get('/persetujuan/{id}', [PersetujuanController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/persetujuan/{id}/setujui', [PersetujuanController::class, 'setujui'])->whereNumber('id')->name('setujui');
        Route::post('/persetujuan/{id}/tolak', [PersetujuanController::class, 'tolak'])->whereNumber('id')->name('tolak');
        Route::post('/persetujuan/{id}/cabut', [PersetujuanController::class, 'cabut'])->whereNumber('id')->name('cabut');
    });

    Route::middleware('role:guru,dinas')->group(function () {
        Route::get('/abk/{id}/status-persetujuan', [PersetujuanController::class, 'statusAbk'])
            ->whereNumber('id')
            ->name('abk.status');
    });
});
