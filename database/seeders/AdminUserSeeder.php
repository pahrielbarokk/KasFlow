<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /** Membuat atau memperbarui admin dari konfigurasi setelah memeriksa nilai wajib. */
    public function run(): void
    {
        $name = config('admin.name');
        $email = config('admin.email');
        $password = config('admin.password');

        if (! is_string($name) || trim($name) === '') {
            throw new RuntimeException('Set ADMIN_NAME to a non-empty value before seeding the admin account.');
        }

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Set ADMIN_EMAIL to a valid email address before seeding the admin account.');
        }

        if (! is_string($password) || strlen($password) < 8) {
            throw new RuntimeException('Set ADMIN_PASSWORD to at least 8 characters before seeding the admin account.');
        }

        // Email menjadi kunci agar seeding berulang memperbarui akun yang sama.
        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'admin',
            ],
        );
    }
}
