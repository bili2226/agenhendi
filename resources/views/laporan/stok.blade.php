@extends('layouts.app')

@section('title', 'Laporan Stok')

@section('content')
<div class="space-y-5"
     x-data="{
        detailModal: false,
        selectedItem: null,
        openDetail(item) {
            this.selectedItem = item;
            this.detailModal = true;
        }
     }">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Laporan Stok</h1>
            <p class="text-sm text-slate-500 mt-0.5">Ringkasan persediaan Gudang dan Toko beserta nilai aset stok.</p>
        </div>

        <div class="relative" x-data="{ open: false }">
            <button type="button" @click="open = !open"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Ekspor Laporan
            </button>
            <div x-show="open" x-cloak @click.outside="open = false"
                 class="absolute right-0 mt-2 w-44 rounded-xl border border-slate-200 bg-white py-1.5 shadow-lg z-20">
                <a href="{{ route('laporan.stok.export-excel', request()->query()) }}"
                   class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Ekspor Excel (.csv)
                </a>
                <a href="{{ route('laporan.stok.export-pdf', request()->query()) }}"
                   class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Ekspor PDF
                </a>
            </div>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Jenis Barang</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalJenis, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Stok Keseluruhan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalStok, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Nilai Aset Stok</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">Rp {{ number_format($totalNilai, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Stok Menipis / Habis</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($totalMenipis, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Filter & Table --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <form method="GET" action="{{ route('laporan.stok') }}" class="flex flex-wrap items-center gap-3 p-4 border-b border-slate-100">
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Cari kode atau nama barang..."
                   class="w-60 rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">

            <select name="kategori" onchange="this.form.submit()"
                    class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected($kategoriFilter === $cat)>{{ $cat }}</option>
                @endforeach
            </select>

            <select name="status" onchange="this.form.submit()"
                    class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua Status</option>
                <option value="aman" @selected($statusFilter === 'aman')>Aman</option>
                <option value="menipis" @selected($statusFilter === 'menipis')>Menipis</option>
                <option value="habis" @selected($statusFilter === 'habis')>Habis</option>
            </select>

            <button type="submit"
                    class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition">
                Cari
            </button>

            @if ($search !== '' || $kategoriFilter !== '' || $statusFilter !== '')
                <a href="{{ route('laporan.stok') }}"
                   class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                    Reset
                </a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Barang</th>
                        <th class="px-4 py-3">Satuan</th>
                        <th class="px-4 py-3 text-right">Stok Gudang</th>
                        <th class="px-4 py-3 text-right">Stok Toko</th>
                        <th class="px-4 py-3 text-right">Total Stok</th>
                        <th class="px-4 py-3 text-right" title="Batas minimum stok di Toko">Min. Stok Toko</th>
                        <th class="px-4 py-3 text-right">Nilai Stok</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $row)
                        @php
                            $badge = match($row['status']) {
                                'habis' => 'bg-red-50 text-red-700 border-red-200',
                                'menipis' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $row['nama_barang'] }}</p>
                                <p class="text-xs text-slate-400">{{ $row['kode_barang'] }} · {{ $row['kategori'] }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $row['satuan'] }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-blue-600">{{ $row['stok_gudang'] }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-emerald-600">{{ $row['stok_toko'] }}</td>
                            <td class="px-4 py-3.5 text-right font-bold text-slate-900">{{ $row['total_stok'] }}</td>
                            <td class="px-4 py-3.5 text-right text-slate-500">{{ $row['stok_minimum'] }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-slate-800">Rp {{ number_format($row['nilai_stok'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badge }}">
                                    {{ $row['status_label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button"
                                        @click='openDetail(@json($row))'
                                        class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-10 text-center text-sm text-slate-500">
                                Tidak ada data barang yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Detail Batch FEFO --}}
    <div x-show="detailModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
         @keydown.escape.window="detailModal = false">
        <div @click.outside="detailModal = false"
             class="w-full max-w-2xl rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900" x-text="selectedItem?.nama_barang"></h3>
                    <p class="text-xs text-slate-500" x-text="(selectedItem?.kode_barang ?? '') + ' · Rincian Batch FEFO'"></p>
                </div>
                <button type="button" @click="detailModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>

            <div class="p-6">
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Kode Batch</th>
                                <th class="px-4 py-2.5">Kedaluwarsa</th>
                                <th class="px-4 py-2.5 text-right">Stok Gudang</th>
                                <th class="px-4 py-2.5 text-right">Stok Toko</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-if="!selectedItem?.batches || selectedItem.batches.length === 0">
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-400">Tidak ada batch aktif.</td>
                                </tr>
                            </template>
                            <template x-for="(b, i) in (selectedItem?.batches || [])" :key="i">
                                <tr>
                                    <td class="px-4 py-2.5 font-bold text-slate-800" x-text="b.kode_batch"></td>
                                    <td class="px-4 py-2.5 text-slate-600" x-text="b.kedaluwarsa"></td>
                                    <td class="px-4 py-2.5 text-right font-semibold text-blue-600" x-text="b.gudang"></td>
                                    <td class="px-4 py-2.5 text-right font-semibold text-emerald-600" x-text="b.toko"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
