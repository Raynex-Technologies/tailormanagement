<flux:main class="studio-workspace space-y-5">
    <x-studio.workspace-header :title="__('Receive Goods')" :subtitle="__('Confirm delivered quantities and record the receipt against this purchase order.')">
        <x-slot:breadcrumbs>
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                <flux:breadcrumbs.item :href="route('procurement.receiving.index')" wire:navigate>{{ __('Receiving') }}</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $purchaseOrder->po_no }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
        </x-slot:breadcrumbs>

        <x-slot:status>
            <flux:badge :color="$purchaseOrder->status->color()">{{ $purchaseOrder->status->label() }}</flux:badge>
        </x-slot:status>

        <x-slot:meta>
            <span>{{ $purchaseOrder->po_no }}</span>
            <span>{{ $purchaseOrder->supplier?->name ?? __('Supplier unrecorded') }}</span>
            @if ($purchaseOrder->branch)<span>{{ $purchaseOrder->branch->name }}</span>@endif
        </x-slot:meta>
    </x-studio.workspace-header>

    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-circle" role="alert">{{ session('error') }}</flux:callout>
    @endif

    <form wire:submit="receive" class="studio-panel space-y-4">
        <div>
            <h2 class="text-lg font-semibold">{{ __('Items in this delivery') }}</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Check the suggested quantities against the delivery. Enter 0 for any line that did not arrive.') }}</p>
        </div>

        @foreach (['items', 'qty', 'cost', 'inventory', 'receipt', 'status'] as $key)
            @error($key)
                <flux:callout variant="danger" icon="exclamation-circle" role="alert">{{ $message }}</flux:callout>
            @enderror
        @endforeach

        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach ($purchaseOrder->items as $item)
                @php
                    $unit = $item->inventoryItem?->unit;
                    $warning = $item->selection_warning;
                @endphp
                <li wire:key="receiving-line-{{ $item->id }}" class="grid gap-3 border-t border-zinc-200 py-4 dark:border-zinc-700 lg:grid-cols-[1fr_1fr_minmax(14rem,1fr)]" data-receiving-line="{{ $item->id }}">
                    <x-inventory.item-identity :name="$item->item_name" :variation="$item->variation_description"
                        :sku="$item->sku ?? $item->inventoryItem?->sku" :warning="$warning" />
                    <x-inventory.receipt-quantities :item="$item" />
                    @if ($item->pending_qty > 0 && ! $warning)
                        <div class="grid min-w-0 grid-cols-2 gap-3">
                            <flux:input type="number" min="0" :max="$item->pending_qty" step="0.01"
                                :label="$unit ? __('Receive (:unit)', ['unit' => $unit]) : __('Quantity to receive')"
                                wire:model.live.blur="receivingItems.{{ $item->id }}.qty_received" />
                            <x-money-input :label="$unit ? __('Unit cost (:unit)', ['unit' => $unit]) : __('Actual unit cost')" min="0" step="0.01"
                                wire:model.live.blur="receivingItems.{{ $item->id }}.unit_cost" />
                            @error('receivingItems.'.$item->id.'.qty_received')
                                <p class="col-span-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                            @error('receivingItems.'.$item->id.'.unit_cost')
                                <p class="col-span-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    @elseif ($item->pending_qty <= 0)
                        <div><flux:badge color="green">{{ __('Fully Received') }}</flux:badge></div>
                    @endif
                </li>
            @endforeach
        </ul>

        <flux:textarea wire:model="note" rows="2" label="{{ __('Receipt note (optional)') }}" />

        <div class="flex flex-wrap items-end justify-between gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
            <div aria-live="polite" class="text-sm">
                <p class="font-semibold">{{ trans_choice(':count line selected|:count lines selected', $selectedLineCount, ['count' => $selectedLineCount]) }}</p>
                @if ($selectedLineCount && $partialReceipt)
                    <p class="text-zinc-600 dark:text-zinc-400">{{ __('This records a partial receipt. Remaining stock stays pending on this purchase order.') }}</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button variant="ghost" :href="route('procurement.pos.show', $purchaseOrder)" wire:navigate>{{ __('View Purchase Order') }}</flux:button>
                <flux:button type="submit" variant="primary" :disabled="$selectedLineCount === 0"
                    wire:loading.attr="disabled" wire:target="receive">
                    {{ $partialReceipt && $selectedLineCount ? __('Record Partial Receipt') : __('Receive Goods') }}
                </flux:button>
            </div>
        </div>
    </form>

    @if ($purchaseOrder->goodsReceipts->isNotEmpty())
        <section class="studio-panel space-y-3">
            <h2 class="text-lg font-semibold">{{ __('Previous Receipts') }}</h2>
            @foreach ($purchaseOrder->goodsReceipts as $grn)
                @include('livewire.partials.procurement-receipt-lines')
            @endforeach
        </section>
    @endif
</flux:main>
