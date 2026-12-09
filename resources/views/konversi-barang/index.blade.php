@extends('layouts.app')

@section('title', 'Konversi Barang')

@section('content')
@php
    $firstBarang = $barangs->first();
    $firstBarangId = old('barang_id', $firstBarang?->id ?? '');
@endphp

<div x-data="{
    barangs: {{ json_encode($barangs->map(fn($b) => [
        'id' => $b->id,
        'kode' => $b->kode_barang ?? 'BRG-'.str_pad($b->id, 3, '0', STR_PAD_LEFT),
        'nama' => $b->nama_barang,
        'satuan' => ucfirst(strtolower($b->satuan ?? 'Pcs')),
        'stok' => (int) ($b->stok ?? 0),
        'stok_gudang' => (int) ($b->stok_gudang ?? 0),
        'harga_beli' => (float) ($b->harga_beli ?? 100000),
    ])->values()) }},
    barangId: '{{ $firstBarangId }}',
    jumlahAsal: {{ (int) old('jumlah_asal', 1) }},
    satuanAsal: '{{ old('satuan_asal', ucfirst(strtolower($firstBarang?->satuan ?? 'Dus'))) }}',
    isiPerKemasan: {{ (int) old('isi_per_kemasan', 40) }},
    satuanHasil: '{{ old('satuan_hasil', 'Pcs') }}',
    marginPersen: {{ (float) old('margin_persen', 20) }},
    hargaFinal: {{ (int) old('harga_final', 3000) }},
    createNewTarget: false,
    showConfirmNewModal: false,
    showDetailModal: false,
    selectedItem: null,
    get currentBarang() {
        return this.barangs.find(b => String(b.id) === String(this.barangId)) || { nama: '-', satuan: 'Pcs', stok: 0, harga_beli: 100000 };
    },
    get targetBarangMatch() {
        const nama = (this.currentBarang.nama || '').toLowerCase();
        const targetSatuan = (this.satuanHasil || '').toLowerCase();
        return this.barangs.find(b => b.nama.toLowerCase() === nama && b.satuan.toLowerCase() === targetSatuan) || null;
    },
    get totalHasil() {
        return (Number(this.jumlahAsal) || 0) * (Number(this.isiPerKemasan) || 0);
    },
    get hargaBeliKemasan() {
        return Number(this.currentBarang.harga_beli) || 0;
    },
    get modalPerSatuan() {
        const isi = Number(this.isiPerKemasan) || 0;
        return isi > 0 ? Math.round(this.hargaBeliKemasan / isi) : 0;
    },
    get hargaRekomendasi() {
        return Math.round(this.modalPerSatuan * (1 + ((Number(this.marginPersen) || 0) / 100)));
    },
    onBarangChange() {
        this.satuanAsal = this.currentBarang.satuan || 'Pcs';
        this.syncHargaFinal();
    },
    syncHargaFinal() {
        this.hargaFinal = this.hargaRekomendasi;
    },
    submitKonversi(formEl) {
        if (!this.targetBarangMatch && !this.createNewTarget) {
            this.showConfirmNewModal = true;
            return;
        }
        formEl.submit();
    },
    confirmAndSubmit() {
        this.createNewTarget = true;
        this.showConfirmNewModal = false;
        this.$nextTick(() => {
            this.$refs.konversiForm.submit();
        });
    },
    formatRupiah(val) {
        return new Intl.NumberFormat('id-ID').format(Math.round(Number(val) || 0));
    }
}" x-init="onBarangChange()">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Konversi Barang</h1>
            <p class="text-sm text-slate-500 mt-1">Ubah stok kemasan besar menjadi satuan eceran secara terkendali.</p>
        </div>

        <span class="inline-flex items-center self-start sm:self-auto px-3 py-1.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-600">
            {{ $nextNomor }}
        </span>
    </div>

    {{-- Top Form (Left Form + Right Price Recommendation) --}}
    <form x-ref="konversiForm"
          action="{{ route('konversi-barang.store') }}"
          method="POST"
          @submit.prevent="submitKonversi($el)">
        @csrf
        <input type="hidden" name="create_new_target" :value="createNewTarget ? 1 : 0">

        <div class="grid grid-cols-1 lg:grid-cols-[1.45fr_1fr] gap-6 mb-6 items-start">
            {{-- Left Card: Form Konversi Barang --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                <div class="mb-5">
                    <h2 class="text-base font-bold text-slate-900">Form Konversi Barang</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Tanggal konversi {{ now()->format('Y-m-d') }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="barang_id" class="block text-xs font-medium text-slate-500 mb-1.5">Pilih Barang</label>
                        <select id="barang_id"
                                name="barang_id"
                                x-model="barangId"
                                @change="onBarangChange()"
                                required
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
                        <label for="jumlah_asal" class="block text-xs font-medium text-slate-500 mb-1.5">Jumlah Kemasan yang Dikonversi</label>
                        <input type="number"
                               id="jumlah_asal"
                               name="jumlah_asal"
                               min="1"
                               x-model.number="jumlahAsal"
                               required
                               class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    </div>

                    <div>
                        <label for="satuan_asal" class="block text-xs font-medium text-slate-500 mb-1.5">Satuan Asal</label>
                        <input type="text"
                               id="satuan_asal"
                               name="satuan_asal"
                               x-model="satuanAsal"
                               readonly
                               required
                               class="w-full px-3.5 py-2.5 text-sm font-medium text-slate-700 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none cursor-not-allowed">
                    </div>

                    <div>
                        <label for="isi_per_kemasan" class="block text-xs font-medium text-slate-500 mb-1.5">Jumlah Isi per Kemasan</label>
                        <input type="number"
                               id="isi_per_kemasan"
                               name="isi_per_kemasan"
                               min="1"
                               x-model.number="isiPerKemasan"
                               @input="syncHargaFinal()"
                               required
                               class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    </div>

                    <div>
                        <label for="satuan_hasil" class="block text-xs font-medium text-slate-500 mb-1.5">Satuan Hasil Konversi</label>
                        <select id="satuan_hasil"
                                name="satuan_hasil"
                                x-model="satuanHasil"
                                required
                                class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @foreach ($satuans as $sat)
                                <option value="{{ $sat }}">{{ $sat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1.5">Total Hasil Konversi</label>
                        <div class="w-full px-3.5 py-2.5 text-sm font-bold text-blue-700 bg-blue-50/70 border border-blue-200 rounded-xl"
                             x-text="totalHasil + ' ' + satuanHasil">
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <label for="catatan" class="block text-xs font-medium text-slate-500 mb-1.5">Catatan (opsional)</label>
                    <textarea id="catatan"
                              name="catatan"
                              rows="3"
                              class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">{{ old('catatan') }}</textarea>
                </div>

                <div class="mt-4 rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-3 text-xs text-slate-600">
                    Stok tersedia di gudang: <span class="font-bold text-slate-900" x-text="(currentBarang.stok_gudang ?? currentBarang.stok) + ' ' + satuanAsal"></span>.
                    Setelah diproses, stok asal berkurang <span class="font-semibold" x-text="jumlahAsal + ' ' + satuanAsal"></span>.
                </div>

                {{-- Peringatan jika jumlah melebihi stok gudang --}}
                <div x-show="Number(jumlahAsal) > Number(currentBarang.stok_gudang ?? currentBarang.stok)" x-cloak
                     class="mt-3 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-red-700">
                    Peringatan: Jumlah kemasan yang dikonversi (<span x-text="jumlahAsal + ' ' + satuanAsal"></span>) melebihi stok gudang yang tersedia (<span x-text="(currentBarang.stok_gudang ?? currentBarang.stok) + ' ' + satuanAsal"></span>)!
                </div>

                {{-- Status Ketersediaan Barang + Satuan Hasil di Data Barang --}}
                <div x-show="targetBarangMatch" class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200/80 px-4 py-3 text-xs text-emerald-800">
                    Ditemukan di Data Barang:
                    <span class="font-bold" x-text="(targetBarangMatch?.kode ?? '') + ' · ' + (targetBarangMatch?.nama ?? '') + ' (' + (targetBarangMatch?.satuan ?? '') + ')'"></span>.
                    Stok akan otomatis bertambah <span class="font-bold" x-text="totalHasil + ' ' + satuanHasil"></span>.
                </div>

                <div x-show="!targetBarangMatch" class="mt-3 rounded-xl bg-amber-50 border border-amber-200/80 px-4 py-3 text-xs text-amber-800">
                    Barang <span class="font-bold" x-text="currentBarang.nama"></span> dengan satuan <span class="font-bold" x-text="satuanHasil"></span> tidak ada di Data Barang.
                    Saat disimpan, sistem akan menanyakan apakah ingin menambahkan data barang baru.
                </div>
            </div>

            {{-- Right Card: Rekomendasi Harga Jual --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                <h2 class="text-base font-bold text-slate-900 mb-4">Rekomendasi Harga Jual</h2>

                <div class="rounded-2xl bg-blue-50/60 border border-blue-100 p-4 space-y-2.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600" x-text="'Harga beli 1 ' + satuanAsal"></span>
                        <span class="font-bold text-slate-900" x-text="'Rp ' + formatRupiah(hargaBeliKemasan)"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600">Hasil konversi</span>
                        <span class="font-bold text-slate-900" x-text="totalHasil + ' ' + satuanHasil"></span>
                    </div>
                    <div class="border-t border-blue-100 pt-2.5 flex items-center justify-between">
                        <span class="font-semibold text-blue-700" x-text="'Modal per ' + satuanHasil"></span>
                        <span class="font-bold text-blue-700" x-text="'Rp ' + formatRupiah(modalPerSatuan)"></span>
                    </div>
                </div>

                <div class="mt-4">
                    <label for="margin_persen" class="block text-xs font-medium text-slate-500 mb-1.5">Margin Keuntungan (%)</label>
                    <input type="number"
                           id="margin_persen"
                           name="margin_persen"
                           min="0"
                           step="0.5"
                           x-model.number="marginPersen"
                           @input="syncHargaFinal()"
                           required
                           class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <div class="mt-4 rounded-xl bg-emerald-50 border border-emerald-200/80 px-4 py-3 flex items-center justify-between">
                    <span class="text-xs font-medium text-emerald-700">Harga rekomendasi</span>
                    <span class="text-sm font-bold text-emerald-700" x-text="'Rp ' + formatRupiah(hargaRekomendasi)"></span>
                </div>

                <div class="mt-4">
                    <label for="harga_final" class="block text-xs font-medium text-slate-500 mb-1.5" x-text="'Harga Jual Final per ' + satuanHasil"></label>
                    <input type="number"
                           id="harga_final"
                           name="harga_final"
                           min="0"
                           x-model.number="hargaFinal"
                           required
                           class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>

                <div class="mt-5">
                    <button type="submit"
                            class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                        Simpan Konversi
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- Bottom Card: Histori Konversi --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Histori Konversi</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="px-5 py-3.5 whitespace-nowrap">Nomor Konversi</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Tanggal</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Nama Barang</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Jumlah Asal</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Satuan Asal</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Jumlah Hasil</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Satuan Hasil</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Modal / Satuan</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Margin</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Harga Rekomendasi</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Harga Final</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($konversis as $item)
                        @php
                            $detailPayload = [
                                'nomor' => $item->nomor_konversi,
                                'tanggal' => $item->tanggal_konversi?->format('Y-m-d') ?? '-',
                                'barang' => $item->barang?->nama_barang ?? '-',
                                'jumlah_asal' => $item->jumlah_asal,
                                'satuan_asal' => $item->satuan_asal,
                                'isi_per_kemasan' => $item->isi_per_kemasan,
                                'jumlah_hasil' => $item->jumlah_hasil,
                                'satuan_hasil' => $item->satuan_hasil,
                                'modal' => (int) $item->modal_per_satuan,
                                'margin' => rtrim(rtrim(number_format($item->margin_persen, 2, '.', ''), '0'), '.'),
                                'rekomendasi' => (int) $item->harga_rekomendasi,
                                'final' => (int) $item->harga_final,
                                'catatan' => $item->catatan ?: '-',
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-blue-600">
                                {{ $item->nomor_konversi }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $item->tanggal_konversi?->format('Y-m-d') ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-slate-900">
                                {{ $item->barang?->nama_barang ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->jumlah_asal }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->satuan_asal }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->jumlah_hasil }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $item->satuan_hasil }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                Rp {{ number_format($item->modal_per_satuan, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ rtrim(rtrim(number_format($item->margin_persen, 2, '.', ''), '0'), '.') }}%
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                Rp {{ number_format($item->harga_rekomendasi, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-bold text-slate-900">
                                Rp {{ number_format($item->harga_final, 0, ',', '.') }}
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
                            <td colspan="12" class="px-5 py-12 text-center text-sm text-slate-400">
                                Belum ada histori konversi barang
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($konversis->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $konversis->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Detail Konversi --}}
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div class="fixed inset-0 bg-slate-900/50 transition-opacity" aria-hidden="true" @click="showDetailModal = false"></div>

            <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Detail Konversi Barang</h3>
                        <p class="text-xs text-blue-600 font-semibold mt-0.5" x-text="selectedItem?.nomor"></p>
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
                        <span class="text-slate-400">Nama Barang</span>
                        <span class="font-semibold text-slate-900" x-text="selectedItem?.barang"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Konversi</span>
                        <span class="font-medium text-slate-800" x-text="(selectedItem?.jumlah_asal ?? 0) + ' ' + (selectedItem?.satuan_asal ?? '') + ' → ' + (selectedItem?.jumlah_hasil ?? 0) + ' ' + (selectedItem?.satuan_hasil ?? '')"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Modal / Satuan</span>
                        <span class="font-medium text-slate-800" x-text="'Rp ' + formatRupiah(selectedItem?.modal)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Margin Keuntungan</span>
                        <span class="font-medium text-slate-800" x-text="(selectedItem?.margin ?? 0) + '%'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Harga Rekomendasi</span>
                        <span class="font-medium text-emerald-700" x-text="'Rp ' + formatRupiah(selectedItem?.rekomendasi)"></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-3">
                        <span class="font-bold text-slate-900">Harga Final</span>
                        <span class="font-bold text-blue-600" x-text="'Rp ' + formatRupiah(selectedItem?.final)"></span>
                    </div>
                    <div class="pt-1">
                        <span class="block text-slate-400 mb-1">Catatan</span>
                        <p class="text-slate-700 bg-slate-50 rounded-xl px-3.5 py-2.5 text-xs" x-text="selectedItem?.catatan"></p>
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

    {{-- Modal Konfirmasi Tambah Data Barang Baru --}}
    <div x-show="showConfirmNewModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div class="fixed inset-0 bg-slate-900/50 transition-opacity" aria-hidden="true" @click="showConfirmNewModal = false"></div>

            <div class="relative z-10 w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-start gap-3">
                        <div class="h-10 w-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                            <x-icon name="alert" class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Barang dengan Satuan Ini Belum Ada</h3>
                            <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                                Barang <span class="font-semibold text-slate-900" x-text="currentBarang.nama"></span> dengan satuan
                                <span class="font-semibold text-slate-900" x-text="satuanHasil"></span> tidak ada di Data Barang.
                                Apakah ingin menambahkan data baru?
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 mt-6">
                        <button type="button"
                                @click="showConfirmNewModal = false"
                                class="px-4 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button type="button"
                                @click="confirmAndSubmit()"
                                class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                            Ya, Tambah Data Baru
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
