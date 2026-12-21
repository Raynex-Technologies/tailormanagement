@props(['label'])

<flux:tooltip position="right" gap="20" label class="studio-nav-tooltip">
    {{ $slot }}

    <flux:tooltip.content
        class="studio-nav-tooltip-label"
        @beforetoggle="
            if ($event.newState === 'open' && (!desktopSidebarCollapsed || mobileNavigationOpen || !window.matchMedia('(min-width: 64rem)').matches)) {
                $event.preventDefault();
            }
        "
        x-effect="if ((!desktopSidebarCollapsed || mobileNavigationOpen) && $el.matches(':popover-open')) $el.hidePopover()"
    >{{ $label }}</flux:tooltip.content>
</flux:tooltip>
