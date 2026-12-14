<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * URI yang dikecualikan dari pemeriksaan token CSRF; secara bawaan tidak ada pengecualian.
     *
     * @var array<int, string>
     */
    protected $except = [
        //
    ];
}
