# KasFlow

Aplikasi kasir Laravel dengan katalog produk, kategori, transaksi, pengelolaan stok, dan laporan penjualan. Data aplikasi disimpan di MySQL.

## Menjalankan aplikasi

1. Pasang dependensi PHP dan JavaScript:

   ```powershell
   composer install
   npm install
   ```

2. Siapkan `.env` dari `.env.example` jika belum ada, lalu isi konfigurasi `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`. Isi juga `ADMIN_PASSWORD` dengan password unik minimal 8 karakter sebelum menjalankan seeder. Jangan gunakan password contoh atau menyimpan password admin di repository. Buat database MySQL sesuai nilai `DB_DATABASE` sebelum migrasi. `DB_MIGRATIONS_TABLE` opsional; nilai bawaan adalah `migrations`.

3. Jalankan migrasi dan isi data contoh:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   npm run build
   php artisan serve
   ```

   Seeder membuat atau memperbarui akun admin dari `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD`, lalu menambahkan kategori dan produk contoh tanpa menimpa data yang sudah ada.

4. Buka alamat yang ditampilkan oleh `php artisan serve`.

## API

- `GET|POST /api/kategori` — daftar dan tambah kategori.
- `DELETE /api/kategori/{kategori}` — hapus kategori yang tidak memiliki produk.
- `GET|POST /api/produk` — daftar dan tambah produk.
- `PUT|DELETE /api/produk/{produk}` — ubah atau hapus produk.
- `GET|POST /api/transaksi` — daftar transaksi terbaru atau buat transaksi.

Checkout memvalidasi harga, pembayaran, dan stok di server. Penyimpanan transaksi dan pengurangan stok dilakukan dalam satu transaksi database.

## Pengujian

```powershell
php artisan test
```

Tes menggunakan SQLite sementara dan tidak mengubah database MySQL pada `.env`.

> Endpoint kasir saat ini belum memakai autentikasi. Tambahkan autentikasi sebelum aplikasi dibuka ke jaringan publik.
