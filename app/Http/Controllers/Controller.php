<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Page size from ?per_page=, limited to 10–100.
     */
    protected function perPage(Request $request, int $default = 25): int
    {
        return min(100, max(10, $request->integer('per_page', $default)));
    }
}
