<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockHistory;
use App\Models\StockIn;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockInController extends Controller
{
    /**
     * Display a listing of stock in.
     */
    public function index(Request $request)
    {
        $search = $request->search;
        $tanggal = $request->tanggal;
        $status = $request->status;

        $stockIns = StockIn::with(['barang', 'supplier' => function ($q) {
                $q->withTrashed();
            }, 'user'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'like', '%' . $search . '%')
                      ->orWhereHas('barang', function ($b) use ($search) {
                          $b->where('nama_barang', 'like', '%' . $search . '%')
                            ->orWhere('kode_barang', 'like', '%' . $search . '%');
                      })
                      ->orWhereHas('supplier', function ($s) use ($search) {
                          $s->where('nama_supplier', 'like', '%' . $search . '%');
                      });
                });
            })
            ->when($tanggal, function ($query, $tanggal) {
                $query->whereDate('created_at', $tanggal);
            })
            ->when($status, function ($query, $status) {
                $query->where('status_pembayaran', $status);
            })
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $suppliers = Supplier::where('row_status', 1)->orderBy('nama_supplier')->get();
        $barangs = Barang::active()->orderBy('nama_barang')->get();

        $todayCount = StockIn::whereDate('created_at', today())->count() + 1;
        $nextInvoice = 'PB-' . now()->format('ymd') . '-' . str_pad($todayCount, 3, '0', STR_PAD_LEFT);

        $nextBatchNum = (StockIn::max('id') ?? 0) + 1;
        $nextBatch = 'BT-' . str_pad($nextBatchNum, 3, '0', STR_PAD_LEFT);

        $defaultSatuans = collect(['Pcs', 'Dus', 'Karton', 'Pak', 'Botol', 'Kotak', 'Kg', 'Karung', 'Bungkus', 'Liter']);
        $dbSatuans = $barangs->pluck('satuan')->filter()->map(fn ($s) => ucfirst(strtolower($s)));
        $satuans = $defaultSatuans->merge($dbSatuans)->unique(fn ($s) => strtolower($s))->values();

        return view('stok-masuk.index', compact('stockIns', 'suppliers', 'barangs', 'nextInvoice', 'nextBatch', 'nextBatchNum', 'satuans'));
    }

    /**
     * Show the form for creating a new stock in.
     */
    public function create()
    {
        // Hanya tampil barang yang aktif (tidak diarsip)
        // Load supplier dengan withTrashed() untuk barang dari supplier yang dihapus
        $barangs = Barang::active()->with(['suppliers' => function($q) {
            $q->withTrashed();
        }])->get();
        $suppliers = Supplier::all();
        return view('stok-masuk.create', compact('barangs', 'suppliers'));
    }

    /**
     * Store a newly created stock in.
     */
    public function store(Request $request)
    {
        if ($request->has('items')) {
            $validated = $request->validate([
                'supplier_id' => 'nullable|exists:suppliers,id',
                'metode_pembayaran' => 'nullable|string|max:50',
                'status_pembayaran' => 'nullable|in:Lunas,Belum Lunas',
                'items' => 'required|array|min:1',
                'items.*.barang_id' => 'required|exists:barangs,id',
                'items.*.supplier_id' => 'nullable|exists:suppliers,id',
                'items.*.jumlah_masuk' => 'required|integer|min:1',
                'items.*.satuan' => 'nullable|string|max:50',
                'items.*.harga_satuan' => 'nullable|numeric|min:0',
                'items.*.keterangan' => 'nullable|string|max:500',
                'items.*.tanggal_kedaluwarsa' => 'nullable|date',
                'items.*.nomor_lot' => 'nullable|string|max:100',
            ]);

            $todayCount = StockIn::whereDate('created_at', today())->count() + 1;
            $invoiceNumber = 'PB-' . now()->format('ymd') . '-' . str_pad($todayCount, 3, '0', STR_PAD_LEFT);
            $metode = $validated['metode_pembayaran'] ?? 'Tunai';
            $status = $validated['status_pembayaran'] ?? ($metode === 'Tempo' ? 'Belum Lunas' : 'Lunas');

            try {
                DB::transaction(function () use ($validated, $invoiceNumber, $metode, $status) {
                    foreach ($validated['items'] as $idx => $item) {
                        $barang = Barang::findOrFail($item['barang_id']);
                        $barang->increment('stok', $item['jumlah_masuk']);

                        $hargaSatuan = isset($item['harga_satuan']) ? (float) $item['harga_satuan'] : (float) ($barang->harga_beli ?? 0);
                        $satuan = $item['satuan'] ?? $barang->satuan ?? 'Pcs';
                        $supplierId = $item['supplier_id'] ?? $validated['supplier_id'];
                        $batch = $item['nomor_lot'] ?? ('BT-' . str_pad((StockIn::max('id') ?? 0) + 1, 3, '0', STR_PAD_LEFT));

                        $createdStockIn = StockIn::create([
                            'invoice_number' => $invoiceNumber,
                            'barang_id' => $item['barang_id'],
                            'supplier_id' => $supplierId,
                            'jumlah_masuk' => $item['jumlah_masuk'],
                            'satuan' => $satuan,
                            'harga_satuan' => $hargaSatuan,
                            'subtotal' => $hargaSatuan * $item['jumlah_masuk'],
                            'status_pembayaran' => $status,
                            'metode_pembayaran' => $metode,
                            'sisa' => $item['jumlah_masuk'],
                            'stok_gudang' => $item['jumlah_masuk'],
                            'stok_toko' => 0,
                            'tanggal_kedaluwarsa' => $item['tanggal_kedaluwarsa'] ?? null,
                            'nomor_lot' => $batch,
                            'keterangan' => $item['keterangan'] ?? null,
                            'user_id' => Auth::id(),
                        ]);

                        StockHistory::record([
                            'barang_id' => $item['barang_id'],
                            'stock_in_id' => $createdStockIn->id,
                            'sumber' => 'pembelian',
                            'lokasi' => 'gudang',
                            'tipe' => 'masuk',
                            'jumlah_perubahan' => (int) $item['jumlah_masuk'],
                            'stok_sebelum' => 0,
                            'stok_sesudah' => (int) $item['jumlah_masuk'],
                            'referensi' => $invoiceNumber,
                            'keterangan' => "Pembelian masuk ({$item['jumlah_masuk']} {$satuan})",
                        ]);
                    }
                });

                return redirect()->route('stok-masuk.index')->with('success', 'Transaksi Pembelian berhasil disimpan (No. Transaksi: ' . $invoiceNumber . ')');
            } catch (\Exception $e) {
                return redirect()->back()->withErrors(['message' => $e->getMessage()])->withInput();
            }
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'barang_id' => 'required|exists:barangs,id',
            'jumlah_masuk' => 'required|integer|min:1',
            'satuan' => 'required|string|max:50',
            'harga_satuan' => 'required|numeric|min:0',
            'status_pembayaran' => 'required|in:Lunas,Belum Lunas',
            'metode_pembayaran' => 'required|string|max:50',
        ]);

        $todayCount = StockIn::whereDate('created_at', today())->count() + 1;
        $invoiceNumber = 'PB-' . now()->format('ymd') . '-' . str_pad($todayCount, 3, '0', STR_PAD_LEFT);

        try {
            DB::transaction(function () use ($validated, $invoiceNumber) {
                $barang = Barang::findOrFail($validated['barang_id']);
                $barang->increment('stok', $validated['jumlah_masuk']);

                $subtotal = $validated['jumlah_masuk'] * $validated['harga_satuan'];

                StockIn::create([
                    'invoice_number' => $invoiceNumber,
                    'barang_id' => $validated['barang_id'],
                    'supplier_id' => $validated['supplier_id'],
                    'jumlah_masuk' => $validated['jumlah_masuk'],
                    'satuan' => $validated['satuan'],
                    'harga_satuan' => $validated['harga_satuan'],
                    'subtotal' => $subtotal,
                    'status_pembayaran' => $validated['status_pembayaran'],
                    'metode_pembayaran' => $validated['metode_pembayaran'],
                    'sisa' => $validated['jumlah_masuk'],
                    'user_id' => Auth::id(),
                ]);
            });

            return redirect()->route('stok-masuk.index')->with('success', 'Transaksi Pembelian berhasil disimpan (No. Transaksi: ' . $invoiceNumber . ')');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['message' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Show the details of stock in (read-only).
     */
    public function show($id)
    {
        $stockIn = StockIn::with('barang.suppliers', 'user')->findOrFail($id);
        return view('stok-masuk.show', compact('stockIn'));
    }

    /**
     * Show the form for editing the stock in (read-only for qty, editable for meta info).
     */
    public function edit($id)
    {
        $stockIn = StockIn::with('barang')->findOrFail($id);
        return view('stok-masuk.edit', compact('stockIn'));
    }

    /**
     * Update meta information of stock in.
     */
    public function update(Request $request, $id)
    {
        $stockIn = StockIn::findOrFail($id);

        $validated = $request->validate([
            'keterangan' => 'nullable|string|max:500',
            'tanggal_kedaluwarsa' => 'required|date',
            'nomor_lot' => 'nullable|string|max:100',
        ]);

        $stockIn->update($validated);

        return redirect()->route('stok-masuk.index')->with('success', 'Informasi stok masuk berhasil diperbarui');
    }

    /**
     * Delete stock in (undo transaksi).
     * Note: Ini untuk undo transaksi jika ada kesalahan
     */
    public function destroy($id)
    {
        $stockIn = StockIn::findOrFail($id);
        $barang = $stockIn->barang;

        // Kurangi stok barang kembali
        $barang->decrement('stok', $stockIn->jumlah_masuk);

        // Hapus record stock in
        $stockIn->delete();

        return redirect()->route('stok-masuk.index')->with('success', 'Transaksi stok masuk berhasil dibatalkan');
    }
}