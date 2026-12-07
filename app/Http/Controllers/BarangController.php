<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class BarangController extends Controller
{
    /**
     * Display a listing of the barang.
     */
    public function index(Request $request)
    {
        $search = $request->search;
        $kategori = $request->kategori;
        $hasKodeBarang = Schema::hasColumn('barangs', 'kode_barang');
        $hasKategori = Schema::hasColumn('barangs', 'kategori');

        $data = Barang::with([
                'suppliers',
                'stockIns' => function ($query) {
                    $query->orderBy('tanggal_kedaluwarsa', 'asc')
                          ->orderBy('created_at', 'asc');
                }
            ])
            ->when($search, function ($query, $search) use ($hasKodeBarang) {
                $query->where(function ($q) use ($search, $hasKodeBarang) {
                    $q->where('nama_barang', 'like', '%' . $search . '%');
                    if ($hasKodeBarang) {
                        $q->orWhere('kode_barang', 'like', '%' . $search . '%');
                    }
                });
            })
            ->when($hasKategori && $kategori, function ($query) use ($kategori) {
                $query->where('kategori', $kategori);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $kategoris = $hasKategori
            ? Barang::whereNotNull('kategori')
                ->where('kategori', '!=', '')
                ->distinct()
                ->orderBy('kategori')
                ->pluck('kategori')
            : collect();

        $defaultSatuans = collect(['pcs', 'dus', 'karton', 'pak', 'botol', 'kotak', 'kg', 'karung', 'bungkus', 'liter']);
        $dbSatuans = Barang::whereNotNull('satuan')
            ->where('satuan', '!=', '')
            ->distinct()
            ->pluck('satuan');
        $satuans = $defaultSatuans->merge($dbSatuans)->unique(fn ($s) => strtolower($s))->values();

        $nextNumber = (Barang::max('id') ?? 0) + 1;
        $nextKode = 'BRG-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        return view('barang.index', compact('data', 'kategoris', 'satuans', 'nextKode'));
    }

    /**
     * Show the form for creating a new barang.
     */
    public function create()
    {
        $suppliers = Supplier::whereNull('deleted_at')->get();
        return view('barang.create', compact('suppliers'));
    }

    /**
     * Store a newly created barang in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_ids' => 'nullable|array',
            'supplier_ids.*' => 'exists:suppliers,id',
            'kode_barang' => 'nullable|string|max:50',
            'nama_barang' => 'required|string|max:255',
            'kategori' => 'nullable|string|max:100',
            'stok' => 'nullable|integer|min:0',
            'satuan' => 'required|string|max:50',
            'stok_minimum' => 'required|integer|min:0',
            'harga_beli' => 'nullable|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
        ], [
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'satuan.required' => 'Satuan wajib dipilih.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
        ]);

        $validated['stok'] = $validated['stok'] ?? 0;
        $validated['satuan'] = trim($validated['satuan']);
        $validated['harga_beli'] = $validated['harga_beli'] ?? 0;
        $validated['row_status'] = 1;

        $barang = Barang::create($validated);

        if (!empty($validated['supplier_ids'])) {
            $barang->suppliers()->sync($validated['supplier_ids']);
        }

        return redirect()->route('barang.index')->with('success', 'Barang berhasil ditambahkan');
    }

    /**
     * Show the form for editing the barang.
     */
    public function edit($id)
    {
        $barang = Barang::with('suppliers')->active()->findOrFail($id);
        $suppliers = Supplier::whereNull('deleted_at')->get();
        return view('barang.edit', compact('barang', 'suppliers'));
    }

    /**
     * Update the barang in storage.
     */
    public function update(Request $request, $id)
    {
        $barang = Barang::active()->findOrFail($id);

        $validated = $request->validate([
            'supplier_ids' => 'required|array',
            'supplier_ids.*' => 'exists:suppliers,id',
            'nama_barang' => 'required|string|max:255',
            'stok' => 'required|integer|min:0',
            'satuan' => 'nullable|string|max:50',
            'stok_minimum' => 'required|integer|min:0',
            'harga_jual' => 'required|numeric|min:0',
        ]);

        $barang->update($validated);
        
        if (isset($validated['supplier_ids'])) {
            $barang->suppliers()->sync($validated['supplier_ids']);
        }
        
        return redirect()->route('barang.index')->with('success', 'Barang berhasil diperbarui');
    }

    /**
     * Arsipkan barang (soft delete).
     */
    public function destroy(Barang $barang)
    {
        $barang->delete();
    
        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang berhasil dihapus.');
    }

  

}
