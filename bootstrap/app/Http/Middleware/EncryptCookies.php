<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * Nama cookie yang dikecualikan dari enkripsi; daftar kosong berarti semua cookie dienkripsi.
     *
     * @var array<int, string>
     */
    protected $except = [
        //
    ];
}
