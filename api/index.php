<?php

/**
 * Serverless entrypoint untuk Vercel (vercel-php runtime).
 * Semua request diteruskan ke front controller Laravel.
 *
 * Vercel/PHP built-in server menetapkan SCRIPT_NAME=/api/index.php,
 * sehingga Laravel mengira base URL adalah /api dan memotong prefix /api
 * dari path request. Normalisasi ke /index.php agar /api/... terbaca utuh.
 */
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../public/index.php';

require __DIR__ . '/../public/index.php';
