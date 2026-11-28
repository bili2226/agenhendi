<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KonversiBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KonversiBarangController extends Controller
{
    public function index()
    {
        $barangs = Barang::active()->orderBy('nama_barang')->get();

        $konversis = KonversiBarang::with(['barang', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $todayCount = KonversiBarang::whereDate('created_at', today())->count() + 1;
        $nextNomor = 'KONV-' . now()->format('ymd') . '-' . str_pad($todayCount, 3, '0', STR_PAD_LEFT);

        return view('konversi-barang.index', compact('barangs', 'konversis', 'nextNomor'));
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
        ]);

        $todayCount = KonversiBarang::whereDate('created_at', today())->count() + 1;
        $nomorKonversi = 'KONV-' . now()->format('ymd') . '-' . str_pad($todayCount, 3, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($validated, $nomorKonversi) {
            $barang = Barang::findOrFail($validated['barang_id']);

            $jumlahHasil = $validated['jumlah_asal'] * $validated['isi_per_kemasan'];
            $hargaBeliKemasan = (float) ($barang->harga_beli ?? 100000);
            $modalPerSatuan = $validated['isi_per_kemasan'] > 0
                ? round($hargaBeliKemasan / $validated['isi_per_kemasan'], 2)
                : 0;
            $hargaRekomendasi = round($modalPerSatuan * (1 + ($validated['margin_persen'] / 100)), 0);

            // Update stok hasil konversi & harga jual barang
            $barang->increment('stok', $jumlahHasil);
            $barang->update([
                'harga_jual' => $validated['harga_final'],
            ]);

            KonversiBarang::create([
                'nomor_konversi' => $nomorKonversi,
                'tanggal_konversi' => now()->toDateString(),
                'barang_id' => $barang->id,
                'jumlah_asal' => $validated['jumlah_asal'],
                'satuan_asal' => $validated['satuan_asal'],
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

        return redirect()->route('konversi-barang.index')->with('success', 'Konversi barang berhasil disimpan (' . $nomorKonversi . ').');
    }
}
