<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Membuat tabel transaksi dengan nomor unik serta nilai total pembayaran. */
    public function up(): void
    {
        Schema::create('transaksis', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 20)->unique();
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('dibayar');
            $table->unsignedBigInteger('kembalian');
            $table->timestamps();
            $table->index('created_at');
        });
    }

    /** Menghapus tabel transaksi saat migrasi dibatalkan. */
    public function down(): void
    {
        Schema::dropIfExists('transaksis');
    }
};
