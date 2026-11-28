<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Backfill harga_beli pada barangs yang masih 0/null agar tidak kosong
        $barangs = DB::table('barangs')->orderBy('id')->get();
        $dummyPrices = [100000, 165000, 290000, 55000, 110000];
        foreach ($barangs as $idx => $b) {
            if (empty($b->harga_beli) || (float) $b->harga_beli <= 0) {
                DB::table('barangs')->where('id', $b->id)->update([
                    'harga_beli' => $dummyPrices[$idx % count($dummyPrices)],
                ]);
            }
        }

        // 2. Backfill data pembelian (stock_ins) agar tidak ada kolom yang kosong
        $suppliers = DB::table('suppliers')->orderBy('id')->pluck('id')->all();
        $satuans = ['Dus', 'Karton', 'Pak', 'Botol', 'Kotak'];
        $metodes = ['Transfer Bank', 'Tempo', 'Tunai'];
        $statuses = ['Lunas', 'Belum Lunas'];

        $stockIns = DB::table('stock_ins')->orderBy('id')->get();
        foreach ($stockIns as $idx => $si) {
            $barang = DB::table('barangs')->where('id', $si->barang_id)->first();
            $hargaSatuan = (float) ($si->harga_satuan ?? 0);
            if ($hargaSatuan <= 0) {
                $hargaSatuan = (float) ($barang->harga_beli ?? $dummyPrices[$idx % count($dummyPrices)]);
            }
            $qty = max(1, (int) $si->jumlah_masuk);
            $subtotal = $qty * $hargaSatuan;

            $updates = [
                'invoice_number' => !empty($si->invoice_number) ? $si->invoice_number : ('PB-' . now()->format('ymd') . '-' . str_pad($idx + 1, 3, '0', STR_PAD_LEFT)),
                'supplier_id' => !empty($si->supplier_id) ? $si->supplier_id : ($suppliers[$idx % max(1, count($suppliers))] ?? null),
                'satuan' => !empty($si->satuan) ? $si->satuan : $satuans[$idx % count($satuans)],
                'harga_satuan' => $hargaSatuan,
                'subtotal' => $subtotal,
                'status_pembayaran' => !empty($si->status_pembayaran) ? $si->status_pembayaran : $statuses[$idx % count($statuses)],
                'metode_pembayaran' => !empty($si->metode_pembayaran) ? $si->metode_pembayaran : $metodes[$idx % count($metodes)],
            ];

            DB::table('stock_ins')->where('id', $si->id)->update($updates);
        }

        // Jika belum ada data stock_ins sama sekali, buat 2 data dummy
        if ($stockIns->isEmpty() && $barangs->isNotEmpty() && !empty($suppliers)) {
            $userId = DB::table('users')->value('id') ?? 1;
            $samples = [
                ['qty' => 5, 'satuan' => 'Dus', 'harga' => 100000, 'status' => 'Lunas', 'metode' => 'Transfer Bank'],
                ['qty' => 3, 'satuan' => 'Karton', 'harga' => 290000, 'status' => 'Belum Lunas', 'metode' => 'Tempo'],
            ];
            foreach ($samples as $idx => $sample) {
                $b = $barangs[$idx % $barangs->count()];
                DB::table('stock_ins')->insert([
                    'invoice_number' => 'PB-' . now()->format('ymd') . '-' . str_pad($idx + 1, 3, '0', STR_PAD_LEFT),
                    'barang_id' => $b->id,
                    'supplier_id' => $suppliers[$idx % count($suppliers)],
                    'jumlah_masuk' => $sample['qty'],
                    'satuan' => $sample['satuan'],
                    'harga_satuan' => $sample['harga'],
                    'subtotal' => $sample['qty'] * $sample['harga'],
                    'status_pembayaran' => $sample['status'],
                    'metode_pembayaran' => $sample['metode'],
                    'sisa' => $sample['qty'],
                    'user_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 3. Buat tabel konversi_barangs
        if (!Schema::hasTable('konversi_barangs')) {
            Schema::create('konversi_barangs', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_konversi', 50);
                $table->date('tanggal_konversi');
                $table->foreignId('barang_id')->constrained('barangs')->onDelete('cascade');
                $table->integer('jumlah_asal');
                $table->string('satuan_asal', 50);
                $table->integer('isi_per_kemasan');
                $table->integer('jumlah_hasil');
                $table->string('satuan_hasil', 50);
                $table->decimal('harga_beli_kemasan', 12, 2)->default(0);
                $table->decimal('modal_per_satuan', 12, 2)->default(0);
                $table->decimal('margin_persen', 5, 2)->default(20);
                $table->decimal('harga_rekomendasi', 12, 2)->default(0);
                $table->decimal('harga_final', 12, 2)->default(0);
                $table->text('catatan')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            // Isi 1 data dummy histori konversi
            if ($barangs->isNotEmpty()) {
                $firstBarang = $barangs->first();
                $userId = DB::table('users')->value('id');
                DB::table('konversi_barangs')->insert([
                    'nomor_konversi' => 'KONV-' . now()->format('ymd') . '-001',
                    'tanggal_konversi' => now()->toDateString(),
                    'barang_id' => $firstBarang->id,
                    'jumlah_asal' => 1,
                    'satuan_asal' => 'Dus',
                    'isi_per_kemasan' => 40,
                    'jumlah_hasil' => 40,
                    'satuan_hasil' => 'Pcs',
                    'harga_beli_kemasan' => 100000,
                    'modal_per_satuan' => 2500,
                    'margin_persen' => 20,
                    'harga_rekomendasi' => 3000,
                    'harga_final' => 3000,
                    'catatan' => 'Konversi stok dus ke satuan eceran.',
                    'user_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('konversi_barangs');
    }
};
