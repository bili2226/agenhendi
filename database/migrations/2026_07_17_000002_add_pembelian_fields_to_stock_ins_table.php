<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_ins', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_ins', 'satuan')) {
                $table->string('satuan', 50)->nullable()->after('jumlah_masuk');
            }
            if (!Schema::hasColumn('stock_ins', 'harga_satuan')) {
                $table->decimal('harga_satuan', 12, 2)->default(0)->after('satuan');
            }
            if (!Schema::hasColumn('stock_ins', 'subtotal')) {
                $table->decimal('subtotal', 14, 2)->default(0)->after('harga_satuan');
            }
            if (!Schema::hasColumn('stock_ins', 'status_pembayaran')) {
                $table->string('status_pembayaran', 50)->default('Lunas')->after('subtotal');
            }
            if (!Schema::hasColumn('stock_ins', 'metode_pembayaran')) {
                $table->string('metode_pembayaran', 50)->default('Transfer Bank')->after('status_pembayaran');
            }
            if (Schema::hasColumn('stock_ins', 'tanggal_kedaluwarsa')) {
                $table->date('tanggal_kedaluwarsa')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_ins', function (Blueprint $table) {
            $cols = array_filter(
                ['satuan', 'harga_satuan', 'subtotal', 'status_pembayaran', 'metode_pembayaran'],
                fn ($c) => Schema::hasColumn('stock_ins', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
