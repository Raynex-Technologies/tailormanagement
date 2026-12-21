<flux:main class="studio-workspace space-y-5">
    <x-studio.workspace-header :title="__('Goods Receiving')" :subtitle="__('Find purchase orders awaiting delivery and record goods received into stock.')" />

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle" role="status">{{ session('success') }}</flux:callout>
    @endif

    <flux:card>
        <flux:input wire:model.live.debounce.300ms="search" class="max-w-lg" label="{{ __('Search') }}"
            placeholder="{{ __('Purchase order number or supplier') }}" icon="magnifying-glass" />
    </flux:card>

    <section class="studio-panel" aria-label="{{ __('Purchase orders awaiting receipt') }}">
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($purchaseOrders as $po)
                <li class="grid items-center gap-4 py-4 lg:grid-cols-[1.5fr_1fr_auto]" wire:key="receiving-po-{{ $po->id }}">
                    @php($pendingLines = $po->items->filter(fn ($line) => $line->pending_qty > 0)->count())
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a class="studio-link font-semibold" href="{{ route('procurement.pos.show', $po) }}" wire:navigate>{{ $po->po_no }}</a>
                            <flux:badge color="{{ $po->status->color() }}" size="sm">{{ $po->status->label() }}</flux:badge>
                        </div>
                        <p class="mt-1 flex flex-wrap gap-x-2 text-sm text-zinc-600 dark:text-zinc-400">
                            <span>{{ $po->supplier?->name ?? __('Supplier unrecorded') }}</span>
                            @if ($po->branch)<span>{{ $po->branch->name }}</span>@endif
                        </p>
                    </div>
                    <dl class="grid grid-cols-3 gap-3 text-sm tabular-nums">
                        <div><dt class="text-zinc-600 dark:text-zinc-400">{{ __('Lines ordered') }}</dt><dd>{{ $po->items->count() }}</dd></div>
                        <div><dt class="text-zinc-600 dark:text-zinc-400">{{ __('Lines complete') }}</dt><dd>{{ $po->items->count() - $pendingLines }}</dd></div>
                        <div><dt class="text-zinc-600 dark:text-zinc-400">{{ __('Lines pending') }}</dt><dd class="font-semibold">{{ $pendingLines }}</dd></div>
                    </dl>
                    <div>
                        <flux:button size="sm" variant="primary" :href="route('procurement.receiving.show', $po)" wire:navigate>{{ __('Receive Goods') }}</flux:button>
                    </div>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-zinc-600 dark:text-zinc-400">
                    {{ $search !== '' ? __('No purchase orders match your search.') : __('No purchase orders are awaiting receipt.') }}
                </li>
            @endforelse
        </ul>

        @if ($purchaseOrders->hasPages())
            <div class="mt-4">{{ $purchaseOrders->links() }}</div>
        @endif
    </section>
</flux:main>
