<?php

namespace App\Http\Controllers;

use App\Models\StockIn;
use Illuminate\Http\Request;

class StatusStokController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;
        $statusFilter = $request->status;

        $allBatches = StockIn::with('barang')
            ->orderByRaw('ISNULL(tanggal_kedaluwarsa), tanggal_kedaluwarsa ASC, created_at DESC')
            ->get()
            ->map(function ($si) {
                $barang = $si->barang;
                $minStok = $barang?->stok_minimum ?? 5;

                if ($si->is_retur) {
                    $status = 'Berhasil Retur';
                } elseif ($si->sisa <= 0) {
                    $status = 'Habis';
                } elseif ($si->sisa <= $minStok) {
                    $status = 'Menipis';
                } else {
                    $status = 'Tersedia';
                }

                $si->computed_status = $status;
                return $si;
            });

        $countTersedia = $allBatches->where('computed_status', 'Tersedia')->count();
        $countMenipis = $allBatches->where('computed_status', 'Menipis')->count();
        $countHabis = $allBatches->where('computed_status', 'Habis')->count();

        $filtered = $allBatches->filter(function ($si) use ($search, $statusFilter) {
            if ($statusFilter && $si->computed_status !== $statusFilter) {
                return false;
            }
            if ($search) {
                $q = strtolower($search);
                $kode = strtolower($si->barang?->kode_barang ?? '');
                $nama = strtolower($si->barang?->nama_barang ?? '');
                $batch = strtolower($si->nomor_lot ?? '');
                return str_contains($kode, $q) || str_contains($nama, $q) || str_contains($batch, $q);
            }
            return true;
        })->values();

        return view('status-stok.index', compact(
            'filtered',
            'countTersedia',
            'countMenipis',
            'countHabis'
        ));
    }
}
