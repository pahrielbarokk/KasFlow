<?php

// Nilai akun admin awal dibaca dari environment, bukan disimpan sebagai rahasia di kode.
return [
    'name' => env('ADMIN_NAME', 'Admin'),
    'email' => env('ADMIN_EMAIL', 'admin@kasflow.local'),
    'password' => env('ADMIN_PASSWORD', 'admin123'),
];
