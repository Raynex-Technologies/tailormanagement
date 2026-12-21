@props(['active' => 'business', 'wireTabs' => false])

@php
    $sections = [
        __('Business & orders') => ['business' => __('Business Settings'), 'orders' => __('Order Settings')],
        __('Billing') => ['payment_methods' => __('Payment Methods'), 'tax' => __('Tax Settings'), 'invoice_templates' => __('Invoice Templates')],
        __('Appearance & email') => ['email' => __('Email Settings')],
    ];

    if (auth()->user()->can('settings.system-ui.view')) {
        $sections[__('Appearance & email')]['system_ui'] = __('System UI Settings');
    }
@endphp

<nav aria-label="{{ __('Settings sections') }}" class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3" data-settings-navigation>
    @foreach ($sections as $section => $tabs)
        <div class="min-w-0 rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-white/10 dark:bg-white/5" role="group" aria-label="{{ $section }}">
            <p class="px-2 text-xs font-semibold text-zinc-600 dark:text-zinc-300" aria-hidden="true">{{ $section }}</p>
            <div class="mt-1 flex flex-wrap gap-1">
                @foreach ($tabs as $key => $label)
                    @php
                        $isActive = $active === $key;
                        $tabClass = 'inline-flex min-h-11 items-center rounded-lg px-2.5 py-2 text-left text-sm font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--tm-accent)]';
                        $tabClass .= $isActive ? ' tm-active' : ' text-zinc-700 hover:bg-zinc-200 dark:text-zinc-200 dark:hover:bg-white/10';
                    @endphp
                    @if ($wireTabs && $key !== 'email')
                        <button type="button" wire:key="settings-tab-{{ $key }}" wire:click="$set('tab', '{{ $key }}')"
                            data-settings-tab="{{ $key }}" @if ($isActive) aria-current="page" @endif class="{{ $tabClass }}">
                            {{ $label }}
                        </button>
                    @else
                        <a wire:key="settings-tab-{{ $key }}" href="{{ $key === 'email' ? route('administration.email-setup') : route('administration.settings', ['tab' => $key]) }}"
                            wire:navigate data-settings-tab="{{ $key }}" @if ($isActive) aria-current="page" @endif class="{{ $tabClass }}">
                            {{ $label }}
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    @endforeach
</nav>
