<?php

namespace App\Http\Controllers;

use App\Models\StockHistory;
use Illuminate\Http\Request;

class RiwayatStokController extends Controller
{
    public function index(Request $request)
    {
        $sumber = $request->query('sumber', '');
        $search = trim((string) $request->query('search', ''));

        $histories = StockHistory::with(['barang', 'stockIn', 'user'])
            ->when($sumber !== '', fn ($q) => $q->where('sumber', $sumber))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('referensi', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%")
                        ->orWhereHas('barang', function ($b) use ($search) {
                            $b->where('kode_barang', 'like', "%{$search}%")
                              ->orWhere('nama_barang', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('riwayat-stok.index', compact('histories', 'sumber', 'search'));
    }
}
