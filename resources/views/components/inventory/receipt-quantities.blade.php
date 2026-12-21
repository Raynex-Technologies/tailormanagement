@props(['item'])

@php($unit = $item->inventoryItem?->unit)
<dl {{ $attributes->class('grid grid-cols-3 gap-3 text-sm') }}>
    <div>
        <dt class="text-zinc-600 dark:text-zinc-400">{{ __('Ordered') }}</dt>
        <dd class="font-medium"><x-inventory.quantity :value="$item->qty_ordered" :unit="$unit" /></dd>
    </div>
    <div>
        <dt class="text-zinc-600 dark:text-zinc-400">{{ __('Received') }}</dt>
        <dd class="font-medium"><x-inventory.quantity :value="$item->qty_received" :unit="$unit" /></dd>
    </div>
    <div>
        <dt class="text-zinc-600 dark:text-zinc-400">{{ __('Pending') }}</dt>
        <dd class="font-semibold"><x-inventory.quantity :value="$item->pending_qty" :unit="$unit" /></dd>
    </div>
</dl>
