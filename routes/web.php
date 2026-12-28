<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'app'     => 'InkluSkill API',
    'version' => '2.0.0',
    'status'  => 'ok',
]));
