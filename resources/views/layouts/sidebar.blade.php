@php
    $role = Auth::user()->role ?? 'kasir';
    $both = ['admin', 'kasir'];

    $menu = [
        ['items' => [
            ['Dashboard', 'grid', 'dashboard', 'dashboard', $both],
        ]],
        ['label' => 'Master Data', 'items' => [
            ['Data Barang', 'cube', 'barang.index', 'barang.*', ['admin']],
            ['Data Pemasok', 'truck', 'pemasok.index', 'pemasok.*', ['admin']],
            ['Manajemen Pengguna', 'users', 'users.index', 'users.*', ['admin']],
        ]],
        ['label' => 'Operasional', 'items' => [
            ['Transaksi Pembelian', 'cart', 'stok-masuk.index', 'stok-masuk.*', ['admin']],
            ['Konversi Barang', 'convert', 'konversi-barang.index', 'konversi-barang.*', ['admin']],
            ['Status Stok', 'store', 'lokasi.index', 'lokasi.*', ['admin']],
            ['Restock Gudang ke Toko', 'truck', 'restock.index', 'restock.*', ['admin']],
            ['Transaksi Penjualan', 'cart', 'stok-keluar.index', 'stok-keluar.*', $both],
        ]],
        ['label' => 'Kontrol Stok', 'items' => [
            ['Stok Opname', 'clipboard', 'stok-opname.index', 'stok-opname.*', ['admin']],
            ['Riwayat Perubahan Stok', 'clock', 'riwayat-stok.index', 'riwayat-stok.*', ['admin']],
        ]],
        ['label' => 'Laporan', 'items' => [
            ['Laporan Stok', 'clipboard', 'laporan.stok', 'laporan.stok', ['admin']],
            ['Laporan Penjualan', 'chart', 'laporan.penjualan', 'laporan.penjualan', $both],
            ['Laporan Kedaluwarsa', 'alert', 'laporan.kedaluwarsa', 'laporan.kedaluwarsa', ['admin']],
        ]],
    ];
@endphp

<aside class="fixed inset-y-0 left-0 z-40 w-60 bg-white border-r border-slate-200 flex flex-col transition-transform lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:shrink-0"
       :class="sidebar ? 'translate-x-0' : '-translate-x-full'">

    {{-- Brand --}}
    <div class="flex items-center gap-3 px-4 h-20 border-b border-slate-100 shrink-0">
        <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-9 w-auto object-contain">
        <div class="leading-tight">
            <p class="text-sm font-bold text-slate-900">Agen Hendi</p>
            <p class="text-[10px] uppercase tracking-wide text-slate-400">Inventory System</p>
        </div>
    </div>

    {{-- Menu --}}
    <nav id="sidebar-nav" class="flex-1 overflow-y-auto scroll-smooth px-3 py-4 space-y-4">
        @foreach ($menu as $group)
            @php $items = collect($group['items'])->filter(fn ($i) => in_array($role, $i[4])); @endphp
            @continue($items->isEmpty())

            <div>
                @isset($group['label'])
                    <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">{{ $group['label'] }}</p>
                @endisset

                <div class="space-y-0.5">
                    @foreach ($items as [$label, $icon, $route, $pattern])
                        @php
                            $active = request()->routeIs($pattern);
                            $href   = Route::has($route) ? route($route) : '#';
                        @endphp
                        <a href="{{ $href }}"
                           class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-medium transition
                                  {{ $active ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-100' }}">
                            <x-icon :name="$icon" class="w-[18px] h-[18px] shrink-0" />
                            <span class="truncate">{{ $label }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    {{-- Hak akses --}}
    <div class="m-3 rounded-xl bg-blue-50 px-3 py-2.5 shrink-0">
        <p class="text-[11px] font-bold text-blue-700">Hak akses aktif</p>
        <p class="text-[11px] text-blue-500">{{ $role === 'admin' ? 'Akses penuh sistem' : 'Akses kasir' }}</p>
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const nav = document.getElementById('sidebar-nav');
    if (!nav) return;

    const saved = sessionStorage.getItem('sidebar_scroll_top');
    if (saved !== null) {
        nav.scrollTop = parseInt(saved, 10) || 0;
    } else {
        const activeItem = nav.querySelector('a.bg-blue-600');
        if (activeItem) {
            activeItem.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    }

    nav.addEventListener('scroll', () => {
        sessionStorage.setItem('sidebar_scroll_top', nav.scrollTop);
    }, { passive: true });
});
</script>