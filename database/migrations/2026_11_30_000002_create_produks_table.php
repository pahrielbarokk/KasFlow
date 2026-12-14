<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Membuat tabel produk, relasi kategori, harga, stok, dan indeks pencarian. */
    public function up(): void
    {
        Schema::create('produks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->constrained('kategoris')->restrictOnDelete();
            $table->string('nama');
            $table->unsignedBigInteger('harga');
            $table->unsignedInteger('stok')->default(0);
            $table->string('emoji', 16)->default('📦');
            $table->timestamps();
            $table->index(['kategori_id', 'nama']);
        });
    }

    /** Menghapus tabel produk saat migrasi dibatalkan. */
    public function down(): void
    {
        Schema::dropIfExists('produks');
    }
};
