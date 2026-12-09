<div class="mt-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Penjualan per Kategori --}}
    <div class="lg:col-span-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">Penjualan per Kategori</h2>
            <p class="text-xs text-slate-500">Distribusi pendapatan berdasarkan kategori barang pada periode terpilih.</p>
        </div>
        <div class="h-64 flex items-center justify-center">
            <canvas id="chartKategori"></canvas>
        </div>
    </div>

    {{-- Produk Terlaris --}}
    <div class="lg:col-span-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">Produk Terlaris</h2>
            <p class="text-xs text-slate-500">5 produk dengan jumlah penjualan terbanyak pada periode terpilih.</p>
        </div>
        <div class="h-64">
            <canvas id="chartProdukTerlaris"></canvas>
        </div>
    </div>
</div>

<div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="mb-4">
        <h2 class="text-base font-bold text-slate-900">Perbandingan Stok Gudang vs Toko</h2>
        <p class="text-xs text-slate-500">6 barang dengan total stok terbanyak di Gudang dan Toko.</p>
    </div>
    <div class="h-60">
        <canvas id="chartStokLokasi"></canvas>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const trenData = @json($trenBulanan);
    const katData = @json($penjualanKategori);
    const topData = @json($produkTerlaris);
    const stokData = @json($stokLokasi);

    const chartTren = new Chart(document.getElementById('chartTrenBulanan'), {
        type: 'line',
        data: {
            labels: trenData.map(d => d.label),
            datasets: [
                {
                    label: 'Penjualan (Rp)',
                    data: trenData.map(d => d.penjualan),
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.12)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                },
                {
                    label: 'Pembelian (Rp)',
                    data: trenData.map(d => d.pembelian),
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.08)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: val => 'Rp ' + Number(val).toLocaleString('id-ID') }
                }
            }
        }
    });

    const chartKat = new Chart(document.getElementById('chartKategori'), {
        type: 'doughnut',
        data: {
            labels: katData.map(d => d.kategori),
            datasets: [{
                data: katData.map(d => d.total),
                backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    const chartTop = new Chart(document.getElementById('chartProdukTerlaris'), {
        type: 'bar',
        data: {
            labels: topData.map(d => d.nama),
            datasets: [{
                label: 'Jumlah Terjual',
                data: topData.map(d => d.qty),
                backgroundColor: '#2563eb',
                borderRadius: 6,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true } }
        }
    });

    const chartStok = new Chart(document.getElementById('chartStokLokasi'), {
        type: 'bar',
        data: {
            labels: stokData.map(d => d.nama),
            datasets: [
                {
                    label: 'Stok Gudang',
                    data: stokData.map(d => d.gudang),
                    backgroundColor: '#3b82f6',
                    borderRadius: 6,
                },
                {
                    label: 'Stok Toko',
                    data: stokData.map(d => d.toko),
                    backgroundColor: '#10b981',
                    borderRadius: 6,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });

    // Realtime auto-refresh setiap 30 detik sesuai filter tanggal aktif
    setInterval(async () => {
        try {
            const res = await fetch(`{{ route("dashboard") }}${window.location.search}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const json = await res.json();

            if (json.trenBulanan) {
                chartTren.data.labels = json.trenBulanan.map(d => d.label);
                chartTren.data.datasets[0].data = json.trenBulanan.map(d => d.penjualan);
                chartTren.data.datasets[1].data = json.trenBulanan.map(d => d.pembelian);
                chartTren.update();
            }
            if (json.penjualanKategori) {
                chartKat.data.labels = json.penjualanKategori.map(d => d.kategori);
                chartKat.data.datasets[0].data = json.penjualanKategori.map(d => d.total);
                chartKat.update();
            }
            if (json.produkTerlaris) {
                chartTop.data.labels = json.produkTerlaris.map(d => d.nama);
                chartTop.data.datasets[0].data = json.produkTerlaris.map(d => d.qty);
                chartTop.update();
            }
            if (json.stokLokasi) {
                chartStok.data.labels = json.stokLokasi.map(d => d.nama);
                chartStok.data.datasets[0].data = json.stokLokasi.map(d => d.gudang);
                chartStok.data.datasets[1].data = json.stokLokasi.map(d => d.toko);
                chartStok.update();
            }
        } catch (e) {}
    }, 30000);
});
</script>
@endpush
