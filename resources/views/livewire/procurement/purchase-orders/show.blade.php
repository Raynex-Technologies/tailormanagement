<flux:main class="studio-workspace space-y-5">
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs>
        <flux:breadcrumbs.item href="{{ route('dashboard') }}" icon="home" :aria-label="__('Dashboard')" wire:navigate />
        @can('procurement.po.manage')
            <flux:breadcrumbs.item :href="route('procurement.pos.index')" wire:navigate>{{ __('Purchase Orders') }}</flux:breadcrumbs.item>
        @else
            <flux:breadcrumbs.item :href="route('procurement.receiving.index')" wire:navigate>{{ __('Receiving') }}</flux:breadcrumbs.item>
        @endcan
        <flux:breadcrumbs.item>{{ $purchaseOrder->po_no }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Flash Messages --}}
    @if (session('success'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('success') }}
        </flux:callout>
    @endif

    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-circle">
            {{ session('error') }}
        </flux:callout>
    @endif

    <x-studio.workspace-header :title="$purchaseOrder->po_no" :subtitle="__('Review the supplier, ordered items, and delivery status.')">
        <x-slot:status>
            <flux:badge color="{{ $purchaseOrder->status->color() }}" size="lg">
                {{ $purchaseOrder->status->label() }}
            </flux:badge>
        </x-slot:status>

        <x-slot:meta>
            <span>{{ $purchaseOrder->supplier?->name ?? __('Supplier unrecorded') }}</span>
            @if ($purchaseOrder->branch)<span>{{ $purchaseOrder->branch->name }}</span>@endif
        </x-slot:meta>

        <x-slot:actions>
            @can('markSent', $purchaseOrder)
                <flux:button size="sm" variant="primary" wire:click="markAsSent" wire:loading.attr="disabled" wire:target="markAsSent" wire:confirm="Mark this PO as sent to supplier?">
                    <x-icon name="send" class="mr-1 size-4" />
                    {{ __('Mark as Sent') }}
                </flux:button>
            @endcan

            @can('receive', $purchaseOrder)
                <flux:button size="sm" variant="primary" :href="route('procurement.receiving.show', $purchaseOrder)" wire:navigate>
                    <x-icon name="local_shipping" class="mr-1 size-4" />
                    {{ __('Receive Goods') }}
                </flux:button>
            @endcan

            @can('cancel', $purchaseOrder)
                <flux:button size="sm" variant="danger" wire:click="cancel" wire:loading.attr="disabled" wire:target="cancel" wire:confirm="Are you sure you want to cancel this PO?">
                    <x-icon name="cancel" class="mr-1 size-4" />
                    {{ __('Cancel') }}
                </flux:button>
            @endcan
        </x-slot:actions>
    </x-studio.workspace-header>

    @if ($purchaseOrder->status === \App\Enums\PurchaseOrderStatus::Draft && auth()->user()->can('procurement.receive'))
        <flux:callout variant="warning" icon="exclamation-triangle">{{ __('Mark this purchase order as sent before receiving goods.') }}</flux:callout>
    @endif

    <x-studio.metrics aria-label="{{ __('Purchase order summary') }}">
        <x-studio.metric :label="__('Total amount')" :value="money_tzs($purchaseOrder->total)" />
        <x-studio.metric :label="__('Lines ordered')" :value="$purchaseOrder->items->count()" />
        <x-studio.metric :label="__('Lines pending')" :value="$pendingLineCount" />
        <x-studio.metric :label="__('Expected date')" :value="$purchaseOrder->expected_date?->format('d M Y') ?? __('Unscheduled')" />
    </x-studio.metrics>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Items Table --}}
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <flux:card>
                <flux:heading size="lg" class="mb-4">{{ __('Order Items') }}</flux:heading>

                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($purchaseOrder->items as $item)
                        <li class="grid gap-3 py-4 sm:grid-cols-2" data-po-line="{{ $item->id }}">
                            <x-inventory.item-identity :name="$item->item_name" :variation="$item->variation_description"
                                :sku="$item->sku ?? $item->inventoryItem?->sku" :warning="$item->selection_warning" />
                            <x-inventory.receipt-quantities :item="$item" />
                            <p class="text-sm text-zinc-600 tabular-nums dark:text-zinc-400">
                                {{ money_currency($item->unit_cost) }} {{ __('per unit') }} &middot; {{ __('Line total') }} {{ money_currency($item->line_total) }}
                            </p>
                        </li>
                    @endforeach
                </ul>
            </flux:card>

            {{-- Goods Receipts --}}
            @if ($purchaseOrder->goodsReceipts->isNotEmpty())
                <flux:card>
                    <flux:heading size="lg" class="mb-4">{{ __('Goods Receipts') }}</flux:heading>

                    <div class="space-y-3">
                        @foreach ($purchaseOrder->goodsReceipts as $grn)
                            @include('livewire.partials.procurement-receipt-lines')
                        @endforeach
                    </div>
                </flux:card>
            @endif
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            {{-- Details --}}
            <flux:card>
                <flux:heading size="lg" class="mb-4">{{ __('Details') }}</flux:heading>

                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">{{ __('Created') }}</dt>
                        <dd>{{ $purchaseOrder->created_at->format('M d, Y H:i') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">{{ __('Created By') }}</dt>
                        <dd>{{ $purchaseOrder->creator?->name ?? 'N/A' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">{{ __('Supplier') }}</dt>
                        <dd>{{ $purchaseOrder->supplier?->name ?? 'N/A' }}</dd>
                    </div>
                    @if ($purchaseOrder->purchaseRequest)
                        @can('view', $purchaseOrder->purchaseRequest)
                            <div class="flex justify-between gap-3">
                                <dt class="text-zinc-500">{{ __('Purchase Request') }}</dt>
                                <dd class="text-right">
                                    <a href="{{ route('procurement.requests.show', $purchaseOrder->purchaseRequest) }}" class="studio-link" wire:navigate>
                                        {{ $purchaseOrder->purchaseRequest->request_no }}
                                    </a>
                                </dd>
                            </div>
                        @endcan
                    @endif
                </dl>

                @if ($purchaseOrder->note)
                    <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        <flux:label>{{ __('Note') }}</flux:label>
                        <flux:text class="mt-1 whitespace-pre-wrap">{{ $purchaseOrder->note }}</flux:text>
                    </div>
                @endif
            </flux:card>

            {{-- Supplier Contact --}}
            @if ($purchaseOrder->supplier)
                <flux:card>
                    <flux:heading size="lg" class="mb-4">{{ __('Supplier Contact') }}</flux:heading>

                    <dl class="space-y-2 text-sm">
                        @if ($purchaseOrder->supplier->contact_name)
                            <div>
                                <dt class="text-zinc-500">{{ __('Contact') }}</dt>
                                <dd>{{ $purchaseOrder->supplier->contact_name }}</dd>
                            </div>
                        @endif
                        @if ($purchaseOrder->supplier->phone)
                            <div>
                                <dt class="text-zinc-500">{{ __('Phone') }}</dt>
                                <dd>
                                    <a href="tel:{{ $purchaseOrder->supplier->phone }}" class="studio-link">
                                        {{ $purchaseOrder->supplier->phone }}
                                    </a>
                                </dd>
                            </div>
                        @endif
                        @if ($purchaseOrder->supplier->email)
                            <div>
                                <dt class="text-zinc-500">{{ __('Email') }}</dt>
                                <dd>
                                    <a href="mailto:{{ $purchaseOrder->supplier->email }}" class="studio-link">
                                        {{ $purchaseOrder->supplier->email }}
                                    </a>
                                </dd>
                            </div>
                        @endif
                    </dl>
                </flux:card>
            @endif
        </div>
    </div>
</flux:main>
