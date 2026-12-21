<flux:main class="studio-workspace min-w-0 space-y-4">
    <x-reports.workspace-header :title="__('Inventory Report')" :subtitle="__('Review stock balances and inventory movements for the selected period.')">
    @can('reports.export')
        <flux:button wire:click="export" variant="primary" size="sm">
            <i class="fa-duotone fa-download mr-1.5 size-4" aria-hidden="true"></i>
            {{ $view === 'movement' ? __('Export Movements CSV') : __('Export Current Stock CSV') }}
        </flux:button>
    @endcan
    </x-reports.workspace-header>

    {{-- Filters --}}
    <div class="rounded-2xl bg-white dark:bg-zinc-800/50 p-5 shadow-sm border border-zinc-200/50 dark:border-zinc-700/50">
        <div class="grid min-w-0 items-end gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4" data-report-filters>
            @if ($view === 'movement')
                <flux:input wire:model.live="dateFrom" type="date" class="min-w-0 w-full" label="{{ __('Movement From') }}" />
                <flux:input wire:model.live="dateTo" type="date" class="min-w-0 w-full" label="{{ __('Movement To') }}" />
            @endif
            <flux:select wire:model.live="categoryId" label="{{ __('Category') }}">
                <option value="">{{ __('All Categories') }}</option>
                @foreach($this->categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </flux:select>
            @if ($view === 'stock')
            <div class="flex items-end">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model.live="lowStockOnly" class="rounded border-zinc-300 accent-[var(--tm-accent)] dark:border-zinc-600 dark:bg-zinc-800">
                    <span class="text-sm text-zinc-700 dark:text-zinc-300">{{ __('Low Stock Only') }}</span>
                </label>
            </div>
            @endif
            <flux:input wire:model.live.debounce.300ms="search" placeholder="{{ __('Search SKU/name...') }}" label="{{ __('Search') }}" icon="magnifying-glass" />
            <div class="flex items-end">
                <flux:button wire:click="resetFilters" variant="outline" class="min-h-11 w-full sm:w-auto">
                    <i class="fa-duotone fa-xmark mr-1 size-4"></i>
                    {{ __('Reset') }}
                </flux:button>
            </div>
        </div>
    </div>

    <x-studio.metrics :aria-label="__('Inventory report totals')">
        @if ($view === 'stock')
            <x-studio.metric :label="__('Stock records')" :value="number_format($this->summary['stock_rows'])" />
            <x-studio.metric :label="__('Low-stock records')" :value="number_format($this->summary['low_stock_count'])" />
        @else
            <x-studio.metric :label="__('Receipt movements')" :value="number_format($this->summary['receipts'])" />
            <x-studio.metric :label="__('Issue movements')" :value="number_format($this->summary['issues'])" />
        @endif
    </x-studio.metrics>

    <div class="flex flex-wrap gap-2">
        <flux:button wire:click="setView('stock')" variant="{{ $view === 'stock' ? 'primary' : 'ghost' }}" aria-pressed="{{ $view === 'stock' ? 'true' : 'false' }}" size="sm">
            <i class="fa-duotone fa-cubes mr-1.5 size-4"></i>
            {{ __('Current Stock Levels') }}
        </flux:button>
        <flux:button wire:click="setView('movement')" variant="{{ $view === 'movement' ? 'primary' : 'ghost' }}" aria-pressed="{{ $view === 'movement' ? 'true' : 'false' }}" size="sm">
            <i class="fa-duotone fa-arrows-left-right mr-1.5 size-4"></i>
            {{ __('Movement Summary') }}
        </flux:button>
    </div>

    {{-- Stock Levels Table --}}
    @if($view === 'stock')
        <div class="rounded-2xl bg-white dark:bg-zinc-800/50 shadow-sm border border-zinc-200/50 dark:border-zinc-700/50 overflow-hidden">
            <div class="border-b border-zinc-100 dark:border-zinc-700/50 px-5 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center size-10 rounded-xl bg-amber-100 dark:bg-amber-900/30">
                        <i class="fa-duotone fa-cubes size-5 text-amber-600 dark:text-amber-400"></i>
                    </div>
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Current Stock Levels') }}</h2>
                </div>
            </div>

            <div class="overflow-x-auto custom-scrollbar-light" role="region" tabindex="0" aria-label="{{ __('Current stock levels') }}">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                    <thead>
                        <tr class="text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                            <th class="px-4 py-3">{{ __('SKU') }}</th>
                            <th class="px-4 py-3">{{ __('Item') }}</th>
                            <th class="px-4 py-3">{{ __('Category') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('On Hand') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Reserved') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Reorder Level') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse($this->stockLevels as $row)
                            @php $isLowStock = $row->qty_on_hand <= $row->reorder_level; @endphp
                            <tr class="text-sm text-zinc-900 dark:text-zinc-100 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 {{ $isLowStock ? 'bg-red-50/50 dark:bg-red-900/10' : '' }}">
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs">{{ $row->sku }}</td>
                                <td class="px-4 py-3">{{ $row->item_name }}<p class="text-xs text-zinc-500">{{ $row->branch_name }}</p></td>
                                <td class="px-4 py-3">{{ $row->category_name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right font-medium"><x-inventory.quantity :value="$row->qty_on_hand" :unit="$row->unit" /></td>
                                <td class="px-4 py-3 text-right"><x-inventory.quantity :value="$row->qty_reserved" :unit="$row->unit" /></td>
                                <td class="px-4 py-3 text-right"><x-inventory.quantity :value="$row->reorder_level" :unit="$row->unit" /></td>
                                <td class="px-4 py-3">
                                    @if($isLowStock)
                                        <flux:badge color="red" size="sm">{{ __('Low Stock') }}</flux:badge>
                                    @else
                                        <flux:badge color="emerald" size="sm">{{ __('OK') }}</flux:badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-16 text-center">
                                    <div class="flex items-center justify-center size-14 rounded-2xl mx-auto mb-3 bg-zinc-100 dark:bg-zinc-800">
                                        <i class="fa-duotone fa-boxes-stacked size-7 text-zinc-400 dark:text-zinc-500"></i>
                                    </div>
                                    <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('No stock items found') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($this->stockLevels->hasPages())
                <div class="px-5 py-3 border-t border-zinc-100 dark:border-zinc-700/50">
                    {{ $this->stockLevels->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Movement Summary Table --}}
    @if($view === 'movement')
        <div class="rounded-2xl bg-white dark:bg-zinc-800/50 shadow-sm border border-zinc-200/50 dark:border-zinc-700/50 overflow-hidden">
            <div class="border-b border-zinc-100 dark:border-zinc-700/50 px-5 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center size-10 rounded-xl bg-blue-100 dark:bg-blue-900/30">
                        <i class="fa-duotone fa-arrows-left-right size-5 text-blue-600 dark:text-blue-400"></i>
                    </div>
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Movement Summary') }} ({{ $dateFrom ?: __('Any start') }} &ndash; {{ $dateTo ?: __('Any end') }})</h2>
                </div>
            </div>

            <div class="overflow-x-auto custom-scrollbar-light" role="region" tabindex="0" aria-label="{{ __('Inventory movement results') }}">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                    <thead>
                        <tr class="text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                            <th class="px-4 py-3">{{ __('SKU') }}</th>
                            <th class="px-4 py-3">{{ __('Item') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Received') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Issued') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Adjusted') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Returned') }}</th>
                            <th class="px-4 py-3">{{ __('Last Movement') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse($this->movementSummary as $row)
                            <tr class="text-sm text-zinc-900 dark:text-zinc-100 hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs">{{ $row->sku }}</td>
                                <td class="px-4 py-3">@if (module_enabled('inventory') && auth()->user()->can('inventory.view'))
                                    <a class="studio-link" href="{{ route('inventory.transactions.index', ['itemFilter' => $row->id, 'dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'search' => $search]) }}" wire:navigate>{{ $row->name }}</a>
                                @else
                                    {{ $row->name }}
                                @endif
                                <p class="text-xs text-zinc-500">{{ $row->branch_name }}</p></td>
                                <td class="px-4 py-3 text-right text-emerald-600 dark:text-emerald-400">
                                    <x-inventory.quantity :value="$row->received_qty" :unit="$row->unit" />
                                </td>
                                <td class="px-4 py-3 text-right text-amber-600 dark:text-amber-400">
                                    <x-inventory.quantity :value="$row->issued_qty" :unit="$row->unit" />
                                </td>
                                <td class="px-4 py-3 text-right {{ $row->adjusted_qty > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($row->adjusted_qty < 0 ? 'text-red-600 dark:text-red-400' : '') }}">
                                    <x-inventory.quantity :value="$row->adjusted_qty" :unit="$row->unit" />
                                </td>
                                <td class="px-4 py-3 text-right"><x-inventory.quantity :value="$row->returned_qty" :unit="$row->unit" /></td>
                                <td class="px-4 py-3 whitespace-nowrap text-zinc-500">
                                    {{ $row->last_movement_at ? \Carbon\Carbon::parse($row->last_movement_at)->format('M d, Y H:i') : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-16 text-center">
                                    <div class="flex items-center justify-center size-14 rounded-2xl mx-auto mb-3 bg-zinc-100 dark:bg-zinc-800">
                                        <i class="fa-duotone fa-arrows-left-right size-7 text-zinc-400 dark:text-zinc-500"></i>
                                    </div>
                                    <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('No movements found') }}</p>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Try adjusting the date range.') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($this->movementSummary->hasPages())
                <div class="px-5 py-3 border-t border-zinc-100 dark:border-zinc-700/50">
                    {{ $this->movementSummary->links() }}
                </div>
            @endif
        </div>
    @endif
</flux:main>
