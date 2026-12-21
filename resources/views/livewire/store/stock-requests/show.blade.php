<div class="studio-workspace">
    <flux:main class="p-0">
        <x-studio.workspace-header :title="$stockRequest->reference_label" :subtitle="__('Review the requested materials, quantities, and stock issue history.')">
            <x-slot:breadcrumbs>
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                    <flux:breadcrumbs.item :href="route('store.stock-requests.index')" wire:navigate>Stock Requests</flux:breadcrumbs.item>
                    <flux:breadcrumbs.item>{{ $stockRequest->reference_label }}</flux:breadcrumbs.item>
                </flux:breadcrumbs>
            </x-slot:breadcrumbs>

            <x-slot:status>
                <flux:badge color="{{ $stockRequest->status->color() }}" size="lg">
                    {{ $stockRequest->status->label() }}
                </flux:badge>
            </x-slot:status>

            <x-slot:meta>
                <span>{{ $stockRequest->branch?->name ?? __('Branch unrecorded') }}</span>
                @if ($stockRequest->order)
                    @can('view', $stockRequest->order)
                        <a href="{{ route('orders.show', $stockRequest->order).'#order-materials' }}" class="underline underline-offset-4 font-medium">{{ $stockRequest->order->order_no }}</a>
                    @else
                        <span>{{ $stockRequest->order->order_no }}</span>
                    @endcan
                @endif
            </x-slot:meta>

            <x-slot:actions>
                @if ($canReview && $stockRequest->canBeReviewed())
                    <flux:button variant="outline" class="studio-hero-secondary" wire:click="openReviewModal">
                        <x-icon name="assignment_turned_in" class="mr-1 size-4" />
                        Review
                    </flux:button>
                @endif

                @if ($canFulfill && $stockRequest->canBeFulfilled())
                    <flux:button variant="primary" wire:click="openFulfillModal" wire:loading.attr="disabled" wire:target="openFulfillModal">
                        <x-icon name="download" class="mr-1 size-4" />
                        {{ __('Issue Stock') }}
                    </flux:button>
                @endif
            </x-slot:actions>
        </x-studio.workspace-header>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="mb-4 rounded-xl border border-green-200 bg-green-50 p-4 text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-400">
                {{ session('success') }}
            </div>
        @endif

        {{-- Error Messages --}}
        @if ($errors->any() && ! $showReviewModal && ! $showFulfillModal)
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-800 dark:bg-red-900/20">
                @foreach ($errors->all() as $error)
                    <p class="text-red-700 dark:text-red-400">{{ $error }}</p>
                @endforeach
            </div>
        @endif


        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Request Items --}}
            <div class="xl:col-span-2">
                <flux:card>
                    <flux:heading size="lg" class="mb-4">Requested Items</flux:heading>

                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($stockRequest->items as $item)
                            <li class="grid gap-3 py-4" data-store-request-line="{{ $item->id }}">
                                <div class="flex flex-wrap justify-between gap-2">
                                    <x-inventory.item-identity :name="$item->item_name ?? $item->inventoryItem?->name ?? __('Historical item')"
                                        :variation="$item->variation_description" :sku="$item->sku ?? $item->inventoryItem?->sku" :warning="$item->selection_warning" />
                                    <span class="text-sm text-zinc-600 dark:text-zinc-400">
                                        {{ __('Available') }} <x-inventory.quantity :value="$item->available_stock" :unit="$item->inventoryItem?->unit" class="font-semibold" />
                                    </span>
                                </div>
                                <x-inventory.request-quantities :item="$item" />
                                @if ($item->note)
                                    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $item->note }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </flux:card>
            </div>

            {{-- Request Info Sidebar --}}
            <div class="space-y-6">
                {{-- Request Details --}}
                <flux:card>
                    <flux:heading size="lg" class="mb-4">Request Details</flux:heading>

                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-zinc-500 dark:text-zinc-400">Status</dt>
                            <dd>
                                <flux:badge color="{{ $stockRequest->status->color() }}" size="sm">
                                    {{ $stockRequest->status->label() }}
                                </flux:badge>
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-500 dark:text-zinc-400">Requested By</dt>
                            <dd class="text-zinc-900 dark:text-white">{{ $stockRequest->requester?->name ?? 'Unknown' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-500 dark:text-zinc-400">Requested At</dt>
                            <dd class="text-zinc-900 dark:text-white">{{ $stockRequest->created_at->format('M d, Y H:i') }}</dd>
                        </div>
                        @if ($stockRequest->handler)
                            <div class="flex justify-between">
                                <dt class="text-zinc-500 dark:text-zinc-400">Handled By</dt>
                                <dd class="text-zinc-900 dark:text-white">{{ $stockRequest->handler->name }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-zinc-500 dark:text-zinc-400">Total Items</dt>
                            <dd class="text-zinc-900 dark:text-white">{{ $stockRequest->items->count() }}</dd>
                        </div>
                    </dl>

                    @if ($stockRequest->note)
                        <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Request Note</span>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $stockRequest->note }}</p>
                        </div>
                    @endif

                    @if ($stockRequest->handler_note)
                        <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Handler Note</span>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $stockRequest->handler_note }}</p>
                        </div>
                    @endif
                </flux:card>

                {{-- Order Info --}}
                <flux:card>
                    <flux:heading size="lg" class="mb-4">Order Info</flux:heading>

                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-zinc-500 dark:text-zinc-400">Order No</dt>
                            <dd>
                                <a href="{{ route('orders.show', $stockRequest->order) }}" class="font-medium text-[var(--tm-accent)] hover:underline" wire:navigate>
                                    {{ $stockRequest->order?->order_no }}
                                </a>
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-500 dark:text-zinc-400">Customer</dt>
                            <dd class="text-zinc-900 dark:text-white">{{ $stockRequest->order?->customer?->name ?? 'N/A' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-500 dark:text-zinc-400">Order Status</dt>
                            <dd>
                                @php
                                    $orderStatusColor = $stockRequest->order?->status->color() ?? 'zinc';
                                @endphp
                                <flux:badge color="{{ $orderStatusColor }}" size="sm">
                                    {{ $stockRequest->order?->status->label() ?? 'N/A' }}
                                </flux:badge>
                            </dd>
                        </div>
                    </dl>
                </flux:card>
            </div>
        </div>

        {{-- Back Button --}}
        <div class="mt-6">
            <flux:button variant="ghost" :href="route('store.stock-requests.index')" wire:navigate>
                <x-icon name="arrow_back" class="mr-1 size-4" />
                Back to Inbox
            </flux:button>
        </div>

        {{-- Review Modal --}}
        <flux:modal wire:model="showReviewModal" class="max-w-2xl">
            <form class="space-y-4" wire:submit="submitReview">
                <flux:heading size="lg">Review Stock Request</flux:heading>
                @if ($errors->any())
                    <flux:callout variant="danger" role="alert">{{ $errors->first() }}</flux:callout>
                @endif

                {{-- Decision Toggle --}}
                <div class="flex gap-4">
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="radio" wire:model.live="reviewDecision" value="approve" class="text-green-600 focus:ring-green-500">
                        <span class="text-green-600 dark:text-green-400">Approve</span>
                    </label>
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="radio" wire:model.live="reviewDecision" value="decline" class="text-red-600 focus:ring-red-500">
                        <span class="text-red-600 dark:text-red-400">Decline</span>
                    </label>
                </div>

                {{-- Approved Quantities (only for approve) --}}
                @if ($reviewDecision === 'approve')
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <span class="mb-3 block text-sm font-medium text-zinc-700 dark:text-zinc-300">Set Approved Quantities</span>
                        <div class="space-y-3">
                            @foreach ($stockRequest->items as $index => $item)
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" wire:key="approve-item-{{ $item->id }}">
                                    <div class="flex-1">
                                        <span class="font-medium">{{ $item->item_name ?? $item->inventoryItem?->name }} @if($item->variation_description)<span class="block text-sm">{{ $item->variation_description }} / {{ $item->sku }}</span>@endif @if($item->selection_warning)<span class="block text-sm text-amber-700 dark:text-amber-300">{{ $item->selection_warning }}</span>@endif</span>
                                        <span class="ml-2 text-sm text-zinc-500">
                                            (Requested: {{ number_format($item->qty_requested, 2) }}, Available: {{ number_format($item->available_stock, 2) }})
                                        </span>
                                    </div>
                                    <flux:input
                                        label="{{ __('Approved quantity') }}"
                                        wire:model="approvedItems.{{ $index }}.qty_approved"
                                        type="number"
                                        min="0"
                                        max="{{ $item->qty_requested }}"
                                        step="0.01"
                                        class="w-24"
                                    />
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Note --}}
                <flux:textarea
                    wire:model="reviewNote"
                    label="Note (optional)"
                    placeholder="Add a note for the requester..."
                    rows="2"
                />

                {{-- Actions --}}
                <div class="flex justify-end gap-2 pt-4">
                    <flux:button type="button" variant="ghost" wire:click="$set('showReviewModal', false)">Cancel</flux:button>
                    <flux:button
                        :variant="$reviewDecision === 'approve' ? 'primary' : 'danger'"
                        type="submit" wire:loading.attr="disabled" wire:target="submitReview"
                    >
                        {{ $reviewDecision === 'approve' ? 'Approve Request' : 'Decline Request' }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>

        {{-- Fulfill Modal --}}
        <flux:modal wire:model="showFulfillModal" class="max-w-2xl">
            <form class="space-y-4" wire:submit="submitFulfill">
                <flux:heading size="lg">{{ __('Issue Stock') }} ? {{ $stockRequest->reference_label }}</flux:heading>
                <flux:text>{{ __('Enter the quantities leaving the store now. Approved stock that remains will stay open on the request.') }}</flux:text>
                @if ($errors->any())
                    <flux:callout variant="danger" role="alert">{{ $errors->first() }}</flux:callout>
                @endif

                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($stockRequest->items as $index => $item)
                        @php($max = max(0, min($item->remaining_to_issue, $item->available_stock)))
                        <li class="grid gap-3 py-3" wire:key="issue-item-{{ $item->id }}">
                            <x-inventory.item-identity :name="$item->item_name ?? $item->inventoryItem?->name ?? __('Historical item')"
                                :variation="$item->variation_description" :sku="$item->sku ?? $item->inventoryItem?->sku" :warning="$item->selection_warning" />
                            <x-inventory.request-quantities :item="$item" />
                            @if ($item->remaining_to_issue > 0 && $max > 0 && ! $item->selection_warning)
                                <flux:input
                                    wire:model="issueItems.{{ $index }}.qty_to_issue"
                                    :label="$item->inventoryItem?->unit ? __('Quantity to issue (:unit)', ['unit' => $item->inventoryItem->unit]) : __('Quantity to issue')"
                                    :description="__('Available now: :quantity', ['quantity' => $item->available_stock])"
                                    type="number" min="0" :max="$max" step="0.01"
                                />
                            @elseif ($item->remaining_to_issue > 0 && ! $item->selection_warning)
                                <flux:text>{{ __('No available stock for this line.') }}</flux:text>
                            @endif
                            @error('items.'.$item->id)
                                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </li>
                    @endforeach
                </ul>

                <flux:textarea wire:model="fulfillNote" label="{{ __('Note (optional)') }}" rows="2" />

                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showFulfillModal', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submitFulfill">
                        {{ __('Issue Stock') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    </flux:main>
</div>
