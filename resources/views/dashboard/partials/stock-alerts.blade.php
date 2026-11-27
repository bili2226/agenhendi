@php
    $lowStock    = $barangLowStock ?? collect();
    $kedaluwarsa = $barangKedaluwarsa ?? collect();
@endphp

<div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6">
    <h3 class="text-base font-bold text-slate-900">Notifikasi Stok</h3>
    <p class="text-[11px] text-slate-400">Perlu segera ditindaklanjuti</p>

    <div class="mt-4 space-y-3 max-h-72 overflow-y-auto pr-1">
        @foreach ($lowStock as $barang)
            <div class="flex items-start gap-3 rounded-xl bg-red-50 px-3.5 py-3">
                <x-icon name="alert" class="w-4 h-4 mt-0.5 text-red-500 shrink-0" />
                <div class="leading-tight">
                    <p class="text-xs font-bold text-red-900">{{ $barang->nama_barang }}</p>
                    <p class="mt-1 text-[11px] text-red-500">
                        Sisa {{ $barang->stok }} {{ $barang->satuan }} (min. {{ $barang->stok_minimum }})
                    </p>
                </div>
            </div>
        @endforeach

        @foreach ($kedaluwarsa as $item)
            <div class="flex items-start gap-3 rounded-xl bg-amber-50 px-3.5 py-3">
                <x-icon name="alert" class="w-4 h-4 mt-0.5 text-amber-500 shrink-0" />
                <div class="leading-tight">
                    <p class="text-xs font-bold text-amber-900">{{ $item['nama'] }}</p>
                    <p class="mt-1 text-[11px] text-amber-600">Kedaluwarsa dalam {{ $item['sisa_hari'] }} hari</p>
                </div>
            </div>
        @endforeach

        @if ($lowStock->isEmpty() && $kedaluwarsa->isEmpty())
            <p class="text-sm text-slate-500">Semua stok aman.</p>
        @endif
    </div>
</div>