<?php

namespace App\Services\Sms;

use App\Models\BeemConfig;
use App\Models\SmsTemplate;
use App\Models\WhatsappIntegration;
use App\Support\BranchContext;

class SmsNotificationGate
{
    public const SMS_GLOBAL_DISABLED = 'sms_global_disabled';

    public const TEMPLATE_NOT_FOUND = 'template_not_found';

    public const TEMPLATE_INACTIVE = 'template_inactive';

    public const TEMPLATE_SMS_DISABLED = 'template_sms_disabled';
    public const CHANNEL_SMS_DISABLED = 'channel_sms_disabled';

    public const WHATSAPP_GLOBAL_DISABLED = 'whatsapp_global_disabled';

    public const TEMPLATE_WHATSAPP_DISABLED = 'template_whatsapp_disabled';

    public const TEMPLATE_WHATSAPP_NOT_APPROVED = 'template_whatsapp_not_approved';

    public function canSend(string $templateCode): bool
    {
        return $this->reasonDisabled($templateCode) === null;
    }

    public function reasonDisabled(string $templateCode): ?string
    {
        return $this->reasonSmsDisabled($templateCode);
    }

    public function reasonSmsDisabled(string $templateCode, ?int $branchId = null): ?string
    {
        if (! BeemConfig::instance()->sms_enabled) {
            return self::SMS_GLOBAL_DISABLED;
        }

        $templates = SmsTemplate::instance();
        $settings = $templates->settingsFor($templateCode);

        if ($settings === null) {
            return self::TEMPLATE_NOT_FOUND;
        }

        if (! (bool) ($settings['is_active'] ?? false)) {
            return self::TEMPLATE_INACTIVE;
        }

        $routes = $branchId && $templateCode !== 'booking_verification'
            ? WhatsappIntegration::query()->where('branch_id', $branchId)->first()?->notification_routes
            : null;
        $mode = $routes[$templateCode]['mode'] ?? null;
        if ($mode === 'whatsapp') {
            return self::CHANNEL_SMS_DISABLED;
        }
        if (! $mode && ! (bool) ($settings['sms_enabled'] ?? false)) {
            return self::TEMPLATE_SMS_DISABLED;
        }

        return null;
    }

    public function reasonWhatsappDisabled(string $templateCode, ?int $branchId = null): ?string
    {
        $integration = WhatsappIntegration::forBranch($branchId ?? BranchContext::requireId());
        if (! $integration->enabled) {
            return self::WHATSAPP_GLOBAL_DISABLED;
        }

        $templates = SmsTemplate::instance();
        $settings = $templates->settingsFor($templateCode);

        if ($settings === null) {
            return self::TEMPLATE_NOT_FOUND;
        }

        if (! (bool) ($settings['is_active'] ?? false)) {
            return self::TEMPLATE_INACTIVE;
        }

        $route = $integration->notification_routes[$templateCode] ?? null;
        if ($route ? $route['mode'] === 'sms' : ! (bool) ($settings['whatsapp_enabled'] ?? false)) {
            return self::TEMPLATE_WHATSAPP_DISABLED;
        }

        return null;
    }
}
