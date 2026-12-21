<?php

namespace App\Livewire\Sms;

use App\Data\WhatsApp\TemplateDefinition;
use App\Models\CustomerMessageAction;
use App\Models\SmsTemplate;
use App\Models\WhatsappIntegration;
use App\Models\WhatsappTemplate;
use App\Services\WhatsApp\WhatsAppService;
use App\Support\BranchContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app.sidebar')]
#[Title('Twilio WhatsApp')]
class WhatsappConfigurations extends Component
{
    use \App\Livewire\Concerns\ValidatesPhoneNumbers;
    use AuthorizesRequests;

    public bool $enabled = false;

    public string $twilio_account_sid = '';

    public string $twilio_auth_token = '';

    public string $twilio_from = '';

    public string $notificationEvent = 'order_ready';

    public string $notificationMode = 'inherit';

    public ?int $notificationTemplate = null;

    public function mount(): void
    {
        $this->authorize('sms-settings.view');
        $i = $this->integration();
        $this->enabled = $i->enabled && $i->twilioConfigured();
        $this->twilio_account_sid = $i->twilio_account_sid ?? '';
        $this->twilio_from = $i->twilio_from ?? '';
        $this->updatedNotificationEvent();
    }

    public function updatedNotificationEvent(): void
    {
        $this->authorize('sms-settings.view');
        $route = $this->integration()->notification_routes[$this->notificationEvent] ?? [];
        $this->notificationMode = $route['mode'] ?? 'inherit';
        $this->notificationTemplate = $route['template_id'] ?? null;
    }

    public function saveNotificationRoute(): void
    {
        $this->authorize('sms-settings.update');
        $this->validate([
            'notificationEvent' => ['required', Rule::in(array_keys($this->notificationEvents()))],
            'notificationMode' => ['required', Rule::in(['inherit', 'sms', 'whatsapp', 'both'])],
            'notificationTemplate' => ['nullable', 'integer'],
        ]);

        DB::transaction(function (): void {
            $integration = WhatsappIntegration::query()->where('branch_id', BranchContext::requireId())->lockForUpdate()->firstOrFail();
            $routes = $integration->notification_routes ?? [];
            $template = null;
            if (in_array($this->notificationMode, ['whatsapp', 'both'], true)) {
                $template = $this->approvedTemplates($integration)->firstWhere('id', $this->notificationTemplate);
                if (! $template) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['notificationTemplate' => __('Choose an approved template for this branch and sender.')]);
                }
                $action = TemplateDefinition::fromArray($template->toArray())->customerAction();
                if ($action && ! in_array($this->notificationEvent, CustomerMessageAction::EVENTS[$action] ?? [], true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['notificationTemplate' => __('The customer action on this template is unavailable for the selected event.')]);
                }
            }
            if ($this->notificationMode === 'inherit') {
                unset($routes[$this->notificationEvent]);
            } else {
                $routes[$this->notificationEvent] = ['mode' => $this->notificationMode, 'template_id' => $template?->id];
            }
            $integration->forceFill(['notification_routes' => $routes])->save();
        });
        session()->flash('success', __('Notification route saved.'));
    }

    private function notificationEvents(): array
    {
        return array_intersect_key(SmsTemplate::categoryLabels(), array_flip([
            'order_created', 'order_status_change', 'order_ready', 'order_delivered', 'order_completed',
            'order_cancelled', 'order_delivery_date_change', 'order_due_date_reminder', 'order_payment',
            'custom_order_progress_update', 'appointment_created', 'appointment_confirmed',
            'appointment_rescheduled', 'appointment_cancelled', 'pos_sale_completed',
        ]));
    }

    private function approvedTemplates(WhatsappIntegration $integration): \Illuminate\Support\Collection
    {
        return WhatsappTemplate::query()->with('integration')->where('whatsapp_integration_id', $integration->id)
            ->where('twilio_status', 'APPROVED')->orderBy('name')->orderBy('language')->get()
            ->filter(fn (WhatsappTemplate $template) => $template->isSendable());
    }

    public function save(): void
    {
        $this->authorize('sms-settings.update');
        session()->forget(['success', 'error']);
        if ($this->persistSettings()) {
            session()->flash('success', __('Twilio settings saved.'));
        }
    }

    protected function persistSettings(): ?WhatsappIntegration
    {
        $i = $this->integration();
        $data = $this->validate([
            'enabled' => 'boolean',
            'twilio_account_sid' => ['required', 'regex:/^AC[0-9a-fA-F]{32}$/'],
            'twilio_auth_token' => ['nullable', 'string', 'max:4096'],
            'twilio_from' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/', Rule::unique('whatsapp_integrations', 'twilio_from')->ignore($i->id)],
        ]);
        if (blank($data['twilio_auth_token']) && (blank($i->twilio_auth_token) || $i->twilio_account_sid !== $data['twilio_account_sid'])) {
            $this->addError('twilio_auth_token', __('Enter the Auth Token for this Twilio account.'));

            return null;
        }
        if (blank($data['twilio_auth_token'])) {
            unset($data['twilio_auth_token']);
        }
        $i->fill($data);
        if ($i->isDirty(['twilio_account_sid', 'twilio_auth_token', 'twilio_from'])) {
            $i->fill(['connection_status' => 'unverified', 'webhook_status' => 'unverified', 'webhook_checked_at' => null, 'webhook_error_message' => null, 'last_error_code' => null, 'last_error_message' => null]);
        }
        $i->save();
        $this->reset('twilio_auth_token');

        return $i;
    }

    public function testConnection(WhatsAppService $service): void
    {
        $this->authorize('sms-settings.update');
        session()->forget(['success', 'error']);
        $integration = $this->persistSettings();
        if (! $integration) {
            return;
        }
        $result = $service->testConnection($integration);
        session()->flash($result['success'] ? 'success' : 'error', $result['success'] ? __('Twilio account credentials verified. Sender registration and live delivery still require a test message.') : __($result['error_message']));
    }

    protected function integration(): WhatsappIntegration
    {
        return WhatsappIntegration::forBranch(BranchContext::requireId());
    }

    public function render()
    {
        $i = $this->integration()->fresh();

        return view('livewire.sms.whatsapp-configurations', [
            'integration' => $i,
            'notificationEvents' => $this->notificationEvents(),
            'approvedTemplates' => $this->approvedTemplates($i),
            'webhookUrl' => rtrim(config('app.url'), '/').route('webhooks.twilio-whatsapp', ['webhookKey' => $i->webhook_key], false),
            'messages' => \App\Models\WhatsappMessage::withoutGlobalScopes()->where('branch_id', $i->branch_id)->latest()->limit(20)->get(),
        ]);
    }
}
