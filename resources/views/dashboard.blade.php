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

    <div class="mt-5 grid grid-cols-1 lg:grid-cols-3 gap-5">
        @include('dashboard.partials.sales-chart')
        @include('dashboard.partials.stock-alerts')
    </div>

    <div class="mt-5">
        @include('dashboard.partials.recent-sales')
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush