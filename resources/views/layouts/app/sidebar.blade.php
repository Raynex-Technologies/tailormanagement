<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body
        class="app-layout studio-shell min-h-screen"
        x-data="{
            desktopSidebarCollapsed: false,
            mobileNavigationOpen: false,
            init() {
                this.desktopSidebarCollapsed = localStorage.getItem('desktopSidebarCollapsed') === 'true';
                this.$watch('desktopSidebarCollapsed', collapsed => localStorage.setItem('desktopSidebarCollapsed', collapsed));
            },
            closeMobileNavigation() {
                this.mobileNavigationOpen = false;
                this.$nextTick(() => document.getElementById('mobile-navigation-toggle')?.focus());
            },
        }"
        @keydown.escape.window="if (mobileNavigationOpen) closeMobileNavigation()"
        @resize.window="if (window.matchMedia('(min-width: 64rem)').matches) mobileNavigationOpen = false"
        x-on:livewire:navigating.document="mobileNavigationOpen = false"
    >
        @php
            $businessName = $businessName ?? 'TailorPro';
            $businessLogoUrl = $businessLogoUrl ?? null;
            $urgentOpenOrdersCount = (int) ($urgentOpenOrdersCount ?? 0);
            $calendarNavUrl = \Illuminate\Support\Facades\Route::has('calendar.index')
                ? route('calendar.index')
                : url('/calendar');
            $systemUiCssVariables = $systemUiCssVariables ?? \App\Support\SystemUiSettings::cssVariables();
            $storefrontModuleEnabled = module_enabled('storefront');
            $bookingsModuleEnabled = module_enabled('bookings');
            $ordersModuleEnabled = module_enabled('orders');
            $inventoryModuleEnabled = module_enabled('inventory');
            $installmentsModuleEnabled = module_enabled('installments');
        @endphp

        <style>
            :root {
                {!! $systemUiCssVariables !!}
            }
        </style>

        <a href="#workspace-content" class="studio-skip-link">{{ __('Skip to content') }}</a>
        <div class="studio-workspace-frame" :class="{ 'is-navigation-collapsed': desktopSidebarCollapsed }">
            <div
                x-cloak x-show="mobileNavigationOpen" x-transition.opacity
                class="studio-nav-backdrop" aria-hidden="true"
                @click="closeMobileNavigation()"
            ></div>

            <aside
                id="workspace-sidebar"
                class="studio-sidebar"
                :class="{ 'is-mobile-open': mobileNavigationOpen }"
                :role="mobileNavigationOpen ? 'dialog' : null"
                :aria-modal="mobileNavigationOpen ? 'true' : null"
                aria-label="{{ __('Sidebar') }}"
                x-trap.inert.noscroll="mobileNavigationOpen"
            >
                <div class="studio-brand-row">
                    <x-studio.navigation-tooltip>
                        <x-slot:label>
                            <span x-text="desktopSidebarCollapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))">{{ __('Collapse sidebar') }}</span>
                        </x-slot:label>

                        <button
                            type="button"
                            class="studio-shell-action studio-sidebar-toggle hidden lg:inline-flex"
                            @click="desktopSidebarCollapsed = !desktopSidebarCollapsed"
                            aria-label="{{ __('Collapse sidebar') }}"
                            :aria-label="desktopSidebarCollapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))"
                            :aria-expanded="!desktopSidebarCollapsed"
                            aria-controls="workspace-navigation"
                        >
                            <x-studio.icon name="left" class="size-3" x-show="!desktopSidebarCollapsed" x-cloak />
                            <x-studio.icon name="right" class="size-3" x-show="desktopSidebarCollapsed" x-cloak />
                        </button>
                    </x-studio.navigation-tooltip>
                    <a href="{{ route('dashboard') }}" wire:navigate aria-label="{{ $businessName }}" class="studio-brand-link">
                        @if ($businessLogoUrl)
                            <img src="{{ $businessLogoUrl }}" alt="" class="studio-brand-icon object-contain p-1">
                        @else
                            <span class="studio-brand-icon studio-brand-mark">
                                <x-app-logo-icon class="size-5" />
                            </span>
                        @endif
                        <span class="studio-brand studio-brand-name truncate">{{ $businessName }}</span>
                    </a>
                    <button type="button" @click="closeMobileNavigation()" class="studio-shell-action inline-flex lg:hidden" aria-label="{{ __('Close navigation') }}">
                        <x-studio.icon name="close" class="size-5" />
                    </button>
                </div>

                <nav
                    id="workspace-navigation"
                    aria-label="{{ __('Workspace navigation') }}"
                    class="sidebar-nav-groups custom-scrollbar"
                    x-effect="
                        if (mobileNavigationOpen || window.matchMedia('(min-width: 64rem)').matches) {
                            $nextTick(() => {
                                const current = $el.querySelector('[aria-current=page]');
                                if (!current) return;
                                const item = current.getBoundingClientRect();
                                const menu = $el.getBoundingClientRect();
                                if (item.top < menu.top || item.bottom > menu.bottom) {
                                    $el.scrollTop += item.top - menu.top - ($el.clientHeight - item.height) / 2;
                                }
                            });
                        }
                    "
                >
                    @include('layouts.app.workspace-navigation')
                </nav>

                @if (auth()->user()->isGlobalAdmin())
                    <livewire:admin.branch-switcher />
                @endif
            </aside>

            <div class="app-main-shell">
                @include('layouts.app.workspace-topbar')

                <main id="workspace-content" tabindex="-1" class="studio-content">
                    <x-branch-required-banner />
                    {{ $slot }}
                </main>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
