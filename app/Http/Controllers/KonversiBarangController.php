<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KonversiBarang;
use App\Models\StockHistory;
use App\Models\StockIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KonversiBarangController extends Controller
{
    public function index()
    {
        $barangs = Barang::active()->orderBy('nama_barang')->get()->map(function ($b) {
            $b->stok_gudang = (int) StockIn::where('barang_id', $b->id)
                ->where(function ($q) {
                    $q->where('is_retur', false)->orWhereNull('is_retur');
                })
                ->sum('stok_gudang');
            return $b;
        });

        $konversis = KonversiBarang::with(['barang', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $todayCount = KonversiBarang::whereDate('created_at', today())->count() + 1;
        $nextNomor = 'KONV-' . now()->format('ymd') . '-' . str_pad($todayCount, 3, '0', STR_PAD_LEFT);

        $defaultSatuans = collect(['Pcs', 'Bungkus', 'Botol', 'Kg', 'Liter', 'Gram', 'Pak', 'Kotak', 'Dus', 'Karton']);
        $dbSatuans = $barangs->pluck('satuan')->filter()->map(fn ($s) => ucfirst(strtolower($s)));
        $satuans = $defaultSatuans->merge($dbSatuans)->unique(fn ($s) => strtolower($s))->values();

        return view('konversi-barang.index', compact('barangs', 'konversis', 'nextNomor', 'satuans'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => 'required|exists:barangs,id',
            'jumlah_asal' => 'required|integer|min:1',
            'satuan_asal' => 'required|string|max:50',
            'isi_per_kemasan' => 'required|integer|min:1',
            'satuan_hasil' => 'required|string|max:50',
            'margin_persen' => 'required|numeric|min:0',
            'harga_final' => 'required|numeric|min:0',
            'catatan' => 'nullable|string|max:500',
            'create_new_target' => 'nullable|boolean',
        ]);

        $barang = Barang::findOrFail($validated['barang_id']);

        $availableGudang = (int) StockIn::where('barang_id', $barang->id)
            ->where(function ($q) {
                $q->where('is_retur', false)->orWhereNull('is_retur');
            })
            ->sum('stok_gudang');

        $maxConvert = min($availableGudang, (int) $barang->stok);

        if ((int) $validated['jumlah_asal'] > $maxConvert) {
            $msg = "Jumlah konversi ({$validated['jumlah_asal']} {$validated['satuan_asal']}) melebihi stok yang tersedia ({$maxConvert} {$validated['satuan_asal']}).";
            return redirect()
                ->back()
                ->with('error', $msg)
                ->withErrors(['jumlah_asal' => $msg])
                ->withInput();
        }

        // Cari apakah barang dengan nama yang sama dan satuan hasil sudah ada di Data Barang
        $targetBarang = Barang::active()
            ->whereRaw('LOWER(nama_barang) = ?', [strtolower($barang->nama_barang)])
            ->whereRaw('LOWER(satuan) = ?', [strtolower($validated['satuan_hasil'])])
            ->first();

        if (!$targetBarang && !$request->boolean('create_new_target')) {
            return redirect()
                ->back()
                ->withErrors([
                    'satuan_hasil' => "Barang \"{$barang->nama_barang}\" dengan satuan \"{$validated['satuan_hasil']}\" tidak ada di Data Barang.",
                ])
                ->withInput();
        }

        $todayCount = KonversiBarang::whereDate('created_at', today())->count() + 1;
        $nomorKonversi = 'KONV-' . now()->format('ymd') . '-' . str_pad($todayCount, 3, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($validated, $barang, $targetBarang, $nomorKonversi) {
            $jumlahHasil = $validated['jumlah_asal'] * $validated['isi_per_kemasan'];
            $hargaBeliKemasan = (float) ($barang->harga_beli ?? 100000);
            $modalPerSatuan = $validated['isi_per_kemasan'] > 0
                ? round($hargaBeliKemasan / $validated['isi_per_kemasan'], 2)
                : 0;
            $hargaRekomendasi = round($modalPerSatuan * (1 + ($validated['margin_persen'] / 100)), 0);

            // Kurangi stok_gudang & sisa pada batch StockIn barang asal (FEFO)
            $needAsal = (int) $validated['jumlah_asal'];
            $sourceBatches = StockIn::where('barang_id', $barang->id)
                ->where(function ($q) {
                    $q->where('is_retur', false)->orWhereNull('is_retur');
                })
                ->where('stok_gudang', '>', 0)
                ->orderByRaw('ISNULL(tanggal_kedaluwarsa), tanggal_kedaluwarsa ASC, created_at ASC')
                ->lockForUpdate()
                ->get();

            $sourceExp = $sourceBatches->first()?->tanggal_kedaluwarsa;
            $sourceSupplierId = $sourceBatches->first()?->supplier_id;

            foreach ($sourceBatches as $sb) {
                if ($needAsal <= 0) break;
                $take = min((int) $sb->stok_gudang, $needAsal);
                $beforeG = (int) $sb->stok_gudang;
                $sb->decrement('stok_gudang', $take);
                $sb->decrement('sisa', min((int) $sb->sisa, $take));
                $needAsal -= $take;

                StockHistory::record([
                    'barang_id' => $barang->id,
                    'stock_in_id' => $sb->id,
                    'sumber' => 'konversi',
                    'lokasi' => 'gudang',
                    'tipe' => 'keluar',
                    'jumlah_perubahan' => -$take,
                    'stok_sebelum' => $beforeG,
                    'stok_sesudah' => $beforeG - $take,
                    'referensi' => $nomorKonversi,
                    'keterangan' => "Konversi keluar ({$take} {$validated['satuan_asal']})",
                ]);
            }

            // Tambah stok pada barang tujuan (atau buat data barang baru jika belum ada)
            if ($targetBarang) {
                $targetBarang->update([
                    'harga_jual' => $validated['harga_final'],
                ]);
            } else {
                $nextNumber = (Barang::max('id') ?? 0) + 1;
                $nextKode = 'BRG-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

                $targetBarang = Barang::create([
                    'kode_barang' => $nextKode,
                    'nama_barang' => $barang->nama_barang,
                    'kategori' => $barang->kategori,
                    'satuan' => $validated['satuan_hasil'],
                    'stok' => $jumlahHasil,
                    'stok_minimum' => $barang->stok_minimum ?? 5,
                    'harga_beli' => $modalPerSatuan,
                    'harga_jual' => $validated['harga_final'],
                    'row_status' => 1,
                ]);
            }

            // Buat batch StockIn untuk barang hasil konversi di Gudang agar muncul di Restock & Status Stok
            $newBatch = StockIn::create([
                'invoice_number' => $nomorKonversi,
                'barang_id' => $targetBarang->id,
                'supplier_id' => $sourceSupplierId,
                'jumlah_masuk' => $jumlahHasil,
                'satuan' => $validated['satuan_hasil'],
                'harga_satuan' => $modalPerSatuan,
                'subtotal' => $modalPerSatuan * $jumlahHasil,
                'status_pembayaran' => 'lunas',
                'metode_pembayaran' => 'konversi',
                'sisa' => $jumlahHasil,
                'stok_gudang' => $jumlahHasil,
                'stok_toko' => 0,
                'tanggal_kedaluwarsa' => $sourceExp,
                'nomor_lot' => $nomorKonversi,
                'keterangan' => "Hasil konversi dari {$barang->nama_barang} ({$validated['jumlah_asal']} {$validated['satuan_asal']})",
                'user_id' => Auth::id(),
                'is_retur' => false,
            ]);

            StockHistory::record([
                'barang_id' => $targetBarang->id,
                'stock_in_id' => $newBatch->id,
                'sumber' => 'konversi',
                'lokasi' => 'gudang',
                'tipe' => 'masuk',
                'jumlah_perubahan' => $jumlahHasil,
                'stok_sebelum' => 0,
                'stok_sesudah' => $jumlahHasil,
                'referensi' => $nomorKonversi,
                'keterangan' => "Hasil konversi masuk ke Gudang ({$jumlahHasil} {$validated['satuan_hasil']})",
            ]);

            Barang::syncStok($barang->id);
            Barang::syncStok($targetBarang->id);

            KonversiBarang::create([
                'nomor_konversi' => $nomorKonversi,
                'tanggal_konversi' => now()->toDateString(),
                'barang_id' => $barang->id,
                'jumlah_asal' => $validated['jumlah_asal'],
                'satuan_asal' => $barang->satuan ?? $validated['satuan_asal'],
                'isi_per_kemasan' => $validated['isi_per_kemasan'],
                'jumlah_hasil' => $jumlahHasil,
                'satuan_hasil' => $validated['satuan_hasil'],
                'harga_beli_kemasan' => $hargaBeliKemasan,
                'modal_per_satuan' => $modalPerSatuan,
                'margin_persen' => $validated['margin_persen'],
                'harga_rekomendasi' => $hargaRekomendasi,
                'harga_final' => $validated['harga_final'],
                'catatan' => $validated['catatan'] ?? null,
                'user_id' => Auth::id(),
            ]);
        });

        $msg = $targetBarang
            ? "Konversi barang berhasil disimpan ({$nomorKonversi}). Stok {$targetBarang->nama_barang} ({$targetBarang->satuan}) bertambah."
            : "Konversi barang berhasil disimpan ({$nomorKonversi}) dan data barang baru dengan satuan {$validated['satuan_hasil']} telah ditambahkan.";

        return redirect()->route('konversi-barang.index')->with('success', $msg);
    }
}
