<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    /** Nama tabel menggunakan ejaan jamak khusus bahasa Indonesia. */
    protected $table = 'kategoris';

    /**
     * Satu-satunya nilai kategori yang dapat diisi melalui model.
     *
     * @var array<int, string>
     */
    protected $fillable = ['nama'];

    /** Mengambil semua produk yang dikelompokkan dalam kategori ini. */
    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'kategori_id');
    }
}
