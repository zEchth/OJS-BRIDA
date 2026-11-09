<?php

namespace App\Console\Commands;

use App\Services\AccreditationExpiryReminder;
use Illuminate\Console\Command;

class SendAccreditationExpiryReminders extends Command
{
    protected $signature = 'accreditation:send-expiry-reminders';

    protected $description = 'Beri tahu Admin Jurnal saat akreditasi SINTA jurnalnya mendekati atau melewati tanggal berakhir';

    public function handle(AccreditationExpiryReminder $reminder): int
    {
        $result = $reminder->run();

        $this->info("{$result['sent']} pengingat akreditasi dikirim.");

        return self::SUCCESS;
    }
}
