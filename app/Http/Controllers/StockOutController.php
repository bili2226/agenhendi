<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockIn;
use App\Models\StockHistory;
use App\Models\StockOut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockOutController extends Controller
{
    /**
     * Display a listing of stock out (penjualan).
     */
    public function index(Request $request)
    {
        // Batalkan otomatis transaksi pending yang lebih dari 2 jam tanpa pembayaran
        StockOut::where('status_pembayaran', 'pending')
            ->where('created_at', '<=', now()->subHours(2))
            ->update(['status_pembayaran' => 'dibatalkan']);

        $search = $request->search;
        $tanggal = $request->tanggal;
        $metode = $request->metode;

        $query = StockOut::select(
            'invoice_number',
            DB::raw('MAX(created_at) as created_at'),
            DB::raw('SUM(total_harga) as grand_total'),
            DB::raw('MAX(user_id) as user_id'),
            DB::raw('MAX(pelanggan) as pelanggan'),
            DB::raw('MAX(metode_pembayaran) as metode_pembayaran'),
            DB::raw('MAX(status_pembayaran) as status_pembayaran'),
            DB::raw('MAX(payment_token) as payment_token')
        )
        ->whereNotNull('invoice_number')
        ->when($search, function ($q, $search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('invoice_number', 'like', '%' . $search . '%')
                    ->orWhere('pelanggan', 'like', '%' . $search . '%');
            });
        })
        ->when($tanggal, function ($q, $tanggal) {
            $q->whereDate('created_at', $tanggal);
        })
        ->when($metode, function ($q, $metode) {
            $q->where('metode_pembayaran', $metode);
        })
        ->with('user')
        ->groupBy('invoice_number')
        ->orderByDesc('created_at');

        $stockOuts = $query->paginate(10)->withQueryString();

        // Detail items per invoice untuk modal Detail
        $invoices = $stockOuts->pluck('invoice_number')->all();
        $invoiceItems = StockOut::whereIn('invoice_number', $invoices)
            ->get()
            ->groupBy('invoice_number');

        $barangs = Barang::active()
            ->where('stok', '>', 0)
            ->with(['stockIns' => function ($q) {
                $q->where('sisa', '>', 0)
                  ->orderByRaw('ISNULL(tanggal_kedaluwarsa), tanggal_kedaluwarsa ASC, created_at ASC');
            }])
            ->orderBy('nama_barang')
            ->get();

        return view('stok-keluar.index', compact('stockOuts', 'invoiceItems', 'barangs'));
    }

    /**
     * Show the form for creating a new stock out (penjualan).
     */
    public function create()
    {
        // Hanya tampil barang yang aktif (tidak diarsip) dan punya stok
        // Load supplier dengan withTrashed() untuk barang dari supplier yang dihapus
        $barangs = Barang::active()
            ->where('stok', '>', 0)
            ->with(['suppliers' => function($q) {
                $q->withTrashed();
            }])
            ->get();
        
        return view('stok-keluar.create', compact('barangs'));
    }

    /**
     * Store a newly created stock out (penjualan).
     * ⚠️ SANGAT PENTING: Menyimpan SNAPSHOT data saat transaksi terjadi
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pelanggan' => 'nullable|string|max:255',
            'metode_pembayaran' => 'required|in:Tunai,Non Tunai',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barangs,id',
            'items.*.jumlah_terjual' => 'required|integer|min:1',
            'items.*.diskon' => 'nullable|numeric|min:0',
        ]);

        $todayCount = StockOut::whereDate('created_at', today())->distinct('invoice_number')->count('invoice_number') + 1;
        $invoiceNumber = 'TRX-' . now()->format('ymd') . '-' . str_pad($todayCount, 3, '0', STR_PAD_LEFT);
        $pelanggan = trim($validated['pelanggan'] ?? '') ?: 'Pelanggan Umum';
        $metode = $validated['metode_pembayaran'];
        $isTunai = $metode === 'Tunai';

        try {
            $snapToken = null;

            DB::transaction(function () use ($validated, $invoiceNumber, $pelanggan, $metode, $isTunai, &$snapToken) {
                $grandTotal = 0;
                $itemsDetails = [];

                foreach ($validated['items'] as $item) {
                    $barang = Barang::with(['suppliers' => function ($q) {
                        $q->withTrashed();
                    }])->findOrFail($item['barang_id']);

                    if ($barang->stok < $item['jumlah_terjual']) {
                        throw new \Exception("Stok {$barang->nama_barang} tidak cukup. Stok tersedia: " . $barang->stok);
                    }

                    $supplierName = $barang->suppliers->count() > 0
                        ? $barang->suppliers->pluck('nama_supplier')->join(', ')
                        : 'Supplier Umum';

                    $diskon = (float) ($item['diskon'] ?? 0);
                    $grossItem = (float) $barang->harga_jual * $item['jumlah_terjual'];
                    $totalHarga = max(0, $grossItem - $diskon);
                    $grandTotal += $totalHarga;

                    StockOut::create([
                        'invoice_number' => $invoiceNumber,
                        'pelanggan' => $pelanggan,
                        'barang_id' => $item['barang_id'],
                        'jumlah_terjual' => $item['jumlah_terjual'],
                        'satuan' => $barang->satuan ?? 'Pcs',
                        'product_name_snapshot' => $barang->nama_barang,
                        'supplier_name_snapshot' => $supplierName,
                        'price_snapshot' => $totalHarga,
                        'diskon' => $diskon,
                        'total_harga' => $totalHarga,
                        'status_pembayaran' => $isTunai ? 'lunas' : 'pending',
                        'metode_pembayaran' => $metode,
                        'user_id' => Auth::id(),
                    ]);

                    if ($isTunai) {
                        $barang->decrement('stok', $item['jumlah_terjual']);
                        $need = $item['jumlah_terjual'];
                        $stockIns = StockIn::where('barang_id', $barang->id)
                            ->where('sisa', '>', 0)
                            ->orderByRaw('ISNULL(tanggal_kedaluwarsa), tanggal_kedaluwarsa ASC, created_at ASC')
                            ->get();
                        foreach ($stockIns as $si) {
                            if ($need <= 0) break;
                            $take = min($si->sisa, $need);
                            $si->decrement('sisa', $take);
                            $takeToko = min($si->stok_toko ?? 0, $take);
                            if ($takeToko > 0) {
                                $beforeToko = (int) $si->stok_toko;
                                $si->decrement('stok_toko', $takeToko);
                                StockHistory::record([
                                    'barang_id' => $si->barang_id,
                                    'stock_in_id' => $si->id,
                                    'sumber' => 'penjualan',
                                    'lokasi' => 'toko',
                                    'tipe' => 'keluar',
                                    'jumlah_perubahan' => -$takeToko,
                                    'stok_sebelum' => $beforeToko,
                                    'stok_sesudah' => $beforeToko - $takeToko,
                                    'referensi' => $invoiceNumber,
                                    'keterangan' => "Penjualan dari Toko ({$takeToko} {$si->satuan})",
                                ]);
                            }
                            $remGudang = $take - $takeToko;
                            if ($remGudang > 0 && ($si->stok_gudang ?? 0) > 0) {
                                $takeGudang = min($si->stok_gudang, $remGudang);
                                $beforeGudang = (int) $si->stok_gudang;
                                $si->decrement('stok_gudang', $takeGudang);
                                StockHistory::record([
                                    'barang_id' => $si->barang_id,
                                    'stock_in_id' => $si->id,
                                    'sumber' => 'penjualan',
                                    'lokasi' => 'gudang',
                                    'tipe' => 'keluar',
                                    'jumlah_perubahan' => -$takeGudang,
                                    'stok_sebelum' => $beforeGudang,
                                    'stok_sesudah' => $beforeGudang - $takeGudang,
                                    'referensi' => $invoiceNumber,
                                    'keterangan' => "Penjualan dari Gudang ({$takeGudang} {$si->satuan})",
                                ]);
                            }
                            $need -= $take;
                        }
                    } else {
                        $itemsDetails[] = [
                            'id' => (string) $barang->id,
                            'price' => (int) max(1, round($totalHarga / $item['jumlah_terjual'])),
                            'quantity' => (int) $item['jumlah_terjual'],
                            'name' => Str::limit($barang->nama_barang, 50),
                        ];
                    }
                }

                if (!$isTunai) {
                    $serverKey = config('services.midtrans.server_key');
                    if (empty($serverKey)) {
                        throw new \Exception('MIDTRANS_SERVER_KEY belum dikonfigurasi di file .env.');
                    }

                    \Midtrans\Config::$serverKey = $serverKey;
                    \Midtrans\Config::$isProduction = false;
                    \Midtrans\Config::$isSanitized = true;
                    \Midtrans\Config::$is3ds = true;

                    $params = [
                        'transaction_details' => [
                            'order_id' => $invoiceNumber,
                            'gross_amount' => (int) $grandTotal,
                        ],
                        'item_details' => $itemsDetails,
                        'customer_details' => [
                            'first_name' => $pelanggan,
                            'email' => Auth::user()->email,
                        ],
                    ];

                    $snapToken = \Midtrans\Snap::getSnapToken($params);
                    StockOut::where('invoice_number', $invoiceNumber)->update(['payment_token' => $snapToken]);
                }
            });

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'invoice_number' => $invoiceNumber,
                    'snap_token' => $snapToken,
                    'redirect_url' => route('stok-keluar.show', $invoiceNumber),
                ]);
            }

            if ($isTunai) {
                return redirect()->route('stok-keluar.index')->with('success', "Transaksi Tunai {$invoiceNumber} berhasil disimpan.");
            }

            return redirect()->route('stok-keluar.show', $invoiceNumber)->with('success', 'Transaksi Non Tunai dibuat. Silakan selesaikan pembayaran melalui Midtrans.');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->withErrors(['message' => $e->getMessage()])->withInput();
        }
    }


    

    /**
     * Show the form for editing the stock out.
     */
    public function edit($id)
    {
        $stockOuts = StockOut::where('invoice_number', $id)->get();
        if ($stockOuts->isEmpty()) {
            abort(404);
        }
        $invoiceNumber = $id;
        $statusPembayaran = $stockOuts->first()->status_pembayaran;
        $grandTotal = $stockOuts->sum('total_harga');

        return view('stok-keluar.edit', compact('stockOuts', 'invoiceNumber', 'statusPembayaran', 'grandTotal'));
    }

    /**
     * Update pembayaran status dari belum_lunas menjadi lunas atau sebaliknya
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'status_pembayaran' => 'required|in:lunas,belum_lunas',
        ]);

        $stockOuts = StockOut::where('invoice_number', $id)->get();
        if ($stockOuts->isEmpty()) {
            abort(404);
        }

        foreach ($stockOuts as $stockOut) {
            $stockOut->update($validated);
        }

        return redirect()->route('stok-keluar.index')->with('success', 'Status pembayaran berhasil diperbarui');
    }

    /**
     * Show detail penjualan
     */
    public function show($id)
    {
        // $id di sini bertindak sebagai invoice_number
        $stockOuts = StockOut::with('barang', 'user')->where('invoice_number', $id)->get();
        if ($stockOuts->isEmpty()) {
            abort(404);
        }
        
        $invoiceNumber = $id;
        $tanggal = $stockOuts->first()->created_at;
        $kasir = $stockOuts->first()->user->name;
        $grandTotal = $stockOuts->sum('total_harga');

        return view('stok-keluar.show', compact('stockOuts', 'invoiceNumber', 'tanggal', 'kasir', 'grandTotal'));
    }

    /**
     * Delete stock out (undo penjualan jika ada kesalahan)
     */
    public function destroy($id)
    {
        // Delete by invoice_number instead of id
        $stockOuts = StockOut::where('invoice_number', $id)->get();
        if ($stockOuts->isEmpty()) {
            return redirect()->route('stok-keluar.index')->with('error', 'Nota tidak ditemukan');
        }

        DB::transaction(function () use ($stockOuts) {
            foreach ($stockOuts as $stockOut) {
                $barang = $stockOut->barang;
                if ($barang) {
                    $barang->increment('stok', $stockOut->jumlah_terjual);
                }
                $stockOut->delete();
            }
        });

        return redirect()->route('stok-keluar.index')->with('success', 'Transaksi penjualan berhasil dibatalkan (restock otomatis)');
    }

    public function cancel($invoice)
    {
        $updated = StockOut::where('invoice_number', $invoice)
            ->where('status_pembayaran', 'pending')
            ->update(['status_pembayaran' => 'dibatalkan']);

        if (!$updated) {
            return redirect()->route('stok-keluar.index')->withErrors(['message' => 'Transaksi tidak ditemukan atau sudah diproses.']);
        }

        return redirect()->route('stok-keluar.index')->with('success', "Transaksi {$invoice} berhasil dibatalkan.");
    }
}
