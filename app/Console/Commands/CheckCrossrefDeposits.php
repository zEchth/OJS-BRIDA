<?php

namespace App\Console\Commands;

use App\Services\CrossrefDepositor;
use Illuminate\Console\Command;

class CheckCrossrefDeposits extends Command
{
    protected $signature = 'crossref:check-deposits';

    protected $description = 'Ambil hasil proses deposit DOI yang masih menunggu di Crossref';

    public function handle(CrossrefDepositor $depositor): int
    {
        $totals = $depositor->checkPending();

        $this->info("{$totals['registered']} DOI terdaftar, {$totals['tested']} lolos uji, {$totals['failed']} gagal, {$totals['pending']} masih menunggu.");

        return self::SUCCESS;
    }
}
