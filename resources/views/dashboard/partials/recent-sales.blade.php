<div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-5">
        <h3 class="text-base font-bold text-slate-900">Transaksi Penjualan Terbaru</h3>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th class="px-6 py-3 text-left">No. Transaksi</th>
                    <th class="px-4 py-3 text-left">Waktu</th>
                    <th class="px-4 py-3 text-left">Kasir</th>
                    <th class="px-4 py-3 text-left">Item</th>
                    <th class="px-4 py-3 text-left">Total</th>
                    <th class="px-6 py-3 text-left">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse (($transaksiTerbaru ?? []) as $trx)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-6 py-3.5 font-medium text-blue-600">{{ $trx['no'] }}</td>
                        <td class="px-4 py-3.5">{{ $trx['waktu'] }}</td>
                        <td class="px-4 py-3.5">{{ $trx['kasir'] }}</td>
                        <td class="px-4 py-3.5">{{ $trx['item'] }} item</td>
                        <td class="px-4 py-3.5">Rp {{ number_format($trx['total'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3.5">
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-600">
                                {{ $trx['status'] ?? 'Selesai' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-400">Belum ada transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>