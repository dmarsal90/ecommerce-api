<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** Page size from ?per_page: 1-100, and the default for anything missing, non-numeric or below 1 (a negative limit is a SQL error). */
    protected function perPage(Request $request): int
    {
        $size = $request->integer('per_page', 20);

        return $size >= 1 ? min($size, 100) : 20;
    }
}
