<?php

namespace App\Console\Commands;

use App\Services\PengaduanService;
use Illuminate\Console\Command;

class AutoClosePengaduanCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pengaduan:auto-close';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menutup otomatis pengaduan menunggu_konfirmasi yang melewati 72 jam dari log terakhir tanpa rating.';

    public function handle(PengaduanService $pengaduanService): int
    {
        $jumlahDitutup = $pengaduanService->autoCloseKadaluarsa();

        $this->info("Berhasil menutup otomatis {$jumlahDitutup} pengaduan yang melewati batas 72 jam.");

        return self::SUCCESS;
    }
}
