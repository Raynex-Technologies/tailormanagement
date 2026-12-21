@php
    $metrics = array_filter([
        ['orders', __('New Orders'), 'orders', $stats['orders']['new_orders_count'], $stats['orders']['new_orders_month_change_pct']],
        ['revenue', __('Revenue This Month'), 'report', $stats['sales']['payments_month_sum'], $stats['sales']['payments_month_change_pct']],
        ['expenses', __('Expenses This Month'), 'receipt', $stats['expenses']['expenses_month_sum'], $stats['expenses']['expenses_month_change_pct']],
        ['item-sales', __('Item Sales'), 'cart', $stats['sales']['pos_sales_month_sum'], $stats['sales']['pos_sales_month_change_pct']],
    ], fn ($metric) => $user->can("dashboard.kpi.{$metric[0]}.view"));
@endphp

@if ($metrics)
    <section class="studio-dashboard-kpis" aria-label="{{ __('Business performance') }}">
        @foreach ($metrics as [$key, $label, $icon, $value, $change])
            @php
                $money = $key !== 'orders';
                $number = match (true) {
                    $money && abs($value) >= 1_000_000 => number_format($value / 1_000_000, 1).'M',
                    $money && abs($value) >= 1_000 => number_format($value / 1_000).'K',
                    default => number_format($value),
                };
                $trend = abs($change) < 0.05 ? 0 : ($change > 0 ? 1 : -1);
                $percent = $trend === 0 ? '0%' : sprintf(
                    abs($change) >= 10 ? '%+.0f%%' : '%+.1f%%',
                    $change
                );
                $comparison = $money ? __(':change vs previous month', ['change' => $percent])
                    : __('New orders this month vs previous month · :change', ['change' => $percent]);
            @endphp
            <div class="studio-dashboard-kpi" data-dashboard-kpi="{{ $key }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="studio-dashboard-kpi-icon"><x-studio.icon :name="$icon" class="size-5" /></div>
                    <span
                        @class([
                            'inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-semibold whitespace-nowrap tabular-nums',
                            'border-emerald-200 bg-emerald-50 text-emerald-800' => $trend > 0,
                            'border-red-200 bg-red-50 text-red-800' => $trend < 0,
                            'border-zinc-200 bg-zinc-50 text-zinc-800' => $trend === 0,
                        ])
                        title="{{ $comparison }}"
                    >
                        <i aria-hidden="true" @class(['fa-solid text-[.625rem]', 'fa-arrow-trend-up' => $trend > 0, 'fa-arrow-trend-down' => $trend < 0, 'fa-minus' => $trend === 0])></i>
                        <span aria-hidden="true">{{ $percent }}</span>
                        <span class="sr-only">{{ $comparison }}</span>
                    </span>
                </div>
                <p class="mt-4 flex flex-wrap items-baseline gap-x-1.5 tabular-nums" title="{{ $money ? money_tzs($value) : $number }}">
                    <strong class="studio-dashboard-kpi-value">{{ $number }}</strong>
                    @if ($money)<span class="text-xs">TZS</span>@endif
                </p>
                <p class="mt-1 text-sm font-medium">{{ $label }}</p>
            </div>
        @endforeach
    </section>
@endif
