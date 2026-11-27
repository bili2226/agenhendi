@php
    $cards = [
        ['Total Jenis Barang',    $totalBarang ?? 0,                                       'cube', 'bg-blue-50 text-blue-600'],
        ['Total Stok Barang',     number_format($totalStok ?? 0, 0, ',', '.'),             'store', 'bg-violet-50 text-violet-600'],
        ['Transaksi Penjualan',   number_format($totalTransaksiPenjualan ?? 0, 0, ',', '.'), 'cart', 'bg-emerald-50 text-emerald-600'],
        ['Transaksi Pembelian',   number_format($totalTransaksiPembelian ?? 0, 0, ',', '.'), 'truck', 'bg-amber-50 text-amber-600'],
    ];
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
    @foreach ($cards as [$label, $value, $icon, $tone])
        <div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-5 flex flex-col gap-5">
            <div class="h-10 w-10 rounded-xl flex items-center justify-center {{ $tone }}">
                <x-icon :name="$icon" class="w-5 h-5" />
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $value }}</p>
            </div>
        </div>
    @endforeach
</div>