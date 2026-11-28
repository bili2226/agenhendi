<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            if (!Schema::hasColumn('barangs', 'kode_barang')) {
                $table->string('kode_barang')->nullable()->after('id');
            }
            if (!Schema::hasColumn('barangs', 'kategori')) {
                $table->string('kategori')->nullable()->after('nama_barang');
            }
            if (!Schema::hasColumn('barangs', 'harga_beli')) {
                $table->decimal('harga_beli', 12, 2)->default(0)->after('satuan');
            }
        });

        // Isi data dummy kode_barang & kategori untuk barang yang sudah ada
        $categories = ['Sembako', 'Makanan', 'Minuman', 'Bahan Kue', 'Kebutuhan Rumah'];
        $barangs = DB::table('barangs')->orderBy('id')->get();

        foreach ($barangs as $index => $barang) {
            $updates = [];

            if (empty($barang->kode_barang)) {
                $updates['kode_barang'] = 'BRG-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT);
            }

            if (empty($barang->kategori)) {
                $updates['kategori'] = $categories[$index % count($categories)];
            }

            if (!empty($updates)) {
                DB::table('barangs')->where('id', $barang->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $cols = array_filter(['kode_barang', 'kategori', 'harga_beli'], fn ($c) => Schema::hasColumn('barangs', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
