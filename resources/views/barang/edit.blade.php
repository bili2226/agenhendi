@extends('layouts.app')

@section('title', 'Edit Barang')

@section('content')
@php
    $defaultKats = ['Sembako', 'Makanan', 'Minuman', 'Bahan Kue', 'Kebutuhan Rumah', 'Lainnya'];
    $currentKat = old('kategori', $barang->kategori);
    $isCustomKat = $currentKat && !in_array($currentKat, $defaultKats);

    $defaultSats = ['Pcs', 'Kg', 'Gram', 'Liter', 'Ml', 'Botol', 'Box', 'Dus', 'Pak', 'Lusin', 'Karung'];
    $currentSat = old('satuan', $barang->satuan);
    $isCustomSat = $currentSat && !in_array($currentSat, $defaultSats);

    $selectedSupplierId = old('supplier_ids.0', $barang->suppliers->first()?->id);
@endphp

<div class="max-w-3xl space-y-5"
     x-data='{
        kats: @json($defaultKats),
        katSelect: @json($isCustomKat ? "__new__" : ($currentKat ?? "")),
        katCustom: @json($isCustomKat ? $currentKat : ""),
        sats: @json($defaultSats),
        satSelect: @json($isCustomSat ? "__new__" : ($currentSat ?? "")),
        satCustom: @json($isCustomSat ? $currentSat : ""),
        addKategori() {
            const v = this.katCustom.trim();
            if (!v) return;
            if (!this.kats.includes(v)) this.kats.push(v);
            this.katSelect = v;
            this.katCustom = "";
        },
        addSatuan() {
            const v = this.satCustom.trim();
            if (!v) return;
            if (!this.sats.includes(v)) this.sats.push(v);
            this.satSelect = v;
            this.satCustom = "";
        }
     }'>
    <div>
        <h1 class="text-xl font-bold text-slate-900">Edit Data Barang</h1>
        <p class="text-sm text-slate-500 mt-0.5">Perbarui informasi barang, kategori, satuan, harga, dan pemasok.</p>
    </div>

    <form action="{{ route('barang.update', $barang->id) }}" method="POST"
          class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        @csrf
        @method('PUT')

        <input type="hidden" name="kategori" :value="katSelect === '__new__' ? katCustom : katSelect">
        <input type="hidden" name="satuan" :value="satSelect === '__new__' ? satCustom : satSelect">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="nama_barang" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Nama Barang <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nama_barang" id="nama_barang"
                       value="{{ old('nama_barang', $barang->nama_barang) }}" required
                       class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                @error('nama_barang')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="kat_select" class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori</label>
                <select id="kat_select" x-model="katSelect"
                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                    <option value="">-- Pilih Kategori --</option>
                    <template x-for="kat in kats" :key="kat">
                        <option :value="kat" x-text="kat"></option>
                    </template>
                    <option value="__new__">+ Tambah Kategori Baru...</option>
                </select>
                <div x-show="katSelect === '__new__'" x-cloak class="mt-2 flex items-center gap-2">
                    <input type="text" x-model="katCustom" placeholder="Ketik kategori baru..."
                           class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                    <button type="button" @click="addKategori()"
                            class="shrink-0 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700 transition">
                        Simpan
                    </button>
                </div>
                @error('kategori')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="stok" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Stok <span class="text-red-500">*</span>
                </label>
                <input type="number" name="stok" id="stok" min="0" required
                       value="{{ old('stok', $barang->stok) }}"
                       class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                @error('stok')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="stok_minimum" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Min. Stok Toko <span class="text-red-500">*</span>
                </label>
                <input type="number" name="stok_minimum" id="stok_minimum" min="0" required
                       value="{{ old('stok_minimum', $barang->stok_minimum) }}"
                       class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                @error('stok_minimum')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="sat_select" class="block text-xs font-semibold text-slate-700 mb-1.5">Satuan</label>
                <select id="sat_select" x-model="satSelect"
                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                    <option value="">-- Pilih Satuan --</option>
                    <template x-for="sat in sats" :key="sat">
                        <option :value="sat" x-text="sat"></option>
                    </template>
                    <option value="__new__">+ Tambah Satuan Baru...</option>
                </select>
                <div x-show="satSelect === '__new__'" x-cloak class="mt-2 flex items-center gap-2">
                    <input type="text" x-model="satCustom" placeholder="Ketik satuan baru..."
                           class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                    <button type="button" @click="addSatuan()"
                            class="shrink-0 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700 transition">
                        Simpan
                    </button>
                </div>
                @error('satuan')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="harga_beli" class="block text-xs font-semibold text-slate-700 mb-1.5">Harga Beli (Rp)</label>
                <input type="number" name="harga_beli" id="harga_beli" min="0"
                       value="{{ old('harga_beli', (int) $barang->harga_beli) }}"
                       class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div>
                <label for="harga_jual" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Harga Jual (Rp) <span class="text-red-500">*</span>
                </label>
                <input type="number" name="harga_jual" id="harga_jual" min="0" required
                       value="{{ old('harga_jual', (int) $barang->harga_jual) }}"
                       class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                @error('harga_jual')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="supplier_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                Pemasok <span class="text-red-500">*</span>
            </label>
            <select name="supplier_ids[]" id="supplier_id" required
                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                <option value="">-- Pilih Pemasok --</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected($selectedSupplierId == $supplier->id)>
                        {{ $supplier->nama_supplier }}
                    </option>
                @endforeach
            </select>
            @error('supplier_ids')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
            <a href="{{ route('barang.index') }}"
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
