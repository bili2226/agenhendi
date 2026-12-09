<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\Response;
use League\Csv\Writer;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * Helper: terapkan filter supplier & status ke query Barang
     */
    protected function applyBarangFilters($query, Request $request)
{
    // Filter supplier
    if ($request->filled('supplier_id')) {
        $supplierId = (int) $request->input('supplier_id');

        $query->whereHas('suppliers', function ($supplierQuery) use ($supplierId) {
            $supplierQuery->where('suppliers.id', $supplierId);
        });
    }

    // Filter status stok
    if ($request->filled('status')) {
        switch ($request->input('status')) {
            case 'low':
                $query->whereColumn('barangs.stok', '<=', 'barangs.stok_minimum');
                break;

            case 'normal':
                $query->whereColumn('barangs.stok', '>', 'barangs.stok_minimum');
                break;

            case 'expiring':
                $query->whereHas('stockIns', function ($stockQuery) {
                    $stockQuery
                        ->where('sisa', '>', 0)
                        ->whereNotNull('tanggal_kedaluwarsa')
                      ->whereRaw('DATEDIFF(tanggal_kedaluwarsa, NOW()) <= 30');
                });
                break;
        }
    }

    return $query;
}

    /**
     * Laporan Stok - Real-time inventory status
     */
    public function stok(Request $request): View
    {
        // $query = Barang::active()->with('suppliers');

        $firstExpiredDate = DB::table('stock_ins')
            ->select([
                'barang_id',
                DB::raw('MIN(tanggal_kedaluwarsa) AS first_exp_date'),
            ])
            ->whereNotNull('tanggal_kedaluwarsa')
            ->where('jumlah_masuk', '>', 0)
            ->groupBy('barang_id');

            $query = Barang::query()
            ->with('suppliers')
            ->where('barangs.row_status', 1)    
            ->leftJoinSub(
                $firstExpiredDate,
                'first_expired_stock',
                function ($join) {
                    $join->on(
                        'barangs.id',
                        '=',
                        'first_expired_stock.barang_id'
                    );
                }
            )
            ->select([
                'barangs.*',
                'first_expired_stock.first_exp_date',
            ]);
        
        $query = $this->applyBarangFilters($query, $request);

        $totalQuery = clone $query;
        $allBarang = $totalQuery->get();

        $totalBarang = $allBarang->count();
        $totalStok = $allBarang->sum('stok');
        $totalLow = $allBarang->filter(function($item) {
            return $item->stok <= $item->stok_minimum;
        })->count();

        $barang = $query->paginate(15)->withQueryString();
        $suppliers = Supplier::all();

        return view('laporan.stok', [
            'barang' => $barang,
            'totalBarang' => $totalBarang,
            'totalStok' => $totalStok,
            'totalLow' => $totalLow,
            'suppliers' => $suppliers,
            'filters' => $request->only(['supplier_id', 'status']),
        ]);
    }

    /**
     * Export Laporan Stok to Excel
     */
    public function exportStokExcel(Request $request)
    {
        // $query = Barang::active()->with('suppliers');
        $firstExpiredDate = DB::table('stock_ins')
        ->select([
            'barang_id',
            DB::raw('MIN(tanggal_kedaluwarsa) AS first_exp_date'),
        ])
        ->where('jumlah_masuk', '>', 0)
        ->whereNotNull('tanggal_kedaluwarsa')
        ->groupBy('barang_id');

        $query = Barang::active()
            ->with('suppliers')
            ->leftJoinSub(
                $firstExpiredDate,
                'first_expired_stock',
                function ($join) {
                    $join->on(
                        'barangs.id',
                        '=',
                        'first_expired_stock.barang_id'
                    );
                }
            )
            ->select([
                'barangs.*',
                'first_expired_stock.first_exp_date',
            ]);

        $query = $this->applyBarangFilters($query, $request);

        $barang = $query->get();

        // Buat file CSV
        $csv = Writer::createFromPath(tempnam(sys_get_temp_dir(), 'stok_'), 'w+');

        // Tambahkan header
        $csv->insertOne(['Nama Barang', 'Stok', 'Min', 'Harga Jual', 'Status', 'Exp. Date']);

        // Tambahkan data
        foreach ($barang as $item) {
            $status = $item->stok <= $item->stok_minimum ? 'Stok Rendah' : 'Normal';

            // $firstBatch = $item->stockIns()->where('sisa', '>', 0)->orderBy('created_at')->first();
            // $expDate = $firstBatch && $firstBatch->tanggal_kedaluwarsa
            //     ? $firstBatch->tanggal_kedaluwarsa->format('d-m-Y')
            //     : '-';

            $expDate = $item->first_exp_date
            ? Carbon::parse($item->first_exp_date)->format('d-m-Y')
            : '-';

            $csv->insertOne([
                $item->nama_barang,
                $item->stok,
                $item->stok_minimum,
                $item->harga_jual,
                $status,
                $expDate,
            ]);
        }

        return response($csv->toString(), Response::HTTP_OK, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="Laporan-Stok-' . now()->format('Y-m-d-His') . '.csv"',
        ]);
    }

    /**
     * Export Laporan Stok to PDF
     */
    public function exportStokPdf(Request $request)
    {
        $query = Barang::active()->with('suppliers');
        $query = $this->applyBarangFilters($query, $request);

        $barang = $query->get();

        // Render HTML untuk PDF
        $html = view('laporan.stok-pdf', ['barang' => $barang])->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Laporan-Stok-' . now()->format('Y-m-d-His') . '.pdf"',
        ]);
    }

    /**
     * Laporan Penjualan - Sales report dengan snapshot data
     */
    public function penjualan(Request $request): View
    {
        $query = StockOut::with(['barang', 'user'])
            ->where(function ($q) {
                $q->where('status_pembayaran', '!=', 'dibatalkan')
                  ->orWhereNull('status_pembayaran');
            });

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('invoice_number', 'like', "%{$search}%");
        }
        if ($request->filled('tanggal_dari')) {
            $query->whereDate('created_at', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('created_at', '<=', $request->tanggal_sampai);
        }
        if ($request->filled('barang_id')) {
            $query->where('barang_id', $request->barang_id);
        }
        if ($request->filled('kategori')) {
            $kategori = $request->kategori;
            $query->whereHas('barang', fn ($q) => $q->where('kategori', $kategori));
        }
        if ($request->filled('metode_pembayaran')) {
            $query->where('metode_pembayaran', $request->metode_pembayaran);
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $allRows = $query->orderBy('created_at', 'desc')->get();

        // KPI
        $totalRevenue = (float) $allRows->sum('total_harga');
        $totalQty = (int) $allRows->sum('jumlah_terjual');
        $groupedInvoices = $allRows->groupBy('invoice_number');
        $totalTransactions = $groupedInvoices->count();
        $avgTransaction = $totalTransactions > 0 ? ($totalRevenue / $totalTransactions) : 0;

        // Tren Penjualan berdasarkan Tanggal
        $trendData = $allRows->groupBy(fn ($r) => $r->created_at->format('Y-m-d'))
            ->sortKeys()
            ->map(function ($rows, $date) {
                return [
                    'label' => \Carbon\Carbon::parse($date)->translatedFormat('d M'),
                    'total' => (float) $rows->sum('total_harga'),
                ];
            })
            ->values();

        // Produk Terlaris
        $topProducts = $allRows->groupBy('barang_id')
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

        // Penjualan per Kategori
        $salesByCategory = $allRows->groupBy(fn ($r) => $r->barang?->kategori ?? 'Lainnya')
            ->map(fn ($rows, $cat) => [
                'kategori' => $cat,
                'total' => (float) $rows->sum('total_harga'),
            ])
            ->sortByDesc('total')
            ->values();

        // Metode Pembayaran (jumlah transaksi per metode)
        $paymentMethods = $groupedInvoices->map(function ($rows) {
            return $rows->first()->metode_pembayaran ?: 'Tunai';
        })->countBy()->map(fn ($count, $method) => [
            'metode' => ucfirst($method),
            'count' => $count,
        ])->values();

        // Tabel Laporan Penjualan per transaksi
        $transactions = $groupedInvoices->map(function ($rows, $invoice) {
            $first = $rows->first();
            $items = $rows->map(function ($r) {
                $qty = (int) $r->jumlah_terjual;
                $subtotal = (float) $r->total_harga;
                $diskon = (float) ($r->diskon ?? 0);
                $harga = $qty > 0 ? (($subtotal + $diskon) / $qty) : (float) ($r->barang?->harga_jual ?? 0);

                return [
                    'kode_barang' => $r->barang?->kode_barang ?? '-',
                    'nama_barang' => $r->barang?->nama_barang ?? $r->product_name_snapshot ?? '-',
                    'kategori' => $r->barang?->kategori ?? '-',
                    'jumlah' => $qty,
                    'satuan' => $r->satuan ?: ($r->barang?->satuan ?? 'Pcs'),
                    'harga' => $harga,
                    'diskon' => $diskon,
                    'subtotal' => $subtotal,
                ];
            })->values();

            return [
                'invoice_number' => $invoice ?: ('TRX-' . $first->id),
                'tanggal' => $first->created_at->translatedFormat('d M Y, H:i'),
                'tanggal_only' => $first->created_at->translatedFormat('d M Y'),
                'waktu_only' => $first->created_at->format('H:i'),
                'kasir' => $first->user?->name ?? '-',
                'pelanggan' => $first->nama_pelanggan ?? $first->customer_name ?? 'Umum',
                'metode' => ucfirst($first->metode_pembayaran ?: 'Tunai'),
                'total_item' => (int) $rows->sum('jumlah_terjual'),
                'total_harga' => (float) $rows->sum('total_harga'),
                'status' => $first->status_pembayaran ?: 'lunas',
                'items' => $items,
            ];
        })->values();

        // Filter options
        $barangs = \App\Models\Barang::active()->orderBy('nama_barang')->get(['id', 'nama_barang']);
        $categories = \App\Models\Barang::active()->whereNotNull('kategori')->distinct()->pluck('kategori');
        $methods = StockOut::whereNotNull('metode_pembayaran')->distinct()->pluck('metode_pembayaran');
        $kasirs = \App\Models\User::orderBy('name')->get(['id', 'name']);

        return view('laporan.penjualan', compact(
            'totalRevenue',
            'totalTransactions',
            'totalQty',
            'avgTransaction',
            'trendData',
            'topProducts',
            'salesByCategory',
            'paymentMethods',
            'transactions',
            'barangs',
            'categories',
            'methods',
            'kasirs'
        ));
    }

    /**
     * Export Laporan Penjualan to Excel
     */
    public function exportPenjualanExcel(Request $request)
    {
        $query = StockOut::query();

        if ($request->filled('tanggal_dari')) {
            $query->whereDate('created_at', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('created_at', '<=', $request->tanggal_sampai);
        }
        if ($request->filled('status')) {
            $query->where('status_pembayaran', $request->status);
        }

        $stockOuts = $query->orderBy('created_at', 'desc')->get();

        $csv = Writer::createFromPath(tempnam(sys_get_temp_dir(), 'penjualan_'), 'w+');
        $csv->insertOne(['Tanggal', 'Produk', 'Supplier', 'Qty', 'Harga/Unit', 'Total', 'Status Pembayaran']);

        foreach ($stockOuts as $item) {
            $csv->insertOne([
                $item->created_at->format('d M Y H:i'),
                $item->product_name_snapshot,
                $item->supplier_name_snapshot,
                $item->jumlah_terjual,
                $item->price_snapshot / $item->jumlah_terjual,
                $item->total_harga,
                ucfirst(str_replace('_', ' ', $item->status_pembayaran)),
            ]);
        }

        return response($csv->toString(), Response::HTTP_OK, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="Laporan-Penjualan-' . now()->format('Y-m-d-Hi') . '.csv"',
        ]);
    }

    /**
     * Export Laporan Penjualan to PDF
     */
    public function exportPenjualanPdf(Request $request)
    {
        $query = StockOut::query();

        if ($request->filled('tanggal_dari')) {
            $query->whereDate('created_at', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('created_at', '<=', $request->tanggal_sampai);
        }
        if ($request->filled('status')) {
            $query->where('status_pembayaran', $request->status);
        }

        $stockOuts = $query->orderBy('created_at', 'desc')->get();

        $totalQty = $stockOuts->sum('jumlah_terjual');
        $totalRevenue = $stockOuts->sum('total_harga');
        $totalLunas = $stockOuts->where('status_pembayaran', 'lunas')->sum('total_harga');
        $totalBelum = $stockOuts->where('status_pembayaran', 'belum_lunas')->sum('total_harga');

        $html = view('laporan.penjualan-pdf', [
            'stockOuts' => $stockOuts,
            'totalQty' => $totalQty,
            'totalRevenue' => $totalRevenue,
            'totalLunas' => $totalLunas,
            'totalBelum' => $totalBelum,
        ])->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Laporan-Penjualan-' . now()->format('Y-m-d-Hi') . '.pdf"',
        ]);
    }

    /**
     * Detail Stok breakdown
     */
    public function detailStok($barangId): View
    {
        $barang = Barang::active()->findOrFail($barangId);

        $stockIns = StockIn::where('barang_id', $barangId)->orderBy('created_at', 'desc')->get();
        $stockOuts = StockOut::where('barang_id', $barangId)->orderBy('created_at', 'desc')->get();

        return view('laporan.detail-stok', [
            'barang' => $barang,
            'stockIns' => $stockIns,
            'stockOuts' => $stockOuts,
        ]);
    }
}