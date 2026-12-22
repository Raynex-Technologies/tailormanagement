<div class="studio-workspace studio-order-list" x-data="{ filtersOpen: @js((bool) ($search || $statusFilter || $priorityFilter || $tailorFilter || $dateFrom || $dateTo)) }">
    <flux:main class="p-0">
        <x-studio.workspace-header :title="__('Orders Management')" data-orders-workspace-header :subtitle="__('View, track and manage tailoring orders.')">
            <x-slot:breadcrumbs>
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                    <flux:breadcrumbs.item>{{ __('Orders') }}</flux:breadcrumbs.item>
                </flux:breadcrumbs>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                @if ($canViewPayments)
                    <flux:button variant="outline" class="studio-hero-secondary" icon="banknotes" :href="route('payments.index')" wire:navigate>
                        {{ __('View Payments') }}
                    </flux:button>
                @endif
                @can('orders.create')
                    <flux:button variant="primary" icon="plus" :href="route('orders.create')" wire:navigate>
                        {{ __('New Order') }}
                    </flux:button>
                @endcan
            </x-slot:actions>
        </x-studio.workspace-header>

        @if ($canViewKpis)
            @php
                $kpiCards = [
                    'orders' => [__('Total Orders this month'), 'yellow', __('Orders placed each month.')],
                    'amount' => [__('Amount'), 'sky', __('Value of orders placed each month.')],
                    'paid' => [__('Paid Amount'), 'green', __('Payments received each month, including older orders.')],
                    'balance' => [__('Balance'), 'orange', __('Unpaid balance by order month at month end. Current month through today.')],
                ];
            @endphp
            <section class="studio-orders-overview mb-5" aria-labelledby="orders-kpis-heading">
                <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="orders-kpis-heading" class="text-sm font-semibold">{{ __('Order overview') }}</h2>
                    <p class="studio-muted text-xs">{{ $kpiPeriodLabel }} &middot; {{ __('vs last month') }}</p>
                </div>
                <div class="studio-order-kpi-grid">
                    @foreach ($kpis as $key => $metric)
                        <x-orders.kpi-card
                            :metric="$metric"
                            :metric-key="$key"
                            :label="$kpiCards[$key][0]"
                            :tone="$kpiCards[$key][1]"
                            :description="$kpiCards[$key][2]"
                        />
                    @endforeach
                </div>
            </section>
        @endif

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <div class="min-w-0 flex-1">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    :placeholder="__('Order, customer, or phone')"
                    :aria-label="__('Search orders')"
                    icon="magnifying-glass"
                    class="max-w-md"
                />
            </div>
            <flux:button variant="ghost" icon="funnel" x-on:click="filtersOpen = !filtersOpen" x-bind:aria-expanded="filtersOpen" aria-controls="orders-filters">
                {{ __('Filters') }}
            </flux:button>
        </div>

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

        {{-- Filters --}}
        <flux:card id="orders-filters" x-show="filtersOpen" x-collapse x-cloak class="mb-6" wire:key="orders-filter-panel">
            <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6">
                <flux:select wire:model.live="statusFilter" :aria-label="__('Production stage')">
                    <flux:select.option value="">All Status</flux:select.option>
                    @foreach ($statuses as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="priorityFilter" :aria-label="__('Order priority')">
                    <flux:select.option value="">All Priorities</flux:select.option>
                    @foreach ($priorities as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="tailorFilter" :aria-label="__('Assigned tailor')">
                    <flux:select.option value="">All Tailors</flux:select.option>
                    @foreach ($tailors as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <flux:input
                        wire:model.live="dateFrom"
                        type="date"
                        placeholder="From date"
                        :aria-label="__('Orders from date')"
                    />
                    <flux:input
                        wire:model.live="dateTo"
                        type="date"
                        placeholder="To date"
                        :aria-label="__('Orders to date')"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <flux:select wire:model.live="perPage" class="min-w-0 flex-1" :aria-label="__('Orders per page')">
                        <flux:select.option value="15">15</flux:select.option>
                        <flux:select.option value="25">25</flux:select.option>
                        <flux:select.option value="50">50</flux:select.option>
                    </flux:select>

                    <flux:button size="sm" variant="ghost" wire:click="clearFilters">
                        {{ __('Clear filters') }}
                    </flux:button>
                </div>
            </div>
        </flux:card>

        <section class="studio-order-cards" aria-label="{{ __('Orders') }}">
            @forelse ($orders as $order)
                @include('livewire.orders.partials.list-card')
            @empty
                <div class="studio-panel col-span-full flex flex-col items-center gap-3 py-12 text-center">
                    <x-studio.icon name="orders" class="studio-muted size-8" />
                    <p class="studio-muted">{{ __('No orders found.') }}</p>
                    @can('orders.create')
                        <flux:button size="sm" variant="primary" :href="route('orders.create')" wire:navigate>
                            {{ __('Create your first order') }}
                        </flux:button>
                    @endcan
                </div>
            @endforelse
        </section>

        @if ($orders->hasPages())
            <div class="mt-5">
                {{ $orders->links() }}
            </div>
        @endif
    </flux:main>
</div>
