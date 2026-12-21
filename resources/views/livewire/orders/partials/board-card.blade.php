@php
    $priority = $order->priority;
    $priorityTone = match ($priority?->value) {
        'urgent' => 'danger',
        'high' => 'warning',
        default => 'neutral',
    };
    $paymentTone = auth()->user()->can('viewFinancials', $order)
        ? match ($order->payment_status) {
            \App\Enums\PaymentStatus::Unpaid => 'danger',
            \App\Enums\PaymentStatus::Paid => 'success',
            \App\Enums\PaymentStatus::Partial => 'warning',
        }
        : null;
    $wearerNames = $order->lines->pluck('wearer_name_snapshot')->filter()->unique();
    $itemNames = $order->lines->pluck('item_name')->filter()->unique();
    $nextStage = auth()->user()->can('changeStatus', $order)
        ? collect($boardStatuses)->first(fn ($stage) => $order->canTransitionTo($stage))
        : null;
@endphp

<article
    class="studio-board-card"
    wire:key="board-order-{{ $order->id }}"
    data-board-order="{{ $order->id }}"
    @if ($paymentTone)
        data-payment-tone="{{ $paymentTone }}"
    @endif
    @if ($nextStage)
        draggable="true"
        @dragstart="startDrag($event, {{ $order->id }}, '{{ $order->status->value }}')"
        @dragend="endDrag()"
    @endif
>
    <div class="flex flex-wrap items-start justify-between gap-x-2 gap-y-1">
        <h3 class="min-w-0 font-semibold [overflow-wrap:anywhere]">{{ $order->customer?->name ?? __('Unknown customer') }}</h3>
        <x-studio.status :tone="$priorityTone" class="gap-1">
            @if ($priority?->value === 'urgent')
                <x-studio.icon name="time" class="size-3.5" />
            @endif
            {{ $priority?->label() ?? __('Normal') }}
        </x-studio.status>
    </div>
    <div class="mt-1 flex flex-wrap items-baseline gap-x-2 gap-y-1 text-xs">
        <a href="{{ route('orders.show', $order) }}" class="studio-link font-semibold [overflow-wrap:anywhere]" data-board-order-link wire:navigate>{{ $order->order_no }}</a>
        @if ($order->customer?->phone)
            <span class="studio-muted">{{ $order->customer->phone }}</span>
        @endif
    </div>

    @if ($itemNames->isNotEmpty())
        <p class="mt-2 text-sm [overflow-wrap:anywhere]">{{ $itemNames->take(2)->implode(', ') }}@if ($itemNames->count() > 2) {{ __('+ :count more', ['count' => $itemNames->count() - 2]) }}@endif</p>
    @endif
    @if ($wearerNames->isNotEmpty() && ($wearerNames->count() > 1 || $wearerNames->first() !== $order->customer?->name))
        <p class="studio-muted mt-1 text-xs [overflow-wrap:anywhere]">{{ __('For :names', ['names' => $wearerNames->implode(', ')]) }}</p>
    @endif

    @if ($order->due_date)
        <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
            <x-studio.icon name="calendar" class="studio-muted size-4" />
            <time datetime="{{ $order->due_date->toDateString() }}">{{ __('Due :date', ['date' => $order->due_date->format('d M Y')]) }}</time>
            @if ($order->isOverdue())
                <x-studio.status tone="danger">{{ __('Overdue') }}</x-studio.status>
            @endif
        </div>
    @endif

    @if ($paymentTone)
        <div class="studio-board-card-footer">
            <span class="flex items-center gap-1.5">
                <x-studio.icon name="payment" class="studio-muted size-4" />
                <x-studio.status :tone="$paymentTone">{{ $order->payment_status->label() }}</x-studio.status>
            </span>
            <span class="text-right font-semibold tabular-nums [overflow-wrap:anywhere]">{{ __('Balance: :amount', ['amount' => money_currency($order->balance_due, $order->currency ?: 'TZS')]) }}</span>
        </div>
    @endif

    @if ($nextStage)
        <flux:button type="button" size="sm" variant="outline" class="mt-3 w-full min-h-11 whitespace-normal"
            aria-label="{{ __('Move :order to :stage', ['order' => $order->order_no, 'stage' => $nextStage->label()]) }}"
            x-on:click="moveFromControl($el, {{ $order->id }}, '{{ $nextStage->value }}')"
            x-bind:disabled="movingOrderId !== null"
            data-board-move
        >
            <span x-text="movingOrderId === {{ $order->id }} ? @js(__('Moving…')) : @js(__('Move to :stage', ['stage' => $nextStage->label()]))">{{ __('Move to :stage', ['stage' => $nextStage->label()]) }}</span>
        </flux:button>
    @endif
</article>
