@extends('layouts.app')

@section('title', 'Data Barang')

@section('content')
<div x-data="{ showModal: false, showCreateModal: {{ $errors->any() ? 'true' : 'false' }}, selectedItem: null }">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Data Barang</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola katalog produk, harga, dan batas stok minimum.</p>
        </div>

        <button type="button"
                @click="showCreateModal = true"
                class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-4 py-2.5 rounded-xl shadow-sm shadow-blue-600/20 transition shrink-0">
            <x-icon name="plus" class="w-4 h-4" />
            <span>Tambah Barang</span>
        </button>
    </div>

    {{-- Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        {{-- Filter & Search Bar --}}
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <form action="{{ route('barang.index') }}" method="GET" class="flex flex-wrap items-center gap-3 flex-1">
                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <x-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari kode atau nama barang..."
                           class="w-full pl-10 pr-3.5 py-2 text-sm text-slate-700 placeholder-slate-400 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <select name="kategori"
                        onchange="this.form.submit()"
                        class="py-2 pl-3.5 pr-9 text-sm text-slate-700 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    <option value="">Semua kategori</option>
                    @foreach ($kategoris as $kat)
                        <option value="{{ $kat }}" {{ request('kategori') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
                </select>
            </form>

            <span class="text-sm text-slate-400 font-medium whitespace-nowrap">
                {{ $data->total() }} barang
            </span>
        </div>

        {{-- Horizontally Scrollable Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="px-5 py-3.5 whitespace-nowrap">Kode</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Nama Barang</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Satuan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Kategori</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Harga Beli</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Harga Jual</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Stok</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Status Stok</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($data as $item)
                        @php
                            if ($item->stok <= 0) {
                                $statusLabel = 'Habis';
                                $statusClass = 'bg-red-50 text-red-700';
                            } elseif ($item->stok <= $item->stok_minimum) {
                                $statusLabel = 'Menipis';
                                $statusClass = 'bg-amber-50 text-amber-700';
                            } else {
                                $statusLabel = 'Tersedia';
                                $statusClass = 'bg-emerald-50 text-emerald-700';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 whitespace-nowrap text-slate-500 font-medium">
                                {{ $item->kode_barang ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-slate-900">
                                {{ $item->nama_barang }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ $item->satuan ?? '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $item->kategori ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                Rp {{ number_format($item->harga_beli ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                Rp {{ number_format($item->harga_jual ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->stok }} {{ $item->satuan }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3.5">
                                    <button type="button"
                                            @click="selectedItem = {{ json_encode($item) }}; showModal = true"
                                            class="text-xs font-medium text-slate-600 hover:text-slate-900 transition">
                                        Detail
                                    </button>

                                    <a href="{{ route('barang.edit', $item->id) }}"
                                       title="Edit"
                                       class="text-blue-600 hover:text-blue-800 transition">
                                        <x-icon name="edit" class="w-4 h-4" />
                                    </a>

                                    <form action="{{ route('barang.destroy', $item) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="text-xs font-medium text-red-500 hover:text-red-700 transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-sm text-slate-400">
                                Belum ada data barang
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($data->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $data->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Detail Riwayat Pembelian --}}
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-slate-900/50" aria-hidden="true" @click="showModal = false"></div>

            <div class="inline-block overflow-hidden text-left align-bottom transition-all transform bg-white rounded-2xl shadow-xl sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full relative z-10">
                <div class="px-6 pt-5 pb-4 bg-white">
                    <h3 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-3 mb-4 flex items-center gap-2">
                        <x-icon name="clock" class="w-5 h-5 text-blue-600" />
                        <span>Riwayat & Kedaluwarsa:</span>
                        <span class="text-blue-600" x-text="selectedItem?.nama_barang"></span>
                    </h3>

                    <div class="max-h-[60vh] overflow-y-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50 sticky top-0">
                                <tr>
                                    <th class="px-4 py-3 text-[11px] font-semibold tracking-wider text-left text-slate-500 uppercase">Tgl Pembelian</th>
                                    <th class="px-4 py-3 text-[11px] font-semibold tracking-wider text-center text-slate-500 uppercase">Jml Beli</th>
                                    <th class="px-4 py-3 text-[11px] font-semibold tracking-wider text-center text-slate-500 uppercase">Sisa Stok</th>
                                    <th class="px-4 py-3 text-[11px] font-semibold tracking-wider text-left text-slate-500 uppercase">Kedaluwarsa</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-100">
                                <template x-for="history in selectedItem?.stock_ins" :key="history.id">
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-slate-600" x-text="new Date(history.created_at).toLocaleDateString('id-ID', {day: '2-digit', month: 'short', year: 'numeric'})"></td>
                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-center text-slate-900" x-text="history.jumlah_masuk"></td>
                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-center font-bold text-blue-600" x-text="history.sisa"></td>
                                        <td class="px-4 py-3 whitespace-nowrap text-sm font-semibold"
                                            :class="{
                                                'text-red-600': history.tanggal_kedaluwarsa && new Date(history.tanggal_kedaluwarsa) <= new Date(new Date().setDate(new Date().getDate() + 30)),
                                                'text-emerald-600': history.tanggal_kedaluwarsa && new Date(history.tanggal_kedaluwarsa) > new Date(new Date().setDate(new Date().getDate() + 30)),
                                                'text-slate-400': !history.tanggal_kedaluwarsa
                                            }">
                                            <span x-text="history.tanggal_kedaluwarsa ? new Date(history.tanggal_kedaluwarsa).toLocaleDateString('id-ID', {day: '2-digit', month: 'short', year: 'numeric'}) : '-'"></span>
                                            <span x-show="history.tanggal_kedaluwarsa && new Date(history.tanggal_kedaluwarsa) <= new Date(new Date().setDate(new Date().getDate() + 30))" class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700">
                                                Dekat
                                            </span>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="!selectedItem?.stock_ins || selectedItem.stock_ins.length === 0">
                                    <td colspan="4" class="px-4 py-8 text-sm text-center text-slate-400">
                                        Belum ada riwayat pembelian untuk barang ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="px-6 py-3 bg-slate-50 flex justify-end border-t border-slate-100">
                    <button type="button"
                            @click="showModal = false"
                            class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Tambah Barang Baru --}}
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div class="fixed inset-0 bg-slate-900/50 transition-opacity" aria-hidden="true" @click="showCreateModal = false"></div>

            <div class="relative z-10 w-full max-w-2xl bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
                {{-- Header --}}
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                    <h3 class="text-lg font-bold text-slate-900">Tambah Barang Baru</h3>
                    <button type="button"
                            @click="showCreateModal = false"
                            class="text-slate-400 hover:text-slate-600 transition p-1 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Form --}}
                <form action="{{ route('barang.store') }}" method="POST" class="p-6"
                      x-data="{
                          satuans: {{ json_encode($satuans->values()) }},
                          selectedSatuan: '{{ old('satuan', 'pcs') }}',
                          showNewSatuan: false,
                          newSatuan: '',
                          addSatuan() {
                              const val = this.newSatuan.trim();
                              if (!val) return;
                              const exists = this.satuans.find(s => s.toLowerCase() === val.toLowerCase());
                              if (exists) {
                                  this.selectedSatuan = exists;
                              } else {
                                  this.satuans.push(val);
                                  this.selectedSatuan = val;
                              }
                              this.newSatuan = '';
                              this.showNewSatuan = false;
                          }
                      }">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="create_kode_barang" class="block text-xs font-medium text-slate-500 mb-1.5">Kode Barang</label>
                            <input type="text"
                                   id="create_kode_barang"
                                   name="kode_barang"
                                   value="{{ old('kode_barang', $nextKode ?? 'BRG-001') }}"
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @error('kode_barang')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="create_nama_barang" class="block text-xs font-medium text-slate-500 mb-1.5">Nama Barang</label>
                            <input type="text"
                                   id="create_nama_barang"
                                   name="nama_barang"
                                   value="{{ old('nama_barang') }}"
                                   required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @error('nama_barang')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="create_kategori" class="block text-xs font-medium text-slate-500 mb-1.5">Kategori</label>
                            <input type="text"
                                   id="create_kategori"
                                   name="kategori"
                                   value="{{ old('kategori', 'Sembako') }}"
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @error('kategori')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="create_satuan" class="block text-xs font-medium text-slate-500">Satuan</label>
                                <button type="button"
                                        @click="showNewSatuan = !showNewSatuan"
                                        class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition"
                                        x-text="showNewSatuan ? 'Pilih dari daftar' : '+ Satuan baru'">
                                </button>
                            </div>

                            <template x-if="!showNewSatuan">
                                <select id="create_satuan"
                                        name="satuan"
                                        x-model="selectedSatuan"
                                        @change="if (selectedSatuan === '__new__') { showNewSatuan = true; selectedSatuan = satuans[0] || 'pcs'; }"
                                        required
                                        class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                                    <template x-for="sat in satuans" :key="sat">
                                        <option :value="sat" x-text="sat"></option>
                                    </template>
                                    <option value="__new__">+ Tambah satuan baru...</option>
                                </select>
                            </template>

                            <template x-if="showNewSatuan">
                                <div class="flex items-center gap-2">
                                    <input type="text"
                                           name="satuan"
                                           x-model="newSatuan"
                                           @keydown.enter.prevent="addSatuan()"
                                           placeholder="Contoh: renteng, slop..."
                                           required
                                           class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                                    <button type="button"
                                            @click="addSatuan()"
                                            class="px-3.5 py-2.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition shrink-0">
                                        Tambah
                                    </button>
                                </div>
                            </template>

                            @error('satuan')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="create_harga_beli" class="block text-xs font-medium text-slate-500 mb-1.5">Harga Beli (Rp)</label>
                            <input type="number"
                                   id="create_harga_beli"
                                   name="harga_beli"
                                   min="0"
                                   value="{{ old('harga_beli', 0) }}"
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @error('harga_beli')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="create_harga_jual" class="block text-xs font-medium text-slate-500 mb-1.5">Harga Jual (Rp)</label>
                            <input type="number"
                                   id="create_harga_jual"
                                   name="harga_jual"
                                   min="0"
                                   value="{{ old('harga_jual', 0) }}"
                                   required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @error('harga_jual')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="create_stok_minimum" class="block text-xs font-medium text-slate-500 mb-1.5">Stok Minimum</label>
                            <input type="number"
                                   id="create_stok_minimum"
                                   name="stok_minimum"
                                   min="0"
                                   value="{{ old('stok_minimum', 1) }}"
                                   required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @error('stok_minimum')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 mt-6">
                        <button type="button"
                                @click="showCreateModal = false"
                                class="px-4 py-2.5 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                            Simpan Barang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
