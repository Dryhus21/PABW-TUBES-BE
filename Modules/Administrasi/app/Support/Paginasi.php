<?php

namespace Modules\Administrasi\Support;

use Illuminate\Http\Request;

trait Paginasi
{
    protected function perPage(Request $request): int
    {
        $nilai = (int) $request->query('per_page', 15);

        return min(max($nilai, 1), 100);
    }
}
