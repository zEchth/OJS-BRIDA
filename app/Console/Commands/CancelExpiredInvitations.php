<?php

namespace App\Console\Commands;

use App\Services\ReviewInvitationManager;
use Illuminate\Console\Command;

class CancelExpiredInvitations extends Command
{
    protected $signature = 'reviews:cancel-expired-invitations';

    protected $description = 'Batalkan undangan reviewer yang lewat batas jawab dan beri tahu reviewer serta Section Editor';

    public function handle(ReviewInvitationManager $manager): int
    {
        $count = $manager->cancelExpired();

        $this->info("{$count} undangan kedaluwarsa dibatalkan.");

        return self::SUCCESS;
    }
}
