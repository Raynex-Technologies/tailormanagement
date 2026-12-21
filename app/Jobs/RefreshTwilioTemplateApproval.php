<?php

namespace App\Jobs;

use App\Models\WhatsappTemplate;
use App\Services\WhatsApp\Templates\TwilioTemplateManager;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RefreshTwilioTemplateApproval implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 3600;

    public function __construct(public int $templateId) {}

    public function uniqueId(): string
    {
        return (string) $this->templateId;
    }

    public function handle(TwilioTemplateManager $manager): void
    {
        $template = WhatsappTemplate::withoutGlobalScopes()->with('integration')->find($this->templateId);
        if (! config('twilio.active') || ! $template?->integration?->enabled || ! $template->integration->twilioConfigured()
            || $template->twilio_account_sid !== $template->integration->twilio_account_sid
            || ! $template->twilio_content_sid || $template->twilio_status === 'DELETED') {
            return;
        }

        $result = $manager->refreshApproval($template);
        if (! $result['success']) {
            Log::warning('Twilio template approval refresh failed', [
                'template_id' => $template->id,
                'error_code' => $result['error_code'] ?? 'unknown',
            ]);
        }
    }
}
