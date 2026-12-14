<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Menyimpan kasir pembuat transaksi; transaksi lama tetap dapat dibaca. */
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->foreignId('kasir_id')->nullable()->after('nomor')->constrained('users')->nullOnDelete();
        });
    }

    /** Menghapus relasi kasir dari transaksi. */
    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kasir_id');
        });
    }
};
