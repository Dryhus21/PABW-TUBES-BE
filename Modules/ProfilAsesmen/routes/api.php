<?php

use Illuminate\Support\Facades\Route;
use Modules\ProfilAsesmen\Http\Controllers\ProfilAsesmenController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('profilasesmens', ProfilAsesmenController::class)->names('profilasesmen');
});
