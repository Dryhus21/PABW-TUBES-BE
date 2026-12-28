<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'app'     => 'InkluSkill API',
    'version' => '2.0.0',
    'framework' => 'Laravel ' . app()->version(),
    'status'  => 'ok',
]));
