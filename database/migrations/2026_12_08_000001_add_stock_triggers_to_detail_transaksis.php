<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Memasang trigger sesuai driver agar stok divalidasi dan dikurangi saat detail disimpan. */
    public function up(): void
    {
        // Trigger SQLite menjaga stok tetap valid pada pengujian dan lingkungan SQLite.
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER detail_transaksis_check_stok
                BEFORE INSERT ON detail_transaksis
                WHEN NEW.produk_id IS NOT NULL
                BEGIN
                    SELECT CASE
                        WHEN (SELECT stok FROM produks WHERE id = NEW.produk_id) IS NULL
                            THEN RAISE(ABORT, 'Produk transaksi tidak ditemukan')
                        WHEN (SELECT stok FROM produks WHERE id = NEW.produk_id) < NEW.jumlah
                            THEN RAISE(ABORT, 'Stok produk tidak cukup')
                    END;
                END
            SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER detail_transaksis_kurangi_stok
                AFTER INSERT ON detail_transaksis
                WHEN NEW.produk_id IS NOT NULL
                BEGIN
                    UPDATE produks
                    SET stok = stok - NEW.jumlah, updated_at = CURRENT_TIMESTAMP
                    WHERE id = NEW.produk_id;
                END
            SQL);

            return;
        }

        // Versi MySQL mengunci baris produk sebelum memeriksa jumlah stok yang tersedia.
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER detail_transaksis_check_stok
                BEFORE INSERT ON detail_transaksis
                FOR EACH ROW
                BEGIN
                    DECLARE stok_tersedia BIGINT UNSIGNED DEFAULT NULL;
                    IF NEW.produk_id IS NOT NULL THEN
                        SELECT stok INTO stok_tersedia
                        FROM produks
                        WHERE id = NEW.produk_id
                        FOR UPDATE;

                        IF stok_tersedia IS NOT NULL AND stok_tersedia < NEW.jumlah THEN
                            SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Stok produk tidak cukup';
                        END IF;
                    END IF;
                END
            SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER detail_transaksis_kurangi_stok
                AFTER INSERT ON detail_transaksis
                FOR EACH ROW
                BEGIN
                    IF NEW.produk_id IS NOT NULL THEN
                        UPDATE produks
                        SET stok = stok - NEW.jumlah, updated_at = CURRENT_TIMESTAMP
                        WHERE id = NEW.produk_id;
                    END IF;
                END
            SQL);
        }
    }

    /** Menghapus kedua trigger stok saat migrasi dibatalkan. */
    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'sqlite'], true)) {
            DB::unprepared('DROP TRIGGER IF EXISTS detail_transaksis_kurangi_stok');
            DB::unprepared('DROP TRIGGER IF EXISTS detail_transaksis_check_stok');
        }
    }
};
