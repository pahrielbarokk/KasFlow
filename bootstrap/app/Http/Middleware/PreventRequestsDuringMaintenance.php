<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;

class PreventRequestsDuringMaintenance extends Middleware
{
    /**
     * Daftar URI yang tetap dapat diakses ketika aplikasi berada dalam mode pemeliharaan.
     *
     * @var array<int, string>
     */
    protected $except = [
        //
    ];
}
