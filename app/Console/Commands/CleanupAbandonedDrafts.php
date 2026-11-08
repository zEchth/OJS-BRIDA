<?php

namespace App\Console\Commands;

use App\Services\DraftCleaner;
use Illuminate\Console\Command;

class CleanupAbandonedDrafts extends Command
{
    protected $signature = 'drafts:cleanup';

    protected $description = 'Peringatkan author tentang draft terbengkalai, lalu hapus draft yang melewati batas waktu beserta berkasnya';

    public function handle(DraftCleaner $cleaner): int
    {
        $result = $cleaner->run();

        $this->info("{$result['warned']} draft diperingatkan, {$result['deleted']} draft dihapus.");

        return self::SUCCESS;
    }
}
