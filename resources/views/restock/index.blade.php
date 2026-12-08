@extends('layouts.app')

@section('title', 'Restock Gudang ke Toko')

@section('content')
<div class="space-y-5" x-data="restockPage()">
    {{-- Header --}}
    <div>
        <h1 class="text-xl font-bold text-slate-900">Restock Gudang ke Toko</h1>
        <p class="text-sm text-slate-500 mt-0.5">Pindahkan stok sesuai satuan barang dengan rekomendasi batch FEFO.</p>
    </div>

    {{-- Perhatian Banner --}}
    <div class="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <svg class="w-5 h-5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
        </svg>
        <p><span class="font-semibold">Perhatian:</span> Stok hanya berubah setelah rekomendasi FEFO dikonfirmasi.</p>
    </div>

    {{-- Barang yang Perlu Direstock --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Barang yang Perlu Direstock</h2>
                <p class="text-xs text-slate-500 mt-0.5">Stok Toko di bawah batas minimum dan stok Gudang masih tersedia.</p>
            </div>
            <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 border border-amber-200">
                {{ $lowStockVariants->count() }} barang
            </span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($lowStockVariants as $item)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 px-5 py-4 hover:bg-slate-50/60 transition">
                    <div class="flex items-start gap-3.5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 border border-amber-100 text-amber-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-slate-900">
                                    {{ $item['kode_barang'] }} · {{ $item['nama_barang'] }}
                                </span>
                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                    {{ $item['satuan'] }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                Toko {{ $item['stok_toko'] }} · Minimum {{ $item['stok_minimum'] }} · Gudang {{ $item['stok_gudang'] }} {{ $item['satuan'] }}
                            </p>
                            <p class="text-xs font-semibold text-amber-700 mt-1">
                                Disarankan restock {{ $item['disarankan_restock'] }} {{ $item['satuan'] }}
                            </p>
                        </div>
                    </div>

                    <button type="button"
                            @click="selectVariant('{{ $item['key'] }}', {{ $item['disarankan_restock'] }})"
                            class="shrink-0 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 hover:border-slate-300 transition">
                        Pilih Barang
                    </button>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-sm text-slate-500">
                    Semua stok toko saat ini berada di atas batas minimum.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Bottom Grid: Permintaan Pemindahan & Rekomendasi Batch FEFO --}}
    <div id="form-pemindahan" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Left: Permintaan Pemindahan --}}
        <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-bold text-slate-900">Permintaan Pemindahan</h2>
            <p class="text-xs text-slate-500 mt-0.5">Pilih varian barang dan jumlah yang dibutuhkan Toko.</p>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Barang</label>
                    <select x-model="selectedKey" @change="onVariantChange()"
                            class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                        <option value="">-- Pilih Barang --</option>
                        <template x-for="v in variants" :key="v.key">
                            <option :value="v.key" x-text="`${v.kode_barang} · ${v.nama_barang} (${v.satuan})`"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Jumlah yang dibutuhkan (<span x-text="currentVariant ? currentVariant.satuan : 'Satuan'"></span>)
                    </label>
                    <input type="number" min="1" :max="currentVariant ? currentVariant.stok_gudang : 1"
                           x-model.number="requestedQty"
                           @input="resetProposal()"
                           placeholder="Masukkan jumlah"
                           class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                        <p class="text-[11px] font-medium text-slate-500">Tersedia di Gudang</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">
                            <span x-text="currentVariant ? currentVariant.stok_gudang : 0"></span>
                            <span class="text-xs font-medium text-slate-500" x-text="currentVariant ? currentVariant.satuan : ''"></span>
                        </p>
                    </div>
                    <div class="rounded-xl bg-blue-50/70 p-3.5 border border-blue-100">
                        <p class="text-[11px] font-medium text-blue-600">Tersedia di Toko</p>
                        <p class="mt-1 text-lg font-bold text-blue-700">
                            <span x-text="currentVariant ? currentVariant.stok_toko : 0"></span>
                            <span class="text-xs font-medium text-blue-500" x-text="currentVariant ? currentVariant.satuan : ''"></span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <button type="button"
                            @click="proposeFefo()"
                            :disabled="!canPropose"
                            class="rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition">
                        Ajukan Rekomendasi
                    </button>
                    <button type="button"
                            @click="resetProposal()"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Tolak Rekomendasi
                    </button>
                </div>
            </div>
        </div>

        {{-- Right: Rekomendasi Batch FEFO --}}
        <div class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Rekomendasi Batch FEFO</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Batch dengan tanggal kedaluwarsa terdekat diprioritaskan.</p>
                </div>
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold border"
                      :class="isProposed ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                      x-text="isProposed ? 'Siap Dikonfirmasi' : 'Belum Diajukan'">
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3">Prioritas</th>
                            <th class="px-5 py-3">Kode Batch</th>
                            <th class="px-5 py-3">Kedaluwarsa</th>
                            <th class="px-5 py-3">Stok Gudang</th>
                            <th class="px-5 py-3">Dipindahkan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="!isProposed || allocations.length === 0">
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-xs text-slate-400">
                                    Pilih barang, masukkan jumlah, lalu klik <span class="font-semibold text-slate-600">Ajukan Rekomendasi</span> untuk melihat batch FEFO.
                                </td>
                            </tr>
                        </template>
                        <template x-for="row in allocations" :key="row.id">
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold"
                                          :class="row.prioritas === 1 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700'"
                                          x-text="`#${row.prioritas}`">
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-slate-900" x-text="row.kode_batch"></td>
                                <td class="px-5 py-3.5 text-slate-600" x-text="row.kedaluwarsa"></td>
                                <td class="px-5 py-3.5 text-slate-600" x-text="`${row.stok_gudang} ${currentVariant.satuan}`"></td>
                                <td class="px-5 py-3.5 font-bold text-blue-600" x-text="`${row.qty} ${currentVariant.satuan}`"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 bg-slate-50/40">
                <p class="text-xs text-slate-600">
                    Direkomendasikan <span class="font-bold text-slate-900" x-text="totalAllocated"></span>
                    dari <span class="font-bold text-slate-900" x-text="requestedQty || 0"></span>
                    <span x-text="currentVariant ? currentVariant.satuan : ''"></span>
                </p>

                <form method="POST" action="{{ route('restock.confirm') }}">
                    @csrf
                    <input type="hidden" name="barang_id" :value="currentVariant ? currentVariant.barang_id : ''">
                    <input type="hidden" name="satuan" :value="currentVariant ? currentVariant.satuan : ''">
                    <input type="hidden" name="jumlah" :value="totalAllocated">
                    <template x-for="(row, idx) in allocations" :key="row.id">
                        <div>
                            <input type="hidden" :name="`allocations[${idx}][id]`" :value="row.id">
                            <input type="hidden" :name="`allocations[${idx}][qty]`" :value="row.qty">
                        </div>
                    </template>

                    <button type="submit"
                            :disabled="!isProposed || totalAllocated <= 0"
                            class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 disabled:opacity-40 disabled:cursor-not-allowed transition">
                        Konfirmasi Pemindahan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function restockPage() {
    const variants = @json($variants);
    const defaultVariant = variants.find(v => v.perlu_restock) || variants[0] || null;

    return {
        variants: variants,
        selectedKey: defaultVariant ? defaultVariant.key : '',
        requestedQty: defaultVariant && defaultVariant.disarankan_restock > 0 ? defaultVariant.disarankan_restock : '',
        isProposed: false,
        allocations: [],

        get currentVariant() {
            return this.variants.find(v => v.key === this.selectedKey) || null;
        },

        get canPropose() {
            return this.currentVariant && this.requestedQty > 0 && this.currentVariant.stok_gudang > 0;
        },

        get totalAllocated() {
            return this.allocations.reduce((sum, item) => sum + item.qty, 0);
        },

        selectVariant(key, suggestedQty) {
            this.selectedKey = key;
            this.requestedQty = suggestedQty > 0 ? suggestedQty : 1;
            this.resetProposal();
            document.getElementById('form-pemindahan')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

        onVariantChange() {
            if (this.currentVariant && this.currentVariant.disarankan_restock > 0) {
                this.requestedQty = this.currentVariant.disarankan_restock;
            } else {
                this.requestedQty = '';
            }
            this.resetProposal();
        },

        proposeFefo() {
            if (!this.canPropose) return;

            let remaining = Math.min(Number(this.requestedQty), this.currentVariant.stok_gudang);
            const result = [];

            for (const batch of this.currentVariant.batches) {
                if (remaining <= 0) break;
                const take = Math.min(batch.stok_gudang, remaining);
                if (take > 0) {
                    result.push({
                        id: batch.id,
                        prioritas: batch.prioritas,
                        kode_batch: batch.kode_batch,
                        kedaluwarsa: batch.kedaluwarsa,
                        stok_gudang: batch.stok_gudang,
                        qty: take,
                    });
                    remaining -= take;
                }
            }

            this.allocations = result;
            this.isProposed = true;
        },

        resetProposal() {
            this.isProposed = false;
            this.allocations = [];
        }
    };
}
</script>
@endpush
@endsection
