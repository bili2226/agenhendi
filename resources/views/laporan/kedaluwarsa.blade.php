@extends('layouts.app')

@section('title', 'Laporan Kedaluwarsa')

@section('content')
<div class="space-y-5"
     x-data="{
        returModal: false,
        returData: null,
        konfirmasiModal: false,
        konfirmasiData: null,
        openRetur(row) {
            this.returData = { ...row, jumlah_retur: row.stok };
            this.returModal = true;
        },
        openKonfirmasi(ret) {
            this.konfirmasiData = ret;
            this.konfirmasiModal = true;
        }
     }">
    {{-- Header --}}
    <div>
        <h1 class="text-xl font-bold text-slate-900">Laporan Kedaluwarsa</h1>
        <p class="text-sm text-slate-500 mt-0.5">Prioritaskan barang berdasarkan tanggal kedaluwarsa di seluruh lokasi.</p>
    </div>

    {{-- 3 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="flex items-center gap-3.5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="h-10 w-1 rounded-full bg-amber-400"></div>
            <div>
                <p class="text-xs font-medium text-slate-500">Mendekati Kedaluwarsa</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $countMendekati }}</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="h-10 w-1 rounded-full bg-red-500"></div>
            <div>
                <p class="text-xs font-medium text-slate-500">Sudah Kedaluwarsa</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $countSudah }}</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="h-10 w-1 rounded-full bg-emerald-500"></div>
            <div>
                <p class="text-xs font-medium text-slate-500">Masih Aman</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $countAman }}</p>
            </div>
        </div>
    </div>

    {{-- Filter & Table Card --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <form method="GET" action="{{ route('laporan.kedaluwarsa') }}" class="flex flex-wrap items-center gap-3 p-4 border-b border-slate-100">
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Cari nama barang atau batch..."
                   class="w-60 rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">

            <select name="lokasi" onchange="this.form.submit()"
                    class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua Lokasi</option>
                <option value="Gudang" @selected($lokasiFilter === 'Gudang')>Gudang</option>
                <option value="Toko" @selected($lokasiFilter === 'Toko')>Toko</option>
            </select>

            <select name="periode" onchange="this.form.submit()"
                    class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua Periode</option>
                <option value="sudah" @selected($periodeFilter === 'sudah')>Sudah Kedaluwarsa</option>
                <option value="mendekati" @selected($periodeFilter === 'mendekati')>Mendekati Kedaluwarsa</option>
                <option value="aman" @selected($periodeFilter === 'aman')>Masih Aman</option>
            </select>

            <button type="submit"
                    class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition">
                Cari
            </button>

            @if ($search !== '' || $lokasiFilter !== '' || $periodeFilter !== '')
                <a href="{{ route('laporan.kedaluwarsa') }}"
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
                        <th class="px-4 py-3">Kode Batch</th>
                        <th class="px-4 py-3">Lokasi</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3">Tanggal Kedaluwarsa</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($filteredRows as $row)
                        @php
                            $rowBg = match($row['status']) {
                                'sudah' => 'bg-red-50/30',
                                'mendekati' => 'bg-amber-50/30',
                                default => '',
                            };
                            $lokasiBadge = $row['lokasi'] === 'Gudang'
                                ? 'bg-blue-50 text-blue-700 border-blue-200'
                                : 'bg-emerald-50 text-emerald-700 border-emerald-200';
                            $statusBadge = match($row['status']) {
                                'sudah' => 'bg-red-50 text-red-700 border-red-200',
                                'mendekati' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                        @endphp
                        <tr class="{{ $rowBg }} hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $row['nama_barang'] }}</p>
                                <p class="text-xs text-slate-400">{{ $row['kode_barang'] }}</p>
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-800">{{ $row['kode_batch'] }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $lokasiBadge }}">
                                    {{ $row['lokasi'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-800">{{ $row['stok'] }}</td>
                            <td class="px-4 py-3.5 font-semibold text-slate-800">{{ $row['tanggal_kedaluwarsa'] }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $statusBadge }}">
                                    {{ $row['status_label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($row['status'] === 'sudah')
                                    <button type="button"
                                            @click='openRetur(@json($row))'
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-red-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-red-700 transition">
                                        Retur
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">Belum tersedia</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">
                                Tidak ada data batch yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <span>Ambang notifikasi mendekati kedaluwarsa: 90 hari.</span>
            @if ($filteredRows->hasPages())
                <div>{{ $filteredRows->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Retur Pemasok Berlangsung --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-start justify-between gap-4 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Retur Pemasok Berlangsung</h2>
                <p class="text-xs text-slate-500 mt-0.5">Retur yang sudah dikonfirmasi diterima berpindah ke Status Stok.</p>
            </div>
            <span class="inline-flex items-center rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-semibold text-emerald-700">
                {{ $returs->count() }} retur berlangsung
            </span>
        </div>

        @if ($returs->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-200 py-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Tidak ada retur berlangsung</p>
                <p class="text-xs text-slate-400 mt-1">Barang pengganti yang sudah diterima dapat dilihat di Status Stok.</p>
            </div>
        @else
            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                @foreach ($returs as $ret)
                    <div class="flex items-center justify-between gap-4 px-4 py-3">
                        <div>
                            <p class="text-sm font-bold text-slate-900">
                                {{ $ret->barang?->nama_barang }} · {{ $ret->nomor_lot ?: ('BT-' . str_pad($ret->id, 3, '0', STR_PAD_LEFT)) }}
                            </p>
                            <p class="text-xs text-slate-500">
                                Pemasok: {{ $ret->supplier?->nama_supplier ?? '-' }} · Stok: {{ $ret->sisa }}
                            </p>
                        </div>
                        @php
                            $konfirmasiPayload = [
                                'id' => $ret->id,
                                'nama_barang' => $ret->barang?->nama_barang ?? '-',
                                'pemasok' => $ret->supplier?->nama_supplier ?? '-',
                                'kode_batch' => $ret->nomor_lot ?: ('BT-' . str_pad($ret->id, 3, '0', STR_PAD_LEFT)),
                                'jumlah' => $ret->retur_qty,
                            ];
                        @endphp
                        <button type="button"
                                @click='openKonfirmasi(@json($konfirmasiPayload))'
                                class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition">
                            Barang Diterima
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Modal 1: Retur Barang Kedaluwarsa --}}
    <div x-show="returModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
         @keydown.escape.window="returModal = false">
        <div @click.outside="returModal = false"
             class="w-full max-w-xl rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">Retur Barang Kedaluwarsa</h3>
                <button type="button" @click="returModal = false"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">✕</button>
            </div>

            <form method="POST" :action="`{{ url('/laporan/kedaluwarsa') }}/${returData?.id}/retur`" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="lokasi" :value="returData?.lokasi">

                <div class="rounded-xl border border-red-200 bg-red-50/70 p-4">
                    <p class="text-sm font-bold text-red-800" x-text="returData?.nama_barang"></p>
                    <p class="text-xs text-red-600 mt-1">
                        Batch <span x-text="returData?.kode_batch"></span> ·
                        <span x-text="returData?.lokasi"></span> ·
                        Kedaluwarsa <span x-text="returData?.tanggal_kedaluwarsa"></span>
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pemasok tujuan</label>
                        <select name="supplier_id" required
                                :value="returData?.supplier_id"
                                class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->nama_supplier }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Jumlah retur (maks. <span x-text="returData?.stok"></span> <span x-text="returData?.satuan"></span>)
                        </label>
                        <input type="number" name="jumlah_retur" min="1" :max="returData?.stok"
                               x-model.number="returData.jumlah_retur" required
                               class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>

                <p class="text-xs text-slate-500">
                    Stok akan dikurangi dari <span x-text="returData?.lokasi"></span> dan transaksi dicatat otomatis pada Riwayat Perubahan Stok.
                </p>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" @click="returModal = false"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700">
                        Konfirmasi Retur
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal 2: Konfirmasi Barang Pengganti --}}
    <div x-show="konfirmasiModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
         @keydown.escape.window="konfirmasiModal = false">
        <div @click.outside="konfirmasiModal = false"
             class="w-full max-w-xl rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">Konfirmasi Barang Pengganti</h3>
                <button type="button" @click="konfirmasiModal = false"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">✕</button>
            </div>

            <form method="POST" :action="`{{ url('/laporan/kedaluwarsa') }}/${konfirmasiData?.id}/konfirmasi-retur`" class="p-6 space-y-4">
                @csrf

                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">
                    <p class="font-bold text-amber-900">Pastikan barang pengganti sudah diterima secara fisik.</p>
                    <p class="mt-1">Jangan lakukan konfirmasi jika barang masih dalam pengiriman atau belum diperiksa. Status retur akan tetap berlangsung sampai konfirmasi ini diselesaikan.</p>
                </div>

                <div class="grid grid-cols-2 gap-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4 text-xs">
                    <div>
                        <p class="text-slate-500">Barang</p>
                        <p class="font-bold text-slate-900 mt-0.5" x-text="konfirmasiData?.nama_barang"></p>
                    </div>
                    <div>
                        <p class="text-slate-500">Pemasok</p>
                        <p class="font-bold text-slate-900 mt-0.5" x-text="konfirmasiData?.pemasok"></p>
                    </div>
                    <div>
                        <p class="text-slate-500">Batch Retur</p>
                        <p class="font-semibold text-slate-800 mt-0.5" x-text="konfirmasiData?.kode_batch"></p>
                    </div>
                    <div>
                        <p class="text-slate-500">Jumlah Pengganti</p>
                        <p class="font-semibold text-slate-800 mt-0.5"><span x-text="konfirmasiData?.jumlah"></span> unit</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode batch pengganti</label>
                        <input type="text" name="kode_batch_pengganti" value="{{ $nextRplCode }}" required
                               class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                        <p class="text-[11px] text-slate-400 mt-1">Dibuat otomatis dengan urutan RPL</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal kedaluwarsa pengganti</label>
                        <input type="date" name="tanggal_kedaluwarsa_pengganti" required
                               class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>

                <p class="text-xs text-slate-500">
                    Setelah dikonfirmasi, stok akan langsung ditambahkan ke Gudang sebagai batch baru dan dicatat pada Riwayat Perubahan Stok tanpa transaksi pembelian.
                </p>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" @click="konfirmasiModal = false"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Belum Diterima
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                        Ya, Barang Sudah Diterima
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
