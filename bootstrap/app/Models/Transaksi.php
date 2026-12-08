<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $table = 'transaksis';

    protected $fillable = [
        'nomor',
        'total',
        'dibayar',
        'kembalian',
    ];

    protected $casts = [
        'total' => 'integer',
        'dibayar' => 'integer',
        'kembalian' => 'integer',
    ];

    public function detail(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }
}
