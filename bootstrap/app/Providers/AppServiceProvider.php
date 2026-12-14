<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Mendaftarkan binding layanan aplikasi ke container Laravel.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Menjalankan inisialisasi layanan aplikasi setelah semua binding terdaftar.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
