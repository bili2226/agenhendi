<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class StockHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'barang_id',
        'stock_in_id',
        'user_id',
        'sumber',
        'lokasi',
        'tipe',
        'jumlah_perubahan',
        'stok_sebelum',
        'stok_sesudah',
        'referensi',
        'keterangan',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function stockIn()
    {
        return $this->belongsTo(StockIn::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(array $data): self
    {
        return self::create([
            'barang_id' => $data['barang_id'],
            'stock_in_id' => $data['stock_in_id'] ?? null,
            'user_id' => $data['user_id'] ?? Auth::id(),
            'sumber' => $data['sumber'],
            'lokasi' => $data['lokasi'] ?? 'gudang',
            'tipe' => $data['tipe'] ?? 'masuk',
            'jumlah_perubahan' => $data['jumlah_perubahan'],
            'stok_sebelum' => $data['stok_sebelum'] ?? 0,
            'stok_sesudah' => $data['stok_sesudah'] ?? 0,
            'referensi' => $data['referensi'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
        ]);
    }
}
