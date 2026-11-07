<?php

namespace App\Jobs;

use App\Services\CrossrefDepositor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Mendaftarkan DOI satu artikel ke Crossref. Galat disimpan pada metadata artikel, job tidak diulang otomatis. */
class DepositArticleDoi implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $metadataId) {}

    public function handle(CrossrefDepositor $depositor): void
    {
        $depositor->deposit($this->metadataId);
    }
}
