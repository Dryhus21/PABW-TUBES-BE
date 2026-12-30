<?php

use Illuminate\Support\Facades\Route;
use Modules\ProfilAsesmen\Http\Controllers\ProfilAsesmenController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('profilasesmens', ProfilAsesmenController::class)->names('profilasesmen');
});
