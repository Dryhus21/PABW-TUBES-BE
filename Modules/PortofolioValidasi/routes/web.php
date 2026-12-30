<?php

use Illuminate\Support\Facades\Route;
use Modules\PortofolioValidasi\Http\Controllers\PortofolioValidasiController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('portofoliovalidasis', PortofolioValidasiController::class)->names('portofoliovalidasi');
});
