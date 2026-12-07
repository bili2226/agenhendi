<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_outs', 'pelanggan')) {
                $table->string('pelanggan')->nullable()->default('Pelanggan Umum')->after('invoice_number');
            }
            if (!Schema::hasColumn('stock_outs', 'metode_pembayaran')) {
                $table->string('metode_pembayaran', 50)->default('Tunai')->after('status_pembayaran');
            }
            if (!Schema::hasColumn('stock_outs', 'diskon')) {
                $table->decimal('diskon', 12, 2)->default(0)->after('price_snapshot');
            }
            if (!Schema::hasColumn('stock_outs', 'satuan')) {
                $table->string('satuan', 50)->nullable()->after('jumlah_terjual');
            }
            if (!Schema::hasColumn('stock_outs', 'payment_token')) {
                $table->string('payment_token')->nullable()->after('status_pembayaran');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            $cols = array_filter(
                ['pelanggan', 'metode_pembayaran', 'diskon', 'satuan'],
                fn ($c) => Schema::hasColumn('stock_outs', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
