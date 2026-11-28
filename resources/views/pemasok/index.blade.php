@extends('layouts.app')

@section('title', 'Data Pemasok')

@section('content')
<div x-data="{ showCreateModal: {{ $errors->any() ? 'true' : 'false' }} }">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Data Pemasok</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola informasi supplier dan kontak pemasok barang.</p>
        </div>

        <button type="button"
                @click="showCreateModal = true"
                class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-4 py-2.5 rounded-xl shadow-sm shadow-blue-600/20 transition shrink-0">
            <x-icon name="plus" class="w-4 h-4" />
            <span>Tambah Pemasok</span>
        </button>
    </div>

    {{-- Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        {{-- Search Bar --}}
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <form action="{{ route('pemasok.index') }}" method="GET" class="flex flex-wrap items-center gap-3 flex-1">
                <div class="relative w-full sm:w-72">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <x-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama, alamat, atau no. HP..."
                           class="w-full pl-10 pr-3.5 py-2 text-sm text-slate-700 placeholder-slate-400 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>
            </form>

            <span class="text-sm text-slate-400 font-medium whitespace-nowrap">
                {{ $suppliers->total() }} pemasok
            </span>
        </div>

        {{-- Horizontally Scrollable Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="px-5 py-3.5 whitespace-nowrap">No</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Nama Pemasok</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Alamat</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">No. HP</th>
                        <th class="px-5 py-3.5 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($suppliers as $item)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 whitespace-nowrap text-slate-500 font-medium">
                                {{ $suppliers->firstItem() + $loop->index }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-slate-900">
                                {{ $item->nama_supplier }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $item->alamat ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $item->no_hp ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3.5">
                                    <a href="{{ route('pemasok.edit', $item->id) }}"
                                       title="Edit"
                                       class="text-blue-600 hover:text-blue-800 transition">
                                        <x-icon name="edit" class="w-4 h-4" />
                                    </a>

                                    <form action="{{ route('pemasok.destroy', $item->id) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus pemasok ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="text-xs font-medium text-red-500 hover:text-red-700 transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">
                                Belum ada data pemasok
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($suppliers->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Tambah Pemasok Baru --}}
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div class="fixed inset-0 bg-slate-900/50 transition-opacity" aria-hidden="true" @click="showCreateModal = false"></div>

            <div class="relative z-10 w-full max-w-2xl bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
                {{-- Header --}}
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                    <h3 class="text-lg font-bold text-slate-900">Tambah Pemasok Baru</h3>
                    <button type="button"
                            @click="showCreateModal = false"
                            class="text-slate-400 hover:text-slate-600 transition p-1 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Form --}}
                <form action="{{ route('pemasok.store') }}" method="POST" class="p-6">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="create_nama_supplier" class="block text-xs font-medium text-slate-500 mb-1.5">Nama Pemasok</label>
                            <input type="text"
                                   id="create_nama_supplier"
                                   name="nama_supplier"
                                   value="{{ old('nama_supplier') }}"
                                   required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @error('nama_supplier')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="create_no_hp" class="block text-xs font-medium text-slate-500 mb-1.5">No. HP</label>
                            <input type="text"
                                   id="create_no_hp"
                                   name="no_hp"
                                   value="{{ old('no_hp') }}"
                                   required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @error('no_hp')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="create_alamat" class="block text-xs font-medium text-slate-500 mb-1.5">Alamat</label>
                            <input type="text"
                                   id="create_alamat"
                                   name="alamat"
                                   value="{{ old('alamat') }}"
                                   required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            @error('alamat')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 mt-6">
                        <button type="button"
                                @click="showCreateModal = false"
                                class="px-4 py-2.5 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                            Simpan Pemasok
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
