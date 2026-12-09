@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
<div class="space-y-5">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Laporan Penjualan</h1>
            <p class="text-sm text-slate-500 mt-0.5">Analisis transaksi tersimpan dengan filter dan visualisasi yang konsisten.</p>
        </div>

        <div class="relative" x-data="{ open: false }">
            <button type="button" @click="open = !open"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                Ekspor Laporan
            </button>
            <div x-show="open" x-cloak @click.outside="open = false"
                 class="absolute right-0 mt-2 w-44 rounded-xl border border-slate-200 bg-white py-1.5 shadow-lg z-20">
                <a href="{{ route('laporan.penjualan.export-excel', request()->query()) }}"
                   class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Ekspor Excel (.csv)
                </a>
                <a href="{{ route('laporan.penjualan.export-pdf', request()->query()) }}"
                   class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Ekspor PDF
                </a>
            </div>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Pendapatan Penjualan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Transaksi</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalTransactions, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Barang Terjual</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalQty, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Rata-rata Nilai Transaksi</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">Rp {{ number_format($avgTransaction, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Filter Laporan --}}
    <form method="GET" action="{{ route('laporan.penjualan') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3.5">
            <h2 class="text-sm font-bold text-slate-900">Filter Laporan</h2>
            <div class="flex items-center gap-2">
                @if (request()->anyFilled(['search', 'tanggal_dari', 'tanggal_sampai', 'barang_id', 'kategori', 'metode_pembayaran', 'user_id']))
                    <a href="{{ route('laporan.penjualan') }}"
                       class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 transition">
                    Terapkan
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari nomor transaksi..."
                   class="rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">

            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}"
                   class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">

            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}"
                   class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">

            <select name="barang_id" class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua barang</option>
                @foreach ($barangs as $b)
                    <option value="{{ $b->id }}" @selected(request('barang_id') == $b->id)>{{ $b->nama_barang }}</option>
                @endforeach
            </select>

            <select name="kategori" class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected(request('kategori') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>

            <select name="metode_pembayaran" class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua metode</option>
                @foreach ($methods as $m)
                    <option value="{{ $m }}" @selected(request('metode_pembayaran') === $m)>{{ ucfirst($m) }}</option>
                @endforeach
            </select>

            <select name="user_id" class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Semua kasir</option>
                @foreach ($kasirs as $k)
                    <option value="{{ $k->id }}" @selected(request('user_id') == $k->id)>{{ $k->name }}</option>
                @endforeach
            </select>
        </div>
    </form>

    {{-- Row 1: Tren Penjualan & Produk Terlaris --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Tren Penjualan berdasarkan Tanggal --}}
        <div class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900">Tren Penjualan berdasarkan Tanggal</h2>

            @php $maxTrend = max(1, $trendData->max('total') ?? 1); @endphp
            @if ($trendData->isEmpty())
                <div class="h-52 flex items-center justify-center text-xs text-slate-400">
                    Belum ada data tren penjualan pada periode ini.
                </div>
            @else
                <div class="mt-6 h-52 flex items-end gap-2.5 border-b border-slate-100 pb-2 overflow-x-auto">
                    @foreach ($trendData as $point)
                        @php $heightPct = max(8, round(($point['total'] / $maxTrend) * 100)); @endphp
                        <div class="flex-1 min-w-[36px] flex flex-col items-center justify-end h-full group">
                            <div class="w-full max-w-[44px] rounded-t-lg bg-blue-500 hover:bg-blue-600 transition-all relative"
                                 style="height: {{ $heightPct }}%;"
                                 title="{{ $point['label'] }}: Rp {{ number_format($point['total'], 0, ',', '.') }}">
                            </div>
                            <span class="mt-2 text-[10px] font-medium text-slate-500 whitespace-nowrap">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Produk Terlaris --}}
        <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Produk Terlaris</h2>
            <div class="space-y-3">
                @forelse ($topProducts as $idx => $prod)
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold
                                         {{ $idx === 0 ? 'bg-blue-50 text-blue-600' : 'bg-slate-100 text-slate-600' }}">
                                {{ $idx + 1 }}
                            </span>
                            <span class="text-sm font-medium text-slate-800 truncate">{{ $prod['nama'] }}</span>
                        </div>
                        <span class="text-sm font-bold text-slate-900 shrink-0">{{ $prod['qty'] }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada data produk terjual.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Row 2: Penjualan per Kategori & Metode Pembayaran --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Penjualan per Kategori</h2>
            <div class="space-y-3">
                @forelse ($salesByCategory as $cat)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-600">{{ $cat['kategori'] }}</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($cat['total'], 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada data kategori.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Metode Pembayaran</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @forelse ($paymentMethods as $pm)
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-4">
                        <p class="text-xs font-medium text-slate-500">{{ $pm['metode'] }}</p>
                        <p class="mt-1.5 text-xl font-bold text-slate-900">{{ $pm['count'] }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 col-span-full">Belum ada data metode pembayaran.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Tabel Laporan Penjualan per Transaksi --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden"
         x-data="{
            detailModal: false,
            selectedTrx: null,
            openDetail(trx) {
                this.selectedTrx = trx;
                this.detailModal = true;
            },
            formatRp(val) {
                return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
            }
         }">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-bold text-slate-900">Tabel Laporan Penjualan</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ $transactions->total() }} baris transaksi ditampilkan</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">No. Transaksi</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kasir</th>
                        <th class="px-4 py-3">Metode Pembayaran</th>
                        <th class="px-4 py-3">Total Item</th>
                        <th class="px-4 py-3">Total Harga</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $trx)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-5 py-3.5 font-bold text-slate-900">{{ $trx['invoice_number'] }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">{{ $trx['tanggal'] }}</td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $trx['kasir'] }}</td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $trx['metode'] }}</td>
                            <td class="px-4 py-3.5 font-semibold text-slate-800">{{ $trx['total_item'] }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-900">Rp {{ number_format($trx['total_harga'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold
                                             {{ $trx['status'] === 'lunas' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                    {{ ucfirst(str_replace('_', ' ', $trx['status'])) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <button type="button"
                                        @click='openDetail(@json($trx))'
                                        class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-slate-500">
                                Tidak ada transaksi penjualan yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">
                {{ $transactions->links() }}
            </div>
        @endif

        {{-- Modal Detail Transaksi --}}
        <div x-show="detailModal" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             @keydown.escape.window="detailModal = false">
            <div @click.outside="detailModal = false"
                 class="w-full max-w-4xl rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Detail Transaksi</h3>
                        <p class="text-xs text-slate-500" x-text="selectedTrx?.invoice_number"></p>
                    </div>
                    <button type="button" @click="detailModal = false"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        ✕
                    </button>
                </div>

                <div class="p-6 overflow-y-auto space-y-5" x-show="selectedTrx">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 rounded-xl bg-slate-50 p-4 border border-slate-100 text-xs">
                        <div>
                            <p class="text-slate-500">Nomor Transaksi</p>
                            <p class="font-bold text-slate-900 mt-0.5" x-text="selectedTrx?.invoice_number"></p>
                        </div>
                        <div>
                            <p class="text-slate-500">Tanggal</p>
                            <p class="font-semibold text-slate-800 mt-0.5" x-text="selectedTrx?.tanggal_only"></p>
                        </div>
                        <div>
                            <p class="text-slate-500">Waktu</p>
                            <p class="font-semibold text-slate-800 mt-0.5" x-text="selectedTrx?.waktu_only"></p>
                        </div>
                        <div>
                            <p class="text-slate-500">Nama Kasir</p>
                            <p class="font-semibold text-slate-800 mt-0.5" x-text="selectedTrx?.kasir"></p>
                        </div>
                        <div>
                            <p class="text-slate-500">Nama Pelanggan</p>
                            <p class="font-semibold text-slate-800 mt-0.5" x-text="selectedTrx?.pelanggan"></p>
                        </div>
                        <div>
                            <p class="text-slate-500">Metode & Status</p>
                            <p class="font-semibold text-slate-800 mt-0.5">
                                <span x-text="selectedTrx?.metode"></span> ·
                                <span x-text="selectedTrx?.status === 'lunas' ? 'Lunas' : 'Belum Lunas'"></span>
                            </p>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-3 py-2.5">Kode Barang</th>
                                    <th class="px-3 py-2.5">Nama Barang</th>
                                    <th class="px-3 py-2.5">Kategori</th>
                                    <th class="px-3 py-2.5 text-right">Jumlah</th>
                                    <th class="px-3 py-2.5">Satuan</th>
                                    <th class="px-3 py-2.5 text-right">Harga</th>
                                    <th class="px-3 py-2.5 text-right">Diskon</th>
                                    <th class="px-3 py-2.5 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(item, idx) in (selectedTrx?.items || [])" :key="idx">
                                    <tr>
                                        <td class="px-3 py-2.5 font-semibold text-slate-800" x-text="item.kode_barang"></td>
                                        <td class="px-3 py-2.5 text-slate-800" x-text="item.nama_barang"></td>
                                        <td class="px-3 py-2.5 text-slate-600" x-text="item.kategori"></td>
                                        <td class="px-3 py-2.5 text-right font-semibold" x-text="item.jumlah"></td>
                                        <td class="px-3 py-2.5 text-slate-600" x-text="item.satuan"></td>
                                        <td class="px-3 py-2.5 text-right" x-text="formatRp(item.harga)"></td>
                                        <td class="px-3 py-2.5 text-right text-rose-600" x-text="formatRp(item.diskon)"></td>
                                        <td class="px-3 py-2.5 text-right font-bold text-slate-900" x-text="formatRp(item.subtotal)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end">
                        <div class="rounded-xl bg-slate-50 border border-slate-200 px-5 py-3 text-right">
                            <p class="text-xs text-slate-500">Total Transaksi</p>
                            <p class="text-lg font-bold text-slate-900" x-text="formatRp(selectedTrx?.total_harga)"></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
