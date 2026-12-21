@php($line = $displayLine['record'])

<div class="studio-panel studio-garment" data-order-line>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <span class="font-medium text-zinc-900 dark:text-white">{{ $displayLine['display_name'] }}</span>
            @if ($line->wearer_name_snapshot)
                <p class="mt-1 text-sm font-medium [overflow-wrap:anywhere]">{{ __('For :name', ['name' => $line->wearer_name_snapshot]) }}</p>
            @elseif ($line->measurement)
                <p class="mt-1 text-xs text-zinc-500">{{ __('Profile not recorded') }}</p>
            @endif
            @if($displayLine['record']->variation_description)<div class="mt-1 text-sm">{{ $displayLine['record']->variation_description }}</div><div class="text-xs text-zinc-500">{{ $displayLine['record']->sku }}</div>@endif
            @if ($line->notes)
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $line->notes }}</p>
            @endif
            @if ($line->assignedTailor?->name || $order->assignedTailor?->name)
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                    <x-studio.icon name="person" class="size-3 text-zinc-400 dark:text-zinc-500" />
                    {{ __('Tailor: :tailor', ['tailor' => $line->assignedTailor?->name ?? $order->assignedTailor?->name]) }}
                </p>
            @endif
        </div>

        @if ($canViewFinancials)
            <div class="shrink-0 text-right">
                <div class="text-sm text-zinc-600 dark:text-zinc-400">
                    {{ rtrim(rtrim(number_format((float) $line->qty, 2, '.', ''), '0'), '.') }} &times; {{ number_format($line->unit_price, 0) }}
                </div>
                <div class="tabular-nums font-medium text-zinc-900 dark:text-white">
                    {{ number_format($line->line_total, 0) }}
                </div>
            </div>
        @else
            <div class="shrink-0 text-right text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Qty: :quantity', ['quantity' => rtrim(rtrim(number_format((float) $line->qty, 2, '.', ''), '0'), '.')]) }}
            </div>
        @endif
    </div>

    @php($measurementSnapshot = app(\App\Support\Orders\OrderMeasurementSnapshot::class)->present($line->measurement))
    @if ($measurementSnapshot['entries'] !== [])
        <div class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-medium uppercase text-zinc-500 dark:text-zinc-400">
                    <x-studio.icon name="measure" class="size-3 text-zinc-400 dark:text-zinc-500" />
                    {{ __('Measurements') }}
                </span>
                @if ($measurementSnapshot['source'])
                    <span class="text-xs text-zinc-500">
                        {{ __('Based on customer measurements from :date', [
                            'date' => $measurementSnapshot['source']['measured_at']?->format('M d, Y') ?: __('an earlier revision'),
                        ]) }}@if ($measurementSnapshot['source']['revision']) · {{ __('Revision :revision', ['revision' => $measurementSnapshot['source']['revision']]) }}@endif
                    </span>
                @endif
            </div>
            @if ($line->measurement->notes)
                <p class="studio-muted mt-3 whitespace-pre-wrap text-sm">{{ $line->measurement->notes }}</p>
            @endif
            <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($measurementSnapshot['entries'] as $entry)
                    <div class="flex items-baseline justify-between gap-3 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900/40">
                        <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ $entry['label'] }}</span>
                        <span class="shrink-0 tabular-nums text-zinc-600 dark:text-zinc-300">
                            {{ $entry['value'] }}@if($entry['unit']) <span class="text-xs text-zinc-500">{{ $entry['unit'] }}</span>@endif
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    @if ($line->earlierWearerMeasurements->isNotEmpty())
        <details class="mt-3 border-t border-zinc-200 pt-3 dark:border-white/10">
            <summary class="cursor-pointer text-sm font-medium">{{ __('Previous Fittings') }}</summary>
            @foreach ($line->earlierWearerMeasurements as $earlier)
                @php($earlierValues = app(\App\Support\Orders\OrderMeasurementSnapshot::class)->present($earlier)['entries'])
                <div class="mt-3 text-sm">
                    <p class="font-medium [overflow-wrap:anywhere]">{{ $earlier->wearer_name_snapshot ?: __('Profile not recorded') }}</p>
                    <dl class="mt-1 grid gap-x-6 gap-y-1 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($earlierValues as $entry)
                            <div class="flex justify-between gap-2">
                                <dt>{{ $entry['label'] }}</dt>
                                <dd class="shrink-0 tabular-nums">{{ $entry['value'] }} {{ $entry['unit'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endforeach
        </details>
    @endif
</div>
