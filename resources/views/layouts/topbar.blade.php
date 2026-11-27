@php $user = Auth::user(); @endphp

<header class="sticky top-0 z-20 h-16 bg-white/90 backdrop-blur border-b border-slate-200 flex items-center justify-between px-5 lg:px-8">
    <div class="flex items-center gap-3">
        <button @click="sidebar = true" class="lg:hidden text-slate-500" aria-label="Buka menu">
            <x-icon name="menu" class="w-6 h-6" />
        </button>
        <div class="leading-tight">
            <p class="text-sm font-semibold text-slate-900">Sistem Manajemen Persediaan</p>
            <p class="text-[11px] text-slate-400">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
        </div>
    </div>

    <div class="flex items-center gap-4">
        <button class="relative text-slate-500 hover:text-slate-700" aria-label="Notifikasi">
            <x-icon name="bell" class="w-5 h-5" />
            @if (($barangLowStock ?? collect())->count() > 0)
                <span class="absolute -top-0.5 -right-0.5 h-2 w-2 rounded-full bg-red-500"></span>
            @endif
        </button>

        <div class="h-8 w-px bg-slate-200"></div>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button @click="open = !open" class="flex items-center gap-3">
                <div class="text-right leading-tight hidden sm:block">
                    <p class="text-xs font-semibold text-slate-900">{{ $user->name }}</p>
                    <p class="text-[10px] text-slate-400 capitalize">{{ $user->role }}</p>
                </div>
                <div class="h-9 w-9 rounded-full bg-gradient-to-br from-blue-600 to-cyan-400 text-white text-sm font-bold flex items-center justify-center">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
            </button>

            <div x-show="open" x-cloak x-transition
                 class="absolute right-0 mt-3 w-44 rounded-xl bg-white border border-slate-200 shadow-lg py-1.5 text-sm">
                @if (Route::has('profile.edit'))
                    <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-slate-600 hover:bg-slate-50">Profil</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2 text-red-600 hover:bg-red-50">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</header>