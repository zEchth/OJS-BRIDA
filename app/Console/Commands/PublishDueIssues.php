<?php

namespace App\Console\Commands;

use App\Services\IssuePublisher;
use Illuminate\Console\Command;

class PublishDueIssues extends Command
{
    protected $signature = 'issues:publish-due';

    protected $description = 'Terbitkan edisi terjadwal yang tanggalnya sudah tiba (atas nama Sistem)';

    public function handle(IssuePublisher $publisher): int
    {
        $result = $publisher->publishDue();

        $this->info("{$result['published']} edisi diterbitkan, {$result['failed']} gagal memenuhi syarat.");

        return self::SUCCESS;
    }
}
