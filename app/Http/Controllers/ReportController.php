<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockHistory;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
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
        $search = trim((string) $request->query('search', ''));
        $kategoriFilter = $request->query('kategori', '');
        $statusFilter = $request->query('status', '');

        $barangs = Barang::active()->orderBy('nama_barang')->get();
        $activeBatches = StockIn::where(function ($q) {
                $q->where('is_retur', false)->orWhereNull('is_retur');
            })
            ->orderByRaw('ISNULL(tanggal_kedaluwarsa), tanggal_kedaluwarsa ASC, created_at ASC')
            ->get()
            ->groupBy('barang_id');

        $rows = $barangs->map(function ($b) use ($activeBatches) {
            $batches = $activeBatches->get($b->id, collect());
            $gudang = (int) $batches->sum('stok_gudang');
            $toko = (int) $batches->sum('stok_toko');
            $total = $gudang + $toko;
            $min = (int) ($b->stok_minimum ?? 5);
            $nilai = $total * (float) ($b->harga_beli ?? 0);

            if ($total <= 0) {
                $status = 'habis';
                $statusLabel = 'Habis';
            } elseif ($toko < $min || $total <= $min) {
                $status = 'menipis';
                $statusLabel = 'Menipis';
            } else {
                $status = 'aman';
                $statusLabel = 'Aman';
            }

            return [
                'id' => $b->id,
                'kode_barang' => $b->kode_barang,
                'nama_barang' => $b->nama_barang,
                'kategori' => $b->kategori ?? '-',
                'satuan' => $b->satuan ?? 'Pcs',
                'stok_gudang' => $gudang,
                'stok_toko' => $toko,
                'total_stok' => $total,
                'stok_minimum' => $min,
                'nilai_stok' => $nilai,
                'status' => $status,
                'status_label' => $statusLabel,
                'batches' => $batches->filter(fn ($si) => $si->sisa > 0)->map(fn ($si) => [
                    'kode_batch' => $si->nomor_lot ?: ('BT-' . str_pad($si->id, 3, '0', STR_PAD_LEFT)),
                    'kedaluwarsa' => $si->tanggal_kedaluwarsa ? $si->tanggal_kedaluwarsa->translatedFormat('d M Y') : '-',
                    'gudang' => (int) $si->stok_gudang,
                    'toko' => (int) $si->stok_toko,
                ])->values(),
            ];
        });

        $totalJenis = $rows->count();
        $totalStok = $rows->sum('total_stok');
        $totalNilai = $rows->sum('nilai_stok');
        $totalMenipis = $rows->whereIn('status', ['menipis', 'habis'])->count();

        $filtered = $rows->filter(function ($r) use ($search, $kategoriFilter, $statusFilter) {
            if ($kategoriFilter !== '' && $r['kategori'] !== $kategoriFilter) {
                return false;
            }
            if ($statusFilter !== '' && $r['status'] !== $statusFilter) {
                return false;
            }
            if ($search !== '') {
                $q = strtolower($search);
                return str_contains(strtolower($r['kode_barang']), $q)
                    || str_contains(strtolower($r['nama_barang']), $q);
            }
            return true;
        })->values();

        $perPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $items = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $categories = Barang::active()->whereNotNull('kategori')->distinct()->pluck('kategori');

        return view('laporan.stok', compact(
            'items',
            'totalJenis',
            'totalStok',
            'totalNilai',
            'totalMenipis',
            'categories',
            'search',
            'kategoriFilter',
            'statusFilter'
        ));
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
        $csv->setOutputBOM(Writer::BOM_UTF8);
        $csv->setDelimiter(';');

        // Tambahkan header
        $csv->insertOne([
            'Kode Barang',
            'Nama Barang',
            'Kategori',
            'Satuan',
            'Stok Gudang',
            'Stok Toko',
            'Total Stok',
            'Min. Stok Toko',
            'Nilai Stok',
            'Status',
            'Exp. Date',
        ]);

        // Tambahkan data
        $activeBatches = StockIn::where(function ($q) {
                $q->where('is_retur', false)->orWhereNull('is_retur');
            })
            ->get()
            ->groupBy('barang_id');

        foreach ($barang as $item) {
            $batches = $activeBatches->get($item->id, collect());
            $gudang = (int) $batches->sum('stok_gudang');
            $toko = (int) $batches->sum('stok_toko');
            $total = $gudang + $toko;
            $min = (int) ($item->stok_minimum ?? 5);
            $nilai = $total * (float) ($item->harga_beli ?? 0);

            if ($total <= 0) {
                $status = 'Habis';
            } elseif ($toko < $min || $total <= $min) {
                $status = 'Menipis';
            } else {
                $status = 'Aman';
            }

            $expDate = $item->first_exp_date
                ? Carbon::parse($item->first_exp_date)->format('d-m-Y')
                : '-';

            $csv->insertOne([
                $item->kode_barang,
                $item->nama_barang,
                $item->kategori ?? '-',
                $item->satuan ?? 'Pcs',
                $gudang,
                $toko,
                $total,
                $min,
                $nilai,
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

        $activeBatches = StockIn::where(function ($q) {
                $q->where('is_retur', false)->orWhereNull('is_retur');
            })
            ->get()
            ->groupBy('barang_id');

        $barang = $query->get()->map(function ($item) use ($activeBatches) {
            $batches = $activeBatches->get($item->id, collect());
            $gudang = (int) $batches->sum('stok_gudang');
            $toko = (int) $batches->sum('stok_toko');
            $total = $gudang + $toko;
            $min = (int) ($item->stok_minimum ?? 5);

            $item->stok_gudang = $gudang;
            $item->stok_toko = $toko;
            $item->total_stok = $total;
            $item->nilai_stok = $total * (float) ($item->harga_beli ?? 0);
            $item->status_label = $total <= 0 ? 'Habis' : (($toko < $min || $total <= $min) ? 'Menipis' : 'Aman');
            return $item;
        });

        // Render HTML untuk PDF
        $html = view('laporan.stok-pdf', ['barang' => $barang])->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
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

        $perPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $transactions = new LengthAwarePaginator(
            $transactions->forPage($page, $perPage)->values(),
            $transactions->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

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

    private function filteredPenjualanQuery(Request $request)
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
        if ($request->filled('status')) {
            $query->where('status_pembayaran', $request->status);
        }

        return $query;
    }

    /**
     * Export Laporan Penjualan to Excel
     */
    public function exportPenjualanExcel(Request $request)
    {
        $stockOuts = $this->filteredPenjualanQuery($request)
            ->orderBy('created_at', 'desc')
            ->get();

        $csv = Writer::createFromPath(tempnam(sys_get_temp_dir(), 'penjualan_'), 'w+');
        $csv->setOutputBOM(Writer::BOM_UTF8);
        $csv->setDelimiter(';');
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

    /**
     * Laporan Kedaluwarsa
     */
    public function kedaluwarsa(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $lokasiFilter = $request->query('lokasi', '');
        $periodeFilter = $request->query('periode', '');

        $today = now()->startOfDay();
        $threshold = now()->addDays(90)->endOfDay();

        $batches = StockIn::with(['barang', 'supplier'])
            ->where(function ($q) {
                $q->where('is_retur', false)->orWhereNull('is_retur');
            })
            ->whereHas('barang', fn ($q) => $q->where('row_status', 1))
            ->orderByRaw('ISNULL(tanggal_kedaluwarsa), tanggal_kedaluwarsa ASC, created_at ASC')
            ->get();

        $rows = collect();

        foreach ($batches as $si) {
            $expDate = $si->tanggal_kedaluwarsa;
            if ($expDate && $expDate->lt($today)) {
                $status = 'sudah';
                $statusLabel = 'Sudah kedaluwarsa';
            } elseif ($expDate && $expDate->lte($threshold)) {
                $status = 'mendekati';
                $statusLabel = 'Mendekati kedaluwarsa';
            } else {
                $status = 'aman';
                $statusLabel = 'Masih aman';
            }

            $base = [
                'id' => $si->id,
                'nama_barang' => $si->barang?->nama_barang ?? '-',
                'kode_barang' => $si->barang?->kode_barang ?? '-',
                'satuan' => $si->satuan ?: ($si->barang?->satuan ?? 'Pcs'),
                'supplier_id' => $si->supplier_id,
                'kode_batch' => $si->nomor_lot ?: ('BT-' . str_pad($si->id, 3, '0', STR_PAD_LEFT)),
                'tanggal_kedaluwarsa' => $expDate ? $expDate->translatedFormat('d M Y') : '-',
                'status' => $status,
                'status_label' => $statusLabel,
            ];

            if ((int) $si->stok_gudang > 0) {
                $rows->push(array_merge($base, [
                    'lokasi' => 'Gudang',
                    'stok' => (int) $si->stok_gudang,
                ]));
            }
            if ((int) $si->stok_toko > 0) {
                $rows->push(array_merge($base, [
                    'lokasi' => 'Toko',
                    'stok' => (int) $si->stok_toko,
                ]));
            }
        }

        $countMendekati = $rows->where('status', 'mendekati')->count();
        $countSudah = $rows->where('status', 'sudah')->count();
        $countAman = $rows->where('status', 'aman')->count();

        $filteredRows = $rows->filter(function ($r) use ($search, $lokasiFilter, $periodeFilter) {
            if ($lokasiFilter !== '' && $r['lokasi'] !== $lokasiFilter) {
                return false;
            }
            if ($periodeFilter !== '' && $r['status'] !== $periodeFilter) {
                return false;
            }
            if ($search !== '') {
                $q = strtolower($search);
                return str_contains(strtolower($r['nama_barang']), $q)
                    || str_contains(strtolower($r['kode_barang']), $q)
                    || str_contains(strtolower($r['kode_batch']), $q);
            }
            return true;
        })->values();

        $perPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $filteredRows = new LengthAwarePaginator(
            $filteredRows->forPage($page, $perPage)->values(),
            $filteredRows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $returs = StockIn::with(['barang', 'supplier'])
            ->where('is_retur', true)
            ->where(function ($q) {
                $q->whereNull('keterangan')
                  ->orWhere('keterangan', 'not like', 'RETUR_SELESAI|%');
            })
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($r) {
                $parts = explode('|', (string) $r->keterangan);
                $r->retur_qty = (isset($parts[0]) && $parts[0] === 'RETUR' && isset($parts[1])) ? (int) $parts[1] : (int) $r->sisa;
                return $r;
            });

        $suppliers = Supplier::orderBy('nama_supplier')->get(['id', 'nama_supplier']);
        $rplCount = StockIn::where('nomor_lot', 'like', 'RPL-%')->count();
        $nextRplCode = 'RPL-' . str_pad($rplCount + 1, 3, '0', STR_PAD_LEFT);

        return view('laporan.kedaluwarsa', compact(
            'filteredRows',
            'countMendekati',
            'countSudah',
            'countAman',
            'returs',
            'suppliers',
            'nextRplCode',
            'search',
            'lokasiFilter',
            'periodeFilter'
        ));
    }

    public function retur(Request $request, StockIn $stockIn)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'lokasi' => 'required|in:Gudang,Toko',
            'jumlah_retur' => 'required|integer|min:1',
        ]);

        $lokasi = $validated['lokasi'];
        $qty = (int) $validated['jumlah_retur'];

        try {
            DB::transaction(function () use ($stockIn, $validated, $lokasi, $qty) {
                $si = StockIn::lockForUpdate()->findOrFail($stockIn->id);
                $available = $lokasi === 'Gudang' ? (int) $si->stok_gudang : (int) $si->stok_toko;

                if ($qty > $available) {
                    throw new \RuntimeException("Jumlah retur ({$qty}) melebihi stok {$lokasi} yang tersedia ({$available}).");
                }

                if ($lokasi === 'Gudang') {
                    $si->decrement('stok_gudang', $qty);
                } else {
                    $si->decrement('stok_toko', $qty);
                }
                $si->decrement('sisa', min((int) $si->sisa, $qty));

                $si->update([
                    'is_retur' => true,
                    'supplier_id' => $validated['supplier_id'],
                    'keterangan' => "RETUR|{$qty}|{$lokasi}",
                ]);
                Barang::syncStok($si->barang_id);

                StockHistory::record([
                    'barang_id' => $si->barang_id,
                    'stock_in_id' => $si->id,
                    'sumber' => 'retur',
                    'lokasi' => strtolower($lokasi),
                    'tipe' => 'keluar',
                    'jumlah_perubahan' => -$qty,
                    'stok_sebelum' => $available,
                    'stok_sesudah' => $available - $qty,
                    'referensi' => $si->nomor_lot ?: ('BT-' . str_pad($si->id, 3, '0', STR_PAD_LEFT)),
                    'keterangan' => "Retur barang kedaluwarsa dari {$lokasi} ({$qty})",
                ]);
            });

            return redirect()->route('laporan.kedaluwarsa')
                ->with('success', 'Batch berhasil diajukan untuk Retur Pemasok.');
        } catch (\Throwable $e) {
            return redirect()->route('laporan.kedaluwarsa')
                ->with('error', $e->getMessage());
        }
    }

    public function konfirmasiRetur(Request $request, StockIn $stockIn)
    {
        $validated = $request->validate([
            'kode_batch_pengganti' => 'required|string|max:100',
            'tanggal_kedaluwarsa_pengganti' => 'required|date',
        ]);

        DB::transaction(function () use ($stockIn, $validated) {
            $si = StockIn::lockForUpdate()->findOrFail($stockIn->id);
            $parts = explode('|', (string) $si->keterangan);
            $qty = (isset($parts[0]) && $parts[0] === 'RETUR' && isset($parts[1])) ? (int) $parts[1] : max(1, (int) $si->sisa);
            $lokasi = $parts[2] ?? 'Gudang';

            // Tandai retur selesai (is_retur tetap true agar di Status Stok tampil "Berhasil Retur")
            $si->update([
                'is_retur' => true,
                'keterangan' => "RETUR_SELESAI|{$qty}|{$lokasi}",
            ]);

            // Tambahkan barang pengganti ke Gudang sebagai batch baru
            $newBatch = StockIn::create([
                'invoice_number' => 'RPL-' . now()->format('YmdHis') . '-' . $si->id,
                'barang_id' => $si->barang_id,
                'supplier_id' => $si->supplier_id,
                'jumlah_masuk' => $qty,
                'satuan' => $si->satuan,
                'harga_satuan' => $si->harga_satuan ?? 0,
                'subtotal' => ($si->harga_satuan ?? 0) * $qty,
                'status_pembayaran' => 'lunas',
                'metode_pembayaran' => 'retur',
                'sisa' => $qty,
                'stok_gudang' => $qty,
                'stok_toko' => 0,
                'tanggal_kedaluwarsa' => $validated['tanggal_kedaluwarsa_pengganti'],
                'nomor_lot' => $validated['kode_batch_pengganti'],
                'keterangan' => 'Barang pengganti retur dari batch ' . ($si->nomor_lot ?: ('BT-' . str_pad($si->id, 3, '0', STR_PAD_LEFT))),
                'user_id' => Auth::id(),
                'is_retur' => false,
            ]);

            StockHistory::record([
                'barang_id' => $newBatch->barang_id,
                'stock_in_id' => $newBatch->id,
                'sumber' => 'retur_pengganti',
                'lokasi' => 'gudang',
                'tipe' => 'masuk',
                'jumlah_perubahan' => $qty,
                'stok_sebelum' => 0,
                'stok_sesudah' => $qty,
                'referensi' => $validated['kode_batch_pengganti'],
                'keterangan' => "Barang pengganti retur masuk ke Gudang ({$qty} {$si->satuan})",
            ]);
            Barang::syncStok($newBatch->barang_id);
        });

        return redirect()->route('laporan.kedaluwarsa')
            ->with('success', 'Barang pengganti berhasil dikonfirmasi dan ditambahkan ke Gudang.');
    }
}