@props(['title', 'subtitle'])

<x-studio.workspace-header :$title :$subtitle>
    <x-slot:breadcrumbs>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate icon="home" :aria-label="__('Dashboard')" />
            <flux:breadcrumbs.item :href="route('reports.index')" wire:navigate>{{ __('Reports') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ $title }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>
    </x-slot:breadcrumbs>

    <x-slot:meta><x-administration.branch-scope /></x-slot:meta>
    <x-slot:actions>{{ $slot }}</x-slot:actions>
</x-studio.workspace-header>
