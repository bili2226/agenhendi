<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk - {{ config('app.name', 'Inventory') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased bg-gradient-to-br from-blue-50 via-slate-50 to-cyan-100 flex items-center justify-center p-4 sm:p-8">

    <div class="w-full max-w-5xl bg-white rounded-[28px] shadow-2xl shadow-blue-900/10 overflow-hidden grid grid-cols-1 lg:grid-cols-[1.1fr_1fr]">

        {{-- ================= PANEL KIRI (BRANDING) ================= --}}
        <div class="hidden lg:flex flex-col p-12 text-white bg-gradient-to-br from-blue-700 via-blue-500 to-cyan-400">

            {{-- Logo --}}
            <div class="w-24 h-20 bg-white rounded-2xl flex items-center justify-center p-2">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="max-h-full max-w-full object-contain">
            </div>

            <div class="mt-16">
                <p class="text-xs font-semibold tracking-[0.3em] text-white/80 uppercase">
                    Inventory Management
                </p>

                <h2 class="mt-5 text-4xl font-bold leading-tight">
                    Kelola stok lebih akurat, aman, dan efisien.
                </h2>

                <p class="mt-5 text-[15px] leading-relaxed text-white/85 max-w-md">
                    Pantau setiap batch, lokasi Gudang dan Toko, transaksi, serta tanggal kedaluwarsa dalam satu sistem.
                </p>
            </div>

            {{-- Feature cards --}}
            <div class="mt-auto pt-10 grid grid-cols-2 gap-4">
                <div class="rounded-2xl bg-white/15 backdrop-blur-sm p-4 h-[88px] flex flex-col justify-between">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                    </svg>
                    <span class="text-sm font-semibold">Stok per Batch</span>
                </div>

                <div class="rounded-2xl bg-white/15 backdrop-blur-sm p-4 h-[88px] flex flex-col justify-between">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 16v-4m4 4V8m4 8v-6m4 6v-9" />
                    </svg>
                    <span class="text-sm font-semibold">Laporan Real-time</span>
                </div>
            </div>
        </div>

        {{-- ================= PANEL KANAN (FORM) ================= --}}
        <div class="flex flex-col justify-center px-8 py-12 sm:px-12 lg:px-12">

            {{-- Logo versi mobile (panel kiri disembunyikan) --}}
            <div class="lg:hidden mb-8">
                <div class="w-20 h-16 bg-white rounded-2xl border border-slate-200 flex items-center justify-center p-2">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="max-h-full max-w-full object-contain">
                </div>
            </div>

            <p class="text-sm font-semibold text-blue-600">Selamat datang kembali</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-900">Masuk ke sistem</h1>
            <p class="mt-2 text-sm text-slate-500">Gunakan akun Admin atau Kasir Anda.</p>

            {{-- Session status & alert bawaan --}}
            <x-auth-session-status class="mt-4" :status="session('status')" />
            <x-alert-success />
            <x-alert-error />

            <form method="POST" action="{{ route('login') }}" class="mt-8" x-data="{ show: false }">
                @csrf

                {{-- Username --}}
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700">Username</label>
                    <input
                        id="email"
                        type="text"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        class="mt-2 block w-full rounded-xl border border-slate-200 bg-white px-4 py-3.5 text-slate-900 placeholder-slate-400 shadow-sm
                               focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 focus:outline-none transition
                               @error('email') border-red-400 focus:border-red-500 focus:ring-red-500/15 @enderror">
                    @error('email')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="mt-5">
                    <label for="password" class="block text-sm font-semibold text-slate-700">Kata sandi</label>
                    <div class="relative mt-2">
                        <input
                            id="password"
                            :type="show ? 'text' : 'password'"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3.5 pr-12 text-slate-900 shadow-sm
                                   focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 focus:outline-none transition
                                   @error('password') border-red-400 focus:border-red-500 focus:ring-red-500/15 @enderror">

                        <button type="button" @click="show = !show"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-slate-600"
                                aria-label="Tampilkan/sembunyikan kata sandi">
                            {{-- mata terbuka --}}
                            <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            {{-- mata dicoret --}}
                            <svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Tombol --}}
                <button type="submit"
                        class="mt-7 w-full rounded-xl bg-blue-600 px-4 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-600/30
                               hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-500/30 active:scale-[0.99] transition">
                    Masuk
                </button>
            </form>

            {{-- Info akun demo (hapus saat production) --}}
            <div class="mt-6 rounded-xl bg-slate-50 px-4 py-3.5 text-xs text-slate-500">
                <span class="font-bold text-slate-800">Akun demo:</span>
                gunakan username <span class="font-semibold text-blue-600">admin</span>
                atau <span class="font-semibold text-blue-600">kasir</span>.
            </div>
        </div>
    </div>

</body>
</html>