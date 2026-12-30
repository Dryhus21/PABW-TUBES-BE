<?php

use Illuminate\Support\Facades\Route;
use Modules\Administrasi\Http\Controllers\AdministrasiController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('administrasis', AdministrasiController::class)->names('administrasi');
});
