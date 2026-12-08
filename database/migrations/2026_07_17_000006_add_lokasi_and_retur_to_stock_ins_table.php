<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_ins', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_ins', 'stok_gudang')) {
                $table->integer('stok_gudang')->default(0)->after('sisa');
            }
            if (!Schema::hasColumn('stock_ins', 'stok_toko')) {
                $table->integer('stok_toko')->default(0)->after('stok_gudang');
            }
            if (!Schema::hasColumn('stock_ins', 'is_retur')) {
                $table->boolean('is_retur')->default(false)->after('stok_toko');
            }
        });

        // Backfill stok_gudang & stok_toko dari sisa yang sudah ada
        $stockIns = DB::table('stock_ins')->get();
        foreach ($stockIns as $si) {
            $sisa = max(0, (int) $si->sisa);
            $gudang = (int) ceil($sisa / 2);
            $toko = $sisa - $gudang;
            DB::table('stock_ins')->where('id', $si->id)->update([
                'stok_gudang' => $gudang,
                'stok_toko' => $toko,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('stock_ins', function (Blueprint $table) {
            $cols = array_filter(['stok_gudang', 'stok_toko', 'is_retur'], fn ($c) => Schema::hasColumn('stock_ins', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
