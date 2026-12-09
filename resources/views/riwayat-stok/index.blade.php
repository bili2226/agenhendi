@extends('layouts.app')

@section('title', 'Riwayat Perubahan Stok')

@section('content')
<div class="space-y-5">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Riwayat Perubahan Stok</h1>
            <p class="text-sm text-slate-500 mt-0.5">Catatan seluruh mutasi stok dari pembelian, penjualan, restock, konversi, hingga stok opname.</p>
        </div>

        <form method="GET" action="{{ route('riwayat-stok.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="sumber" class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua Sumber</option>
                <option value="pembelian" @selected($sumber === 'pembelian')>Pembelian</option>
                <option value="penjualan" @selected($sumber === 'penjualan')>Penjualan</option>
                <option value="restock" @selected($sumber === 'restock')>Restock Gudang ke Toko</option>
                <option value="opname" @selected($sumber === 'opname')>Stok Opname</option>
                <option value="konversi" @selected($sumber === 'konversi')>Konversi Barang</option>
            </select>

            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Cari barang, referensi, atau keterangan..."
                   class="w-64 rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">

            <button type="submit"
                    class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition">
                Filter
            </button>

            @if ($sumber !== '' || $search !== '')
                <a href="{{ route('riwayat-stok.index') }}"
                   class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-4 py-3">Barang</th>
                        <th class="px-4 py-3">Sumber</th>
                        <th class="px-4 py-3">Lokasi</th>
                        <th class="px-4 py-3">Perubahan</th>
                        <th class="px-4 py-3">Stok (Sebelum → Sesudah)</th>
                        <th class="px-4 py-3">Referensi & Keterangan</th>
                        <th class="px-4 py-3">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($histories as $h)
                        @php
                            $sumberBadge = match($h->sumber) {
                                'pembelian' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'penjualan' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'restock' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'opname' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'konversi' => 'bg-purple-50 text-purple-700 border-purple-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                            $lokasiLabel = match($h->lokasi) {
                                'gudang' => 'Gudang',
                                'toko' => 'Toko',
                                'gudang_ke_toko' => 'Gudang → Toko',
                                default => ucfirst($h->lokasi),
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                                {{ $h->created_at->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-slate-900">{{ $h->barang?->kode_barang }} · {{ $h->barang?->nama_barang }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $sumberBadge }}">
                                    {{ ucfirst($h->sumber) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-xs font-medium text-slate-700">{{ $lokasiLabel }}</td>
                            <td class="px-4 py-3.5 font-bold {{ $h->jumlah_perubahan >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $h->jumlah_perubahan > 0 ? '+' . $h->jumlah_perubahan : $h->jumlah_perubahan }}
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">
                                {{ $h->stok_sebelum }} → <span class="font-bold text-slate-900">{{ $h->stok_sesudah }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">
                                @if ($h->referensi)
                                    <span class="font-semibold text-slate-800">{{ $h->referensi }}</span><br>
                                @endif
                                <span>{{ $h->keterangan }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">
                                {{ $h->user?->name ?? 'Sistem' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-slate-500">
                                Belum ada riwayat perubahan stok yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($histories->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">
                {{ $histories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
