<section class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700" id="receipt-{{ $grn->id }}">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h3 class="font-semibold">{{ $grn->grn_no }}</h3>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ $grn->received_at->format('d M Y H:i') }}
                @if ($grn->receiver) <span aria-hidden="true">&middot;</span> {{ $grn->receiver->name }} @endif
            </p>
        </div>
        @if (module_enabled('inventory'))
            @can('inventory.view')
                <a href="{{ route('inventory.transactions.index', ['receipt' => $grn->grn_no]) }}" class="studio-link text-sm font-medium" wire:navigate>{{ __('View Stock Movements') }}</a>
            @endcan
        @endif
    </div>
    <ul class="mt-2 divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
        @foreach ($grn->items as $receiptLine)
            <li class="flex flex-wrap items-start justify-between gap-3 py-2">
                <x-inventory.item-identity :name="$receiptLine->item_name ?? $receiptLine->inventoryItem?->name ?? __('Historical item')"
                    :variation="$receiptLine->variation_description" :sku="$receiptLine->sku" />
                <div class="text-right tabular-nums">
                    <p class="font-semibold"><x-inventory.quantity :value="$receiptLine->qty_received" :unit="$receiptLine->inventoryItem?->unit" /></p>
                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ money_currency($receiptLine->unit_cost) }} {{ __('per unit') }}</p>
                </div>
            </li>
        @endforeach
    </ul>
    @if ($grn->note)
        <p class="mt-2 whitespace-pre-wrap text-sm text-zinc-600 dark:text-zinc-400">{{ $grn->note }}</p>
    @endif
</section>
