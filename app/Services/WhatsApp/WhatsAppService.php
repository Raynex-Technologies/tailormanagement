<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppProvider;
use App\Data\WhatsApp\TemplateDefinition;
use App\Jobs\SendWhatsappMessage;
use App\Jobs\SendOrderDueDateNotice;
use App\Models\Customer;
use App\Models\CustomerMessageAction;
use App\Models\Order;
use App\Models\Scopes\BranchScope;
use App\Models\SmsLog;
use App\Models\WhatsappContact;
use App\Models\WhatsappIntegration;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use App\Services\Sms\SmsNotificationGate;
use Illuminate\Database\Eloquent\Model;

class WhatsAppService
{
    public function __construct(protected WhatsAppProvider $provider, protected WhatsAppPhoneNormalizer $phones) {}

    public function notificationCustomer(?Model $reference, int $branchId): ?Customer
    {
        if (! $reference || (int) $reference->getAttribute('branch_id') !== $branchId) {
            return null;
        }

        $customerId = $reference instanceof Customer ? $reference->getKey() : $reference->getAttribute('customer_id');
        if (! $customerId && $reference->getAttribute('order_id')) {
            $customerId = Order::withoutGlobalScopes()->where('branch_id', $branchId)
                ->whereKey($reference->getAttribute('order_id'))->value('customer_id');
        }

        return $customerId ? Customer::withoutGlobalScopes()->where('branch_id', $branchId)->find($customerId) : null;
    }

    public function recipientFailure(?Customer $customer, string $phone, WhatsappTemplate $template): ?string
    {
        if (! $customer || ! $customer->whatsapp_opted_in_at) {
            return 'whatsapp_opt_in_required';
        }

        if ($this->phones->normalize($customer->whatsapp_phone) !== $this->phones->normalize($phone)) {
            return 'whatsapp_recipient_changed';
        }

        if (in_array('MARKETING', [$template->category, data_get($template->meta_status_details, 'twilio_category')], true)
            && ! $customer->whatsapp_marketing_opted_in_at) {
            return 'whatsapp_marketing_opt_in_required';
        }

        return null;
    }

    public function queuedNotificationFailure(WhatsappMessage $message, WhatsappTemplate $template): ?string
    {
        $code = $message->safe_metadata['notification_code'] ?? null;
        if (! $code && ! $message->customer_id) {
            return null;
        }

        $branchId = (int) $message->branch_id;
        $route = $code ? ($message->integration->notification_routes[$code] ?? null) : null;
        if ($route && (int) ($route['template_id'] ?? 0) !== (int) $template->id) {
            return 'whatsapp_template_binding_changed';
        }
        $customer = Customer::withoutGlobalScopes()->where('branch_id', $branchId)->find($message->customer_id);
        if ($message->context_type || $message->context_id) {
            $reference = $message->context()->withoutGlobalScope(BranchScope::class)->first();
            if (! $customer || $this->notificationCustomer($reference, $branchId)?->id !== $customer->id) {
                return 'whatsapp_recipient_changed';
            }
            if ($code === 'order_due_date_reminder' && $reference instanceof Order
                && (! in_array($reference->status, SendOrderDueDateNotice::STATUSES, true)
                    || $reference->due_date?->toDateString() !== ($message->safe_metadata['due_date'] ?? null)
                    || ! $reference->due_date || $reference->due_date->isBefore(today()))) {
                return 'order_due_date_notice_stale';
            }
        }

        return ($code ? app(SmsNotificationGate::class)->reasonWhatsappDisabled($code, $branchId) : null)
            ?? $this->recipientFailure($customer, $message->phone, $template);
    }

    public function testConnection(WhatsappIntegration $integration): array
    {
        $result = $this->provider->testConnection($integration);
        $now = now();
        $integration->forceFill(['connection_status' => $result['success'] ? 'connected' : 'connection_error', 'last_checked_at' => $now, 'last_connected_at' => $result['success'] ? $now : $integration->last_connected_at, 'display_phone_number' => $result['success'] ? data_get($result, 'data.display_phone_number') : $integration->display_phone_number, 'verified_name' => $result['success'] ? data_get($result, 'data.verified_name') : $integration->verified_name, 'last_error_code' => $result['success'] ? null : $result['error_code'], 'last_error_message' => $result['success'] ? null : $result['error_message']])->save();

        return $result;
    }

    public function queueText(int $branchId, string $recipient, string $message, ?int $customerId = null, ?Model $context = null): array
    {
        $integration = WhatsappIntegration::forBranch($branchId);
        if (! $integration->enabled) {
            return $this->rejected('disabled', 'WhatsApp is disabled.');
        } if (! $integration->isConfigured()) {
            return $this->rejected('not_configured', 'WhatsApp is not configured.');
        } $phone = $this->phones->normalize($recipient);
        if (! $phone) {
            return $this->rejected('invalid_recipient', 'The WhatsApp recipient is invalid.');
        } if (! $this->canSendFreeFormMessage($integration, $phone)) {
            return $this->rejected('template_required', 'An approved template is required outside the 24-hour customer service window.');
        } $contact = WhatsappContact::firstOrCreate(['whatsapp_integration_id' => $integration->id, 'phone' => $phone], ['branch_id' => $branchId, 'customer_id' => $customerId]);
        if ($customerId && ! $contact->customer_id) {
            $contact->update(['customer_id' => $customerId]);
        } $record = WhatsappMessage::create(['branch_id' => $branchId, 'whatsapp_integration_id' => $integration->id, 'whatsapp_contact_id' => $contact->id, 'customer_id' => $customerId ?: $contact->customer_id, 'direction' => 'outbound', 'message_type' => 'text', 'safe_metadata' => ['provider' => config('twilio.active') ? 'twilio' : 'meta', 'twilio_account_sid' => $integration->twilio_account_sid, 'twilio_from' => $integration->twilio_from], 'phone' => $phone, 'body' => $message, 'status' => 'queued', 'queued_at' => now(), 'context_type' => $context?->getMorphClass(), 'context_id' => $context?->getKey()]);
        SendWhatsappMessage::dispatch($record->id)->afterCommit();

        return ['success' => true, 'queued' => true, 'message_id' => $record->id, 'status' => 'queued'];
    }

    public function sendText(int $branchId, string $recipient, string $message): array
    {
        return $this->queueText($branchId, $recipient, $message);
    }

    public function queueTemplate(int $branchId, string $recipient, WhatsappTemplate $template, array $values, ?int $customerId = null, ?Model $context = null, array $metadata = []): array
    {
        $integration = WhatsappIntegration::forBranch($branchId);
        if (! $integration->enabled) {
            return $this->rejected('disabled', 'WhatsApp is disabled.');
        }
        if (! $integration->isConfigured()) {
            return $this->rejected('not_configured', 'WhatsApp is not configured.');
        }
        if ((int) $template->branch_id !== $branchId || (int) $template->whatsapp_integration_id !== (int) $integration->id) {
            return $this->rejected('template_scope_mismatch', 'The WhatsApp template does not belong to this integration.');
        }
        if (! $template->isSendable()) {
            return $this->rejected('template_not_approved', 'The WhatsApp template is not approved for sending.');
        }
        if (! preg_match('/^[a-z]{2,3}(?:_[A-Z]{2})?$/', $template->language)) {
            return $this->rejected('invalid_template_language', 'The WhatsApp template language is invalid.');
        }
        $phone = $this->phones->normalize($recipient);
        if (! $phone) {
            return $this->rejected('invalid_recipient', 'The WhatsApp recipient is invalid.');
        }
        $resolved = $this->templateComponents($template, $values);
        if (! $resolved['success']) {
            return $resolved;
        }
        $definition = TemplateDefinition::fromArray($template->only(['components']));
        $encryptedActionToken = null;
        if (config('twilio.active') && ($action = $definition->customerAction())) {
            if (! $context || ! $customerId || ! in_array($metadata['notification_code'] ?? null, CustomerMessageAction::EVENTS[$action] ?? [], true)) {
                return $this->rejected('customer_action_unavailable', 'This customer action requires a matching event and recipient.');
            }
            $token = app(CustomerMessageActions::class)->issue($action, $branchId, $customerId, $phone, $context, $values);
            if (! $token) {
                return $this->rejected('customer_action_unavailable', 'The record for this customer action is unavailable.');
            }
            $encryptedActionToken = \Illuminate\Support\Facades\Crypt::encryptString($token);
        }
        $contact = WhatsappContact::firstOrCreate(
            ['whatsapp_integration_id' => $integration->id, 'phone' => $phone],
            ['branch_id' => $branchId, 'customer_id' => $customerId]
        );
        if ($customerId && ! $contact->customer_id) {
            $contact->update(['customer_id' => $customerId]);
        }
        $record = WhatsappMessage::create([
            'branch_id' => $branchId,
            'whatsapp_integration_id' => $integration->id,
            'whatsapp_contact_id' => $contact->id,
            'customer_id' => $customerId ?: $contact->customer_id,
            'direction' => 'outbound',
            'message_type' => 'template',
            'phone' => $phone,
            'body' => $metadata['rendered_message'] ?? null,
            'status' => 'queued',
            'queued_at' => now(),
            'context_type' => $context?->getMorphClass(),
            'context_id' => $context?->getKey(),
            'safe_metadata' => [
                'provider' => config('twilio.active') ? 'twilio' : 'meta',
                'twilio_from' => $integration->twilio_from,
                'twilio_content_sid' => $template->twilio_content_sid,
                'twilio_account_sid' => $template->twilio_account_sid,
                'template_id' => $template->id,
                'template_name' => $template->name,
                'language' => $template->language,
                'components' => $resolved['components'],
                'notification_code' => $metadata['notification_code'] ?? null,
                'action_token' => $encryptedActionToken,
                'action_payment_id' => $values['_order_payment_id'] ?? null,
                'due_date' => ($metadata['notification_code'] ?? null) === 'order_due_date_reminder' && $context instanceof Order
                    ? $context->due_date?->toDateString() : null,
                'actor_id' => $metadata['actor_id'] ?? null,
            ],
        ]);
        if (! empty($metadata['sms_log_id'])) {
            SmsLog::withoutGlobalScopes()->where('branch_id', $branchId)->whereKey((int) $metadata['sms_log_id'])->update(['whatsapp_message_id' => $record->id]);
        }
        SendWhatsappMessage::dispatch($record->id)->afterCommit();

        return ['success' => true, 'queued' => true, 'message_id' => $record->id, 'status' => 'queued'];
    }

    public function canSendFreeFormMessage(WhatsappIntegration $integration, string $phone, ?\DateTimeInterface $at = null): bool
    {
        $normalized = $this->phones->normalize($phone);
        if (! $normalized) {
            return false;
        } $last = WhatsappContact::withoutGlobalScopes()->where('whatsapp_integration_id', $integration->id)->where('phone', $normalized)->value('last_customer_message_at');

        if (config('twilio.active')) {
            $last = WhatsappMessage::withoutGlobalScopes()->where('whatsapp_integration_id', $integration->id)
                ->where('phone', $normalized)->where('direction', 'inbound')
                ->where('safe_metadata->provider', 'twilio')
                ->where('safe_metadata->twilio_account_sid', $integration->twilio_account_sid)
                ->where('safe_metadata->twilio_from', $integration->twilio_from)->max('delivered_at');
        }

        return $last && now()->setTimestamp(($at?->getTimestamp()) ?? now()->timestamp)->diffInSeconds($last, false) >= -86400;
    }

    public function markAsRead(WhatsappMessage $message): array
    {
        if ($message->direction !== 'inbound' || ! $message->external_message_id) {
            return $this->rejected('invalid_message', 'Only persisted inbound messages can be marked read.');
        }

        return $this->provider->markAsRead($message->integration, $message->external_message_id);
    }

    public function configureWebhooks(WhatsappIntegration $integration, string $callbackUrl): array
    {
        $result = $this->provider->configureWebhooks($integration, $callbackUrl);
        $integration->update(['webhook_status' => $result['success'] ? 'verified' : 'subscription_error', 'webhook_checked_at' => now(), 'webhook_error_message' => $result['success'] ? null : $result['error_message']]);

        return $result;
    }

    protected function rejected(string $code, string $message): array
    {
        return ['success' => false, 'error_code' => $code, 'error_message' => $message, 'retryable' => false];
    }

    protected function templateComponents(WhatsappTemplate $template, array $values): array
    {
        if (config('twilio.active')) {
            $variables = [];
            preg_match_all('/\{\{(\d+)\}\}/', (string) data_get($template->components, '0.text', ''), $matches);
            foreach (array_unique($matches[1]) as $position) {
                $key = $template->variable_mappings[$position] ?? null;
                if (! is_string($key) || ! array_key_exists($key, $values) || ! is_scalar($values[$key])) {
                    return $this->rejected('template_variables_missing', 'Required WhatsApp template variables are missing.');
                }
                $variables[$position] = (string) $values[$key];
            }

            return ['success' => true, 'components' => $variables];
        }
        $components = [];
        $mappings = $template->variable_mappings ?: [];
        foreach ($template->components ?: [] as $component) {
            $type = strtolower((string) ($component['type'] ?? ''));
            $format = strtolower((string) ($component['format'] ?? ''));
            if ($type === 'header' && in_array($format, ['image', 'video', 'document'], true)) {
                $media = $values['header_'.$format] ?? $values['header_media'] ?? null;
                if (! is_string($media) || blank($media)) {
                    return $this->rejected('template_variables_missing', 'Required WhatsApp header media is missing.');
                }
                $parameter = ['type' => $format, $format => ['link' => $media]];
                if ($format === 'document' && filled($values['header_filename'] ?? null)) {
                    $parameter[$format]['filename'] = (string) $values['header_filename'];
                }
                $components[] = ['type' => 'header', 'parameters' => [$parameter]];

                continue;
            }
            if (in_array($type, ['header', 'body'], true)) {
                preg_match_all('/\{\{(\d+)\}\}/', (string) ($component['text'] ?? ''), $matches);
                $parameters = [];
                foreach (array_values(array_unique($matches[1] ?? [])) as $position) {
                    $key = $mappings[$position] ?? $mappings[(int) $position] ?? null;
                    if (! is_string($key) || ! array_key_exists($key, $values) || ! is_scalar($values[$key])) {
                        return $this->rejected('template_variables_missing', 'Required WhatsApp template variables are missing.');
                    }
                    $parameters[] = ['type' => 'text', 'text' => (string) $values[$key]];
                }
                if ($parameters !== []) {
                    $components[] = ['type' => $type, 'parameters' => $parameters];
                }
            }
            if ($type === 'buttons') {
                foreach ($component['buttons'] ?? [] as $index => $button) {
                    $subType = strtolower((string) ($button['type'] ?? ''));
                    $dynamic = (string) ($button['url'] ?? $button['payload'] ?? '');
                    if (! in_array($subType, ['url', 'quick_reply'], true) || ! str_contains($dynamic, '{{')) {
                        continue;
                    }
                    preg_match('/\{\{(\d+)\}\}/', $dynamic, $match);
                    $position = $match[1] ?? null;
                    $key = $position ? ($mappings[$position] ?? $mappings[(int) $position] ?? null) : null;
                    if (! is_string($key) || ! array_key_exists($key, $values) || ! is_scalar($values[$key])) {
                        return $this->rejected('template_variables_missing', 'Required WhatsApp button variables are missing.');
                    }
                    $parameters = [[
                        'type' => $subType === 'quick_reply' ? 'payload' : 'text',
                        $subType === 'quick_reply' ? 'payload' : 'text' => (string) $values[$key],
                    ]];
                    $components[] = ['type' => 'button', 'sub_type' => $subType, 'index' => (string) $index, 'parameters' => $parameters];
                }
            }
        }

        return ['success' => true, 'components' => $components];
    }
}
