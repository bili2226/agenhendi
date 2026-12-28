<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $suppliers = Supplier::withTrashed()
            ->where('row_status', 1)
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_supplier', 'like', '%' . $search . '%')
                      ->orWhere('alamat', 'like', '%' . $search . '%')
                      ->orWhere('no_hp', 'like', '%' . $search . '%');
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('pemasok.index', compact('suppliers'));
    }

    public function create()
    {
        return view('pemasok.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_supplier' => 'required|string|max:255',
            'alamat' => 'required|string|max:500',
            'no_hp' => ['required', 'regex:/^[0-9]{10,15}$/'],
        ], [
            'nama_supplier.required' => 'Nama pemasok wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP harus berupa angka saja (10-15 digit).',
        ]);

        // Supplier::create($request->all());

        Supplier::create([
            'nama_supplier' => $request->nama_supplier,
            'alamat' => $request->alamat,
            'no_hp' => $request->no_hp,
            'row_status' => 1, 
        ]);

        return redirect('/pemasok')->with('success', 'Pemasok berhasil ditambahkan');
    }

    public function edit($id)
    {
        $supplier = Supplier::findOrFail($id);
        return view('pemasok.edit', compact('supplier'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_supplier' => 'required|string|max:255',
            'alamat' => 'required|string|max:500',
            'no_hp' => ['required', 'regex:/^[0-9]{10,15}$/'],
        ], [
            'nama_supplier.required' => 'Nama pemasok wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP harus berupa angka saja (10-15 digit).',
        ]);

        Supplier::findOrFail($id)->update($request->all());
        return redirect('/pemasok')->with('success', 'Pemasok berhasil diperbarui');
    }

    public function destroy($id)
{
    $supplier = Supplier::findOrFail($id);

    $supplier->forceDelete(); // atau delete() jika SoftDeletes sudah dihapus

    return redirect('/pemasok')
        ->with('success', 'Supplier berhasil dihapus.');
}

    
}
