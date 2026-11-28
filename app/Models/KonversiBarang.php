<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KonversiBarang extends Model
{
    use HasFactory;

    protected $fillable = [
        'nomor_konversi',
        'tanggal_konversi',
        'barang_id',
        'jumlah_asal',
        'satuan_asal',
        'isi_per_kemasan',
        'jumlah_hasil',
        'satuan_hasil',
        'harga_beli_kemasan',
        'modal_per_satuan',
        'margin_persen',
        'harga_rekomendasi',
        'harga_final',
        'catatan',
        'user_id',
    ];

    protected $casts = [
        'tanggal_konversi' => 'date',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
