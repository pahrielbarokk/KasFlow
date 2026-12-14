<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Membuat penyimpanan token reset kata sandi berdasarkan alamat email. */
    public function up()
    {
        Schema::create('password_resets', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    /** Menghapus penyimpanan token reset kata sandi saat migrasi dibatalkan. */
    public function down()
    {
        Schema::dropIfExists('password_resets');
    }
};
