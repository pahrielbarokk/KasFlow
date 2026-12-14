<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsKasir
{
    /** Mencegah akun admin menggunakan endpoint transaksi kasir. */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isAdmin()) {
            abort(403, 'Akun admin hanya dapat mengakses laporan.');
        }

        return $next($request);
    }
}
