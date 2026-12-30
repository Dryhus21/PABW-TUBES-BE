<?php

use Illuminate\Support\Facades\Route;
use Modules\Karier\Http\Controllers\KarierController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('kariers', KarierController::class)->names('karier');
});
