<div class="studio-workspace">
    <flux:main class="p-0">
        <x-studio.workspace-header :title="__('Stock Overview')" :subtitle="__('Monitor stock levels and manage inventory movements.')">
            <x-slot:breadcrumbs>
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                    <flux:breadcrumbs.item>{{ __('Inventory') }}</flux:breadcrumbs.item>
                </flux:breadcrumbs>
            </x-slot:breadcrumbs>
        </x-studio.workspace-header>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="mb-4 rounded-xl border border-green-200 bg-green-50 p-4 text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-400">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-red-800 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400">
                {{ session('error') }}
            </div>
        @endif

        <x-studio.metrics class="mb-4" aria-label="{{ __('Stock summary') }}">
            <x-studio.metric :label="__('Active items')" :value="$stats['total_items']" />
            <x-studio.metric :label="__('Low-stock items')" :value="$stats['low_stock_count']" />
            <x-studio.metric :label="__('Movements in the last 7 days')" :value="$stats['recent_movements']" />
        </x-studio.metrics>

        {{-- Filters --}}
        <flux:card class="mb-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <flux:input
                    wire:model.live.debounce.300ms="search" label="{{ __('Search') }}"
                    placeholder="Search by name or SKU..."
                    icon="magnifying-glass"
                />

                <flux:select wire:model.live="categoryFilter" label="{{ __('Category') }}">
                    <flux:select.option value="">All Categories</flux:select.option>
                    @foreach ($categories as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="stockFilter" label="{{ __('Stock level') }}">
                    <flux:select.option value="">All Stock Levels</flux:select.option>
                    <flux:select.option value="low">Low Stock Only</flux:select.option>
                </flux:select>

                <flux:select wire:model.live="perPage" label="{{ __('Rows') }}">
                    <flux:select.option value="15">15 per page</flux:select.option>
                    <flux:select.option value="25">25 per page</flux:select.option>
                    <flux:select.option value="50">50 per page</flux:select.option>
                </flux:select>
            </div>
        </flux:card>

        {{-- Stock Table --}}
        <flux:card>
            <div class="overflow-x-auto" role="region" tabindex="0" aria-label="{{ __('Stock balances') }}">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                    <thead>
                        <tr class="text-left text-sm font-semibold text-zinc-900 dark:text-white">
                            <th class="px-4 py-3">{{ __('Item') }}</th>
                            <th class="px-4 py-3">{{ __('Category') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('On Hand') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Reserved') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Available') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($stocks as $item)
                            @php
                                $onHand = $item->physical_on_hand;
                                $reserved = $item->physicalStocks->sum('qty_reserved');
                                $isLow = $item->physicalStocks->contains(fn ($row) => $row->qty_on_hand <= $item->reorder_level);
                            @endphp
                            <tr class="text-sm text-zinc-700 dark:text-zinc-300 {{ $isLow ? 'bg-red-50 dark:bg-red-900/10' : '' }}" wire:key="stock-{{ $item->id }}">
                                <td class="px-4 py-3">
                                    <x-inventory.item-identity :name="$item->name" :sku="$item->sku" />
                                    <p class="mt-1 text-xs text-zinc-500">{{ $item->branch?->name }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    {{ $item->category?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="font-semibold {{ $isLow ? 'text-red-600 dark:text-red-400' : '' }}">
                                        <x-inventory.quantity :value="$onHand" :unit="$item->unit" />
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <x-inventory.quantity :value="$reserved" :unit="$item->unit" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <x-inventory.quantity :value="$onHand - $reserved" :unit="$item->unit" />
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($isLow)
                                        <flux:badge color="red">Low Stock</flux:badge>
                                    @else
                                        <flux:badge color="green">OK</flux:badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($item->variant_mode === 'variants')
                                            <flux:button size="sm" variant="ghost" :href="route('inventory.items.variations', ['item' => $item, 'section' => 'stock'])" wire:navigate>{{ __('Stock by variation') }}</flux:button>
                                        @else
                                        @can('inventory.stock.receive')
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                icon="arrow-down-tray"
                                                wire:click="openReceiveModal({{ $item->id }})"
                                                title="Receive Stock"
                                                class="text-green-600 hover:text-green-700"
                                            />
                                        @endcan

                                        @can('inventory.stock.adjust')
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                icon="adjustments-horizontal"
                                                wire:click="openAdjustModal({{ $item->id }})"
                                                title="Adjust Stock"
                                                class="text-amber-600 hover:text-amber-700"
                                            />
                                        @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center">
                                    <div class="flex flex-col items-center gap-2">
                                        <x-icon name="archive" class="size-12 text-zinc-300 dark:text-zinc-600" />
                                        <flux:text class="text-zinc-500 dark:text-zinc-400">
                                            {{ __('No stock items found.') }}
                                        </flux:text>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($stocks->hasPages())
                <div class="mt-4 border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                    {{ $stocks->links() }}
                </div>
            @endif
        </flux:card>
    </flux:main>

    {{-- Receive Stock Modal --}}
    <flux:modal wire:model="showReceiveModal" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Receive Stock') }}</flux:heading>
                <flux:text class="text-zinc-600 dark:text-zinc-400">
                    {{ $receiveItemName }}
                </flux:text>
            </div>

            <form wire:submit="receiveStock" class="space-y-4">
                <flux:input
                    wire:model="receiveQty"
                    type="number"
                    step="1"
                    min="0.01"
                    label="{{ __('Quantity to Receive') }}"
                    required
                />
                @error('receiveQty') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                <x-money-input
                    wire:model.blur="receiveUnitCost"
                    step="1"
                    min="0"
                    label="{{ __('Unit Cost (Optional)') }}"
                />
                @error('receiveUnitCost') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                <flux:textarea
                    wire:model="receiveNote"
                    label="{{ __('Note (Optional)') }}"
                    placeholder="e.g., Received from Supplier ABC"
                    rows="2"
                />
                @error('receiveNote') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                <div class="flex justify-end gap-3 pt-4">
                    <flux:button type="button" variant="ghost" wire:click="closeReceiveModal">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button type="submit" class="bg-green-600 hover:bg-green-700">
                        {{ __('Receive Stock') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- Adjust Stock Modal --}}
    <flux:modal wire:model="showAdjustModal" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Adjust Stock') }}</flux:heading>
                <flux:text class="text-zinc-600 dark:text-zinc-400">
                    {{ $adjustItemName }}
                </flux:text>
            </div>

            <div class="rounded-lg bg-zinc-100 p-4 dark:bg-zinc-800">
                <div class="text-sm text-zinc-600 dark:text-zinc-400">Current Stock</div>
                <div class="text-2xl font-bold text-zinc-900 dark:text-white">{{ number_format($adjustCurrentQty, 0) }}</div>
            </div>

            <form wire:submit="adjustStock" class="space-y-4">
                <div>
                    <flux:input
                        wire:model="adjustQty"
                        type="number"
                        step="1"
                        label="{{ __('Adjustment Quantity') }}"
                        placeholder="Use negative for reduction"
                        required
                    />
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                        Enter positive to add, negative to remove. New stock: {{ number_format($adjustCurrentQty + $adjustQty, 0) }}
                    </p>
                </div>
                @error('adjustQty') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                <flux:textarea
                    wire:model="adjustNote"
                    label="{{ __('Reason for Adjustment') }}"
                    placeholder="e.g., Physical count correction, Damaged goods"
                    rows="2"
                    required
                />
                @error('adjustNote') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                <div class="flex justify-end gap-3 pt-4">
                    <flux:button type="button" variant="ghost" wire:click="closeAdjustModal">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button type="submit" class="bg-amber-600 hover:bg-amber-700">
                        {{ __('Adjust Stock') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
