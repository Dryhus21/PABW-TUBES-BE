<?php

use Illuminate\Support\Facades\Route;
use Modules\Akun\Http\Controllers\AkunController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('akuns', AkunController::class)->names('akun');
});
