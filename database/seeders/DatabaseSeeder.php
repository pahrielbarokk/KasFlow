<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Menjalankan seeder akun admin dan data contoh kasir secara berurutan. */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            KasirSeeder::class,
        ]);
    }
}
