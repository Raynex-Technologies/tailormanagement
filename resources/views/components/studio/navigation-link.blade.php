@props(['href', 'label', 'icon', 'current' => false])

<x-studio.navigation-tooltip :$label>
    <a
        href="{{ $href }}"
        wire:navigate
        @if ($current) aria-current="page" @endif
        {{ $attributes->class(['studio-nav-link', 'studio-nav-current' => $current]) }}
    >
        <x-studio.icon :name="$icon" class="size-5" />
        <span class="studio-nav-link-label">{{ $label }}</span>
        {{ $slot }}
    </a>
</x-studio.navigation-tooltip>
