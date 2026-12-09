<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockHistory;
use App\Models\StockIn;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StokOpnameController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $batches = StockIn::with('barang')
            ->where(function ($q) {
                $q->where('is_retur', false)->orWhereNull('is_retur');
            })
            ->whereHas('barang', function ($q) {
                $q->where('row_status', 1);
            })
            ->orderBy('barang_id')
            ->orderByRaw('ISNULL(tanggal_kedaluwarsa), tanggal_kedaluwarsa ASC, created_at ASC')
            ->get()
            ->filter(function ($si) use ($search) {
                if ($search === '') {
                    return true;
                }
                $q = strtolower($search);
                $kode = strtolower($si->barang?->kode_barang ?? '');
                $nama = strtolower($si->barang?->nama_barang ?? '');
                $batch = strtolower($si->nomor_lot ?? ('BT-' . str_pad($si->id, 3, '0', STR_PAD_LEFT)));
                return str_contains($kode, $q) || str_contains($nama, $q) || str_contains($batch, $q);
            })
            ->values();

        $perPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $batches = new LengthAwarePaginator(
            $batches->forPage($page, $perPage)->values(),
            $batches->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('stok-opname.index', compact('batches', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:stock_ins,id',
            'items.*.stok_gudang_aktual' => 'required|integer|min:0',
            'items.*.stok_toko_aktual' => 'required|integer|min:0',
            'items.*.catatan' => 'nullable|string|max:255',
        ]);

        $adjustedCount = 0;

        DB::transaction(function () use ($validated, &$adjustedCount) {
            foreach ($validated['items'] as $row) {
                $stockIn = StockIn::lockForUpdate()->findOrFail($row['id']);
                $newGudang = (int) $row['stok_gudang_aktual'];
                $newToko = (int) $row['stok_toko_aktual'];

                $oldGudang = (int) $stockIn->stok_gudang;
                $oldToko = (int) $stockIn->stok_toko;

                if ($oldGudang !== $newGudang || $oldToko !== $newToko) {
                    $stockIn->update([
                        'stok_gudang' => $newGudang,
                        'stok_toko' => $newToko,
                        'sisa' => $newGudang + $newToko,
                    ]);
                    Barang::syncStok($stockIn->barang_id);
                    $adjustedCount++;

                    $catatan = $row['catatan'] ?? null;
                    $batchRef = $stockIn->nomor_lot ?: ('BT-' . str_pad($stockIn->id, 3, '0', STR_PAD_LEFT));

                    if ($oldGudang !== $newGudang) {
                        StockHistory::record([
                            'barang_id' => $stockIn->barang_id,
                            'stock_in_id' => $stockIn->id,
                            'sumber' => 'opname',
                            'lokasi' => 'gudang',
                            'tipe' => 'penyesuaian',
                            'jumlah_perubahan' => $newGudang - $oldGudang,
                            'stok_sebelum' => $oldGudang,
                            'stok_sesudah' => $newGudang,
                            'referensi' => $batchRef,
                            'keterangan' => $catatan ?: 'Penyesuaian stok opname Gudang',
                        ]);
                    }

                    if ($oldToko !== $newToko) {
                        StockHistory::record([
                            'barang_id' => $stockIn->barang_id,
                            'stock_in_id' => $stockIn->id,
                            'sumber' => 'opname',
                            'lokasi' => 'toko',
                            'tipe' => 'penyesuaian',
                            'jumlah_perubahan' => $newToko - $oldToko,
                            'stok_sebelum' => $oldToko,
                            'stok_sesudah' => $newToko,
                            'referensi' => $batchRef,
                            'keterangan' => $catatan ?: 'Penyesuaian stok opname Toko',
                        ]);
                    }
                }
            }
        });

        if ($adjustedCount === 0) {
            return redirect()->route('stok-opname.index')
                ->with('success', 'Tidak ada perubahan stok yang perlu disesuaikan.');
        }

        return redirect()->route('stok-opname.index')
            ->with('success', "Stok opname berhasil disimpan. {$adjustedCount} batch telah disesuaikan.");
    }
}
