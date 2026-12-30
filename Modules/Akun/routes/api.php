<?php

use Illuminate\Support\Facades\Route;
use Modules\Akun\Http\Controllers\AkunController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('akuns', AkunController::class)->names('akun');
});
