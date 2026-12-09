@extends('layouts.app')

@section('title', 'Stok Opname')

@section('content')
<div class="space-y-5">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Stok Opname</h1>
            <p class="text-sm text-slate-500 mt-0.5">Sesuaikan jumlah stok barang di Gudang dan Toko pada sistem dengan kondisi fisik aktual.</p>
        </div>

        {{-- Search --}}
        <form method="GET" action="{{ route('stok-opname.index') }}" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Cari kode, nama barang, atau batch..."
                   class="w-64 rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            <button type="submit"
                    class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition">
                Cari
            </button>
            @if ($search !== '')
                <a href="{{ route('stok-opname.index') }}"
                   class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Info Banner --}}
    <div class="flex items-center gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
        <svg class="w-5 h-5 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <p>Masukkan jumlah stok fisik aktual untuk <span class="font-semibold">Gudang</span> dan <span class="font-semibold">Toko</span>, lalu klik <span class="font-semibold">Simpan Stok Opname</span> untuk memperbarui stok sistem.</p>
    </div>

    {{-- Form Opname --}}
    <form method="POST" action="{{ route('stok-opname.store') }}" class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        @csrf

        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Daftar Batch Stok</h2>
                <p class="text-xs text-slate-500 mt-0.5">Menampilkan {{ $batches->total() }} batch aktif.</p>
            </div>
            <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Simpan Stok Opname
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Barang</th>
                        <th class="px-4 py-3">Batch & Kedaluwarsa</th>
                        <th class="px-4 py-3">Gudang (Sistem / Aktual)</th>
                        <th class="px-4 py-3">Toko (Sistem / Aktual)</th>
                        <th class="px-4 py-3">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($batches as $idx => $batch)
                        @php
                            $satuan = $batch->satuan ?: ($batch->barang?->satuan ?? 'Pcs');
                            $kodeBatch = $batch->nomor_lot ?: ('BT-' . str_pad($batch->id, 3, '0', STR_PAD_LEFT));
                            $exp = $batch->tanggal_kedaluwarsa ? $batch->tanggal_kedaluwarsa->translatedFormat('d M Y') : '-';
                            $sysGudang = (int) ($batch->stok_gudang ?? 0);
                            $sysToko = (int) ($batch->stok_toko ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/50"
                            x-data="{
                                sysG: {{ $sysGudang }},
                                actG: {{ $sysGudang }},
                                sysT: {{ $sysToko }},
                                actT: {{ $sysToko }},
                                get diffG() { return Number(this.actG) - this.sysG; },
                                get diffT() { return Number(this.actT) - this.sysT; }
                            }">
                            <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $batch->id }}">

                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $batch->barang?->kode_barang }} · {{ $batch->barang?->nama_barang }}</p>
                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 mt-1">
                                    {{ $satuan }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-slate-800">{{ $kodeBatch }}</p>
                                <p class="text-xs text-slate-500">Exp: {{ $exp }}</p>
                            </td>

                            {{-- Gudang --}}
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-500 w-12">Sis: <strong class="text-slate-800">{{ $sysGudang }}</strong></span>
                                    <input type="number" min="0"
                                           name="items[{{ $idx }}][stok_gudang_aktual]"
                                           x-model.number="actG"
                                           class="w-20 rounded-lg border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                                    <span x-show="diffG !== 0" x-cloak
                                          class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold"
                                          :class="diffG > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                          x-text="(diffG > 0 ? '+' : '') + diffG">
                                    </span>
                                </div>
                            </td>

                            {{-- Toko --}}
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-500 w-12">Sis: <strong class="text-slate-800">{{ $sysToko }}</strong></span>
                                    <input type="number" min="0"
                                           name="items[{{ $idx }}][stok_toko_aktual]"
                                           x-model.number="actT"
                                           class="w-20 rounded-lg border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                                    <span x-show="diffT !== 0" x-cloak
                                          class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold"
                                          :class="diffT > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                          x-text="(diffT > 0 ? '+' : '') + diffT">
                                    </span>
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                <input type="text"
                                       name="items[{{ $idx }}][catatan]"
                                       placeholder="Opsional..."
                                       class="w-full min-w-[140px] rounded-lg border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                Tidak ada data batch stok yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($batches->isNotEmpty())
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 bg-slate-50/40">
                <div>
                    @if ($batches->hasPages())
                        {{ $batches->links() }}
                    @endif
                </div>
                <button type="submit"
                        class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                    Simpan Stok Opname
                </button>
            </div>
        @endif
    </form>
</div>
@endsection
