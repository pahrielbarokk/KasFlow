<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailTransaksi extends Model
{
    /** Nama tabel rincian transaksi mengikuti konvensi bahasa Indonesia aplikasi. */
    protected $table = 'detail_transaksis';

    /**
     * Snapshot item yang disimpan pada transaksi agar riwayat tidak bergantung pada katalog.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'produk_id',
        'nama_produk',
        'emoji',
        'harga',
        'jumlah',
    ];

    /**
     * Pastikan harga dan kuantitas detail diproses sebagai bilangan bulat.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'harga' => 'integer',
        'jumlah' => 'integer',
    ];

    /** Menghubungkan rincian ini dengan transaksi induknya. */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    /** Menghubungkan rincian dengan produk asal; relasi dapat kosong bila produk dihapus. */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
