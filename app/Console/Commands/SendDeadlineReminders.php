<?php

namespace App\Console\Commands;

use App\Services\DeadlineReminderSender;
use Illuminate\Console\Command;

class SendDeadlineReminders extends Command
{
    protected $signature = 'reminders:send-deadline';

    protected $description = 'Kirim pengingat tenggat tahap (sebelum dan sesudah terlambat) ke pemegang tindakan dan pengelolanya';

    public function handle(DeadlineReminderSender $sender): int
    {
        $count = $sender->run();

        $this->info("{$count} pengingat tenggat dikirim.");

        return self::SUCCESS;
    }
}
