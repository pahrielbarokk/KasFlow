<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Membuat tabel kategori dengan nama unik dan kolom waktu pencatatan. */
    public function up(): void
    {
        Schema::create('kategoris', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });
    }

    /** Menghapus tabel kategori saat migrasi dibatalkan. */
    public function down(): void
    {
        Schema::dropIfExists('kategoris');
    }
};
