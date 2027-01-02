<?php

namespace Modules\Administrasi\Support;

use Illuminate\Http\Request;

trait Paginasi
{
    protected function perPage(Request $request): int
    {
        $raw = $request->query('per_page');
        if (! is_numeric($raw) || (int) $raw <= 0) {
            return 15;
        }

        return min((int) $raw, 100);
    }
}
