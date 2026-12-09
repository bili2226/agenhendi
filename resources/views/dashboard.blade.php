@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="flex items-end justify-between mb-6">
        <div>
            <p class="text-xs font-medium text-blue-600">Ringkasan aktivitas</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">
                Selamat datang, {{ Str::of(Auth::user()->name)->explode(' ')->first() }}!
            </h1>
            <p class="text-xs text-slate-500">Pantau inventori dan operasional bisnis hari ini.</p>
        </div>
        <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-600">Sistem aktif</span>
    </div>

    @include('dashboard.partials.stat-cards')

    {{-- Filter Waktu Global untuk Semua Grafik --}}
    <form method="GET" action="{{ route('dashboard') }}"
          class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-sm">
        <div>
            <p class="text-xs font-bold text-slate-800">Filter Periode Grafik</p>
            <p class="text-[11px] text-slate-400">Berlaku untuk seluruh grafik & diagram di bawah.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="month" name="bulan_dari"
                   value="{{ request('bulan_dari', $startDate->format('Y-m')) }}"
                   class="rounded-xl border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-blue-500">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="month" name="bulan_sampai"
                   value="{{ request('bulan_sampai', $endDate->format('Y-m')) }}"
                   class="rounded-xl border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-blue-500">
            <button type="submit"
                    class="rounded-xl bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 transition">
                Terapkan
            </button>
            @if (request()->filled('bulan_dari') || request()->filled('bulan_sampai'))
                <a href="{{ route('dashboard') }}"
                   class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="mt-5 grid grid-cols-1 lg:grid-cols-3 gap-5">
        @include('dashboard.partials.sales-chart')
        @include('dashboard.partials.stock-alerts')
    </div>

    @include('dashboard.partials.analytics-charts')

    <div class="mt-5">
        @include('dashboard.partials.recent-sales')
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush