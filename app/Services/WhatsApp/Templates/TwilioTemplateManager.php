<?php

namespace App\Services\WhatsApp\Templates;

use App\Data\WhatsApp\TemplateDefinition;
use App\Models\CustomerMessageAction;
use App\Models\SmsTemplate;
use App\Models\WhatsappIntegration;
use App\Models\WhatsappTemplate;
use App\Services\WhatsApp\TwilioWhatsAppProvider;
use Illuminate\Support\Facades\DB;

class TwilioTemplateManager
{
    public function __construct(private TwilioWhatsAppProvider $provider) {}

    public function validate(TemplateDefinition $definition): TemplateValidationResult
    {
        $base = app(MetaWhatsappTemplateValidator::class)->validate($definition);
        $errors = $base->errors;
        $options = SmsTemplate::variableOptions();
        foreach ($definition->variableMappings as $number => $variable) {
            if (filled($variable) && (! is_string($variable) || ! array_key_exists($variable, $options))) {
                $errors[] = ['field' => "variable_mappings.$number", 'rule' => 'sms_variable', 'message' => "Choose a default SMS variable for placeholder {{$number}}."];
            }
        }
        $types = array_column($definition->components, 'type');
        $action = $definition->customerAction();
        if ($types !== ['BODY'] && ($types !== ['BODY', 'CUSTOMER_ACTION'] || ! isset(CustomerMessageAction::LABELS[$action]))) {
            $errors[] = ['field' => 'components', 'rule' => 'unsupported_components', 'message' => 'Use a message body with an optional supported customer action.'];
        }
        if (! in_array($definition->category, ['UTILITY', 'MARKETING'], true)) {
            $errors[] = ['field' => 'category', 'rule' => 'category', 'message' => 'Choose Utility or Marketing for a text notification.'];
        }
        $body = collect($definition->components)->firstWhere('type', 'BODY')['text'] ?? '';
        $maxLength = $action ? 640 : 1024;
        if (blank($body) || mb_strlen($body) > $maxLength) {
            $errors[] = ['field' => 'body', 'rule' => 'body_length', 'message' => "Enter a message body of up to {$maxLength} characters."];
        }

        return new TemplateValidationResult($errors, $base->warnings);
    }

    public function submit(WhatsappTemplate $template): array
    {
        return DB::transaction(function () use ($template) {
            $t = WhatsappTemplate::withoutGlobalScopes()->lockForUpdate()->findOrFail($template->id);
            $d = new TemplateDefinition($t->name, $t->language, $t->category, $t->components ?: [], $t->variable_mappings ?: []);
            $fingerprint = $d->fingerprint();
            if (! $this->validate($d)->valid() || $t->validation_fingerprint !== $fingerprint) {
                return $this->failure('validation_required', 'Save and successfully validate the current draft before submitting.');
            }
            $i = $t->integration;
            if (! $i->twilioConfigured()) {
                return $this->failure('not_configured', 'Configure this branch’s Twilio credentials first.');
            }
            if ($t->twilio_content_sid && ($t->twilio_content_fingerprint !== $fingerprint || $t->twilio_account_sid !== $i->twilio_account_sid)) {
                return $this->failure('immutable_content', 'Duplicate this template with a new name to submit revised content or use another Twilio account.');
            }
            if ($t->twilio_content_sid && in_array($t->twilio_status, ['PENDING', 'APPROVED', 'REJECTED', 'PAUSED', 'DISABLED', 'DELETED'], true)) {
                return ['success' => true, 'template' => $t, 'already_submitted' => true];
            }
            if ($t->local_state === 'creation_unknown') {
                return $this->failure('creation_unknown', 'The earlier content creation outcome is unknown. Reconcile its Content SID with Twilio before retrying.');
            }
            if (! $t->twilio_content_sid) {
                $result = $this->provider->createTemplate($i, $d);
                $sid = data_get($result, 'data.sid');
                if (! $result['success'] || ! is_string($sid) || ! preg_match('/^HX[0-9a-fA-F]{32}$/', $sid)) {
                    $t->update(['local_state' => ($result['success'] || ($result['outcome_unknown'] ?? false)) ? 'creation_unknown' : 'ready_to_submit']);

                    return $result['success'] ? $this->failure('missing_content_sid', 'Twilio returned no Content SID. Reconcile with Twilio before retrying.') : $result;
                }
                // Retain this SID even when the subsequent approval request fails.
                $t->update(['twilio_content_sid' => $sid, 'twilio_account_sid' => $i->twilio_account_sid, 'twilio_content_fingerprint' => $fingerprint, 'twilio_status' => 'UNSUBMITTED', 'local_state' => 'ready_to_submit']);
            }
            $approval = $this->provider->approval($i, $t->twilio_content_sid);
            if (! $approval['success']) {
                return $approval;
            }
            $remote = data_get($approval, 'data.whatsapp', []);
            if (! in_array(strtolower((string) ($remote['status'] ?? '')), ['received', 'pending', 'approved', 'rejected', 'paused', 'disabled'], true)) {
                $approval = $this->provider->submitApproval($i, $t->twilio_content_sid, $d);
                if (! $approval['success']) {
                    return $approval;
                }
                $remote = $approval['data'];
            }
            $this->apply($t, $remote, 'twilio_submission');
            $t->update(['submission_fingerprint' => $fingerprint, 'synced_fingerprint' => $fingerprint, 'submitted_at' => now(), 'local_state' => 'synced']);

            return ['success' => true, 'template' => $t->fresh()];
        });
    }

    public function sync(WhatsappIntegration $integration): array
    {
        $count = 0;
        foreach (WhatsappTemplate::withoutGlobalScopes()->where('whatsapp_integration_id', $integration->id)->where('twilio_account_sid', $integration->twilio_account_sid)->whereNotNull('twilio_content_sid')->where('twilio_status', '!=', 'DELETED')->get() as $t) {
            $result = $this->refreshApproval($t);
            if (! $result['success']) {
                return $result;
            }
            $count++;
        }

        return ['success' => true, 'count' => $count];
    }

    public function refreshApproval(WhatsappTemplate $template): array
    {
        $result = $this->provider->approval($template->integration, $template->twilio_content_sid);
        if ($result['success']) {
            $remote = data_get($result, 'data.whatsapp', []);
            if (! is_array($remote) || ! is_string($remote['status'] ?? null)) {
                return $this->failure('invalid_approval_response', 'Twilio did not return a template approval status.');
            }
            DB::transaction(function () use ($template, $remote): void {
                $current = WhatsappTemplate::withoutGlobalScopes()->lockForUpdate()->find($template->id);
                if ($current && $current->twilio_content_sid === $template->twilio_content_sid
                    && $current->twilio_account_sid === $template->twilio_account_sid && $current->twilio_status !== 'DELETED') {
                    $this->apply($current, $remote, 'twilio_sync');
                }
            });
        }

        return $result;
    }

    public function reconcile(WhatsappTemplate $template, string $sid, bool $importApproved = false): array
    {
        return DB::transaction(function () use ($template, $sid, $importApproved) {
            $t = WhatsappTemplate::withoutGlobalScopes()->lockForUpdate()->findOrFail($template->id);
            $eligible = $importApproved
                ? $t->local_state === 'ready_to_submit' && data_get($t->validation_result, 'valid') === true
                    && $t->validation_fingerprint === $t->definitionFingerprint()
                : $t->local_state === 'creation_unknown';
            if ($t->twilio_content_sid || ! $eligible) {
                return $this->failure('recovery_not_required', 'Use an unlinked, validated draft to import existing content or recover an uncertain submission.');
            }
            $result = $this->provider->fetchContent($t->integration, $sid);
            if (! $result['success']) {
                return $result;
            }
            $remote = $result['data'];
            $body = collect($t->components)->firstWhere('type', 'BODY');
            if (($remote['sid'] ?? '') !== $sid || ($remote['account_sid'] ?? '') !== $t->integration->twilio_account_sid
                || ($remote['friendly_name'] ?? '') !== $t->name || ($remote['language'] ?? '') !== $t->language
                || array_keys($remote['types'] ?? []) !== ['twilio/text']
                || data_get($remote, 'types.twilio/text.body') !== ($body['text'] ?? null)
                || ($remote['variables'] ?? []) != ($body['examples'] ?? [])) {
                return $this->failure('content_mismatch', 'This Content SID does not match the saved template and Twilio account.');
            }
            if ($importApproved) {
                $approval = $this->provider->approval($t->integration, $sid);
                if (! $approval['success']) {
                    return $approval;
                }
                $approved = data_get($approval, 'data.whatsapp', []);
                if (strtoupper((string) ($approved['status'] ?? '')) !== 'APPROVED'
                    || ($approved['name'] ?? null) !== $t->name
                    || ! in_array(strtoupper((string) ($approved['category'] ?? '')), ['UTILITY', 'MARKETING'], true)) {
                    return $this->failure('approval_mismatch', 'Twilio did not confirm a matching approved Utility or Marketing template.');
                }
            }
            $t->update(['twilio_content_sid' => $sid, 'twilio_account_sid' => $t->integration->twilio_account_sid, 'twilio_content_fingerprint' => $t->definitionFingerprint(), 'twilio_status' => 'UNSUBMITTED', 'local_state' => 'ready_to_submit']);
            if ($importApproved) {
                $this->apply($t, $approved, 'twilio_import');
            }

            return ['success' => true];
        });
    }

    public function delete(WhatsappTemplate $template): array
    {
        if (! $template->twilio_content_sid) {
            if ($template->meta_template_id) {
                return $this->failure('legacy_template', 'This is a historical Meta template. It cannot be deleted through Twilio.');
            }
            $template->delete();

            return ['success' => true];
        }
        if ($template->twilio_account_sid !== $template->integration->twilio_account_sid) {
            return $this->failure('account_mismatch', 'Restore the owning Twilio account before deleting this content.');
        }
        $result = $this->provider->deleteTemplate($template->integration, $template->twilio_content_sid);
        if ($result['success']) {
            $this->apply($template, ['status' => 'deleted'], 'twilio_delete');
        }

        return $result;
    }

    private function apply(WhatsappTemplate $t, array $remote, string $source): void
    {
        $raw = strtoupper((string) ($remote['status'] ?? 'UNKNOWN'));
        $status = match ($raw) {
            'RECEIVED', 'PENDING' => 'PENDING', 'APPROVED', 'REJECTED', 'PAUSED', 'DISABLED', 'DELETED', 'UNSUBMITTED' => $raw, default => 'UNKNOWN'
        };
        $reason = is_string($remote['rejection_reason'] ?? null) ? mb_substr($remote['rejection_reason'], 0, 2000) : null;
        if ($t->twilio_status !== $status) {
            $t->histories()->create(['previous_status' => $t->twilio_status, 'new_status' => $status, 'source' => $source, 'reason' => $reason, 'occurred_at' => now()]);
        }
        $details = $t->meta_status_details ?? [];
        $details['twilio_status'] = $raw;
        $category = strtoupper((string) ($remote['category'] ?? ''));
        if (in_array($category, ['UTILITY', 'MARKETING', 'AUTHENTICATION'], true)) {
            $details['twilio_category'] = $category;
        }
        $t->update(['twilio_status' => $status, 'rejection_reason' => $reason, 'meta_status_details' => $details, 'last_synced_at' => now()]);
    }

    private function failure(string $code, string $message): array
    {
        return ['success' => false, 'error_code' => $code, 'error_message' => $message];
    }
}
