<?php

namespace Modules\Karier\Services;

use Illuminate\Http\Request;

class Paginasi
{
    /** Nilai ?per_page= dengan batas 1 sampai 100, default 15. */
    public static function perPage(Request $request): int
    {
        return max(1, min(100, (int) $request->query('per_page', 15)));
    }

    public static function page(Request $request): int
    {
        return max(1, (int) $request->query('page', 1));
    }
}
