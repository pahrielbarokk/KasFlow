<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    /** Nama tabel transaksi mengikuti konvensi bahasa Indonesia aplikasi. */
    protected $table = 'transaksis';

    /**
     * Kolom transaksi yang dapat diisi saat checkout dibuat.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nomor',
        'kasir_id',
        'total',
        'dibayar',
        'kembalian',
    ];

    /**
     * Pastikan nominal uang selalu diproses sebagai bilangan bulat.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'total' => 'integer',
        'dibayar' => 'integer',
        'kembalian' => 'integer',
    ];

    /** Mengambil seluruh baris produk yang menjadi rincian transaksi ini. */
    public function detail(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    /** Menghubungkan transaksi dengan akun kasir yang memprosesnya. */
    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }
}
