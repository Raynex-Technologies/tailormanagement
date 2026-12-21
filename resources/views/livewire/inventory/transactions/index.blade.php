<div class="studio-workspace">
    <flux:main class="p-0">
        <x-studio.workspace-header :title="__('Inventory Transactions')" :subtitle="__('Trace stock receipts, issues, and adjustments.')">
            <x-slot:breadcrumbs>
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                    <flux:breadcrumbs.item :href="route('inventory.stock')" wire:navigate>{{ __('Inventory') }}</flux:breadcrumbs.item>
                    <flux:breadcrumbs.item>{{ __('Transactions') }}</flux:breadcrumbs.item>
                </flux:breadcrumbs>
            </x-slot:breadcrumbs>
        </x-studio.workspace-header>

        <x-studio.metrics class="mb-4" aria-label="{{ __('Filtered inventory movements') }}">
            <x-studio.metric :label="__('Transactions')" :value="$movementCounts->sum()" />
            <x-studio.metric :label="__('Receipts')" :value="$movementCounts->get('receive', 0)" />
            <x-studio.metric :label="__('Issues')" :value="$movementCounts->get('issue', 0)" />
            <x-studio.metric :label="__('Adjustments')" :value="$movementCounts->get('adjust', 0)" />
        </x-studio.metrics>

        {{-- Filters --}}
        <flux:card class="mb-6">
            @if ($receipt !== '')
                <p class="mb-3 text-sm font-medium">{{ __('Goods Receipt') }} {{ $receipt }}</p>
            @endif
            <div class="grid items-end gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    label="{{ __('Search') }}" placeholder="{{ __('Item name or SKU') }}"
                    icon="magnifying-glass"
                />

                <flux:select wire:model.live="typeFilter" label="{{ __('Type') }}">
                    <flux:select.option value="">All Types</flux:select.option>
                    @foreach ($transactionTypes as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="itemFilter" label="{{ __('Item') }}">
                    <flux:select.option value="">All Items</flux:select.option>
                    @foreach ($items as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input
                    wire:model.live="dateFrom"
                    type="date"
                    label="{{ __('From') }}"
                />

                <flux:input
                    wire:model.live="dateTo"
                    type="date"
                    label="{{ __('To') }}"
                />

                <div class="flex flex-wrap items-end gap-2">
                    <flux:select wire:model.live="perPage" label="{{ __('Rows') }}" class="min-w-16 flex-1">
                        <flux:select.option value="15">15</flux:select.option>
                        <flux:select.option value="25">25</flux:select.option>
                        <flux:select.option value="50">50</flux:select.option>
                    </flux:select>

                    <flux:button size="sm" variant="ghost" wire:click="clearFilters" title="Clear Filters">
                        {{ __('Reset') }}
                    </flux:button>
                </div>
            </div>
        </flux:card>

        {{-- Transactions Table --}}
        <flux:card>
            <div class="overflow-x-auto custom-scrollbar-light" tabindex="0" role="region" aria-label="{{ __('Inventory movement ledger') }}">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                    <thead>
                        <tr class="text-left text-sm font-semibold text-zinc-900 dark:text-white">
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Item') }}</th>
                            <th class="px-4 py-3">{{ __('Branch') }}</th>
                            <th class="px-4 py-3">{{ __('Reference') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Type') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Qty') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Unit Cost') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Total Cost') }}</th>
                            <th class="px-4 py-3">{{ __('Created By') }}</th>
                            <th class="px-4 py-3">{{ __('Note') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($transactions as $transaction)
                            @php
                                $typeColor = match($transaction->type) {
                                    \App\Enums\InventoryTransactionType::Receive => 'green',
                                    \App\Enums\InventoryTransactionType::Issue => 'red',
                                    \App\Enums\InventoryTransactionType::Adjust => 'amber',
                                    \App\Enums\InventoryTransactionType::Return => 'blue',
                                    default => 'zinc',
                                };
                                $qtySign = $transaction->qty >= 0 ? '+' : '';
                                $qtyClass = $transaction->qty >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400';
                            @endphp
                            <tr class="text-sm text-zinc-700 dark:text-zinc-300" wire:key="txn-{{ $transaction->id }}">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex flex-col">
                                        <span>{{ $transaction->created_at->format('M d, Y') }}</span>
                                        <span class="text-xs text-zinc-500">{{ $transaction->created_at->format('H:i') }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <x-inventory.item-identity :name="$transaction->item?->name ?? __('Historical item')"
                                        :variation="$transaction->stockUnit?->variant?->display_name"
                                        :sku="$transaction->stockUnit?->sku ?? $transaction->item?->sku" />
                                </td>
                                <td class="px-4 py-3">{{ $transaction->branch?->name ?? __('Unrecorded') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @php($reference = $transaction->reference)
                                    @if ($reference instanceof \App\Models\GoodsReceipt)
                                        @if ($reference->purchaseOrder && auth()->user()->can('procurement.view') && auth()->user()->can('view', $reference->purchaseOrder))
                                            <a class="studio-link" href="{{ route('procurement.pos.show', $reference->purchaseOrder).'#receipt-'.$reference->id }}">{{ $reference->grn_no }}</a>
                                        @else
                                            {{ $reference->grn_no }}
                                        @endif
                                    @elseif ($reference instanceof \App\Models\OrderStockRequest)
                                        @if (module_enabled('orders') && auth()->user()->can('view', $reference))
                                            <a class="studio-link" href="{{ route('store.stock-requests.show', $reference) }}" wire:navigate>{{ $reference->reference_label }}</a>
                                        @else
                                            {{ $reference->reference_label }}
                                        @endif
                                    @elseif ($reference instanceof \App\Models\PosSale)
                                        @can('view', $reference)
                                            <a class="studio-link" href="{{ route('inventory.sales.show', $reference) }}" wire:navigate>{{ $reference->sale_number }}</a>
                                        @else
                                            {{ $reference->sale_number }}
                                        @endcan
                                    @elseif ($reference instanceof \App\Models\Order)
                                        @if (module_enabled('orders') && auth()->user()->can('view', $reference))
                                            <a class="studio-link" href="{{ route('orders.show', $reference) }}" wire:navigate>{{ $reference->order_no }}</a>
                                        @else
                                            {{ $reference->order_no }}
                                        @endif
                                    @else
                                        <span aria-label="{{ __('No linked record') }}">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <flux:badge size="sm" color="{{ $typeColor }}">
                                        {{ $transaction->type->label() }}
                                    </flux:badge>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold {{ $qtyClass }}">
                                    <span class="inline-flex items-baseline">{{ $qtySign }}<x-inventory.quantity :value="$transaction->qty" :unit="$transaction->item?->unit" /></span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono">
                                    @if ($transaction->unit_cost)
                                        {{ number_format($transaction->unit_cost, 2) }}
                                    @else
                                        <span class="text-zinc-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-mono">
                                    @if ($transaction->total_cost)
                                        {{ number_format($transaction->total_cost, 2) }}
                                    @else
                                        <span class="text-zinc-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    {{ $transaction->creator?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 max-w-xs truncate" title="{{ $transaction->note }}">
                                    {{ $transaction->note ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-12 text-center">
                                    <div class="flex flex-col items-center gap-2">
                                        <x-icon name="description" class="size-12 text-zinc-300 dark:text-zinc-600" />
                                        <flux:text class="text-zinc-500 dark:text-zinc-400">
                                            {{ __('No transactions found for the selected filters.') }}
                                        </flux:text>
                                        <flux:button size="sm" variant="ghost" wire:click="clearFilters">
                                            {{ __('Clear Filters') }}
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transactions->hasPages())
                <div class="mt-4 border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                    {{ $transactions->links() }}
                </div>
            @endif
        </flux:card>
    </flux:main>
</div>
