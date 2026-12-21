<div><flux:main class="space-y-6">
    <x-studio.workspace-header :title="__('Twilio WhatsApp')" :subtitle="__('Connect this branch to its Twilio WhatsApp sender.')">
        <x-slot:meta>
            <x-administration.branch-scope />
        </x-slot:meta>

        <x-slot:actions>
            <flux:button variant="outline" class="studio-hero-secondary" :href="route('whatsapp-templates.index')" wire:navigate>{{ __('Manage Templates') }}</flux:button>
        </x-slot:actions>
    </x-studio.workspace-header>
    @if(session('success'))<flux:callout variant="success">{{ session('success') }}</flux:callout>@endif
    @if(session('error'))<flux:callout variant="danger">{{ session('error') }}</flux:callout>@endif
    <flux:card class="space-y-4">
        <flux:heading>{{ __('Account and sender') }}</flux:heading>
        <flux:text>{{ __('Status: :status', ['status' => $integration->healthStatus()]) }}</flux:text>
        <flux:switch wire:model="enabled" label="{{ __('Enable WhatsApp notifications') }}"/>
        <div class="grid gap-4 md:grid-cols-2">
            <flux:input wire:model="twilio_account_sid" label="{{ __('Twilio Account SID') }}" placeholder="AC..."/>
            <x-phone-input wire:model="twilio_from" label="{{ __('WhatsApp sender number') }}" required />
            <flux:text>{{ __('Use the number registered with your WhatsApp provider.') }}</flux:text>
        </div>
        <flux:input wire:model="twilio_auth_token" type="password" autocomplete="new-password" label="{{ __('Twilio Auth Token') }}" description="{{ filled($integration->twilio_auth_token) ? __('A token is saved. Leave blank to keep it.') : __('Enter the Auth Token from your Twilio account.') }}"/>
        @can('sms-settings.update')
            <flux:text>{{ __('Test Connection saves these settings and immediately checks the account credentials with Twilio.') }}</flux:text>
            <div class="flex flex-wrap gap-2">
                <flux:button type="button" wire:click="save" wire:loading.attr="disabled">{{ __('Save Settings') }}</flux:button>
                <flux:button type="button" variant="primary" wire:click="testConnection" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="testConnection">{{ __('Test Connection') }}</span>
                    <span wire:loading wire:target="testConnection">{{ __('Testing connection...') }}</span>
                </flux:button>
            </div>
        @endcan
    </flux:card>
    <flux:card class="space-y-4">
        <flux:heading>{{ __('Incoming messages and delivery tracking') }}</flux:heading>
        <flux:text>{{ __('In Twilio Console, set the incoming-message webhook for your WhatsApp sender to this URL using HTTP POST. Delivery status callbacks are included automatically when sending.') }}</flux:text>
        <flux:input readonly :value="$webhookUrl" label="{{ __('Incoming-message URL') }}"/>
        <flux:text>{{ __('Use your public HTTPS application address. Webhook status becomes verified after a signed Twilio callback is received.') }}</flux:text>
        <flux:text>{{ __('Webhook status: :status', ['status' => $integration->twilioConfigured() ? ($integration->webhook_status ?: 'unverified') : 'not_configured']) }}</flux:text>
    </flux:card>
    @can('sms-settings.update')
        <flux:card class="space-y-3">
            <flux:heading>{{ __('Notification routes') }}</flux:heading>
            <flux:select wire:model.live="notificationEvent" :label="__('Event')">
                @foreach ($notificationEvents as $code => $label)
                    <flux:select.option value="{{ $code }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="notificationMode" :label="__('Channel')">
                <flux:select.option value="inherit">{{ __('Use existing settings') }}</flux:select.option>
                <flux:select.option value="sms">{{ __('SMS only') }}</flux:select.option>
                <flux:select.option value="whatsapp">{{ __('WhatsApp only') }}</flux:select.option>
                <flux:select.option value="both">{{ __('SMS and WhatsApp') }}</flux:select.option>
            </flux:select>
            @if (in_array($notificationMode, ['whatsapp', 'both'], true))
                <flux:select wire:model="notificationTemplate" :label="__('Approved template and language')">
                    <flux:select.option value="">{{ __('Select template') }}</flux:select.option>
                    @foreach ($approvedTemplates as $template)
                        <flux:select.option value="{{ $template->id }}">{{ $template->name }} · {{ $template->language }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
            <flux:button wire:click="saveNotificationRoute">{{ __('Save notification route') }}</flux:button>
        </flux:card>
    @endcan
    <flux:text>{{ __('Use payment reminders for specific tailoring orders or invoices. Lending and debt collection are prohibited on WhatsApp.') }}</flux:text>
    <flux:card class="space-y-3"><flux:heading>{{ __('Recent messages') }}</flux:heading>
        @forelse($messages as $message)<div class="flex flex-wrap justify-between gap-2 border-b border-zinc-200 py-2 dark:border-zinc-700"><span>{{ $message->phone }}</span><span>{{ $message->direction }} / {{ $message->status }}</span><span>{{ $message->created_at }}</span></div>@empty<flux:text>{{ __('No messages yet.') }}</flux:text>@endforelse
    </flux:card>
</flux:main></div>
