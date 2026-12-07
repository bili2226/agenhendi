@extends('layouts.app')

@section('title', 'Transaksi Penjualan')

@section('content')
@php
    $firstBarang = $barangs->first();
    $firstBarangId = old('barang_id', $firstBarang?->id ?? '');
    $barangsPayload = $barangs->map(function ($b) {
        return [
            'id' => $b->id,
            'kode' => $b->kode_barang ?? ('BRG-' . str_pad($b->id, 3, '0', STR_PAD_LEFT)),
            'nama' => $b->nama_barang,
            'satuan' => ucfirst(strtolower($b->satuan ?? 'Pcs')),
            'harga_jual' => (int) ($b->harga_jual ?? 0),
            'stok' => (int) ($b->stok ?? 0),
            'batches' => $b->stockIns->map(function ($si) {
                return [
                    'kode_batch' => $si->nomor_lot ?: ('BT-' . str_pad($si->id, 3, '0', STR_PAD_LEFT)),
                    'kedaluwarsa' => $si->tanggal_kedaluwarsa ? $si->tanggal_kedaluwarsa->translatedFormat('d M Y') : '-',
                    'sisa' => (int) $si->sisa,
                ];
            })->values(),
        ];
    })->values();
@endphp

<div x-data="{
    barangs: {{ json_encode($barangsPayload) }},
    barangId: '{{ $firstBarangId }}',
    jumlah: 1,
    diskon: 0,
    pelanggan: 'Pelanggan Umum',
    metodePembayaran: 'Tunai',
    cart: [],
    isSubmitting: false,
    errorMessage: '',
    showTunaiModal: false,
    showDetailModal: false,
    selectedDetail: null,
    get currentBarang() {
        return this.barangs.find(b => String(b.id) === String(this.barangId)) || {
            id: '', kode: '-', nama: '-', satuan: 'Pcs', harga_jual: 0, stok: 0, batches: []
        };
    },
    get totalPembayaran() {
        return this.cart.reduce((sum, item) => sum + (Number(item.subtotal) || 0), 0);
    },
    get fefoRecommendations() {
        const rows = [];
        for (const item of this.cart) {
            const b = this.barangs.find(x => String(x.id) === String(item.barang_id));
            if (!b) continue;
            let need = Number(item.jumlah_terjual) || 0;
            let urutan = 1;
            for (const batch of (b.batches || [])) {
                if (need <= 0) break;
                const take = Math.min(batch.sisa, need);
                if (take > 0) {
                    rows.push({
                        urutan: urutan++,
                        barang: b.nama,
                        kode_batch: batch.kode_batch,
                        kedaluwarsa: batch.kedaluwarsa,
                        ambil: take + ' ' + b.satuan,
                    });
                    need -= take;
                }
            }
        }
        return rows;
    },
    onBarangChange() {
        this.jumlah = 1;
        this.diskon = 0;
    },
    addToCart() {
        this.errorMessage = '';
        const b = this.currentBarang;
        if (!b.id) return;
        const qty = Number(this.jumlah) || 0;
        const disc = Number(this.diskon) || 0;
        if (qty < 1) return;

        const existing = this.cart.find(c => String(c.barang_id) === String(b.id));
        const totalRequested = qty + (existing ? existing.jumlah_terjual : 0);
        if (totalRequested > b.stok) {
            this.errorMessage = `Stok ${b.nama} tidak mencukupi (tersedia ${b.stok} ${b.satuan}).`;
            return;
        }

        if (existing) {
            existing.jumlah_terjual += qty;
            existing.diskon += disc;
            existing.subtotal = Math.max(0, (existing.jumlah_terjual * existing.harga_jual) - existing.diskon);
        } else {
            this.cart.push({
                barang_id: b.id,
                nama: b.nama,
                satuan: b.satuan,
                harga_jual: b.harga_jual,
                jumlah_terjual: qty,
                diskon: disc,
                subtotal: Math.max(0, (qty * b.harga_jual) - disc),
            });
        }

        this.jumlah = 1;
        this.diskon = 0;
    },
    removeFromCart(index) {
        this.cart.splice(index, 1);
    },
    handleSaveClick() {
        this.errorMessage = '';
        if (this.cart.length === 0) return;

        if (this.metodePembayaran === 'Tunai') {
            this.showTunaiModal = true;
            return;
        }

        this.submitNonTunai();
    },
    confirmTunaiSubmit() {
        this.showTunaiModal = false;
        this.$refs.tunaiForm.submit();
    },
    async submitNonTunai() {
        if (this.isSubmitting) return;
        this.isSubmitting = true;
        this.errorMessage = '';

        try {
            const response = await fetch('{{ route('stok-keluar.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content'),
                },
                body: JSON.stringify({
                    pelanggan: this.pelanggan,
                    metode_pembayaran: 'Non Tunai',
                    items: this.cart.map(c => ({
                        barang_id: c.barang_id,
                        jumlah_terjual: c.jumlah_terjual,
                        diskon: c.diskon,
                    })),
                }),
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Gagal membuat transaksi Midtrans.');
            }

            if (window.snap && data.snap_token) {
                window.snap.pay(data.snap_token, {
                    onSuccess: () => {
                        window.location.href = '{{ route('payment.success') }}?order_id=' + encodeURIComponent(data.invoice_number);
                    },
                    onPending: () => {
                        window.location.href = data.redirect_url;
                    },
                    onError: () => {
                        window.location.href = '{{ route('payment.failed') }}';
                    },
                    onClose: () => {
                        window.location.href = data.redirect_url;
                    },
                });
            } else {
                window.location.href = data.redirect_url;
            }
        } catch (err) {
            this.errorMessage = err.message;
        } finally {
            this.isSubmitting = false;
        }
    },
    formatRupiah(val) {
        return new Intl.NumberFormat('id-ID').format(Math.round(Number(val) || 0));
    }
}">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Transaksi Penjualan</h1>
            <p class="text-sm text-slate-500 mt-1">Penjualan mengurangi stok dan langsung memperbarui laporan.</p>
        </div>

        <span class="inline-flex items-center self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
            POS Aktif
        </span>
    </div>

    {{-- Error Alert --}}
    <div x-show="errorMessage" x-cloak class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700" x-text="errorMessage"></div>

    {{-- Top Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr] gap-6 mb-6 items-start">
        {{-- Left Column --}}
        <div class="space-y-6">
            {{-- Card: Tambah Barang --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                <h2 class="text-base font-bold text-slate-900 mb-5">Tambah Barang</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="pos_barang_id" class="block text-xs font-medium text-slate-500 mb-1.5">Barang</label>
                        <select id="pos_barang_id"
                                x-model="barangId"
                                @change="onBarangChange()"
                                class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @forelse ($barangs as $barang)
                                <option value="{{ $barang->id }}">
                                    {{ $barang->kode_barang ?? 'BRG-' . str_pad($barang->id, 3, '0', STR_PAD_LEFT) }} · {{ $barang->nama_barang }} ({{ ucfirst(strtolower($barang->satuan ?? 'Pcs')) }})
                                </option>
                            @empty
                                <option value="">Stok barang kosong</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label for="pos_jumlah" class="block text-xs font-medium text-slate-500 mb-1.5" x-text="'Jumlah (' + currentBarang.satuan + ')'"></label>
                        <input type="number"
                               id="pos_jumlah"
                               min="1"
                               x-model.number="jumlah"
                               class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    </div>

                    <div>
                        <label for="pos_diskon" class="block text-xs font-medium text-slate-500 mb-1.5">Diskon (Rp)</label>
                        <input type="number"
                               id="pos_diskon"
                               min="0"
                               x-model.number="diskon"
                               class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1.5">Harga Jual Satuan</label>
                        <div class="w-full px-3.5 py-2.5 text-sm font-bold text-blue-700 bg-blue-50/70 border border-blue-200 rounded-xl"
                             x-text="'Rp ' + formatRupiah(currentBarang.harga_jual)">
                        </div>
                    </div>
                </div>

                <div class="mt-4 rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-3 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Stok tersedia</span>
                    <span class="font-bold text-slate-900" x-text="currentBarang.stok + ' ' + currentBarang.satuan"></span>
                </div>

                <div class="mt-4">
                    <button type="button"
                            @click="addToCart()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Tambah ke Keranjang</span>
                    </button>
                </div>
            </div>

            {{-- Card: Rekomendasi Pengambilan Batch (FEFO) --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Rekomendasi Pengambilan Batch</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Urutan FEFO mengikuti tanggal kedaluwarsa terdekat.</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-600">
                        FEFO
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                <th class="px-5 py-3 whitespace-nowrap">Urutan</th>
                                <th class="px-5 py-3 whitespace-nowrap">Barang</th>
                                <th class="px-5 py-3 whitespace-nowrap">Kode Batch</th>
                                <th class="px-5 py-3 whitespace-nowrap">Kedaluwarsa</th>
                                <th class="px-5 py-3 whitespace-nowrap">Ambil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <template x-for="(row, idx) in fefoRecommendations" :key="idx">
                                <tr>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700"
                                              x-text="'#' + row.urutan"></span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap font-semibold text-slate-900" x-text="row.barang"></td>
                                    <td class="px-5 py-3.5 whitespace-nowrap font-semibold text-blue-600" x-text="row.kode_batch"></td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-slate-600" x-text="row.kedaluwarsa"></td>
                                    <td class="px-5 py-3.5 whitespace-nowrap font-bold text-slate-900" x-text="row.ambil"></td>
                                </tr>
                            </template>
                            <tr x-show="fefoRecommendations.length === 0">
                                <td colspan="5" class="px-5 py-6 text-center text-xs text-slate-400">
                                    Tambahkan barang ke keranjang untuk melihat rekomendasi batch FEFO.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right Column: Keranjang Belanja --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h2 class="text-base font-bold text-slate-900">Keranjang Belanja</h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600"
                      x-text="cart.length + ' Item'"></span>
            </div>

            <div x-show="cart.length === 0" class="rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-4 text-xs text-slate-500 text-center mb-4">
                Keranjang masih kosong. Tambahkan barang di sebelah kiri.
            </div>

            <div x-show="cart.length > 0" class="divide-y divide-slate-100 mb-4 max-h-64 overflow-y-auto pr-1">
                <template x-for="(item, idx) in cart" :key="item.barang_id">
                    <div class="py-3 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 truncate" x-text="item.nama"></p>
                            <p class="text-xs text-slate-400 mt-0.5" x-text="item.jumlah_terjual + ' ' + item.satuan + ' × Rp ' + formatRupiah(item.harga_jual)"></p>
                            <p x-show="item.diskon > 0" class="text-[11px] text-emerald-600" x-text="'Diskon: -Rp ' + formatRupiah(item.diskon)"></p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-bold text-slate-900" x-text="'Rp ' + formatRupiah(item.subtotal)"></p>
                            <button type="button"
                                    @click="removeFromCart(idx)"
                                    class="text-xs font-medium text-red-500 hover:text-red-700 mt-0.5 transition">
                                Hapus
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="space-y-4">
                <div>
                    <label for="pos_pelanggan" class="block text-xs font-medium text-slate-500 mb-1.5">Nama Pelanggan (opsional)</label>
                    <input type="text"
                           id="pos_pelanggan"
                           x-model="pelanggan"
                           placeholder="Pelanggan Umum"
                           class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <div>
                    <label for="pos_metode" class="block text-xs font-medium text-slate-500 mb-1.5">Metode Pembayaran</label>
                    <select id="pos_metode"
                            x-model="metodePembayaran"
                            class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        <option value="Tunai">Tunai</option>
                        <option value="Non Tunai">Non Tunai</option>
                    </select>
                </div>
            </div>

            <div class="border-t border-slate-100 my-4"></div>

            <div class="flex items-center justify-between mb-4">
                <span class="text-sm font-bold text-slate-900">Total Pembayaran</span>
                <span class="text-base font-bold text-blue-600" x-text="'Rp ' + formatRupiah(totalPembayaran)"></span>
            </div>

            <form x-ref="tunaiForm" action="{{ route('stok-keluar.store') }}" method="POST">
                @csrf
                <input type="hidden" name="pelanggan" :value="pelanggan">
                <input type="hidden" name="metode_pembayaran" :value="metodePembayaran">

                <template x-for="(item, idx) in cart" :key="item.barang_id">
                    <div>
                        <input type="hidden" :name="'items[' + idx + '][barang_id]'" :value="item.barang_id">
                        <input type="hidden" :name="'items[' + idx + '][jumlah_terjual]'" :value="item.jumlah_terjual">
                        <input type="hidden" :name="'items[' + idx + '][diskon]'" :value="item.diskon">
                    </div>
                </template>

                <button type="button"
                        @click="handleSaveClick()"
                        :disabled="cart.length === 0 || isSubmitting"
                        :class="(cart.length === 0 || isSubmitting) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-blue-700'"
                        class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-xl shadow-sm shadow-blue-600/20 transition">
                    <span x-text="isSubmitting ? 'Memproses...' : 'Simpan Penjualan'"></span>
                </button>
            </form>
        </div>
    </div>

    {{-- Bottom Card: Histori Transaksi Penjualan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-6 pb-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Histori Transaksi Penjualan</h2>

            <form action="{{ route('stok-keluar.index') }}" method="GET" class="mt-4 flex flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <x-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nomor transaksi atau pelanggan..."
                           class="w-full pl-10 pr-3.5 py-2 text-sm text-slate-700 placeholder-slate-400 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <input type="date"
                       name="tanggal"
                       value="{{ request('tanggal') }}"
                       onchange="this.form.submit()"
                       class="py-2 px-3.5 text-sm text-slate-700 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">

                <select name="metode"
                        onchange="this.form.submit()"
                        class="py-2 pl-3.5 pr-9 text-sm text-slate-700 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    <option value="">Semua metode</option>
                    <option value="Tunai" {{ request('metode') === 'Tunai' ? 'selected' : '' }}>Tunai</option>
                    <option value="Non Tunai" {{ request('metode') === 'Non Tunai' ? 'selected' : '' }}>Non Tunai</option>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="px-5 py-3.5 whitespace-nowrap">Nomor Transaksi</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Tanggal &amp; Waktu</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Kasir</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Pelanggan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Total</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Metode</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($stockOuts as $item)
                        @php
                            $statusRaw = strtolower($item->status_pembayaran ?? 'lunas');
                            if ($statusRaw === 'lunas') {
                                $statusLabel = 'Lunas';
                                $statusClass = 'bg-emerald-50 text-emerald-700';
                            } elseif ($statusRaw === 'dibatalkan') {
                                $statusLabel = 'Dibatalkan';
                                $statusClass = 'bg-red-50 text-red-700';
                            } else {
                                $statusLabel = 'Pending';
                                $statusClass = 'bg-amber-50 text-amber-700';
                            }
                            $itemsForInvoice = ($invoiceItems[$item->invoice_number] ?? collect())->map(fn ($row) => [
                                'nama' => $row->product_name_snapshot,
                                'qty' => $row->jumlah_terjual,
                                'satuan' => $row->satuan ?? 'Pcs',
                                'total' => (int) $row->total_harga,
                            ])->values();
                            $detailPayload = [
                                'invoice' => $item->invoice_number,
                                'tanggal' => \Carbon\Carbon::parse($item->created_at)->format('Y-m-d H:i'),
                                'kasir' => $item->user?->name ?? '-',
                                'pelanggan' => $item->pelanggan ?? 'Pelanggan Umum',
                                'metode' => $item->metode_pembayaran ?? 'Tunai',
                                'status' => $statusLabel,
                                'status_raw' => $statusRaw,
                                'payment_token' => $item->payment_token,
                                'total' => (int) $item->grand_total,
                                'items' => $itemsForInvoice,
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-blue-600">
                                {{ $item->invoice_number }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ \Carbon\Carbon::parse($item->created_at)->format('Y-m-d H:i') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->user?->name ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->pelanggan ?? 'Pelanggan Umum' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-bold text-slate-900">
                                Rp {{ number_format($item->grand_total, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->metode_pembayaran ?? 'Tunai' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <button type="button"
                                            @click="selectedDetail = {{ json_encode($detailPayload) }}; showDetailModal = true"
                                            class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition">
                                        Detail
                                    </button>
                                    <a href="{{ route('stok-keluar.show', $item->invoice_number) }}"
                                       class="text-xs font-medium text-slate-600 hover:text-slate-900 transition">
                                        Cetak Struk
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-sm text-slate-400">
                                Belum ada data transaksi penjualan
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($stockOuts->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $stockOuts->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Konfirmasi Pembayaran Tunai --}}
    <div x-show="showTunaiModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div class="fixed inset-0 bg-slate-900/50 transition-opacity" aria-hidden="true" @click="showTunaiModal = false"></div>

            <div class="relative z-10 w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200/80 p-6">
                <div class="flex items-start gap-3">
                    <div class="h-10 w-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <x-icon name="alert" class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Konfirmasi Pembayaran Tunai</h3>
                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                            Pastikan Anda sudah menerima uang tunai sebesar
                            <span class="font-bold text-slate-900" x-text="'Rp ' + formatRupiah(totalPembayaran)"></span>
                            dari pelanggan sebelum menyimpan pembayaran.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 mt-6">
                    <button type="button"
                            @click="showTunaiModal = false"
                            class="px-4 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                        Batal
                    </button>
                    <button type="button"
                            @click="confirmTunaiSubmit()"
                            class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                        Ya, Uang Sudah Diterima
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Detail Penjualan --}}
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div class="fixed inset-0 bg-slate-900/50 transition-opacity" aria-hidden="true" @click="showDetailModal = false"></div>

            <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Detail Transaksi Penjualan</h3>
                        <p class="text-xs text-blue-600 font-semibold mt-0.5" x-text="selectedDetail?.invoice"></p>
                    </div>
                    <button type="button" @click="showDetailModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Tanggal</span>
                        <span class="font-medium text-slate-800" x-text="selectedDetail?.tanggal"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Kasir</span>
                        <span class="font-medium text-slate-800" x-text="selectedDetail?.kasir"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Pelanggan</span>
                        <span class="font-medium text-slate-800" x-text="selectedDetail?.pelanggan"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Metode / Status</span>
                        <span class="font-medium text-slate-800" x-text="(selectedDetail?.metode ?? '') + ' · ' + (selectedDetail?.status ?? '')"></span>
                    </div>

                    <div class="border-t border-slate-100 pt-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Daftar Barang</p>
                        <div class="space-y-2">
                            <template x-for="(it, i) in (selectedDetail?.items || [])" :key="i">
                                <div class="flex justify-between text-xs">
                                    <span class="text-slate-700" x-text="it.nama + ' (' + it.qty + ' ' + it.satuan + ')'"></span>
                                    <span class="font-semibold text-slate-900" x-text="'Rp ' + formatRupiah(it.total)"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex justify-between border-t border-slate-100 pt-3">
                        <span class="font-bold text-slate-900">Total Pembayaran</span>
                        <span class="font-bold text-blue-600" x-text="'Rp ' + formatRupiah(selectedDetail?.total)"></span>
                    </div>
                </div>

                <div class="px-6 py-3 bg-slate-50 flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-100">
                    <template x-if="selectedDetail?.status_raw === 'pending'">
                        <div class="flex items-center gap-2.5 mr-auto">
                            <form :action="'{{ url('/stok-keluar') }}/' + encodeURIComponent(selectedDetail?.invoice || '') + '/cancel'"
                                  method="POST"
                                  onsubmit="return confirm('Yakin ingin membatalkan transaksi ini?')">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="px-4 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl transition">
                                    Batalkan
                                </button>
                            </form>

                            <button type="button"
                                    x-show="selectedDetail?.payment_token"
                                    @click="
                                        if (window.snap && selectedDetail?.payment_token) {
                                            showDetailModal = false;
                                            window.snap.pay(selectedDetail.payment_token, {
                                                onSuccess: () => { window.location.href = '{{ route('payment.success') }}?order_id=' + encodeURIComponent(selectedDetail.invoice); },
                                                onPending: () => { window.location.reload(); },
                                                onError: () => { window.location.href = '{{ route('payment.failed') }}'; },
                                                onClose: () => { window.location.reload(); }
                                            });
                                        } else {
                                            window.location.href = '{{ url('/stok-keluar') }}/' + encodeURIComponent(selectedDetail?.invoice || '');
                                        }
                                    "
                                    class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                                Bayar Sekarang
                            </button>
                        </div>
                    </template>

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

@push('scripts')
    <script type="text/javascript"
            src="https://app.sandbox.midtrans.com/snap/snap.js"
            data-client-key="{{ config('services.midtrans.client_key') }}"></script>
@endpush
@endsection
