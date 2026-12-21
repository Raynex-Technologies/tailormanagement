<div>
    <flux:main class="space-y-6">
        <x-studio.workspace-header :title="__('WhatsApp Templates')" :subtitle="__('Choose an active branch to manage its WhatsApp templates.')" />
        <flux:callout variant="warning">
            {{ __('Select an active branch before managing WhatsApp templates.') }}
            {{ __('If no active branch is available, create or activate one in Administration, then select it from the sidebar.') }}
        </flux:callout>
    </flux:main>
</div>
