<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\KonversiBarangController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StatusStokController;
use App\Http\Controllers\RestockController;
use App\Http\Controllers\StokOpnameController;
use App\Http\Controllers\RiwayatStokController;
use App\Http\Controllers\ProfileController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ✅ Data Barang
    Route::resource('/barang', BarangController::class);

    // ✅ Pemasok/Supplier
    Route::resource('/pemasok', SupplierController::class);

    // ✅ Manajemen Pengguna
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // ✅ Stok Masuk
    Route::resource('/stok-masuk', StockInController::class);

    // ✅ Konversi Barang
    Route::get('/konversi-barang', [KonversiBarangController::class, 'index'])->name('konversi-barang.index');
    Route::post('/konversi-barang', [KonversiBarangController::class, 'store'])->name('konversi-barang.store');

    // ✅ Status Stok
    Route::get('/status-stok', [StatusStokController::class, 'index'])->name('lokasi.index');

    // ✅ Restock Gudang ke Toko
    Route::get('/restock', [RestockController::class, 'index'])->name('restock.index');
    Route::post('/restock/confirm', [RestockController::class, 'confirm'])->name('restock.confirm');

    // ✅ Stok Opname
    Route::get('/stok-opname', [StokOpnameController::class, 'index'])->name('stok-opname.index');
    Route::post('/stok-opname', [StokOpnameController::class, 'store'])->name('stok-opname.store');

    // ✅ Riwayat Perubahan Stok
    Route::get('/riwayat-stok', [RiwayatStokController::class, 'index'])->name('riwayat-stok.index');

    // ✅ Profil Akun
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ✅ Stok Keluar (Penjualan) - Admin & Kasir
    Route::patch('/stok-keluar/{invoice}/cancel', [StockOutController::class, 'cancel'])->name('stok-keluar.cancel');
    Route::resource('/stok-keluar', StockOutController::class);

    // ✅ Laporan
    Route::prefix('/laporan')->group(function () {
        Route::get('/stok', [ReportController::class, 'stok'])->name('laporan.stok');
        Route::get('/stok/export/excel', [ReportController::class, 'exportStokExcel'])->name('laporan.stok.export-excel');
        Route::get('/stok/export/pdf', [ReportController::class, 'exportStokPdf'])->name('laporan.stok.export-pdf');
        
        Route::get('/penjualan', [ReportController::class, 'penjualan'])->name('laporan.penjualan');
        Route::get('/penjualan/export/excel', [ReportController::class, 'exportPenjualanExcel'])->name('laporan.penjualan.export-excel');
        Route::get('/penjualan/export/pdf', [ReportController::class, 'exportPenjualanPdf'])->name('laporan.penjualan.export-pdf');
        
        Route::get('/kedaluwarsa', [ReportController::class, 'kedaluwarsa'])->name('laporan.kedaluwarsa');
        Route::post('/kedaluwarsa/{stockIn}/retur', [ReportController::class, 'retur'])->name('laporan.kedaluwarsa.retur');
        Route::post('/kedaluwarsa/{stockIn}/konfirmasi-retur', [ReportController::class, 'konfirmasiRetur'])->name('laporan.kedaluwarsa.konfirmasi-retur');

        Route::get('/detail-stok/{barangId}', [ReportController::class, 'detailStok'])->name('laporan.detail-stok');
    });

});

require __DIR__.'/auth.php';
use App\Http\Controllers\ApiController;

Route::middleware(['auth'])->group(function () {
    // API Routes untuk AJAX
    Route::prefix('/api')->group(function () {
        Route::get('/barang/{id}', [ApiController::class, 'getBarang']);
    });
});

use App\Http\Controllers\PaymentController;

// Halaman status pembayaran
Route::get('/payment/success', [PaymentController::class, 'success'])->name('payment.success');
Route::get('/payment/failed', [PaymentController::class, 'failed'])->name('payment.failed');

// Webhook Midtrans (harus tanpa CSRF, bisa diatur di bootstrap/app.php atau lewat api)
Route::post('/payment/callback', [PaymentController::class, 'callback'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
