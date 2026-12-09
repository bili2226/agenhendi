@php $user = Auth::user(); @endphp

<header class="sticky top-0 z-20 h-20 bg-white/90 backdrop-blur border-b border-slate-200 flex items-center justify-between px-4 lg:px-6">
    <div class="flex items-center gap-3">
        <button @click="sidebar = true" class="lg:hidden text-slate-500" aria-label="Buka menu">
            <x-icon name="menu" class="w-6 h-6" />
        </button>
        <div class="leading-snug">
            <p class="text-base font-semibold text-slate-900">Sistem Manajemen Persediaan</p>
            <p class="text-xs text-slate-400">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
        </div>
    </div>

    <div class="flex items-center gap-4">
        {{-- Notifikasi --}}
        <div class="relative" x-data="{ notifOpen: false }" @click.outside="notifOpen = false">
            <button type="button" @click="notifOpen = !notifOpen"
                    class="relative text-slate-500 hover:text-slate-700 p-1" aria-label="Notifikasi">
                <x-icon name="bell" class="w-5 h-5" />
                @if (($topbarNotifications ?? collect())->count() > 0)
                    <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                        {{ $topbarNotifications->count() }}
                    </span>
                @endif
            </button>

            <div x-show="notifOpen" x-cloak x-transition
                 class="absolute right-0 mt-3 w-80 rounded-2xl bg-white border border-slate-200 shadow-xl overflow-hidden z-30">
                <div class="border-b border-slate-100 px-4 py-3 flex items-center justify-between">
                    <p class="text-xs font-bold text-slate-900">Notifikasi Sistem</p>
                    <span class="text-[11px] text-slate-400">{{ ($topbarNotifications ?? collect())->count() }} info</span>
                </div>

                <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                    @forelse ($topbarNotifications ?? [] as $notif)
                        @php
                            $dotColor = match($notif['type']) {
                                'danger' => 'bg-red-500',
                                'warning' => 'bg-amber-500',
                                'success' => 'bg-emerald-500',
                                default => 'bg-blue-500',
                            };
                        @endphp
                        <a href="{{ $notif['url'] }}" class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 transition">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $dotColor }}"></span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-slate-800">{{ $notif['title'] }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $notif['desc'] }}</p>
                            </div>
                        </a>
                    @empty
                        <div class="px-4 py-6 text-center text-xs text-slate-400">
                            Semua kondisi stok dan kedaluwarsa aman.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="h-8 w-px bg-slate-200"></div>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button @click="open = !open" class="flex items-center gap-3">
                <div class="text-right leading-tight hidden sm:block">
                    <p class="text-xs font-semibold text-slate-900">{{ $user->name }}</p>
                    <p class="text-[10px] text-slate-400 capitalize">{{ $user->role }}</p>
                </div>
                @if ($user->avatar)
                    <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}"
                         class="h-9 w-9 rounded-full object-cover border border-slate-200">
                @else
                    <div class="h-9 w-9 rounded-full bg-gradient-to-br from-blue-600 to-cyan-400 text-white text-sm font-bold flex items-center justify-center">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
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