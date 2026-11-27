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

        // ===== Grafik: penjualan 7 hari terakhir (hari kosong diisi 0) =====
        $today     = Carbon::today();
        $start     = $today->copy()->subDays(6);
        $prevStart = $start->copy()->subDays(7);

        $rows = StockOut::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_harga) as revenue')
            )
            ->whereBetween('created_at', [$start->copy()->startOfDay(), $today->copy()->endOfDay()])
            ->groupBy('date')
            ->pluck('revenue', 'date');

        $penjualanHarian = collect(range(0, 6))->map(function ($i) use ($start, $rows) {
            $d = $start->copy()->addDays($i)->toDateString();

            return [
                'date'    => $d,
                'revenue' => (float) ($rows[$d] ?? 0),
            ];
        });

        // Badge persen: 7 hari terakhir vs 7 hari sebelumnya
        $totalMingguIni  = $penjualanHarian->sum('revenue');
        $totalMingguLalu = StockOut::whereBetween('created_at', [
                $prevStart->copy()->startOfDay(),
                $start->copy()->subDay()->endOfDay(),
            ])->sum('total_harga');

        $persenPenjualan = $totalMingguLalu > 0
            ? (($totalMingguIni - $totalMingguLalu) / $totalMingguLalu) * 100
            : null;

        // ===== Tabel transaksi penjualan terbaru =====
        // Tiap baris stock_outs dianggap 1 transaksi.
        $transaksiTerbaru = StockOut::latest()->take(5)->get()->map(fn ($t) => [
            'no'     => $t->no_transaksi ?? 'TRX-' . $t->id,   // SESUAIKAN kalau ada kolom nomor transaksi
            'waktu'  => $t->created_at->format('H:i'),
            'kasir'  => $t->user->name ?? '-',                  // SESUAIKAN: relasi kasir di model StockOut
            'item'   => $t->jumlah_terjual ?? 1,
            'total'  => $t->total_harga ?? 0,
            'status' => 'Selesai',
        ]);

        // ===== Auto-refresh grafik via fetch =====
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'penjualanHarian' => $penjualanHarian,
                'persenPenjualan' => $persenPenjualan,
            ]);
        }

        return view('dashboard', compact(
            'barangLowStock',
            'barangKedaluwarsa',
            'totalBarang',
            'totalStok',
            'totalTransaksiPenjualan',
            'totalTransaksiPembelian',
            'penjualanHarian',
            'persenPenjualan',
            'transaksiTerbaru'
        ));
    }
}