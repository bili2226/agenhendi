<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DashboardDummySeeder extends Seeder
{
    public function run(): void
    {
        $barangs = Barang::active()->get();
        if ($barangs->isEmpty()) {
            return;
        }

        $supplierId = Supplier::value('id');
        $userId = User::value('id') ?? 1;
        $metodes = ['tunai', 'qris', 'transfer'];

        for ($m = 11; $m >= 0; $m--) {
            $monthStart = now()->subMonths($m)->startOfMonth();

            // 2-3 transaksi pembelian per bulan
            for ($p = 1; $p <= rand(2, 3); $p++) {
                $barang = $barangs->random();
                $qty = rand(10, 40);
                $harga = (float) ($barang->harga_beli ?: 10000);
                $date = $monthStart->copy()->addDays(rand(0, 25))->setTime(rand(8, 16), rand(0, 59));

                StockIn::create([
                    'invoice_number' => 'INV-DMY-' . $date->format('Ymd') . '-' . rand(100, 999),
                    'barang_id' => $barang->id,
                    'supplier_id' => $supplierId,
                    'jumlah_masuk' => $qty,
                    'satuan' => $barang->satuan ?? 'Pcs',
                    'harga_satuan' => $harga,
                    'subtotal' => $harga * $qty,
                    'status_pembayaran' => 'lunas',
                    'metode_pembayaran' => 'transfer',
                    'sisa' => rand(0, $qty),
                    'stok_gudang' => rand(0, (int) ($qty / 2)),
                    'stok_toko' => rand(0, (int) ($qty / 2)),
                    'tanggal_kedaluwarsa' => $date->copy()->addMonths(rand(6, 18)),
                    'nomor_lot' => 'DMY-' . rand(100, 999),
                    'user_id' => $userId,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }

            // 4-8 transaksi penjualan per bulan
            for ($s = 1; $s <= rand(4, 8); $s++) {
                $barang = $barangs->random();
                $qty = rand(1, 10);
                $hargaJual = (float) ($barang->harga_jual ?: 15000);
                $total = $hargaJual * $qty;
                $date = $monthStart->copy()->addDays(rand(0, 26))->setTime(rand(8, 20), rand(0, 59));

                StockOut::create([
                    'invoice_number' => 'TRX-DMY-' . $date->format('Ymd') . '-' . rand(100, 999),
                    'barang_id' => $barang->id,
                    'jumlah_terjual' => $qty,
                    'satuan' => $barang->satuan ?? 'Pcs',
                    'total_harga' => $total,
                    'status_pembayaran' => 'lunas',
                    'metode_pembayaran' => $metodes[array_rand($metodes)],
                    'user_id' => $userId,
                    'product_name_snapshot' => $barang->nama_barang,
                    'supplier_name_snapshot' => 'Supplier Umum',
                    'price_snapshot' => $total,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }
        }
    }
}
