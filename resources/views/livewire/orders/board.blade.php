<div
    class="studio-workspace"
    data-order-board
    x-data="{
        draggingOrderId: null,
        draggingFromStatus: null,
        dropTarget: null,
        movingOrderId: null,
        toasts: [],
        async moveFromControl(trigger, orderId, status) {
            if (this.movingOrderId !== null) return;

            const board = trigger.closest('[data-order-board]');
            this.movingOrderId = orderId;
            try {
                await $wire.moveOrder(orderId, status);
            } catch {
                this.showToast('danger', @js(__('Unable to move this order. Please try again.')));
            } finally {
                this.movingOrderId = null;
                this.$nextTick(() => requestAnimationFrame(() => {
                    const orderLink = board?.querySelector('[data-board-order=\'' + orderId + '\'] [data-board-order-link]');
                    const target = trigger.isConnected ? trigger : (orderLink ?? board?.querySelector('[data-board-search]'));
                    target?.focus();
                }));
            }
        },
        startDrag(event, orderId, fromStatus) {
            this.draggingOrderId = Number(orderId);
            this.draggingFromStatus = fromStatus;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', JSON.stringify({
                    orderId: Number(orderId),
                    fromStatus: fromStatus,
                }));
            }
        },
        endDrag() {
            this.draggingOrderId = null;
            this.draggingFromStatus = null;
            this.dropTarget = null;
        },
        setDropTarget(status) {
            this.dropTarget = status;
        },
        drop(event, targetStatus) {
            event.preventDefault();

            let payload = null;
            const raw = event.dataTransfer ? event.dataTransfer.getData('text/plain') : '';

            if (raw) {
                try {
                    payload = JSON.parse(raw);
                } catch (e) {
                    payload = null;
                }
            }

            const orderId = Number(payload?.orderId ?? this.draggingOrderId ?? 0);
            const fromStatus = payload?.fromStatus ?? this.draggingFromStatus;

            this.endDrag();

            if (!orderId || !targetStatus || fromStatus === targetStatus || this.movingOrderId !== null) {
                return;
            }

            $wire.moveOrder(orderId, targetStatus);
        },
        toastClasses(variant) {
            const map = {
                success: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300',
                danger: 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-300',
                warning: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
                info: 'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
            };

            return map[variant] ?? map.info;
        },
        showToast(variant, text) {
            if (!text) {
                return;
            }

            const toast = {
                id: Date.now() + Math.random(),
                variant: variant || 'info',
                text: text,
                visible: true,
            };

            this.toasts.push(toast);

            setTimeout(() => {
                const activeToast = this.toasts.find((item) => item.id === toast.id);
                if (activeToast) {
                    activeToast.visible = false;
                }
            }, 3000);

            setTimeout(() => {
                this.toasts = this.toasts.filter((item) => item.id !== toast.id);
            }, 3400);
        },
    }"
    x-on:board-toast.window="showToast($event.detail.variant, $event.detail.text)"
>
    <flux:main class="p-0">
        <div class="pointer-events-none fixed inset-x-4 top-16 z-[120] space-y-2 sm:inset-x-auto sm:right-6 sm:w-80" role="status" aria-live="polite">
            <template x-for="toast in toasts" :key="toast.id">
                <div
                    x-show="toast.visible"
                    x-transition.opacity.duration.200ms
                    class="pointer-events-auto rounded-xl border px-4 py-3 text-sm font-medium shadow-lg"
                    :class="toastClasses(toast.variant)"
                >
                    <span x-text="toast.text"></span>
                </div>
            </template>
        </div>

        <x-studio.workspace-header data-orders-workspace-header
            :title="__('Order Board')"
            :subtitle="__('Track active orders by production stage and see which are ready for collection.')"
        >
            <x-slot:breadcrumbs>
                <flux:breadcrumbs class="text-white/70">
                    <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                    <flux:breadcrumbs.item :href="route('orders.index')" wire:navigate>{{ __('Orders') }}</flux:breadcrumbs.item>
                    <flux:breadcrumbs.item>{{ __('Board') }}</flux:breadcrumbs.item>
                </flux:breadcrumbs>
            </x-slot:breadcrumbs>

            @can('orders.create')
                <x-slot:actions>
                    <flux:button variant="primary" icon="plus" :href="route('orders.create')" class="w-full sm:w-auto" wire:navigate>
                        {{ __('New Order') }}
                    </flux:button>
                </x-slot:actions>
            @endcan
        </x-studio.workspace-header>

        {{-- Search --}}
        <div class="mb-6">
            <flux:input
                wire:model.live.debounce.400ms="search"
                aria-label="{{ __('Search orders') }}"
                :placeholder="__('Order, customer, or phone')"
                icon="magnifying-glass"
                class="max-w-md"
                data-board-search
            />
        </div>

        <nav class="mb-3 flex flex-wrap gap-2 md:hidden" aria-label="{{ __('Board stages') }}">
            <a class="studio-stage-link" href="#board-new">{{ __('New') }} <span>{{ $newCount }}</span></a>
            <a class="studio-stage-link" href="#board-in-progress">{{ __('In Progress') }} <span>{{ $inProgressCount }}</span></a>
            <a class="studio-stage-link" href="#board-ready">{{ __('Ready') }} <span>{{ $readyCount }}</span></a>
        </nav>

        {{-- Board Columns --}}
        <div class="studio-board">
            {{-- New Column --}}
            <div class="studio-lane" id="board-new" data-workspace-scroll-target>
                <div class="studio-lane-heading">
                    <div class="flex items-center gap-2">
                        <div class="h-3 w-3 rounded-full bg-blue-500"></div>
                        <flux:heading size="lg">New</flux:heading>
                        <flux:badge color="blue" size="sm">{{ $newCount }}</flux:badge>
                    </div>
                </div>

                <div
                    class="studio-lane-body"
                    :class="dropTarget === 'new' ? 'studio-drop-target' : ''"
                    @dragenter.prevent="setDropTarget('new')"
                    @dragover.prevent="setDropTarget('new')"
                    @dragleave="dropTarget = null"
                    @drop="drop($event, 'new')"
                >
                    @forelse ($newOrders as $order)
                        @include('livewire.orders.partials.board-card', ['order' => $order])
                    @empty
                        <div class="flex flex-col items-center justify-center py-5 text-center">
                            <x-studio.icon name="inbox" class="studio-muted size-5" />
                            <flux:text class="mt-2 text-zinc-500">No new orders</flux:text>
                        </div>
                    @endforelse

                    @if ($newHasMore)
                        <flux:button variant="ghost" class="w-full" wire:loading.attr="disabled" wire:click="loadMoreNew">
                            Load More
                        </flux:button>
                    @endif
                </div>
            </div>

            {{-- In Progress Column --}}
            <div class="studio-lane" id="board-in-progress" data-workspace-scroll-target>
                <div class="studio-lane-heading">
                    <div class="flex items-center gap-2">
                        <div class="h-3 w-3 rounded-full bg-amber-500"></div>
                        <flux:heading size="lg">In Progress</flux:heading>
                        <flux:badge color="amber" size="sm">{{ $inProgressCount }}</flux:badge>
                    </div>
                </div>

                <div
                    class="studio-lane-body"
                    :class="dropTarget === 'in_progress' ? 'studio-drop-target' : ''"
                    @dragenter.prevent="setDropTarget('in_progress')"
                    @dragover.prevent="setDropTarget('in_progress')"
                    @dragleave="dropTarget = null"
                    @drop="drop($event, 'in_progress')"
                >
                    @forelse ($inProgressOrders as $order)
                        @include('livewire.orders.partials.board-card', ['order' => $order])
                    @empty
                        <div class="flex flex-col items-center justify-center py-5 text-center">
                            <x-studio.icon name="inbox" class="studio-muted size-5" />
                            <flux:text class="mt-2 text-zinc-500">No orders in progress</flux:text>
                        </div>
                    @endforelse

                    @if ($inProgressHasMore)
                        <flux:button variant="ghost" class="w-full" wire:loading.attr="disabled" wire:click="loadMoreInProgress">
                            Load More
                        </flux:button>
                    @endif
                </div>
            </div>

            {{-- Ready Column --}}
            <div class="studio-lane" id="board-ready" data-workspace-scroll-target>
                <div class="studio-lane-heading">
                    <div class="flex items-center gap-2">
                        <div class="h-3 w-3 rounded-full bg-emerald-500"></div>
                        <flux:heading size="lg">Ready</flux:heading>
                        <flux:badge color="emerald" size="sm">{{ $readyCount }}</flux:badge>
                    </div>
                </div>

                <div
                    class="studio-lane-body"
                    :class="dropTarget === 'ready' ? 'studio-drop-target' : ''"
                    @dragenter.prevent="setDropTarget('ready')"
                    @dragover.prevent="setDropTarget('ready')"
                    @dragleave="dropTarget = null"
                    @drop="drop($event, 'ready')"
                >
                    @forelse ($readyOrders as $order)
                        @include('livewire.orders.partials.board-card', ['order' => $order])
                    @empty
                        <div class="flex flex-col items-center justify-center py-5 text-center">
                            <x-studio.icon name="inbox" class="studio-muted size-5" />
                            <flux:text class="mt-2 text-zinc-500">No ready orders</flux:text>
                        </div>
                    @endforelse

                    @if ($readyHasMore)
                        <flux:button variant="ghost" class="w-full" wire:loading.attr="disabled" wire:click="loadMoreReady">
                            Load More
                        </flux:button>
                    @endif
                </div>
            </div>
        </div>
    </flux:main>
</div>
