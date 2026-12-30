<?php

use Illuminate\Support\Facades\Route;
use Modules\Persetujuan\Http\Controllers\PersetujuanController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('persetujuans', PersetujuanController::class)->names('persetujuan');
});
