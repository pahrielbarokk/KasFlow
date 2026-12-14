<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Menyimpan snapshot item transaksi dan relasinya dengan produk serta transaksi. */
    public function up(): void
    {
        Schema::create('detail_transaksis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksis')->cascadeOnDelete();
            $table->foreignId('produk_id')->nullable()->constrained('produks')->nullOnDelete();
            $table->string('nama_produk');
            $table->string('emoji', 16)->default('📦');
            $table->unsignedBigInteger('harga');
            $table->unsignedInteger('jumlah');
            $table->timestamps();
        });
    }

    /** Menghapus tabel rincian transaksi saat migrasi dibatalkan. */
    public function down(): void
    {
        Schema::dropIfExists('detail_transaksis');
    }
};
