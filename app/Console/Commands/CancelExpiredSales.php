<?php

namespace App\Console\Commands;

use App\Models\StockOut;
use Illuminate\Console\Command;

class CancelExpiredSales extends Command
{
    protected $signature = 'app:cancel-expired-sales';

    protected $description = 'Batalkan transaksi penjualan pending yang melewati batas waktu 2 jam';

    public function handle(): int
    {
        $count = StockOut::where('status_pembayaran', 'pending')
            ->where('created_at', '<=', now()->subHours(2))
            ->update(['status_pembayaran' => 'dibatalkan']);

        $this->info("Dibatalkan {$count} item transaksi pending yang kedaluwarsa.");

        return self::SUCCESS;
    }
}
