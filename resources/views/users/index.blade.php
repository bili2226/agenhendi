@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div x-data="{
    showCreateModal: {{ $errors->any() && !old('edit_user_id') ? 'true' : 'false' }},
    showEditModal: {{ $errors->any() && old('edit_user_id') ? 'true' : 'false' }},
    editUser: {
        id: '{{ old('edit_user_id', '') }}',
        name: '{{ old('name', '') }}',
        username: '{{ old('username', '') }}',
        email: '{{ old('email', '') }}',
        role: '{{ old('role', 'kasir') }}'
    },
    openEdit(user) {
        this.editUser = { ...user };
        this.showEditModal = true;
    }
}">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Manajemen Pengguna</h1>
            <p class="text-sm text-slate-500 mt-1">Atur pengguna, status akun, dan hak akses berdasarkan role.</p>
        </div>

        <button type="button"
                @click="showCreateModal = true"
                class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-4 py-2.5 rounded-xl shadow-sm shadow-blue-600/20 transition shrink-0">
            <x-icon name="plus" class="w-4 h-4" />
            <span>Tambah Pengguna</span>
        </button>
    </div>

    {{-- Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        {{-- Search Bar --}}
        <div class="p-4 sm:p-5 border-b border-slate-100">
            <form action="{{ route('users.index') }}" method="GET">
                <div class="relative w-full">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <x-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama atau username..."
                           class="w-full pl-10 pr-4 py-2.5 text-sm text-slate-700 placeholder-slate-400 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="px-6 py-3.5 whitespace-nowrap">Nama Pengguna</th>
                        <th class="px-6 py-3.5 whitespace-nowrap">Username</th>
                        <th class="px-6 py-3.5 whitespace-nowrap">Role</th>
                        <th class="px-6 py-3.5 whitespace-nowrap">Status Akun</th>
                        <th class="px-6 py-3.5 whitespace-nowrap">Hak Akses</th>
                        <th class="px-6 py-3.5 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($users as $user)
                        @php
                            $isAdmin = $user->role === 'admin';
                            $isActive = $user->is_active ?? true;
                            $username = $user->username ?: (strstr($user->email, '@', true) ?: $user->email);
                            $editPayload = [
                                'id' => $user->id,
                                'name' => $user->name,
                                'username' => $username,
                                'email' => $user->email,
                                'role' => $user->role,
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4 whitespace-nowrap font-semibold text-slate-900">
                                {{ $user->name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                                {{ $username }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $isAdmin ? 'bg-blue-50 text-blue-600' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $isActive ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                    {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                                {{ $isAdmin ? 'Seluruh fitur sistem' : 'Dashboard & Transaksi Penjualan' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-4">
                                    <button type="button"
                                            @click="openEdit({{ json_encode($editPayload) }})"
                                            class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition">
                                        Edit
                                    </button>

                                    <form action="{{ route('users.toggle-status', $user->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="text-xs font-medium {{ $isActive ? 'text-slate-600 hover:text-slate-900' : 'text-emerald-600 hover:text-emerald-800' }} transition">
                                            {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    @if (Auth::id() !== $user->id)
                                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="text-xs font-semibold text-red-600 hover:text-red-800 transition">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-400">
                                Belum ada data pengguna
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Tambah Pengguna --}}
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div class="fixed inset-0 bg-slate-900/50 transition-opacity" aria-hidden="true" @click="showCreateModal = false"></div>

            <div class="relative z-10 w-full max-w-xl bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                    <h3 class="text-lg font-bold text-slate-900">Tambah Pengguna Baru</h3>
                    <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 transition p-1 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form action="{{ route('users.store') }}" method="POST" class="p-6">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="create_name" class="block text-xs font-medium text-slate-500 mb-1.5">Nama Pengguna</label>
                            <input type="text" id="create_name" name="name" value="{{ old('name') }}" required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        </div>

                        <div>
                            <label for="create_username" class="block text-xs font-medium text-slate-500 mb-1.5">Username</label>
                            <input type="text" id="create_username" name="username" value="{{ old('username') }}" required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        </div>

                        <div>
                            <label for="create_email" class="block text-xs font-medium text-slate-500 mb-1.5">Email (opsional)</label>
                            <input type="email" id="create_email" name="email" value="{{ old('email') }}"
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        </div>

                        <div>
                            <label for="create_role" class="block text-xs font-medium text-slate-500 mb-1.5">Role</label>
                            <select id="create_role" name="role" required
                                    class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                                <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                                <option value="kasir" {{ old('role', 'kasir') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="create_password" class="block text-xs font-medium text-slate-500 mb-1.5">Password</label>
                            <input type="password" id="create_password" name="password" required minlength="8"
                                   placeholder="Minimal 8 karakter (huruf & angka)"
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                            <p class="mt-1 text-[11px] text-slate-400">Minimal 8 karakter, kombinasi huruf dan angka saja.</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 mt-6">
                        <button type="button" @click="showCreateModal = false"
                                class="px-4 py-2.5 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                            Simpan Pengguna
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Edit Pengguna --}}
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition>
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div class="fixed inset-0 bg-slate-900/50 transition-opacity" aria-hidden="true" @click="showEditModal = false"></div>

            <div class="relative z-10 w-full max-w-xl bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                    <h3 class="text-lg font-bold text-slate-900">Edit Pengguna</h3>
                    <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 transition p-1 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form :action="'{{ url('/users') }}/' + editUser.id" method="POST" class="p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_user_id" :value="editUser.id">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_name" class="block text-xs font-medium text-slate-500 mb-1.5">Nama Pengguna</label>
                            <input type="text" id="edit_name" name="name" x-model="editUser.name" required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        </div>

                        <div>
                            <label for="edit_username" class="block text-xs font-medium text-slate-500 mb-1.5">Username</label>
                            <input type="text" id="edit_username" name="username" x-model="editUser.username" required
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        </div>

                        <div>
                            <label for="edit_email" class="block text-xs font-medium text-slate-500 mb-1.5">Email</label>
                            <input type="email" id="edit_email" name="email" x-model="editUser.email"
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        </div>

                        <div>
                            <label for="edit_role" class="block text-xs font-medium text-slate-500 mb-1.5">Role</label>
                            <select id="edit_role" name="role" x-model="editUser.role" required
                                    class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                                <option value="admin">Admin</option>
                                <option value="kasir">Kasir</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="edit_password" class="block text-xs font-medium text-slate-500 mb-1.5">Password Baru (opsional)</label>
                            <input type="password" id="edit_password" name="password" minlength="8" placeholder="Kosongkan jika tidak diubah"
                                   class="w-full px-3.5 py-2.5 text-sm text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                            <p class="mt-1 text-[11px] text-slate-400">Minimal 8 karakter, kombinasi huruf dan angka saja.</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 mt-6">
                        <button type="button" @click="showEditModal = false"
                                class="px-4 py-2.5 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-600/20 transition">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
