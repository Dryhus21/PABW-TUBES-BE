<?php

use Illuminate\Support\Facades\Route;
use Modules\Administrasi\Http\Controllers\AdministrasiController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('administrasis', AdministrasiController::class)->names('administrasi');
});
