<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Menghubungkan peristiwa pendaftaran dengan pengiriman notifikasi verifikasi email.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Menjadi tempat pendaftaran listener peristiwa tambahan.
     *
     * @return void
     */
    public function boot()
    {
        //
    }

    /**
     * Menonaktifkan pencarian listener otomatis agar hanya pemetaan eksplisit yang dipakai.
     *
     * @return bool
     */
    public function shouldDiscoverEvents()
    {
        return false;
    }
}
