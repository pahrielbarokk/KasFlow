<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    /** Nama tabel memakai bentuk jamak bahasa Indonesia, bukan pluralisasi bawaan Eloquent. */
    protected $table = 'produks';

    /**
     * Kolom produk yang dapat disimpan atau diperbarui melalui model.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'kategori_id',
        'nama',
        'harga',
        'stok',
        'emoji',
    ];

    /**
     * Pastikan harga dan stok diperlakukan sebagai bilangan bulat.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'harga' => 'integer',
        'stok' => 'integer',
    ];

    /** Relasi kategori produk dan rincian transaksi yang pernah menjualnya. */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /** Mengambil rincian transaksi yang menyimpan produk ini. */
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'produk_id');
    }
}
