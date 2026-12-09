<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockHistory;
use App\Models\StockIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestockController extends Controller
{
    public function index()
    {
        // Ambil semua batch aktif (bukan retur) yang memiliki stok di gudang atau toko
        $batches = StockIn::with('barang')
            ->where(function ($q) {
                $q->where('is_retur', false)->orWhereNull('is_retur');
            })
            ->whereHas('barang', function ($q) {
                $q->where('row_status', 1);
            })
            ->orderByRaw('ISNULL(tanggal_kedaluwarsa), tanggal_kedaluwarsa ASC, created_at ASC')
            ->get();

        // Kelompokkan berdasarkan barang_id + satuan
        $variants = $batches->groupBy(function ($item) {
            return $item->barang_id . '|' . ($item->satuan ?: ($item->barang->satuan ?? 'Pcs'));
        })->map(function ($group, $key) {
            $first = $group->first();
            $barang = $first->barang;
            $satuan = $first->satuan ?: ($barang->satuan ?? 'Pcs');
            $stokToko = (int) $group->sum('stok_toko');
            $stokGudang = (int) $group->sum('stok_gudang');
            $stokMinimum = (int) ($barang->stok_minimum ?? 5);

            $fefoBatches = $group->filter(fn ($b) => (int) $b->stok_gudang > 0)
                ->values()
                ->map(function ($b, $idx) {
                    return [
                        'id' => $b->id,
                        'prioritas' => $idx + 1,
                        'kode_batch' => $b->nomor_lot ?: ('BT-' . str_pad($b->id, 3, '0', STR_PAD_LEFT)),
                        'kedaluwarsa' => $b->tanggal_kedaluwarsa
                            ? $b->tanggal_kedaluwarsa->translatedFormat('d M Y')
                            : '-',
                        'stok_gudang' => (int) $b->stok_gudang,
                    ];
                });

            $disarankan = max(0, min($stokGudang, $stokMinimum - $stokToko));

            return [
                'key' => $key,
                'barang_id' => $barang->id,
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $barang->nama_barang,
                'satuan' => $satuan,
                'stok_toko' => $stokToko,
                'stok_gudang' => $stokGudang,
                'stok_minimum' => $stokMinimum,
                'disarankan_restock' => $disarankan,
                'perlu_restock' => $stokToko < $stokMinimum && $stokGudang > 0,
                'batches' => $fefoBatches,
            ];
        })->sortBy('kode_barang')->values();

        $lowStockVariants = $variants->where('perlu_restock', true)->values();

        return view('restock.index', compact('variants', 'lowStockVariants'));
    }

    public function confirm(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => 'required|exists:barangs,id',
            'satuan' => 'required|string',
            'jumlah' => 'required|integer|min:1',
            'allocations' => 'required|array|min:1',
            'allocations.*.id' => 'required|exists:stock_ins,id',
            'allocations.*.qty' => 'required|integer|min:1',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $totalMoved = 0;

                foreach ($validated['allocations'] as $alloc) {
                    $stockIn = StockIn::lockForUpdate()->findOrFail($alloc['id']);
                    $qty = (int) $alloc['qty'];

                    if ((int) $stockIn->stok_gudang < $qty) {
                        throw new \RuntimeException(
                            "Stok gudang untuk batch {$stockIn->nomor_lot} tidak mencukupi."
                        );
                    }

                    $beforeGudang = (int) $stockIn->stok_gudang;
                    $stockIn->decrement('stok_gudang', $qty);
                    $stockIn->increment('stok_toko', $qty);
                    $totalMoved += $qty;

                    StockHistory::record([
                        'barang_id' => $stockIn->barang_id,
                        'stock_in_id' => $stockIn->id,
                        'sumber' => 'restock',
                        'lokasi' => 'gudang_ke_toko',
                        'tipe' => 'pindah',
                        'jumlah_perubahan' => $qty,
                        'stok_sebelum' => $beforeGudang,
                        'stok_sesudah' => $beforeGudang - $qty,
                        'referensi' => $stockIn->nomor_lot ?: ('BT-' . str_pad($stockIn->id, 3, '0', STR_PAD_LEFT)),
                        'keterangan' => "Restock dari Gudang ke Toko ({$qty} {$validated['satuan']})",
                    ]);
                }

                if ($totalMoved <= 0) {
                    throw new \RuntimeException('Tidak ada stok yang dipindahkan.');
                }
            });

            return redirect()->route('restock.index')
                ->with('success', 'Pemindahan stok dari Gudang ke Toko berhasil dikonfirmasi.');
        } catch (\Throwable $e) {
            return redirect()->route('restock.index')
                ->with('error', $e->getMessage());
        }
    }
}
