<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Database\Seeder;

class KasirSeeder extends Seeder
{
    /** Membuat kategori dan katalog contoh tanpa menimpa data produk yang sudah ada. */
    public function run(): void
    {
        // Pastikan kategori tersedia dan simpan ID-nya untuk dipakai produk contoh.
        $kategori = collect(['Minuman', 'Makanan', 'Pastry', 'Dessert'])
            ->mapWithKeys(fn (string $nama) => [
                $nama => Kategori::firstOrCreate(['nama' => $nama])->id,
            ]);

        // Setiap baris berisi nama, kategori, harga, stok awal, dan ikon produk.
        $daftarProduk = [
            ['Kopi Susu Gula Aren', 'Minuman', 18000, 24, '🥤'],
            ['Cappuccino', 'Minuman', 22000, 18, '☕'],
            ['Croissant Butter', 'Pastry', 16000, 12, '🥐'],
            ['Iced Matcha Latte', 'Minuman', 24000, 15, '🍵'],
            ['Chocolate Cake', 'Dessert', 28000, 8, '🍰'],
            ['Chicken Sandwich', 'Makanan', 32000, 10, '🥪'],
            ['Americano', 'Minuman', 16000, 30, '🧋'],
            ['Donat Cokelat', 'Pastry', 12000, 20, '🍩'],
            ['Blueberry Muffin', 'Pastry', 15000, 4, '🧁'],
            ['French Fries', 'Makanan', 19000, 14, '🍟'],
            ['Lemon Tea', 'Minuman', 14000, 22, '🍋'],
            ['Cheesecake', 'Dessert', 26000, 7, '🍰'],
        ];

        // firstOrCreate menjaga seeder tetap aman dijalankan lebih dari sekali.
        foreach ($daftarProduk as [$nama, $namaKategori, $harga, $stok, $emoji]) {
            Produk::firstOrCreate(
                ['nama' => $nama],
                [
                    'kategori_id' => $kategori[$namaKategori],
                    'harga' => $harga,
                    'stok' => $stok,
                    'emoji' => $emoji,
                ],
            );
        }
    }
}
