<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'app'     => 'InkluSkill API',
    'version' => '2.0.0',
    'framework' => 'Laravel ' . app()->version(),
    'status'  => 'ok',
]));

Route::get('/diag', function () {
    $out = [
        'app_env'      => app()->environment(),
        'app_key_set'  => ! empty(config('app.key')),
        'app_key_len'  => strlen((string) config('app.key')),
        'db_default'   => config('database.default'),
        'db_host'      => config('database.connections.pgsql.host'),
        'db_port'      => config('database.connections.pgsql.port'),
        'db_database'  => config('database.connections.pgsql.database'),
        'db_user_set'  => ! empty(config('database.connections.pgsql.username')),
        'db_pass_set'  => ! empty(config('database.connections.pgsql.password')),
        'db_sslmode'   => config('database.connections.pgsql.sslmode'),
    ];
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $out['db'] = 'ok';
    } catch (\Throwable $e) {
        $out['db'] = 'error';
        $out['db_error'] = substr($e->getMessage(), 0, 400);
    }
    return response()->json($out);
});
