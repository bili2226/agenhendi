@extends('layouts.app')

@section('title', 'Transaksi Pembelian')

@section('content')
@php
    $firstSupplierId = old('supplier_id', $suppliers->first()?->id ?? '');
    $firstBarang = $barangs->first();
    $firstBarangId = old('barang_id', $firstBarang?->id ?? '');
    $firstHarga = old('harga_satuan', (int) ($firstBarang?->harga_beli ?? 100000));
    $firstSatuan = old('satuan', 'Dus');
@endphp

<div x-data="{
    suppliers: {{ json_encode($suppliers->map(fn($s) => ['id' => $s->id, 'nama' => $s->nama_supplier])->values()) }},
    barangs: {{ json_encode($barangs->map(fn($b) => ['id' => $b->id, 'kode' => $b->kode_barang ?? 'BRG-'.str_pad($b->id, 3, '0', STR_PAD_LEFT), 'nama' => $b->nama_barang, 'harga_beli' => (int) ($b->harga_beli ?? 0), 'satuan' => $b->satuan ?? 'pcs'])->values()) }},
    supplierId: '{{ $firstSupplierId }}',
    barangId: '{{ $firstBarangId }}',
    jumlah: {{ (int) old('jumlah_masuk', 1) }},
    satuan: '{{ $firstSatuan }}',
    harga: {{ (int) $firstHarga }},
    statusPembayaran: '{{ old('status_pembayaran', 'Lunas') }}',
    metodePembayaran: '{{ old('metode_pembayaran', 'Transfer Bank') }}',
    showDetailModal: false,
    selectedItem: null,
    get selectedSupplierName() {
        const s = this.suppliers.find(i => String(i.id) === String(this.supplierId));
        return s ? s.nama : '-';
    },
    get selectedBarangName() {
        const b = this.barangs.find(i => String(i.id) === String(this.barangId));
        return b ? b.nama : '-';
    },
    get totalPembelian() {
        return (Number(this.jumlah) || 0) * (Number(this.harga) || 0);
    },
    onBarangChange() {
        const b = this.barangs.find(i => String(i.id) === String(this.barangId));
        if (b && b.harga_beli > 0) {
            this.harga = b.harga_beli;
        }
    },
    formatRupiah(val) {
        return new Intl.NumberFormat('id-ID').format(Number(val) || 0);
    }
}">
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Transaksi Pembelian</h1>
        <p class="text-sm text-slate-500 mt-1">Catat pembelian sesuai satuan pemasok tanpa konversi otomatis.</p>
    </div>

    {{-- Top Grid: Detail Pembelian + Ringkasan Pembelian --}}
    <div class="grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-6 mb-6 items-start">
        {{-- Left Card: Detail Pembelian --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
            <div class="flex items-center gap-3 mb-6">
                <div class="h-10 w-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <x-icon name="truck" class="w-5 h-5" />
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Detail pembelian</h2>
                    <p class="text-xs text-slate-400">Nomor transaksi {{ $nextInvoice }}</p>
                </div>
            </div>

            <form action="{{ route('stok-masuk.store') }}" method="POST">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="supplier_id" class="block text-xs font-medium text-slate-500 mb-1.5">Nama Supplier</label>
                        <select id="supplier_id"
                                name="supplier_id"
                                x-model="supplierId"
                                required
                                class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @forelse ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->nama_supplier }}</option>
                            @empty
                                <option value="">Belum ada supplier</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label for="barang_id" class="block text-xs font-medium text-slate-500 mb-1.5">Nama Barang</label>
                        <select id="barang_id"
                                name="barang_id"
                                x-model="barangId"
                                @change="onBarangChange()"
                                required
                                class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @forelse ($barangs as $barang)
                                <option value="{{ $barang->id }}">
                                    {{ $barang->kode_barang ?? 'BRG-' . str_pad($barang->id, 3, '0', STR_PAD_LEFT) }} · {{ $barang->nama_barang }}
                                </option>
                            @empty
                                <option value="">Belum ada barang</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label for="jumlah_masuk" class="block text-xs font-medium text-slate-500 mb-1.5">Jumlah</label>
                        <input type="number"
                               id="jumlah_masuk"
                               name="jumlah_masuk"
                               min="1"
                               x-model.number="jumlah"
                               required
                               class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    </div>

                    <div>
                        <label for="satuan" class="block text-xs font-medium text-slate-500 mb-1.5">Satuan</label>
                        <select id="satuan"
                                name="satuan"
                                x-model="satuan"
                                required
                                class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @foreach (['Dus', 'Karton', 'Pak', 'Botol', 'Kotak', 'Pcs', 'Kg', 'Karung'] as $sat)
                                <option value="{{ $sat }}">{{ $sat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="harga_satuan" class="block text-xs font-medium text-slate-500 mb-1.5">Harga</label>
                        <input type="number"
                               id="harga_satuan"
                               name="harga_satuan"
                               min="0"
                               x-model.number="harga"
                               required
                               class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    </div>

                    <div>
                        <label for="status_pembayaran" class="block text-xs font-medium text-slate-500 mb-1.5">Status Pembayaran</label>
                        <select id="status_pembayaran"
                                name="status_pembayaran"
                                x-model="statusPembayaran"
                                required
                                class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            <option value="Lunas">Lunas</option>
                            <option value="Belum Lunas">Belum Lunas</option>
                        </select>
                    </div>

                    <div>
                        <label for="metode_pembayaran" class="block text-xs font-medium text-slate-500 mb-1.5">Metode Pembayaran</label>
                        <select id="metode_pembayaran"
                                name="metode_pembayaran"
                                x-model="metodePembayaran"
                                required
                                class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="Tunai">Tunai</option>
                            <option value="Tempo">Tempo</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end mt-6">
                    <button type="submit"
                            class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                        Simpan Pembelian
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Card: Ringkasan Pembelian --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
            <h2 class="text-base font-bold text-slate-900">Ringkasan pembelian</h2>
            <p class="text-xs text-slate-400 mt-0.5" x-text="selectedSupplierName"></p>

            <div class="border-t border-slate-100 my-4"></div>

            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-slate-800" x-text="selectedBarangName"></p>
                    <p class="text-xs text-slate-400 mt-0.5" x-text="jumlah + ' ' + satuan + ' × Rp ' + formatRupiah(harga)"></p>
                </div>
                <p class="text-sm font-bold text-slate-900 whitespace-nowrap" x-text="'Rp ' + formatRupiah(totalPembelian)"></p>
            </div>

            <div class="border-t border-slate-100 my-4"></div>

            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-slate-900">Total Pembelian</span>
                <span class="text-base font-bold text-blue-600" x-text="'Rp ' + formatRupiah(totalPembelian)"></span>
            </div>
        </div>
    </div>

    {{-- Bottom Card: Histori Transaksi Pembelian --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-6 pb-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Histori Transaksi Pembelian</h2>
            <p class="text-xs text-slate-400 mt-0.5">Riwayat pembelian barang dari pemasok.</p>

            <form action="{{ route('stok-masuk.index') }}" method="GET" class="mt-4 flex flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <x-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari transaksi, barang, supplier..."
                           class="w-full pl-10 pr-3.5 py-2 text-sm text-slate-700 placeholder-slate-400 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <input type="date"
                       name="tanggal"
                       value="{{ request('tanggal') }}"
                       onchange="this.form.submit()"
                       class="py-2 px-3.5 text-sm text-slate-700 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">

                <select name="status"
                        onchange="this.form.submit()"
                        class="py-2 pl-3.5 pr-9 text-sm text-slate-700 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    <option value="">Semua status</option>
                    <option value="Lunas" {{ request('status') === 'Lunas' ? 'selected' : '' }}>Lunas</option>
                    <option value="Belum Lunas" {{ request('status') === 'Belum Lunas' ? 'selected' : '' }}>Belum Lunas</option>
                </select>
            </form>
        </div>

        {{-- Horizontally Scrollable Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1180px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="px-5 py-3.5 whitespace-nowrap">Nomor Transaksi</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Tanggal</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Supplier</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Kode Barang</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Nama Barang</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Jumlah</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Satuan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Harga Satuan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Subtotal</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Total Pembelian</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Metode</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($stockIns as $item)
                        @php
                            $hargaSatuan = $item->harga_satuan ?? $item->barang?->harga_beli ?? 0;
                            $subtotal = $item->subtotal > 0 ? $item->subtotal : ($item->jumlah_masuk * $hargaSatuan);
                            $status = $item->status_pembayaran ?? 'Lunas';
                            $isLunas = $status === 'Lunas';
                            $detailPayload = [
                                'invoice' => $item->invoice_number ?? '-',
                                'tanggal' => $item->created_at->format('Y-m-d H:i'),
                                'supplier' => $item->supplier?->nama_supplier ?? '-',
                                'kode' => $item->barang?->kode_barang ?? '-',
                                'barang' => $item->barang?->nama_barang ?? '-',
                                'jumlah' => $item->jumlah_masuk,
                                'satuan' => $item->satuan ?? $item->barang?->satuan ?? 'pcs',
                                'harga_satuan' => (int) $hargaSatuan,
                                'subtotal' => (int) $subtotal,
                                'status' => $status,
                                'metode' => $item->metode_pembayaran ?? 'Transfer Bank',
                                'user' => $item->user?->name ?? '-',
                                'keterangan' => $item->keterangan ?? '-',
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-blue-600">
                                {{ $item->invoice_number ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $item->created_at->format('Y-m-d') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->supplier?->nama_supplier ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $item->barang?->kode_barang ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-slate-900">
                                {{ $item->barang?->nama_barang ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->jumlah_masuk }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->satuan ?? $item->barang?->satuan ?? 'pcs' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                Rp {{ number_format($hargaSatuan, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                Rp {{ number_format($subtotal, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-bold text-slate-900">
                                Rp {{ number_format($subtotal, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $isLunas ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->metode_pembayaran ?? 'Transfer Bank' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <button type="button"
                                        @click="selectedItem = {{ json_encode($detailPayload) }}; showDetailModal = true"
                                        class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="px-5 py-12 text-center text-sm text-slate-400">
                                Belum ada data transaksi pembelian
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($stockIns->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $stockIns->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Detail Transaksi Pembelian --}}
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div class="fixed inset-0 bg-slate-900/50 transition-opacity" aria-hidden="true" @click="showDetailModal = false"></div>

            <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Detail Transaksi Pembelian</h3>
                        <p class="text-xs text-blue-600 font-semibold mt-0.5" x-text="selectedItem?.invoice"></p>
                    </div>
                    <button type="button"
                            @click="showDetailModal = false"
                            class="text-slate-400 hover:text-slate-600 transition p-1 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Tanggal</span>
                        <span class="font-medium text-slate-800" x-text="selectedItem?.tanggal"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Supplier</span>
                        <span class="font-medium text-slate-800" x-text="selectedItem?.supplier"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Barang</span>
                        <span class="font-semibold text-slate-900" x-text="(selectedItem?.kode ?? '') + ' · ' + (selectedItem?.barang ?? '')"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Jumlah & Satuan</span>
                        <span class="font-medium text-slate-800" x-text="(selectedItem?.jumlah ?? 0) + ' ' + (selectedItem?.satuan ?? '')"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Harga Satuan</span>
                        <span class="font-medium text-slate-800" x-text="'Rp ' + formatRupiah(selectedItem?.harga_satuan)"></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-3">
                        <span class="font-bold text-slate-900">Total Pembelian</span>
                        <span class="font-bold text-blue-600" x-text="'Rp ' + formatRupiah(selectedItem?.subtotal)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Status Pembayaran</span>
                        <span class="font-medium text-slate-800" x-text="selectedItem?.status"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Metode Pembayaran</span>
                        <span class="font-medium text-slate-800" x-text="selectedItem?.metode"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Diinput Oleh</span>
                        <span class="font-medium text-slate-800" x-text="selectedItem?.user"></span>
                    </div>
                </div>

                <div class="px-6 py-3 bg-slate-50 flex justify-end border-t border-slate-100">
                    <button type="button"
                            @click="showDetailModal = false"
                            class="px-4 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
