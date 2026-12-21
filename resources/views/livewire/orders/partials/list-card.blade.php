@php
    $detailUrl = route('orders.show', ['order' => $order, 'orders' => $returnFilters]);
@endphp

<article
    class="studio-order-card"
    wire:key="order-{{ $order->id }}"
    data-order-card="{{ $order->id }}"
    data-order-status="{{ $order->status->value }}"
    aria-labelledby="order-title-{{ $order->id }}"
>
    <div class="studio-order-card-summary min-w-0">
        <h2 id="order-title-{{ $order->id }}" class="text-sm font-semibold">
            <a href="{{ $detailUrl }}" class="studio-link studio-order-card-link" wire:navigate>{{ $order->order_no }}</a>
        </h2>
        <p class="mt-1 truncate text-sm" title="{{ $order->customer?->name }}">{{ $order->customer?->name ?? __('Unknown customer') }}</p>
    </div>

    <div class="studio-order-card-status flex min-w-0 flex-wrap items-center gap-1.5">
        <flux:badge size="sm" :color="$order->status->color()">{{ $order->status->label() }}</flux:badge>
        @if ($order->isOverdue())
            <x-studio.status tone="danger">{{ __('Overdue') }}</x-studio.status>
        @endif
        @if (in_array($order->priority?->value, ['urgent', 'high'], true))
            <x-studio.status :tone="$order->priority->value === 'urgent' ? 'danger' : 'warning'" class="gap-1">
                @if ($order->priority->value === 'urgent')
                    <x-studio.icon name="time" class="size-3.5" />
                @endif
                {{ $order->priority->label() }}
            </x-studio.status>
        @endif
    </div>

    <dl class="studio-order-card-schedule min-w-0 text-sm">
        <dt class="studio-muted text-xs">{{ __('Due Date') }}</dt>
        <dd class="mt-1 font-medium">
            @if ($order->due_date)
                <time datetime="{{ $order->due_date->toDateString() }}">{{ $order->due_date->format('d M Y') }}</time>
            @else
                {{ __('Not set') }}
            @endif
        </dd>
    </dl>

    @if ($canViewFinancials)
        @php
            $financials = $order->financialSummary();
        @endphp
        <div class="studio-order-card-financials min-w-0 text-sm">
            <flux:badge size="sm" :color="$financials['status']->color()">{{ $financials['status']->label() }}</flux:badge>
            <p class="mt-1 tabular-nums">
                <span class="studio-muted">{{ __('Balance') }}</span>
                <span class="font-semibold">{{ money_currency($financials['balance'], $order->currency ?: 'TZS') }}</span>
            </p>
        </div>
    @endif

    <div class="studio-order-card-actions">
        <flux:dropdown position="bottom" align="end">
            <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg hover:bg-black/5 dark:hover:bg-white/10" aria-label="{{ __('Actions for :order', ['order' => $order->order_no]) }}">
                <x-studio.icon name="more" class="size-4" />
            </button>
            <flux:menu>
                <flux:menu.item :href="$detailUrl" wire:navigate icon="eye">{{ __('View Order') }}</flux:menu.item>
                @can('update', $order)
                    <flux:menu.item :href="route('orders.edit', $order)" wire:navigate icon="pencil-square">{{ __('Edit Order') }}</flux:menu.item>
                @endcan
            </flux:menu>
        </flux:dropdown>
    </div>
</article>

