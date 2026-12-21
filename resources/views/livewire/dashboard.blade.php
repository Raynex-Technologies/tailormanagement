<div class="studio-workspace studio-dashboard space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item :href="route('dashboard')" icon="home" wire:navigate />
        <flux:breadcrumbs.item>{{ __('Dashboard') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    @if ($canViewDashboard)
        {{-- Branch Selection Banner (for global admins without branch context) --}}
        @if ($stats['needs_branch_selection'])
            <div class="rounded-2xl p-4 border border-amber-200 dark:border-amber-800/50 bg-amber-50 dark:bg-amber-900/20">
                <div class="flex items-center gap-3">
                    <div class="studio-link-icon">
                        <x-studio.icon name="attention" class="size-5 text-amber-500" />
                    </div>
                    <div>
                        <p class="font-semibold text-amber-700 dark:text-amber-300">{{ __('No branch selected') }}</p>
                        <p class="text-sm text-amber-600 dark:text-amber-400">{{ __('Select a branch to view dashboard statistics.') }}</p>
                    </div>
                </div>
            </div>
        @endif

        @php
            $today = now();
            $name = ['name' => (string) str($user->name)->trim()->before(' ')];
            $greeting = match (true) {
                $today->hour < 12 => __('Good morning, :name', $name),
                $today->hour < 18 => __('Good afternoon, :name', $name),
                default => __('Good evening, :name', $name),
            };
            $showLowStock = $user->can('dashboard.alert.low-stock.view') && $stats['inventory']['low_stock_count'] > 0;
            $showPurchaseRequests = $user->can('dashboard.alert.purchase-requests.view') && $stats['procurement']['pending_purchase_requests_count'] > 0;
            $quickActions = $user->can('dashboard.quick-actions.view') ? array_filter([
                ['orders.create', 'orders.create', __('New Order'), 'add', 'new-order'],
                ['orders.view', 'orders.board', __('Order Board'), 'board', 'board'],
                ['inventory.view', 'inventory.stock', __('Inventory'), 'inventory', 'inventory'],
                ['reports.view', 'reports.index', __('Reports'), 'report', 'reports'],
            ], fn ($action) => $user->can($action[0])) : [];
        @endphp

        <div class="studio-page-heading">
            <div>
                <h1 class="studio-title">{{ $greeting }}</h1>
                <p class="studio-muted mt-1">{{ __("Here's what's happening with your business today.") }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                @if ($currentBranch)
                    <span class="studio-dashboard-branch inline-flex items-center gap-2 rounded-xl px-3 py-2 font-medium">
                        <x-studio.icon name="branch" class="size-4" />
                        {{ $currentBranch->name }}
                    </span>
                @endif
                <time datetime="{{ $today->toDateString() }}" class="studio-muted inline-flex items-center gap-2 rounded-xl px-3 py-2">
                    <x-studio.icon name="calendar" class="size-4" />
                    {{ $today->format('M j, Y') }}
                </time>
            </div>
        </div>

        @if (! $stats['needs_branch_selection'])
            @include('livewire.dashboard.kpis')
        @endif

        <div class="studio-dashboard-grid">
            @if ($user->canAny(['dashboard.chart.income-expenses.view', 'dashboard.calendar.view', 'dashboard.order-progress.view']) || $showLowStock || $showPurchaseRequests || $quickActions)
                <div class="min-w-0 space-y-6">
                    @can('dashboard.chart.income-expenses.view')
                        <livewire:dashboard.income-expenses-chart-card />
                    @endcan

                    @can('dashboard.calendar.view')
                        <div class="@container">
                            <livewire:dashboard.calendar-card />
                        </div>
                    @endcan

                    @can('dashboard.order-progress.view')
                        <livewire:dashboard.order-progress-card />
                    @endcan

                    @if ($showLowStock || $showPurchaseRequests)
                        <div class="grid gap-4 sm:grid-cols-2">
                            {{-- Low Stock Alert --}}
                            @if ($showLowStock)
                                <div class="rounded-2xl p-4 border border-amber-200 dark:border-amber-800/50 bg-amber-50 dark:bg-amber-900/20">
                                    <div class="flex items-center gap-3">
                                        <div class="studio-link-icon">
                                            <x-studio.icon name="attention" class="size-5 text-amber-500" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-semibold text-amber-700 dark:text-amber-300">{{ __('Low Stock') }}</p>
                                            <p class="text-sm text-amber-600 dark:text-amber-400">{{ $stats['inventory']['low_stock_count'] }} {{ __('items need restocking') }}</p>
                                        </div>
                                        @can('inventory.view')
                                            <a href="{{ route('inventory.stock') }}" aria-label="{{ __('View stock') }}" title="{{ __('View stock') }}" wire:navigate class="flex items-center justify-center size-8 rounded-lg bg-amber-100 dark:bg-amber-900/50 hover:bg-amber-200 dark:hover:bg-amber-800/50 transition-colors shrink-0">
                                                <i class="fa-duotone fa-arrow-right size-4 text-amber-600 dark:text-amber-400"></i>
                                            </a>
                                        @endcan
                                    </div>
                                </div>
                            @endif

                            {{-- Pending Purchase Requests --}}
                            @if ($showPurchaseRequests)
                                <div class="rounded-2xl p-4 border border-blue-200 dark:border-blue-800/50 bg-blue-50 dark:bg-blue-900/20">
                                    <div class="flex items-center gap-3">
                                        <div class="studio-link-icon">
                                            <i class="fa-duotone fa-clipboard-list size-5 text-blue-500"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-semibold text-blue-700 dark:text-blue-300">{{ __('Pending Requests') }}</p>
                                            <p class="text-sm text-blue-600 dark:text-blue-400">{{ $stats['procurement']['pending_purchase_requests_count'] }} {{ __('awaiting review') }}</p>
                                        </div>
                                        @can('procurement.view')
                                            <a href="{{ route('procurement.requests.index') }}" aria-label="{{ __('View purchase requests') }}" title="{{ __('View purchase requests') }}" wire:navigate class="flex items-center justify-center size-8 rounded-lg bg-blue-100 dark:bg-blue-900/50 hover:bg-blue-200 dark:hover:bg-blue-800/50 transition-colors shrink-0">
                                                <i class="fa-duotone fa-arrow-right size-4 text-blue-600 dark:text-blue-400"></i>
                                            </a>
                                        @endcan
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($quickActions)
                        <div class="studio-panel">
                            <h2 class="mb-4 text-lg font-semibold">{{ __('Quick Actions') }}</h2>
                            <div class="studio-dashboard-actions studio-quick-links">
                                @foreach ($quickActions as [, $route, $label, $icon, $tone])
                                    <a href="{{ route($route) }}" wire:navigate class="studio-quick-link" data-action-tone="{{ $tone }}">
                                        <div class="studio-link-icon"><x-studio.icon :name="$icon" class="size-5" /></div>
                                        <span class="min-w-0 font-medium">{{ $label }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            @canany(['dashboard.todos.view', 'dashboard.payment-methods.view', 'dashboard.top-customers.view'])
                <div class="min-w-0">
                    <div class="space-y-6">
                        @can('dashboard.todos.view')
                            <livewire:dashboard.todo-card />
                        @endcan

                        @can('dashboard.payment-methods.view')
                            <livewire:dashboard.payment-method-distribution-card />
                        @endcan

                        {{-- Top Customers — header outside card --}}
                        @can('dashboard.top-customers.view')
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Top Customers') }}</h2>
                            @can('customers.view')
                                <a href="{{ route('customers.index') }}" wire:navigate class="studio-link text-sm">
                                    {{ __('View all') }}
                                </a>
                            @endcan
                        </div>

                        @php
                            $customerBadges = [
                                ['fa-crown', 'bg-violet-100 text-violet-600 dark:bg-violet-900/30 dark:text-violet-300'],
                                ['fa-medal', 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'],
                                ['fa-award', 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'],
                                ['fa-star', 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'],
                                ['fa-gem', 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300'],
                            ];
                        @endphp

                        @forelse ($stats['customers']['top_by_orders'] as $customer)
                            @php
                                [$icon, $badgeColor] = $customerBadges[$loop->index % count($customerBadges)];
                            @endphp
                            <a
                                @can('customers.view') href="{{ route('customers.show', $customer) }}" wire:navigate @endcan
                                class="flex items-center gap-3 rounded-2xl bg-white dark:bg-zinc-800/50 p-4 shadow-sm border border-zinc-200/50 dark:border-zinc-700/50 group hover:border-lime-300 dark:hover:border-lime-700/50 transition-colors"
                            >
                                <div class="flex items-center justify-center size-11 rounded-xl shrink-0 {{ $badgeColor }}">
                                    <i class="fa-duotone {{ $icon }} size-5" aria-hidden="true"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="truncate text-sm font-semibold text-zinc-900 dark:text-white group-hover:text-lime-700 dark:group-hover:text-lime-400 transition-colors">{{ $customer->name }}</p>
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $customer->phone ?: __('No phone saved') }}
                                    </p>
                                </div>
                                <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium shrink-0
                                    {{ $loop->first
                                        ? 'studio-dashboard-branch border-transparent'
                                        : 'border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/70 text-zinc-600 dark:text-zinc-400' }}">
                                    {{ number_format($customer->orders_count) }} {{ __('orders') }}
                                </span>
                            </a>
                        @empty
                            <div class="studio-panel">
                                <div class="py-10 text-center">
                                    <div class="flex items-center justify-center size-14 rounded-2xl mx-auto mb-3 bg-zinc-100 dark:bg-zinc-800">
                                        <x-studio.icon name="people" class="size-7 text-zinc-400 dark:text-zinc-500" />
                                    </div>
                                    <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('No customers yet') }}</p>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ $stats['needs_branch_selection'] ? __('Select a branch to view customer rankings.') : __('No customer orders yet.') }}
                                    </p>
                                </div>
                            </div>
                        @endforelse
                        @endcan
                    </div>
                </div>
            @endcanany
        </div>

    @else
        {{-- Welcome View for users without dashboard.view permission --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="studio-title">{{ __('Dashboard') }}</h1>
                <p class="studio-muted mt-1">{{ __('Open the tools available to you in the workspace.') }}</p>
            </div>
            <time class="studio-muted text-sm" datetime="{{ now()->toDateString() }}">{{ now()->format('l, M j, Y') }}</time>
        </div>

        {{-- Quick Links Grid --}}
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="studio-panel">
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white mb-4">{{ __('Quick Links') }}</h2>
                    <div class="studio-quick-links">
                        @can('orders.create')
                            <a href="{{ route('orders.create') }}" wire:navigate class="studio-quick-link">
                                <div class="studio-link-icon">
                                    <x-studio.icon name="add" class="size-5" />
                                </div>
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300 group-hover:text-zinc-900 dark:group-hover:text-white">{{ __('New Order') }}</span>

                                </div>
                            </a>
                        @endcan

                        @can('orders.view')
                            <a href="{{ route('orders.board') }}" wire:navigate class="studio-quick-link">
                                <div class="studio-link-icon">
                                    <x-studio.icon name="board" class="size-5" />
                                </div>
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300 group-hover:text-zinc-900 dark:group-hover:text-white">{{ __('Order Board') }}</span>

                                </div>
                            </a>
                        @endcan

                        @can('orders.view')
                            <a href="{{ route('orders.index') }}" wire:navigate class="studio-quick-link">
                                <div class="studio-link-icon">
                                    <i class="fa-duotone fa-clipboard-list size-5 text-indigo-500"></i>
                                </div>
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300 group-hover:text-zinc-900 dark:group-hover:text-white">{{ __('All Orders') }}</span>

                                </div>
                            </a>
                        @endcan

                        @can('inventory.view')
                            <a href="{{ route('inventory.stock') }}" wire:navigate class="studio-quick-link">
                                <div class="studio-link-icon">
                                    <x-studio.icon name="inventory" class="size-5 text-emerald-500" />
                                </div>
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300 group-hover:text-zinc-900 dark:group-hover:text-white">{{ __('Inventory') }}</span>

                                </div>
                            </a>
                        @endcan

                        @can('messages.use')
                            <a href="{{ route('messages.index') }}" wire:navigate class="studio-quick-link">
                                <div class="studio-link-icon">
                                    <i class="fa-duotone fa-comments size-5 text-pink-500"></i>
                                </div>
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300 group-hover:text-zinc-900 dark:group-hover:text-white">{{ __('Messages') }}</span>

                                </div>
                            </a>
                        @endcan

                        @can('todos.use')
                            <a href="{{ route('tasks.index') }}" wire:navigate class="studio-quick-link">
                                <div class="studio-link-icon">
                                    <x-studio.icon name="done" class="size-5 text-amber-500" />
                                </div>
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300 group-hover:text-zinc-900 dark:group-hover:text-white">{{ __('My Tasks') }}</span>

                                </div>
                            </a>
                        @endcan

                        @can('expenses.view')
                            <a href="{{ route('expenses.index') }}" wire:navigate class="studio-quick-link">
                                <div class="studio-link-icon">
                                    <x-studio.icon name="receipt" class="size-5 text-red-500" />
                                </div>
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300 group-hover:text-zinc-900 dark:group-hover:text-white">{{ __('Expenses') }}</span>

                                </div>
                            </a>
                        @endcan

                        @can('reports.view')
                            <a href="{{ route('reports.index') }}" wire:navigate class="studio-quick-link">
                                <div class="studio-link-icon">
                                    <x-studio.icon name="report" class="size-5 text-violet-500" />
                                </div>
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300 group-hover:text-zinc-900 dark:group-hover:text-white">{{ __('Reports') }}</span>

                                </div>
                            </a>
                        @endcan
                    </div>
                </div>
            </div>

            {{-- Right: Todo Card --}}
            <div class="min-w-0">
                @can('dashboard.todos.view')
                    <livewire:dashboard.todo-card />
                @endcan
            </div>
        </div>
    @endif
</div>
