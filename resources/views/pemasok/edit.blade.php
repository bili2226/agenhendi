@extends('layouts.app')

@section('title', 'Edit Pemasok')

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Edit Data Pemasok</h1>
        <p class="text-sm text-slate-500 mt-0.5">Perbarui nama, nomor HP, dan alamat pemasok.</p>
    </div>

    <form action="{{ route('pemasok.update', $supplier->id) }}" method="POST"
          class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label for="nama_supplier" class="block text-xs font-semibold text-slate-700 mb-1.5">
                Nama Pemasok <span class="text-red-500">*</span>
            </label>
            <input type="text" name="nama_supplier" id="nama_supplier"
                   value="{{ old('nama_supplier', $supplier->nama_supplier) }}" required
                   class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            @error('nama_supplier')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="no_hp" class="block text-xs font-semibold text-slate-700 mb-1.5">
                No. HP <span class="text-red-500">*</span>
            </label>
            <input type="text" name="no_hp" id="no_hp" inputmode="numeric" pattern="[0-9]{10,15}"
                   value="{{ old('no_hp', $supplier->no_hp) }}" required
                   placeholder="Contoh: 081234567890"
                   class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            <p class="mt-1 text-[11px] text-slate-400">Hanya angka (10-15 digit).</p>
            @error('no_hp')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="alamat" class="block text-xs font-semibold text-slate-700 mb-1.5">
                Alamat <span class="text-red-500">*</span>
            </label>
            <textarea name="alamat" id="alamat" rows="3" required
                      class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">{{ old('alamat', $supplier->alamat) }}</textarea>
            @error('alamat')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
            <a href="{{ route('pemasok.index') }}"
               class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                Batal
            </a>
            <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
