@props(['title', 'subtitle'])

<header
    {{ $attributes->class(['studio-workspace-header']) }}
    data-theme-hero data-workspace-page-header
>
    <div class="mb-3 flex items-start justify-between gap-4">
        <nav class="min-w-0" aria-label="{{ __('Breadcrumbs') }}">
            @isset($breadcrumbs)
                {{ $breadcrumbs }}
            @else
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                    <flux:breadcrumbs.item aria-current="page">{{ $title }}</flux:breadcrumbs.item>
                </flux:breadcrumbs>
            @endisset
        </nav>
        @isset($corner)
            <div class="shrink-0">{{ $corner }}</div>
        @endisset
    </div>

    <div class="flex flex-wrap items-end justify-between gap-x-5 gap-y-3">
        <div class="min-w-0 flex-1 basis-72">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                {{ $leading ?? '' }}
                <h1 class="studio-title">{{ $title }}</h1>
                {{ $status ?? '' }}
            </div>

            <p class="studio-workspace-header-detail mt-1 max-w-3xl text-sm" data-workspace-header-subtitle>{{ $subtitle }}</p>

            @if (isset($meta) && $meta->hasActualContent())
                <div class="studio-workspace-header-detail mt-2 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                    {{ $meta }}
                </div>
            @endif
        </div>

        @if (isset($actions) && $actions->hasActualContent())
            <div class="studio-workspace-header-actions ms-auto flex min-w-0 flex-wrap items-center justify-end gap-2">
                {{ $actions }}
            </div>
        @endif
    </div>
</header>
