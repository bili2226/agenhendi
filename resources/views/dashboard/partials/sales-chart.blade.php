<div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 lg:col-span-2">
    <div class="flex items-start justify-between">
        <div>
            <h3 class="text-base font-bold text-slate-900">Grafik Penjualan</h3>
            <p class="text-[11px] text-slate-400">Penjualan 7 hari terakhir</p>
        </div>
        @isset($persenPenjualan)
            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold
                         {{ $persenPenjualan >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}">
                {{ $persenPenjualan >= 0 ? '+' : '' }}{{ number_format($persenPenjualan, 1, ',', '.') }}%
            </span>
        @endisset
    </div>

    <div class="mt-4 h-64">
        <canvas id="revenueChart"></canvas>
    </div>
</div>

@push('scripts')
<script>
    const hariLabel = d => new Date(d).toLocaleDateString('id-ID', { weekday: 'short' });
    let harianData = @json($penjualanHarian ?? []);

    const ctx = document.getElementById('revenueChart').getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, 0, 256);
    grad.addColorStop(0, '#00c6f0');
    grad.addColorStop(1, '#0a5cff');

    const revChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: harianData.map(d => hariLabel(d.date)),
            datasets: [{
                label: 'Pendapatan',
                data: harianData.map(d => d.revenue),
                backgroundColor: grad,
                borderRadius: 8,
                maxBarThickness: 64,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: c => 'Rp ' + new Intl.NumberFormat('id-ID').format(c.parsed.y) } }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#94a3b8', font: { size: 11 } } },
                y: { display: false, beginAtZero: true }
            }
        }
    });

    // Refresh realtime tiap 60 detik
    setInterval(() => {
        fetch(`{{ route('dashboard') }}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                revChart.data.labels = data.penjualanHarian.map(d => hariLabel(d.date));
                revChart.data.datasets[0].data = data.penjualanHarian.map(d => d.revenue);
                revChart.update();
            })
            .catch(() => {});
    }, 60000);
</script>
@endpush