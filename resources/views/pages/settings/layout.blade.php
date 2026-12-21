<div>
    <x-studio.workspace-header :title="$heading ?? __('Settings')" :subtitle="$subheading ?? __('Manage your profile and account settings')">
        <x-slot:breadcrumbs>
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                <flux:breadcrumbs.item>{{ __('Personal settings') }}</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $heading ?? __('Settings') }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
        </x-slot:breadcrumbs>
    </x-studio.workspace-header>

    <div class="grid min-w-0 gap-4 md:grid-cols-[minmax(0,13rem)_minmax(0,1fr)] md:gap-8">
        <div class="min-w-0">
            <flux:navlist aria-label="{{ __('Personal settings sections') }}">
                <flux:navlist.item :href="route('profile.edit')" wire:navigate>{{ __('Profile') }}</flux:navlist.item>
                <flux:navlist.item :href="route('user-password.edit')" wire:navigate>{{ __('Password') }}</flux:navlist.item>
                @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                    <flux:navlist.item :href="route('two-factor.show')" wire:navigate>{{ __('Two-Factor Auth') }}</flux:navlist.item>
                @endif
                <flux:navlist.item :href="route('appearance.edit')" wire:navigate>{{ __('Appearance') }}</flux:navlist.item>
            </flux:navlist>
        </div>

        <flux:separator class="md:hidden" />

        <div class="min-w-0 w-full max-w-lg">{{ $slot }}</div>
    </div>
</div>
