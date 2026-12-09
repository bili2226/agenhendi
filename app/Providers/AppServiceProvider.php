<?php

namespace App\Providers;

use App\Models\StockHistory;
use App\Models\StockIn;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.topbar', function ($view) {
            $notifications = collect();
            $today = now()->startOfDay();
            $threshold = now()->addDays(90)->endOfDay();

            $activeBatches = StockIn::with('barang')
                ->where(function ($q) {
                    $q->where('is_retur', false)->orWhereNull('is_retur');
                })
                ->whereHas('barang', fn ($q) => $q->where('row_status', 1))
                ->get();

            // 1. Barang Sudah Kedaluwarsa
            $expiredCount = $activeBatches->filter(fn ($b) => $b->sisa > 0 && $b->tanggal_kedaluwarsa && $b->tanggal_kedaluwarsa->lt($today))->count();
            if ($expiredCount > 0) {
                $notifications->push([
                    'title' => "{$expiredCount} batch sudah kedaluwarsa",
                    'desc' => 'Segera ajukan retur ke pemasok.',
                    'type' => 'danger',
                    'url' => route('laporan.kedaluwarsa', ['periode' => 'sudah']),
                ]);
            }

            // 2. Barang Mendekati Kedaluwarsa (<= 90 hari)
            $expiringCount = $activeBatches->filter(fn ($b) => $b->sisa > 0 && $b->tanggal_kedaluwarsa && $b->tanggal_kedaluwarsa->gte($today) && $b->tanggal_kedaluwarsa->lte($threshold))->count();
            if ($expiringCount > 0) {
                $notifications->push([
                    'title' => "{$expiringCount} batch mendekati kedaluwarsa",
                    'desc' => 'Prioritaskan penjualan (FEFO).',
                    'type' => 'warning',
                    'url' => route('laporan.kedaluwarsa', ['periode' => 'mendekati']),
                ]);
            }

            // 3. Stok Toko Menipis (Perlu Restock dari Gudang)
            $restockCount = $activeBatches->groupBy(fn ($b) => $b->barang_id . '|' . ($b->satuan ?: 'Pcs'))
                ->filter(function ($group) {
                    $min = (int) ($group->first()->barang?->stok_minimum ?? 5);
                    return (int) $group->sum('stok_toko') < $min && (int) $group->sum('stok_gudang') > 0;
                })->count();
            if ($restockCount > 0) {
                $notifications->push([
                    'title' => "{$restockCount} barang perlu restock ke Toko",
                    'desc' => 'Stok Toko di bawah batas minimum.',
                    'type' => 'info',
                    'url' => route('restock.index'),
                ]);
            }

            // 4. Retur Pemasok Berlangsung
            $returCount = StockIn::where('is_retur', true)
                ->where(function ($q) {
                    $q->whereNull('keterangan')->orWhere('keterangan', 'not like', 'RETUR_SELESAI|%');
                })->count();
            if ($returCount > 0) {
                $notifications->push([
                    'title' => "{$returCount} retur pemasok berlangsung",
                    'desc' => 'Menunggu konfirmasi barang pengganti.',
                    'type' => 'info',
                    'url' => route('laporan.kedaluwarsa'),
                ]);
            }

            // 5. Aktivitas Berhasil Terbaru (Pembelian, Penjualan, Restock, Opname, dll)
            $recentActivities = StockHistory::with('barang')->latest()->take(5)->get();
            foreach ($recentActivities as $act) {
                $label = match ($act->sumber) {
                    'pembelian' => 'Pembelian berhasil',
                    'penjualan' => 'Penjualan berhasil',
                    'restock' => 'Restock Gudang → Toko berhasil',
                    'opname' => 'Stok Opname berhasil',
                    'retur', 'retur_pengganti' => 'Retur barang diproses',
                    default => ucfirst($act->sumber) . ' berhasil',
                };
                $notifications->push([
                    'title' => "{$label}: " . ($act->barang?->nama_barang ?? 'Barang'),
                    'desc' => ($act->keterangan ?: $act->referensi) . ' · ' . $act->created_at->diffForHumans(),
                    'type' => 'success',
                    'url' => route('riwayat-stok.index'),
                ]);
            }

            $view->with('topbarNotifications', $notifications);
        });
    }
}
