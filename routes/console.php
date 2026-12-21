<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Order due date SMS reminders (daily at 8:00)
Schedule::command('orders:send-due-date-reminders', ['--days' => 1])->dailyAt('08:00');

Schedule::call(function (): void {
    if (! config('twilio.active')) {
        return;
    }
    App\Models\WhatsappTemplate::withoutGlobalScopes()
        ->whereHas('integration', fn ($query) => $query->where('enabled', true))
        ->whereNotNull('twilio_content_sid')->whereIn('twilio_status', ['PENDING', 'APPROVED', 'PAUSED', 'DISABLED'])
        ->where(fn ($query) => $query->whereNull('last_synced_at')->orWhere('last_synced_at', '<', now()->subHours(4)))
        ->orderBy('last_synced_at')->orderBy('id')->limit(25)->pluck('id')
        ->each(fn (int $id) => App\Jobs\RefreshTwilioTemplateApproval::dispatch($id));
})->name('twilio-template-approval-refresh')->hourly()->withoutOverlapping();
