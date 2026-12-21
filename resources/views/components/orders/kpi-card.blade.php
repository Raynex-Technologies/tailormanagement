@props(['metric', 'label', 'metricKey', 'description', 'tone'])

@php
    $formatValue = static function (float|int $value) use ($metricKey): string {
        if ($metricKey === 'orders') {
            return number_format($value);
        }
        foreach ([1_000_000_000 => 'B', 1_000_000 => 'M', 1_000 => 'K'] as $threshold => $suffix) {
            if (abs($value) >= $threshold) {
                return 'Tsh '.rtrim(rtrim(number_format($value / $threshold, 1, '.', ''), '0'), '.').$suffix;
            }
        }

        return money_tzs($value);
    };
    $fullValue = $metricKey === 'orders' ? number_format($metric['value']) : money_tzs($metric['value']);
    $maximum = max(1, ...array_column($metric['series'], 'value'));
    $growth = $metric['growth'];
    $growthTone = $growth === null || $growth > 0 ? 'increase' : ($growth < 0 ? 'decrease' : 'unchanged');
@endphp

<article
    class="studio-order-kpi"
    wire:key="orders-kpi-{{ $metricKey }}"
    data-kpi="{{ $metricKey }}"
    data-kpi-tone="{{ $tone }}"
    x-data="{ expanded: false }"
    @click="expanded = !expanded"
>
    <div class="studio-order-kpi-inner">
        <button
            type="button"
            class="studio-order-kpi-toggle"
            @click.stop="expanded = !expanded"
            :aria-expanded="expanded"
            aria-controls="orders-kpi-chart-{{ $metricKey }}"
            aria-label="{{ __(':label, :value. Show or hide monthly trend.', ['label' => $label, 'value' => $fullValue]) }}"
        >
            <span class="studio-order-kpi-heading">
                <span>{{ $label }}</span>
                <x-studio.icon name="down" class="studio-order-kpi-chevron size-4" x-bind:class="{ 'rotate-180': expanded }" />
            </span>
            <strong class="studio-order-kpi-value" title="{{ $fullValue }}">{{ $formatValue($metric['value']) }}</strong>
            <span class="studio-order-kpi-comparison">
                <span class="studio-order-kpi-growth" data-growth="{{ $growthTone }}">
                    @if ($growth === null)
                        {{ __('New this month') }}
                    @else
                        {{ sprintf('%+.1f', $growth) }}%
                    @endif
                </span>
                @if ($growth !== null)
                    <span>{{ __('vs last month') }}</span>
                @endif
            </span>
        </button>

        <div
            id="orders-kpi-chart-{{ $metricKey }}"
            class="studio-order-kpi-chart"
            x-show="expanded"
            x-collapse.duration.250ms
            x-cloak
            @click.stop
            role="region"
            aria-label="{{ __('Monthly trend for :label', ['label' => $label]) }}"
        >
            <p class="studio-order-kpi-chart-description">{{ $description }}</p>
            <ul class="studio-order-kpi-bars" aria-label="{{ __('Last five months') }}">
                @foreach ($metric['series'] as $point)
                    @php
                        $pointValue = $metricKey === 'orders' ? number_format($point['value']) : money_tzs($point['value']);
                    @endphp
                    <li
                        class="studio-order-kpi-month"
                        tabindex="0"
                        @if ($loop->last) data-current-month @endif
                        aria-label="{{ $point['full_label'] }} {{ $pointValue }}"
                    >
                        <span class="studio-order-kpi-bar-track" aria-hidden="true">
                            <span class="studio-order-kpi-bar" style="height: {{ round($point['value'] / $maximum * 100, 2) }}%"></span>
                        </span>
                        <span class="studio-order-kpi-month-label" aria-hidden="true">{{ $point['label'] }}</span>
                        <span class="studio-order-kpi-chart-value" aria-hidden="true">{{ $pointValue }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="studio-order-kpi-footer" aria-hidden="true">
        <span x-text="expanded ? @js(__('Hide monthly trend')) : @js(__('View monthly trend'))">{{ __('View monthly trend') }}</span>
        <x-studio.icon name="right" class="size-4" />
    </div>
</article>
