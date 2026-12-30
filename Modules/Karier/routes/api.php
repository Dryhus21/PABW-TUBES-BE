<?php

use Illuminate\Support\Facades\Route;
use Modules\Karier\Http\Controllers\KarierController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('kariers', KarierController::class)->names('karier');
});
