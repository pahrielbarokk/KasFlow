<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Menambahkan peran kasir sebagai nilai awal untuk semua akun. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('kasir');
        });

        DB::table('users')->whereNull('role')->update(['role' => 'kasir']);
    }

    /** Menghapus kolom peran saat migrasi dibatalkan. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
