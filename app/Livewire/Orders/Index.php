<?php

namespace App\Livewire\Orders;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\User;
use App\Support\PaymentPermissions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app.sidebar')]
#[Title('Orders Management')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $tailorFilter = '';

    #[Url]
    public string $priorityFilter = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    #[Url]
    public int $perPage = 50;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTailorFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPriorityFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'tailorFilter', 'priorityFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();

        $isTailor = $user->hasRole('tailor');
        $query = $this->filteredOrdersQuery($user->id, $isTailor)
            ->with('customer')
            ->when($user->can('orders.view_financials'), fn ($query) => $query->withSum('payments', 'amount'));

        [$dateFrom, $dateTo] = $this->normalizedDateRange();
        $query->dateRange($dateFrom, $dateTo);

        $orders = $query
            ->orderByDesc('order_date')
            ->orderByDesc('created_at')
            ->paginate(in_array($this->perPage, [15, 25, 50], true) ? $this->perPage : 50);

        $canViewKpis = $user->can('orders.view_kpis');
        $canViewFinancials = $user->can('orders.view_financials');
        $kpis = $canViewKpis ? $this->monthlyKpis($user->id, $isTailor, $canViewFinancials) : [];

        // Get statuses for filter
        $statuses = collect(OrderStatus::cases())
            ->mapWithKeys(fn ($status) => [$status->value => $status->label()]);

        $priorities = collect(Priority::cases())
            ->mapWithKeys(fn ($priority) => [$priority->value => $priority->label()]);

        // Get tailors for filter (only from current branch context)
        $tailors = User::whereHas('roles', fn ($q) => $q->where('name', 'tailor'))
            ->orderBy('name')
            ->pluck('name', 'id');

        return view('livewire.orders.index', [
            'orders' => $orders,
            'returnFilters' => array_filter([
                'search' => $this->search,
                'statusFilter' => $this->statusFilter,
                'priorityFilter' => $this->priorityFilter,
                'tailorFilter' => $this->tailorFilter,
                'dateFrom' => $this->dateFrom,
                'dateTo' => $this->dateTo,
                'perPage' => $orders->perPage() === 50 ? null : $orders->perPage(),
                'page' => $orders->currentPage() === 1 ? null : $orders->currentPage(),
            ]),
            'statuses' => $statuses,
            'priorities' => $priorities,
            'tailors' => $tailors,
            'canViewFinancials' => $canViewFinancials,
            'canViewPayments' => PaymentPermissions::canView($user),
            'canViewKpis' => $canViewKpis,
            'kpis' => $kpis,
            'kpiPeriodLabel' => $canViewKpis ? CarbonImmutable::now()->translatedFormat('F Y') : null,
        ]);
    }

    protected function filteredOrdersQuery(int $userId, bool $isTailor): Builder
    {
        return Order::query()
            ->search($this->search)
            ->status($this->statusFilter)
            ->assignedTo($this->tailorFilter ?: null)
            ->when($this->priorityFilter !== '', fn ($query) => $query->where('priority', $this->priorityFilter))
            ->when($isTailor, fn (Builder $query) => $query->forTailor($userId));
    }

    /**
     * Five calendar months, scoped by order filters independently of list dates.
     * Payments use receipt dates; balances snapshot each month's order cohort.
     */
    protected function monthlyKpis(int $userId, bool $isTailor, bool $canViewFinancials): array
    {
        $now = CarbonImmutable::now();
        $months = collect(range(4, 0))->map(fn (int $offset) => $now->startOfMonth()->subMonths($offset));
        $query = $this->filteredOrdersQuery($userId, $isTailor)
            ->dateRange($months->first()->toDateString(), $now->toDateString());
        $orderDate = 'DATE(COALESCE(orders.order_date, orders.created_at))';
        $paymentDate = 'COALESCE(order_payments.paid_at, order_payments.created_at)';
        $orderTotal = "CASE WHEN orders.order_type = 'storefront' THEN COALESCE(orders.grand_total, orders.total) ELSE orders.total END";
        $payments = null;

        if ($canViewFinancials) {
            $paymentTotals = OrderPayment::query()->select('order_id', 'branch_id')
                ->whereRaw("{$paymentDate} <= ?", [$now->toDateTimeString()])
                ->groupBy('order_id', 'branch_id');
            $payments = OrderPayment::query()
                ->whereIn('order_id', $this->filteredOrdersQuery($userId, $isTailor)->select('orders.id'))
                ->whereHas('order', fn (Builder $order) => $order->whereColumn('orders.branch_id', 'order_payments.branch_id'))
                ->whereRaw("{$paymentDate} >= ? AND {$paymentDate} <= ?", [$months->first()->toDateTimeString(), $now->toDateTimeString()]);

            foreach ($months as $index => $month) {
                $cutoff = $month->endOfMonth()->min($now)->toDateTimeString();
                $paymentTotals->selectRaw("SUM(CASE WHEN {$paymentDate} <= ? THEN amount ELSE 0 END) AS paid_{$index}", [$cutoff]);
                $payments->selectRaw("COALESCE(SUM(CASE WHEN {$paymentDate} >= ? AND {$paymentDate} <= ? THEN amount ELSE 0 END), 0) AS paid_{$index}", [$month->toDateTimeString(), $cutoff]);
            }

            $query->leftJoinSub($paymentTotals, 'payment_totals', function ($join) {
                $join->on('payment_totals.order_id', '=', 'orders.id')
                    ->on('payment_totals.branch_id', '=', 'orders.branch_id');
            });
        }

        foreach ($months as $index => $month) {
            $condition = "{$orderDate} >= ? AND {$orderDate} <= ?";
            $bindings = [$month->toDateString(), $month->endOfMonth()->min($now)->toDateString()];
            $query->selectRaw("COUNT(CASE WHEN {$condition} THEN 1 END) AS orders_{$index}", $bindings);

            if ($canViewFinancials) {
                $outstanding = "({$orderTotal}) - COALESCE(payment_totals.paid_{$index}, 0)";
                $query->selectRaw("COALESCE(SUM(CASE WHEN {$condition} THEN ({$orderTotal}) ELSE 0 END), 0) AS amount_{$index}", $bindings);
                $query->selectRaw("COALESCE(SUM(CASE WHEN {$condition} AND {$outstanding} > 0 THEN {$outstanding} ELSE 0 END), 0) AS balance_{$index}", $bindings);
            }
        }

        $totals = $query->first();
        $received = $payments?->first();
        $keys = $canViewFinancials ? ['orders', 'amount', 'paid', 'balance'] : ['orders'];
        $kpis = [];

        foreach ($keys as $key) {
            $series = $months->map(function (CarbonImmutable $month, int $index) use ($key, $totals, $received) {
                $source = $key === 'paid' ? $received : $totals;
                $value = $source->{$key.'_'.$index} ?? 0;

                return [
                    'month' => $month->format('Y-m'),
                    'label' => $month->translatedFormat('M'),
                    'full_label' => $month->translatedFormat('F Y'),
                    'value' => $key === 'orders' ? (int) $value : (float) $value,
                ];
            })->all();
            $value = $series[4]['value'];
            $previous = $series[3]['value'];
            $kpis[$key] = [
                'value' => $value,
                'previous' => $previous,
                'growth' => $this->percentageGrowth($value, $previous),
                'series' => $series,
            ];
        }

        return $kpis;
    }

    protected function percentageGrowth(float|int $current, float|int $previous): ?float
    {
        if ((float) $previous === 0.0) {
            return (float) $current === 0.0 ? 0.0 : null;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }

    protected function normalizedDateRange(): array
    {
        $from = $this->dateFrom !== '' ? $this->dateFrom : null;
        $to = $this->dateTo !== '' ? $this->dateTo : null;

        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }
}
