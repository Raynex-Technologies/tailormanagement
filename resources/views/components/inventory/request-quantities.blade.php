@props(['item'])

@php($unit = $item->inventoryItem?->unit)
<dl {{ $attributes->class('grid grid-cols-2 gap-x-3 gap-y-2 text-sm sm:grid-cols-4') }}>
    <div>
        <dt class="text-zinc-600 dark:text-zinc-400">{{ __('Requested') }}</dt>
        <dd class="font-medium"><x-inventory.quantity :value="$item->qty_requested" :unit="$unit" /></dd>
    </div>
    <div>
        <dt class="text-zinc-600 dark:text-zinc-400">{{ __('Approved') }}</dt>
        <dd class="font-medium"><x-inventory.quantity :value="$item->qty_approved" :unit="$unit" /></dd>
    </div>
    <div>
        <dt class="text-zinc-600 dark:text-zinc-400">{{ __('Issued') }}</dt>
        <dd class="font-medium"><x-inventory.quantity :value="$item->qty_issued ?? 0" :unit="$unit" /></dd>
    </div>
    <div>
        <dt class="text-zinc-600 dark:text-zinc-400">{{ __('Remaining to issue') }}</dt>
        <dd class="font-semibold"><x-inventory.quantity :value="$item->qty_approved === null ? null : $item->remaining_to_issue" :unit="$unit" /></dd>
    </div>
</dl>
