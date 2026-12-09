<div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 lg:col-span-2">
    <div class="flex items-start justify-between">
        <div>
            <h3 class="text-base font-bold text-slate-900">Tren Penjualan & Pembelian</h3>
            <p class="text-[11px] text-slate-400">
                Perbandingan omzet penjualan dan nilai pembelian per bulan ({{ $startDate->translatedFormat('d M Y') }} – {{ $endDate->translatedFormat('d M Y') }})
            </p>
        </div>
        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-600">Realtime</span>
    </div>

    <div class="mt-4 h-64">
        <canvas id="chartTrenBulanan"></canvas>
    </div>
</div>
