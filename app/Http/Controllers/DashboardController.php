<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockOut;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // ===== Peringatan stok (tidak terpengaruh waktu) =====
        $barangLowStock = Barang::active()->lowStock()->get();

        // Dipetakan ke array sederhana supaya partial stock-alerts tidak
        // bergantung pada nama kolom tanggal kedaluwarsa.
        $barangKedaluwarsa = Barang::active()->expiringSoon()->get()->map(function ($b) {
            // SESUAIKAN: nama kolom tanggal kedaluwarsa di tabel barangs
            $tgl = $b->tanggal_kedaluwarsa ?? $b->expired_at ?? null;

            return [
                'nama'      => $b->nama_barang,
                'sisa_hari' => $tgl
                    ? max(0, (int) now()->startOfDay()->diffInDays(Carbon::parse($tgl)->startOfDay(), false))
                    : '-',
            ];
        });

        // ===== Kartu ringkasan =====
        $totalBarang = Barang::active()->count();
        $totalStok   = Barang::active()->sum('stok');

        $totalTransaksiPenjualan = StockOut::count();
        // SESUAIKAN: model pembelian/stok masuk kamu (StockIn / Pembelian / dll)
        $totalTransaksiPembelian = class_exists(\App\Models\StockIn::class)
            ? \App\Models\StockIn::count()
            : 0;

        // ===== Filter Range Bulan & Tahun Global (default 12 bulan terakhir) =====
        $endDate = $request->filled('bulan_sampai')
            ? Carbon::createFromFormat('Y-m', $request->bulan_sampai)->endOfMonth()
            : Carbon::today()->endOfMonth();
        $startDate = $request->filled('bulan_dari')
            ? Carbon::createFromFormat('Y-m', $request->bulan_dari)->startOfMonth()
            : $endDate->copy()->subMonths(11)->startOfMonth();

        if ($startDate->gt($endDate)) {
            $startDate = $endDate->copy()->subMonths(11)->startOfMonth();
        }

        // ===== Grafik: Tren Penjualan & Pembelian per Bulan sesuai range tanggal =====
        $months = collect();
        $cursor = $startDate->copy()->startOfMonth();
        $endMonth = $endDate->copy()->startOfMonth();
        while ($cursor->lte($endMonth)) {
            $months->push($cursor->copy());
            $cursor->addMonth();
        }

        $salesByMonth = StockOut::select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as ym"),
                DB::raw('SUM(total_harga) as total')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $purchasesByMonth = \App\Models\StockIn::select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as ym"),
                DB::raw('SUM(subtotal) as total')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $trenBulanan = $months->map(function ($m) use ($salesByMonth, $purchasesByMonth) {
            $ym = $m->format('Y-m');
            return [
                'label' => $m->translatedFormat('M Y'),
                'penjualan' => (float) ($salesByMonth[$ym] ?? 0),
                'pembelian' => (float) ($purchasesByMonth[$ym] ?? 0),
            ];
        })->values();

        // ===== Diagram: Penjualan per Kategori =====
        $penjualanKategori = StockOut::with('barang')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get()
            ->groupBy(fn ($r) => $r->barang?->kategori ?? 'Lainnya')
            ->map(fn ($rows, $kat) => [
                'kategori' => $kat,
                'total' => (float) $rows->sum('total_harga'),
            ])
            ->sortByDesc('total')
            ->values();

        // ===== Diagram: Produk Terlaris (Top 5) =====
        $produkTerlaris = StockOut::with('barang')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get()
            ->groupBy('barang_id')
            ->map(function ($rows) {
                $first = $rows->first();
                return [
                    'nama' => $first->barang?->nama_barang ?? $first->product_name_snapshot ?? 'Produk',
                    'qty' => (int) $rows->sum('jumlah_terjual'),
                ];
            })
            ->sortByDesc('qty')
            ->take(5)
            ->values();

        // ===== Diagram: Perbandingan Stok Gudang vs Toko (Top 6 Barang) =====
        $stokLokasi = \App\Models\StockIn::with('barang')
            ->where(function ($q) {
                $q->where('is_retur', false)->orWhereNull('is_retur');
            })
            ->get()
            ->groupBy('barang_id')
            ->map(function ($rows) {
                $nama = $rows->first()->barang?->nama_barang ?? 'Barang';
                return [
                    'nama' => $nama,
                    'gudang' => (int) $rows->sum('stok_gudang'),
                    'toko' => (int) $rows->sum('stok_toko'),
                ];
            })
            ->sortByDesc(fn ($r) => $r['gudang'] + $r['toko'])
            ->take(6)
            ->values();

        // ===== Tabel transaksi penjualan terbaru =====
        $transaksiTerbaru = StockOut::latest()->take(5)->get()->map(fn ($t) => [
            'no'     => $t->invoice_number ?? 'TRX-' . $t->id,
            'waktu'  => $t->created_at->format('H:i'),
            'kasir'  => $t->user->name ?? '-',
            'item'   => $t->jumlah_terjual ?? 1,
            'total'  => $t->total_harga ?? 0,
            'status' => 'Selesai',
        ]);

        // ===== Auto-refresh grafik via fetch =====
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'trenBulanan' => $trenBulanan,
                'penjualanKategori' => $penjualanKategori,
                'produkTerlaris' => $produkTerlaris,
                'stokLokasi' => $stokLokasi,
            ]);
        }

        return view('dashboard', compact(
            'barangLowStock',
            'barangKedaluwarsa',
            'totalBarang',
            'totalStok',
            'totalTransaksiPenjualan',
            'totalTransaksiPembelian',
            'transaksiTerbaru',
            'trenBulanan',
            'penjualanKategori',
            'produkTerlaris',
            'stokLokasi',
            'startDate',
            'endDate'
        ));
    }
}