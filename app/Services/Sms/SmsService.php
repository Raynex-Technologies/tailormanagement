<?php

namespace App\Services\Sms;

use App\Enums\SmsStatus;
use App\Models\BeemConfig;
use App\Models\Customer;
use App\Models\SmsLog;
use App\Models\SmsRetry;
use App\Models\SmsTemplate;
use App\Models\User;
use App\Models\WhatsappIntegration;
use App\Models\WhatsappTemplate;
use App\Services\WhatsApp\WhatsAppService;
use App\Support\BranchContext;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class SmsService
{
    protected BeemSmsClient $beemClient;

    protected WhatsAppService $whatsappClient;

    public function __construct(BeemSmsClient $beemClient, WhatsAppService $whatsappClient)
    {
        $this->beemClient = $beemClient;
        $this->whatsappClient = $whatsappClient;
    }

    public function sendTemplate(string $templateCode, ?string $to, array $data = [], ?Model $reference = null, ?User $actor = null): SmsLog
    {
        $gate = app(SmsNotificationGate::class);

        $templates = SmsTemplate::instance();
        $templateBody = $templates->templates[$templateCode] ?? '';
        $message = app(SmsTemplateRenderer::class)->render($templateBody, $data);
        $whatsappTemplateBody = (SmsTemplate::supportsWhatsappTemplates() ? ($templates->whatsapp_templates[$templateCode] ?? null) : null) ?: $templateBody;
        $whatsappMessage = app(SmsTemplateRenderer::class)->render($whatsappTemplateBody, $data);

        $branchId = $reference?->getAttribute('branch_id') ?? BranchContext::requireId();
        $smsReason = $gate->reasonSmsDisabled($templateCode, $branchId);
        $whatsappConfig = WhatsappIntegration::forBranch($branchId);
        $whatsappReason = $whatsappConfig->enabled && $templateCode !== 'booking_verification'
            ? $gate->reasonWhatsappDisabled($templateCode, $branchId)
            : SmsNotificationGate::WHATSAPP_GLOBAL_DISABLED;

        $smsLog = $smsReason === null
            ? $this->sendIfPhonePresent($to, $message, $reference, $actor, $templateCode)
            : $this->createSkippedLog($templateCode, $to, $message, $smsReason, $reference, $actor, 'beem');

        $whatsappLog = null;
        if ($whatsappConfig->enabled && $templateCode !== 'booking_verification') {
            $whatsappLog = $whatsappReason === null
                ? $this->sendWhatsappTemplateIfPhonePresent($templateCode, $to, $whatsappTemplateBody, $whatsappMessage, $data, $reference, $actor)
                : $this->createSkippedLog($templateCode, $to, $whatsappMessage, $whatsappReason, $reference, $actor, (config('twilio.active') ? 'twilio_whatsapp' : 'meta_whatsapp'));
        }

        return $smsReason === null ? $smsLog : ($whatsappLog ?? $smsLog);
    }

    /**
     * Send an SMS message and log the attempt.
     *
     * @param  string  $to  Phone number to send to
     * @param  string  $message  The message content
     * @param  Model|null  $reference  Optional model reference (e.g., Order, OrderPayment)
     * @param  User|null  $actor  The user initiating the SMS (optional)
     * @return SmsLog The SMS log record
     */
    public function send(string $to, string $message, ?Model $reference = null, ?User $actor = null, ?string $templateCode = null, ?SmsRetry $retry = null): SmsLog
    {
        if ($templateCode !== null) {
            $reason = app(SmsNotificationGate::class)->reasonSmsDisabled($templateCode, $reference?->getAttribute('branch_id') ?? BranchContext::id());

            if ($reason !== null) {
                return $this->createSkippedLog($templateCode, $to, $message, $reason, $reference, $actor, 'beem');
            }
        }

        Log::debug('SmsService::send called', [
            'message_length' => strlen($message),
            'reference' => $reference ? $reference->getMorphClass().'#'.$reference->getKey() : null,
            'actor_id' => $actor?->id,
        ]);

        // Normalize phone number to E.164
        $normalizedPhone = Phone::toE164Tz($to);

        // Determine branch_id from reference or context (use getAttribute: Eloquent models don't have literal branch_id property)
        $branchId = $reference?->getAttribute('branch_id') ?? BranchContext::id();

        // Create initial log entry with queued status
        $smsLog = SmsLog::create([
            'branch_id' => $branchId,
            'provider' => 'beem',
            'template_code' => $templateCode,
            'to' => $normalizedPhone ?? $to, // Store normalized if available, original otherwise
            'message' => $templateCode === 'booking_verification' ? '[Verification code redacted]' : $message,
            'status' => SmsStatus::Queued,
            'skip_reason' => null,
            'provider_message_id' => null,
            'provider_response' => null,
            'reference_type' => $reference ? $reference->getMorphClass() : null,
            'reference_id' => $reference ? $reference->id : null,
            'created_by' => $actor?->id,
        ]);

        // Persist the attempt link before any network call for interrupted-worker reconciliation.
        $retry?->update(['attempt_log_id' => $smsLog->id]);

        // Check if SMS is enabled. The database setting is the operator-controlled source of truth.
        $beemConfig = BeemConfig::instance();
        $smsEnabled = (bool) $beemConfig->sms_enabled;
        Log::info('SMS enabled check', [
            'beem_config_sms_enabled' => $beemConfig->sms_enabled,
            'env_beem_enabled' => config('beem.enabled', false),
            'sms_enabled_result' => $smsEnabled,
            'log_id' => $smsLog->id,
        ]);
        if (! $smsEnabled) {
            $smsLog->update([
                'status' => SmsStatus::Failed,
                'provider_response' => json_encode(['error' => 'SMS disabled']),
            ]);

            Log::info('SMS disabled - not sent', ['log_id' => $smsLog->id]);

            return $smsLog;
        }

        // Validate phone number
        if (empty($normalizedPhone)) {
            $smsLog->update([
                'status' => SmsStatus::Failed,
                'provider_response' => json_encode(['error' => 'Invalid phone number format']),
            ]);

            Log::warning('SMS failed - invalid phone', ['log_id' => $smsLog->id]);

            return $smsLog;
        }

        // Check if client is properly configured
        $isConfigured = $this->beemClient->isConfigured();
        Log::info('Beem client configured check', ['is_configured' => $isConfigured, 'log_id' => $smsLog->id]);
        if (! $isConfigured) {
            $smsLog->update([
                'status' => SmsStatus::Failed,
                'provider_response' => json_encode(['error' => 'SMS provider not configured (missing api_key or secret_key)']),
            ]);

            Log::warning('SMS failed - Beem not configured (check Beem Configurations or BEEM_* env vars)', ['log_id' => $smsLog->id]);

            return $smsLog;
        }

        try {
            Log::info('SMS sending to Beem API', ['log_id' => $smsLog->id]);
            // Send via Beem client
            $response = $this->beemClient->send($normalizedPhone, $message);
            $providerResponse = $templateCode === 'booking_verification'
                ? array_intersect_key($response['raw_response'], array_flip(['http_status', 'outcome_unknown']))
                : $response['raw_response'];

            // Update log based on response
            if ($response['success']) {
                $smsLog->update([
                    'status' => SmsStatus::Sent,
                    'provider_message_id' => $response['message_id'],
                    'provider_response' => json_encode($providerResponse),
                ]);

                Log::info('SMS sent successfully', [
                    'log_id' => $smsLog->id,
                    'message_id' => $response['message_id'],
                ]);
            } else {
                $smsLog->update([
                    'status' => SmsStatus::Failed,
                    'provider_response' => json_encode($providerResponse),
                ]);

                Log::warning('SMS sending failed', [
                    'log_id' => $smsLog->id,
                    'http_status' => $response['http_status'] ?? null,
                ]);
            }
        } catch (\Exception $e) {
            $smsLog->update([
                'status' => SmsStatus::Failed,
                'provider_response' => json_encode(['error' => 'SMS provider request interrupted', 'outcome_unknown' => true]),
            ]);

            Log::error('SMS exception', [
                'log_id' => $smsLog->id,
                'exception' => $e::class,
            ]);
        }

        return $smsLog->fresh();
    }

    /**
     * Send SMS if phone number is present, otherwise create failed log.
     */
    public function sendIfPhonePresent(?string $to, string $message, ?Model $reference = null, ?User $actor = null, ?string $templateCode = null): ?SmsLog
    {
        if (empty($to)) {
            Log::info('SMS skipped - no phone number', [
                'reference' => $reference ? $reference->getMorphClass().'#'.$reference->getKey() : null,
            ]);
            // Create a failed log entry for missing phone (use getAttribute: Eloquent models don't have literal branch_id property)
            $branchId = $reference?->getAttribute('branch_id') ?? BranchContext::id();

            return SmsLog::create([
                'branch_id' => $branchId,
                'provider' => 'beem',
                'template_code' => $templateCode,
                'to' => 'missing',
                'message' => $templateCode === 'booking_verification' ? '[Verification code redacted]' : $message,
                'status' => SmsStatus::Failed,
                'skip_reason' => null,
                'provider_message_id' => null,
                'provider_response' => json_encode(['error' => 'Missing phone number']),
                'reference_type' => $reference ? $reference->getMorphClass() : null,
                'reference_id' => $reference ? $reference->id : null,
                'created_by' => $actor?->id,
            ]);
        }

        return $this->send($to, $message, $reference, $actor, $templateCode);
    }

    public function sendWhatsappIfPhonePresent(?string $to, string $message, ?Model $reference = null, ?User $actor = null, ?string $templateCode = null): SmsLog
    {
        if (empty($to)) {
            $branchId = $reference?->getAttribute('branch_id') ?? BranchContext::id();

            return SmsLog::create([
                'branch_id' => $branchId,
                'provider' => (config('twilio.active') ? 'twilio_whatsapp' : 'meta_whatsapp'),
                'template_code' => $templateCode,
                'to' => 'missing',
                'message' => $message,
                'status' => SmsStatus::Failed,
                'skip_reason' => null,
                'provider_message_id' => null,
                'provider_response' => json_encode(['error' => 'Missing phone number']),
                'reference_type' => $reference ? $reference->getMorphClass() : null,
                'reference_id' => $reference ? $reference->id : null,
                'created_by' => $actor?->id,
            ]);
        }

        return $this->sendWhatsapp($to, $message, $reference, $actor, $templateCode);
    }

    public function sendWhatsappTemplateIfPhonePresent(string $templateCode, ?string $to, string $templateBody, string $renderedMessage, array $data = [], ?Model $reference = null, ?User $actor = null): SmsLog
    {
        if (empty($to)) {
            $branchId = $reference?->getAttribute('branch_id') ?? BranchContext::id();

            return SmsLog::create([
                'branch_id' => $branchId,
                'provider' => (config('twilio.active') ? 'twilio_whatsapp' : 'meta_whatsapp'),
                'template_code' => $templateCode,
                'to' => 'missing',
                'message' => $renderedMessage,
                'status' => SmsStatus::Failed,
                'skip_reason' => null,
                'provider_message_id' => null,
                'provider_response' => json_encode(['error' => 'Missing phone number']),
                'reference_type' => $reference ? $reference->getMorphClass() : null,
                'reference_id' => $reference ? $reference->id : null,
                'created_by' => $actor?->id,
            ]);
        }

        return $this->sendWhatsappTemplate($templateCode, $to, $templateBody, $renderedMessage, $data, $reference, $actor);
    }

    public function sendWhatsappTemplate(string $templateCode, string $to, string $templateBody, string $renderedMessage, array $data = [], ?Model $reference = null, ?User $actor = null): SmsLog
    {
        $branchId = $reference?->getAttribute('branch_id') ?? BranchContext::requireId();
        $normalizedPhone = Phone::toE164Tz($to);
        $settings = SmsTemplate::instance()->settingsFor($templateCode) ?? [];
        $templateName = (string) ($settings['whatsapp_template_name'] ?? $templateCode);
        $templateLanguage = $settings['whatsapp_template_language'] ?? null;
        $route = WhatsappIntegration::forBranch($branchId)->notification_routes[$templateCode] ?? null;
        $template = WhatsappTemplate::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->whereHas('integration', fn ($query) => $query->where('enabled', true))
            ->when($route,
                fn ($query) => $query->whereKey($route['template_id'] ?? 0),
                fn ($query) => $query->where('name', $templateName)
                    ->when($templateLanguage, fn ($query, $language) => $query->where('language', $language)))
            ->whereRaw(config('twilio.active') ? 'UPPER(twilio_status) = ?' : 'UPPER(meta_status) = ?', ['APPROVED'])
            ->whereNull('deleted_at_meta')
            ->orderByDesc('last_synced_at')
            ->first();
        $customer = $this->whatsappClient->notificationCustomer($reference, $branchId);
        $reason = $template
            ? $this->whatsappClient->recipientFailure($customer, $to, $template)
            : 'whatsapp_template_missing_or_unapproved';
        if (! $normalizedPhone || $reason) {
            return $this->createSkippedLog($templateCode, $to, $renderedMessage, $reason ?: 'invalid_phone', $reference, $actor, (config('twilio.active') ? 'twilio_whatsapp' : 'meta_whatsapp'));
        }

        $smsLog = SmsLog::create([
            'branch_id' => $branchId, 'provider' => (config('twilio.active') ? 'twilio_whatsapp' : 'meta_whatsapp'), 'template_code' => $templateCode,
            'to' => $normalizedPhone, 'message' => $renderedMessage, 'status' => SmsStatus::Queued,
            'skip_reason' => null, 'provider_message_id' => null, 'provider_response' => null,
            'reference_type' => $reference?->getMorphClass(), 'reference_id' => $reference?->getKey(), 'created_by' => $actor?->id,
        ]);
        $result = $this->whatsappClient->queueTemplate(
            $branchId, $normalizedPhone, $template, $data, $customer->id, $reference,
            ['notification_code' => $templateCode, 'actor_id' => $actor?->id, 'rendered_message' => $renderedMessage, 'sms_log_id' => $smsLog->id]
        );
        if (! $result['success']) {
            $smsLog->update(['status' => SmsStatus::Failed, 'provider_response' => json_encode($result)]);

            return $smsLog->fresh();
        }
        return $smsLog->fresh();
    }

    public function sendWhatsapp(string $to, string $message, ?Model $reference = null, ?User $actor = null, ?string $templateCode = null): SmsLog
    {
        $normalizedPhone = Phone::toE164Tz($to);
        $branchId = $reference?->getAttribute('branch_id') ?? BranchContext::requireId();
        $smsLog = SmsLog::create(['branch_id' => $branchId, 'provider' => (config('twilio.active') ? 'twilio_whatsapp' : 'meta_whatsapp'), 'template_code' => $templateCode, 'to' => $normalizedPhone ?? $to, 'message' => $message, 'status' => SmsStatus::Queued, 'skip_reason' => null, 'provider_message_id' => null, 'provider_response' => null, 'reference_type' => $reference?->getMorphClass(), 'reference_id' => $reference?->id, 'created_by' => $actor?->id]);
        if (empty($normalizedPhone)) {
            $smsLog->update(['status' => SmsStatus::Failed, 'provider_response' => json_encode(['error' => 'Invalid phone number format'])]);

            return $smsLog;
        }
        $result = $this->whatsappClient->sendText($branchId, $normalizedPhone, $message);
        if ($result['success'] && isset($result['message_id'])) {
            $smsLog->update(['whatsapp_message_id' => $result['message_id']]);
        }
        $smsLog->update(['status' => $result['success'] ? SmsStatus::Queued : SmsStatus::Failed, 'provider_message_id' => null, 'provider_response' => json_encode($result)]);

        return $smsLog->fresh();
    }

    public function retryFailedLog(SmsLog $log, ?User $actor = null, ?SmsRetry $retry = null): SmsLog
    {
        if ($log->template_code === 'booking_verification') {
            throw \Illuminate\Validation\ValidationException::withMessages(['retry' => 'Request a new booking verification code.']);
        }
        $reference = $log->reference;
        if ($reference && ($customer = $this->whatsappClient->notificationCustomer($reference, (int) $log->branch_id))
            && strtolower((string) $log->provider) === 'beem'
            && Phone::toE164Tz($customer->phone) !== Phone::toE164Tz($log->to)) {
            return $this->createSkippedLog($log->template_code ?? '', $log->to, $log->message, 'recipient_changed', $reference, $actor);
        }
        $provider = strtolower((string) $log->provider);

        if ($provider === 'meta_whatsapp' && config('twilio.active')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['retry' => 'Historical Meta messages cannot be retried through Twilio. Use a new approved Twilio notification.']);
        }

        if ($provider === 'twilio_whatsapp') {
            $original = $log->whatsappMessage;
            if (! $original || (int) $original->branch_id !== (int) $log->branch_id || $original->status !== 'failed'
                || in_array($original->failure_code, ['delivery_unknown', 'request_outcome_unknown'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['retry' => 'Reconcile the original WhatsApp delivery before retrying.']);
            }
            if ($original->message_type === 'template') {
                $snapshot = $original->safe_metadata ?: [];
                $template = WhatsappTemplate::withoutGlobalScopes()->where('branch_id', $log->branch_id)->find($snapshot['template_id'] ?? 0);
                $customer = Customer::withoutGlobalScopes()->where('branch_id', $log->branch_id)->find($original->customer_id);
                if (! $customer || ! $template || ! $template->isSendable() || $template->twilio_content_sid !== ($snapshot['twilio_content_sid'] ?? null)
                    || $log->to !== $original->phone || $this->whatsappClient->queuedNotificationFailure($original, $template)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['retry' => 'An unchanged approved template and current customer consent are required.']);
                }
                $values = [];
                if (isset($snapshot['action_payment_id'])) {
                    $values['_order_payment_id'] = $snapshot['action_payment_id'];
                }
                foreach ($snapshot['components'] ?? [] as $position => $value) {
                    $key = $template->variable_mappings[$position] ?? null;
                    if (is_string($key)) {
                        $values[$key] = $value;
                    }
                }

                return \Illuminate\Support\Facades\DB::transaction(function () use ($original, $log, $actor, $template, $values, $customer, $reference) {
                    $locked = \App\Models\WhatsappMessage::withoutGlobalScopes()->lockForUpdate()->findOrFail($original->id);
                    if ($locked->status !== 'failed' || in_array($locked->failure_code, ['delivery_unknown', 'request_outcome_unknown'], true)) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['retry' => 'Reconcile the original WhatsApp delivery before retrying.']);
                    }
                    $existingId = $locked->safe_metadata['retry_sms_log_id'] ?? null;
                    if ($existingId) {
                        $existing = SmsLog::withoutGlobalScopes()->where('branch_id', $log->branch_id)->find($existingId);
                        if ($existing) {
                            return $existing;
                        }
                    }
                    $retry = $log->replicate(['provider_message_id', 'provider_response', 'whatsapp_message_id']);
                    $retry->fill(['status' => SmsStatus::Queued, 'created_by' => $actor?->id]);
                    $retry->save();
                    $result = $this->whatsappClient->queueTemplate((int) $log->branch_id, $log->to, $template, $values, $customer->id, $reference,
                        ['sms_log_id' => $retry->id, 'notification_code' => $log->template_code, 'rendered_message' => $log->message, 'actor_id' => $actor?->id]);
                    if (! $result['success']) {
                        $retry->update(['status' => SmsStatus::Failed, 'provider_response' => json_encode($result)]);
                    }
                    $locked->update(['safe_metadata' => array_merge($locked->safe_metadata ?: [], ['retry_sms_log_id' => $retry->id])]);

                    return $retry->fresh();
                });
            }
        }

        if (in_array($provider, ['twilio_whatsapp', 'meta_whatsapp'], true)) {
            return $this->sendWhatsapp(
                to: $log->to,
                message: $log->message,
                reference: $reference,
                actor: $actor,
                templateCode: $log->template_code,
            );
        }

        return $this->send(
            to: $log->to,
            message: $log->message,
            reference: $reference,
            actor: $actor,
            templateCode: $log->template_code,
            retry: $retry,
        );
    }

    protected function createSkippedLog(string $templateCode, ?string $to, string $message, string $reason, ?Model $reference = null, ?User $actor = null, string $provider = 'beem'): SmsLog
    {
        $normalizedPhone = filled($to) ? Phone::toE164Tz($to) : null;
        $branchId = $reference?->getAttribute('branch_id') ?? BranchContext::id();

        Log::info('Message skipped by notification gate', [
            'provider' => $provider,
            'template_code' => $templateCode,
            'reason' => $reason,
            'reference' => $reference ? $reference->getMorphClass().'#'.$reference->getKey() : null,
        ]);

        return SmsLog::create([
            'branch_id' => $branchId,
            'provider' => $provider,
            'template_code' => $templateCode,
            'to' => $normalizedPhone ?? $to ?? 'missing',
            'message' => $templateCode === 'booking_verification' ? '[Verification code redacted]' : $message,
            'status' => SmsStatus::Skipped,
            'skip_reason' => $reason,
            'provider_message_id' => null,
            'provider_response' => json_encode(['skipped' => true, 'reason' => $reason]),
            'reference_type' => $reference ? $reference->getMorphClass() : null,
            'reference_id' => $reference ? $reference->id : null,
            'created_by' => $actor?->id,
        ]);
    }

    protected function contentVariablesFor(string $templateBody, array $data): array
    {
        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $templateBody, $matches);

        $variables = [];
        $indexByName = [];

        foreach ($matches[1] ?? [] as $name) {
            if (isset($indexByName[$name])) {
                continue;
            }

            $index = (string) (count($indexByName) + 1);
            $indexByName[$name] = $index;
            $value = $data[$name] ?? '';

            $variables[$index] = is_scalar($value) || $value === null
                ? (string) $value
                : json_encode($value);
        }

        return $variables;
    }

}
