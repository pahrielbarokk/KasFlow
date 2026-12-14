<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Memetakan model ke policy otorisasi; belum ada policy khusus yang didaftarkan.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Mendaftarkan policy otorisasi yang dikonfigurasi untuk aplikasi.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        //
    }
}
