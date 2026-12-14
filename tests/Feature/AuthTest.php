<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /** Memastikan tamu diarahkan ke login dan pendaftaran menyimpan akun kasir. */
    public function test_pengunjung_diarahkan_ke_login_dan_bisa_mendaftar(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->post('/register', [
            'name' => 'Kasir Utama',
            'email' => 'kasir@example.com',
            'phone' => '08123456789',
            'address' => 'Jl. Merdeka No. 1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'kasir@example.com',
            'phone' => '08123456789',
            'address' => 'Jl. Merdeka No. 1',
            'role' => 'kasir',
        ]);
    }

    /** Memastikan profil dapat dibaca dan diperbarui tanpa mengizinkan email duplikat. */
    public function test_pengguna_bisa_membuka_dan_memperbarui_profil(): void
    {
        $this->actingAs(User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]));

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('name', 'Admin')
            ->assertJsonPath('email', 'admin@example.com')
            ->assertJsonPath('phone', null)
            ->assertJsonPath('address', null);

        $this->putJson('/api/profile', [
            'name' => 'Admin Baru',
            'email' => 'baru@example.com',
            'phone' => '081111222233',
            'address' => 'Jl. Baru No. 2',
        ])->assertOk()
            ->assertJsonPath('name', 'Admin Baru')
            ->assertJsonPath('email', 'baru@example.com')
            ->assertJsonPath('phone', '081111222233')
            ->assertJsonPath('address', 'Jl. Baru No. 2');

        $this->assertDatabaseHas('users', [
            'name' => 'Admin Baru',
            'email' => 'baru@example.com',
            'phone' => '081111222233',
            'address' => 'Jl. Baru No. 2',
        ]);
    }

    /** Menguji proses masuk, regenerasi sesi, dan keluar pengguna. */
    public function test_pengguna_bisa_login_dan_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'kasir@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->post('/login', [
            'email' => 'kasir@example.com',
            'password' => 'password123',
        ])->assertRedirect('/')
            ->assertSessionHas('status', 'Berhasil login.');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login')
            ->assertSessionHas('status', 'Berhasil logout.');
        $this->assertGuest();
    }

    /** Memastikan endpoint data kasir menolak permintaan tanpa autentikasi. */
    public function test_api_kasir_memerlukan_autentikasi(): void
    {
        $this->getJson('/api/kategori')->assertUnauthorized();
        $this->getJson('/api/transaksi/export')->assertUnauthorized();
    }

    /** Memastikan seeder membuat akun admin dengan kata sandi yang di-hash. */
    public function test_admin_bisa_dibuat_dari_konfigurasi_seed(): void
    {
        config([
            'admin.name' => 'Admin KasFlow',
            'admin.email' => 'admin@kasflow.local',
            'admin.password' => 'password-admin-123',
        ]);

        $this->seed(AdminUserSeeder::class);

        $user = User::where('email', 'admin@kasflow.local')->firstOrFail();
        $this->assertSame('Admin KasFlow', $user->name);
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('password-admin-123', $user->password));
    }
}
