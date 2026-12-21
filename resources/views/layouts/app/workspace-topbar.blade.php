<header
    class="studio-topbar"
    data-workspace-topbar
    x-data="{
        resizeObserver: null,
        init() {
            const shell = this.$el.closest('.app-main-shell');
            const measure = () => shell.style.setProperty('--studio-topbar-height', `${this.$el.offsetHeight}px`);
            measure();
            this.resizeObserver = new ResizeObserver(measure);
            this.resizeObserver.observe(this.$el);
            this.$nextTick(() => shell.querySelector('[data-workspace-scroll-target]:target')?.scrollIntoView());
        },
        destroy() {
            this.resizeObserver?.disconnect();
        },
    }"
>
    <div class="studio-topbar-leading">
        <button
            id="mobile-navigation-toggle"
            type="button"
            class="studio-shell-action inline-flex lg:hidden"
            @click="mobileNavigationOpen = true"
            :aria-expanded="mobileNavigationOpen"
            aria-controls="workspace-sidebar"
            aria-label="{{ __('Open navigation') }}"
        >
            <x-studio.icon name="menu" class="size-5" />
        </button>
        <span class="studio-brand min-w-0 truncate font-semibold lg:hidden">{{ $businessName }}</span>
    </div>

    @include('layouts.app.workspace-search')

    <div class="studio-topbar-actions">
        <a href="{{ $calendarNavUrl }}" wire:navigate class="studio-shell-action relative inline-flex" aria-label="{{ __('Calendar') }}" title="{{ __('Calendar') }}">
            <x-studio.icon name="calendar" class="size-5" />
            @if ($urgentOpenOrdersCount > 0)
                <span class="absolute right-1.5 top-1.5 size-2 rounded-full bg-orange-500" aria-hidden="true"></span>
            @endif
        </a>
        @can('messages.use')
            <a href="{{ route('messages.index') }}" wire:navigate class="studio-shell-action hidden sm:inline-flex" aria-label="{{ __('Staff messages') }}" title="{{ __('Staff messages') }}">
                <x-studio.icon name="mail" class="size-5" />
            </a>
        @endcan
        <livewire:notifications.notification-bell />
        <button
            type="button"
            class="studio-shell-action inline-flex"
            role="switch"
            aria-label="{{ __('Dark mode') }}"
            :aria-checked="$flux.dark"
            :title="$flux.dark ? @js(__('Switch to light mode')) : @js(__('Switch to dark mode'))"
            @click="$flux.appearance = $flux.dark ? 'light' : 'dark'"
        >
            <span x-show="!$flux.dark"><flux:icon.moon class="size-5" /></span>
            <span x-show="$flux.dark" x-cloak><flux:icon.sun class="size-5" /></span>
        </button>

        <flux:dropdown position="bottom" align="end">
            <button type="button" class="studio-shell-action inline-flex" aria-label="{{ __('Account menu') }}" title="{{ __('Account menu') }}">
                <x-studio.icon name="person" class="size-5" />
            </button>

            <flux:menu class="w-64 max-w-[calc(100vw-2rem)] text-[var(--studio-text)]">
                <div class="border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
                    <div class="truncate text-sm font-semibold">{{ auth()->user()->name }}</div>
                    <div class="truncate text-xs text-zinc-600 dark:text-zinc-300">{{ auth()->user()->email }}</div>
                    <div class="mt-1 text-xs capitalize text-zinc-600 dark:text-zinc-300">
                        {{ str(auth()->user()->roles->first()?->name ?? __('User'))->replace('_', ' ') }}
                    </div>
                </div>

                <flux:menu.item :href="route('profile.edit')" wire:navigate>
                    <x-studio.icon name="person" class="size-4" /> {{ __('Profile') }}
                </flux:menu.item>
                <flux:menu.item :href="route('appearance.edit')" wire:navigate>
                    <x-studio.icon name="settings" class="size-4" /> {{ __('Appearance') }}
                </flux:menu.item>
                <flux:menu.separator />
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <flux:menu.item as="button" type="submit" class="w-full text-red-600 dark:text-red-400">
                        <x-studio.icon name="logout" class="size-4" /> {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </div>
</header>
