@extends('layouts.app')

@section('title', 'Transaksi Pembelian')

@section('content')
@php
    $firstSupplierId = old('supplier_id', $suppliers->first()?->id ?? '');
    $firstBarang = $barangs->first();
    $firstBarangId = old('barang_id', $firstBarang?->id ?? '');
    $firstHarga = old('harga_satuan', (int) ($firstBarang?->harga_beli ?? 0));
    $firstSatuan = old('satuan', ucfirst(strtolower($firstBarang?->satuan ?? 'Pcs')));
@endphp

<div x-data="{
    suppliers: {{ json_encode($suppliers->map(fn($s) => ['id' => $s->id, 'nama' => $s->nama_supplier])->values()) }},
    barangs: {{ json_encode($barangs->map(fn($b) => [
        'id' => $b->id,
        'kode' => $b->kode_barang ?? 'BRG-'.str_pad($b->id, 3, '0', STR_PAD_LEFT),
        'nama' => $b->nama_barang,
        'harga_beli' => (int) ($b->harga_beli ?? 0),
        'satuan' => ucfirst(strtolower($b->satuan ?? 'Pcs')),
    ])->values()) }},
    supplierId: '{{ $firstSupplierId }}',
    barangId: '{{ $firstBarangId }}',
    tanggalKedaluwarsa: '',
    batchSeq: {{ (int) ($nextBatchNum ?? 1) }},
    jumlah: 1,
    satuan: '{{ $firstSatuan }}',
    harga: {{ (int) $firstHarga }},
    metodePembayaran: '{{ old('metode_pembayaran', 'Tunai') }}',
    cart: [],
    showDetailModal: false,
    selectedItem: null,
    get currentBatchCode() {
        return 'BT-' + String(this.batchSeq).padStart(3, '0');
    },
    get selectedSupplierName() {
        const s = this.suppliers.find(i => String(i.id) === String(this.supplierId));
        return s ? s.nama : '-';
    },
    get totalPembelian() {
        return this.cart.reduce((sum, item) => sum + (Number(item.subtotal) || 0), 0);
    },
    onBarangChange() {
        const b = this.barangs.find(i => String(i.id) === String(this.barangId));
        if (b) {
            this.harga = b.harga_beli;
            this.satuan = b.satuan;
        }
    },
    addToCart() {
        const b = this.barangs.find(i => String(i.id) === String(this.barangId));
        if (!b || (Number(this.jumlah) || 0) < 1) return;

        const qty = Number(this.jumlah);
        const price = Number(this.harga) || 0;

        this.cart.push({
            barang_id: b.id,
            kode: b.kode,
            nama: b.nama,
            batch: this.currentBatchCode,
            tanggal_kedaluwarsa: this.tanggalKedaluwarsa,
            jumlah_masuk: qty,
            satuan: this.satuan,
            harga_satuan: price,
            subtotal: qty * price,
        });

        this.batchSeq += 1;
        this.jumlah = 1;
        this.tanggalKedaluwarsa = '';
    },
    removeFromCart(index) {
        this.cart.splice(index, 1);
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

    {{-- Top Grid: Detail Pembelian + Keranjang Pembelian --}}
    <div class="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr] gap-6 mb-6 items-start">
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

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="supplier_id" class="block text-xs font-medium text-slate-500 mb-1.5">Nama Supplier</label>
                    <select id="supplier_id"
                            x-model="supplierId"
                            class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        @forelse ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->nama_supplier }}</option>
                        @empty
                            <option value="">Belum ada supplier</option>
                        @endforelse
                    </select>
                </div>

                <div>
                    <label for="tanggal_kedaluwarsa" class="block text-xs font-medium text-slate-500 mb-1.5">Tanggal Kedaluwarsa</label>
                    <input type="date"
                           id="tanggal_kedaluwarsa"
                           x-model="tanggalKedaluwarsa"
                           class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1.5">Kode Batch Otomatis</label>
                    <div class="w-full px-3.5 py-2.5 text-sm font-bold text-blue-700 bg-blue-50/70 border border-blue-200 rounded-xl"
                         x-text="currentBatchCode">
                    </div>
                </div>

                <div>
                    <label for="barang_id" class="block text-xs font-medium text-slate-500 mb-1.5">Nama Barang</label>
                    <select id="barang_id"
                            x-model="barangId"
                            @change="onBarangChange()"
                            class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        @forelse ($barangs as $barang)
                            <option value="{{ $barang->id }}">
                                {{ $barang->kode_barang ?? 'BRG-' . str_pad($barang->id, 3, '0', STR_PAD_LEFT) }} · {{ $barang->nama_barang }} ({{ ucfirst(strtolower($barang->satuan ?? 'Pcs')) }})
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
                           min="1"
                           x-model.number="jumlah"
                           class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <div>
                    <label for="satuan" class="block text-xs font-medium text-slate-500 mb-1.5">Satuan</label>
                    <select id="satuan"
                            x-model="satuan"
                            class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        @foreach ($satuans as $sat)
                            <option value="{{ $sat }}">{{ $sat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="harga_satuan" class="block text-xs font-medium text-slate-500 mb-1.5">Harga</label>
                    <input type="number"
                           id="harga_satuan"
                           min="0"
                           x-model.number="harga"
                           class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <div>
                    <label for="metode_pembayaran" class="block text-xs font-medium text-slate-500 mb-1.5">Metode Pembayaran</label>
                    <select id="metode_pembayaran"
                            x-model="metodePembayaran"
                            class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        <option value="Tunai">Tunai</option>
                        <option value="Non Tunai">Non Tunai</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end mt-6">
                <button type="button"
                        @click="addToCart()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Tambah ke Keranjang</span>
                </button>
            </div>
        </div>

        {{-- Right Card: Keranjang Pembelian --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
            <div class="flex items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900">Keranjang Pembelian</h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600"
                      x-text="cart.length + ' item'"></span>
            </div>
            <p class="text-xs text-slate-400 mt-1" x-text="selectedSupplierName"></p>

            {{-- Empty state --}}
            <div x-show="cart.length === 0" class="mt-4 rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-3 text-xs text-slate-500 text-center">
                Keranjang masih kosong. Tambahkan satu atau beberapa jenis barang.
            </div>

            {{-- Cart items --}}
            <div x-show="cart.length > 0" class="mt-4 divide-y divide-slate-100 max-h-72 overflow-y-auto pr-1">
                <template x-for="(item, index) in cart" :key="item.batch">
                    <div class="py-3 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 truncate" x-text="item.nama"></p>
                            <p class="text-xs text-slate-400 mt-0.5">
                                <span class="text-blue-600 font-medium" x-text="item.batch"></span>
                                <span x-show="item.tanggal_kedaluwarsa" x-text="' · Exp ' + item.tanggal_kedaluwarsa"></span>
                            </p>
                            <p class="text-xs text-slate-500 mt-0.5" x-text="item.jumlah_masuk + ' ' + item.satuan + ' × Rp ' + formatRupiah(item.harga_satuan)"></p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-bold text-slate-900" x-text="'Rp ' + formatRupiah(item.subtotal)"></p>
                            <button type="button"
                                    @click="removeFromCart(index)"
                                    class="text-xs font-medium text-red-500 hover:text-red-700 mt-1 transition">
                                Hapus
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="border-t border-slate-100 my-4"></div>

            <div class="flex items-center justify-between mb-4">
                <span class="text-sm font-bold text-slate-900">Total Pembelian</span>
                <span class="text-base font-bold text-blue-600" x-text="'Rp ' + formatRupiah(totalPembelian)"></span>
            </div>

            <form action="{{ route('stok-masuk.store') }}" method="POST">
                @csrf
                <input type="hidden" name="supplier_id" :value="supplierId">
                <input type="hidden" name="metode_pembayaran" :value="metodePembayaran">

                <template x-for="(item, idx) in cart" :key="item.batch">
                    <div>
                        <input type="hidden" :name="'items[' + idx + '][barang_id]'" :value="item.barang_id">
                        <input type="hidden" :name="'items[' + idx + '][jumlah_masuk]'" :value="item.jumlah_masuk">
                        <input type="hidden" :name="'items[' + idx + '][satuan]'" :value="item.satuan">
                        <input type="hidden" :name="'items[' + idx + '][harga_satuan]'" :value="item.harga_satuan">
                        <input type="hidden" :name="'items[' + idx + '][nomor_lot]'" :value="item.batch">
                        <input type="hidden" :name="'items[' + idx + '][tanggal_kedaluwarsa]'" :value="item.tanggal_kedaluwarsa">
                    </div>
                </template>

                <button type="submit"
                        :disabled="cart.length === 0"
                        :class="cart.length === 0 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-blue-700'"
                        class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-xl shadow-sm shadow-blue-600/20 transition">
                    Simpan Pembelian
                </button>
            </form>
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
