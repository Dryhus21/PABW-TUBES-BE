<?php

use Illuminate\Support\Facades\Route;
use Modules\PortofolioValidasi\Http\Controllers\PortofolioValidasiController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('portofoliovalidasis', PortofolioValidasiController::class)->names('portofoliovalidasi');
});
