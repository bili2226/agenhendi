@extends('layouts.app')

@section('title', 'Status Stok')

@section('content')
<div>
    {{-- Header --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Status Stok</h1>
            <p class="text-sm text-slate-500 mt-1">Pantau kondisi persediaan yang selalu mengikuti pembelian, konversi, dan penjualan.</p>
        </div>
        <a href="{{ route('laporan.stok') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
            Lihat Laporan Stok
        </a>
    </div>

    {{-- 3 Summary Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
            <p class="text-xs font-medium text-slate-500">Tersedia</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $countTersedia }}</p>
            <p class="text-xs text-slate-400 mt-1">Stok mencukupi</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
            <p class="text-xs font-medium text-slate-500">Menipis</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ $countMenipis }}</p>
            <p class="text-xs text-slate-400 mt-1">Mendekati batas minimum</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
            <p class="text-xs font-medium text-slate-500">Habis</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ $countHabis }}</p>
            <p class="text-xs text-slate-400 mt-1">Stok mencapai nol</p>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100">
            <form action="{{ route('lokasi.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <x-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari kode barang atau batch..."
                           class="w-full pl-10 pr-3.5 py-2 text-sm text-slate-700 placeholder-slate-400 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <select name="status"
                        onchange="this.form.submit()"
                        class="py-2 pl-3.5 pr-9 text-sm text-slate-700 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    <option value="">Semua Status</option>
                    <option value="Tersedia" {{ request('status') === 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
                    <option value="Menipis" {{ request('status') === 'Menipis' ? 'selected' : '' }}>Menipis</option>
                    <option value="Habis" {{ request('status') === 'Habis' ? 'selected' : '' }}>Habis</option>
                    <option value="Berhasil Retur" {{ request('status') === 'Berhasil Retur' ? 'selected' : '' }}>Berhasil Retur</option>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1120px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="px-5 py-3.5 whitespace-nowrap">Kode Barang</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Kode Batch</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Nama Barang</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Kategori</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Kedaluwarsa</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Tanggal Masuk</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Stok Batch</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Satuan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Stok Gudang</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Stok Toko</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Status Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($filtered as $item)
                        @php
                            $barang = $item->barang;
                            $expDate = $item->tanggal_kedaluwarsa;
                            $daysToExp = $expDate ? now()->startOfDay()->diffInDays($expDate->startOfDay(), false) : null;

                            $status = $item->computed_status;
                            if ($status === 'Tersedia') {
                                $statusClass = 'bg-emerald-50 text-emerald-700';
                            } elseif ($status === 'Menipis') {
                                $statusClass = 'bg-amber-50 text-amber-700';
                            } elseif ($status === 'Berhasil Retur') {
                                $statusClass = 'bg-blue-50 text-blue-700';
                            } else {
                                $statusClass = 'bg-red-50 text-red-700';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-slate-800">
                                {{ $barang?->kode_barang ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-slate-700">
                                {{ $item->nomor_lot ?: ('BT-' . str_pad($item->id, 3, '0', STR_PAD_LEFT)) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-slate-900">
                                {{ $barang?->nama_barang ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $barang?->kategori ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($expDate)
                                    <div class="text-slate-700">{{ $expDate->translatedFormat('d M Y') }}</div>
                                    @if ($daysToExp < 0)
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-red-50 text-red-600">
                                            Lewat
                                        </span>
                                    @elseif ($daysToExp <= 30)
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700">
                                            Segera
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $item->created_at?->translatedFormat('d M Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-bold text-slate-900">
                                {{ $item->sisa }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ ucfirst(strtolower($item->satuan ?? $barang?->satuan ?? 'Pcs')) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                    {{ $item->stok_gudang ?? 0 }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                                    {{ $item->stok_toko ?? 0 }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $statusClass }}">
                                    {{ $status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-5 py-12 text-center text-sm text-slate-400">
                                Belum ada data status stok
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
