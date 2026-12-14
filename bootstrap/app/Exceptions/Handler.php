<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * Pemetaan tipe pengecualian ke tingkat log khusus; kosong berarti memakai bawaan Laravel.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * Daftar pengecualian yang tidak perlu dilaporkan ke log.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * Mencegah kata sandi disimpan kembali ke sesi ketika validasi gagal.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /** Tempat mendaftarkan callback pelaporan pengecualian khusus aplikasi. */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }
}
