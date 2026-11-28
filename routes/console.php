<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('reminders:send-deadline')->hourly()->withoutOverlapping();
Schedule::command('reviews:cancel-expired-invitations')->hourly()->withoutOverlapping();
Schedule::command('issues:publish-due')->hourly()->withoutOverlapping();
Schedule::command('crossref:check-deposits')->everyTenMinutes()->withoutOverlapping();
Schedule::command('drafts:cleanup')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('accreditation:send-expiry-reminders')->dailyAt('03:00')->withoutOverlapping();
