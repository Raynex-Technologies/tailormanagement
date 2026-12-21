<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\PosSale;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\SalesPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class WorkspaceSearchController extends Controller
{
    private const GROUP_LIMIT = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => 'nullable|string|max:100']);
        $term = mb_strtolower(trim($validated['q'] ?? ''));
        $groups = [];

        if (mb_strlen($term) >= 2 && BranchContext::hasBranch()) {
            $user = $request->user();
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $canSearchOrders = module_enabled('orders') && $user->can('viewAny', Order::class);

            $results = [
                'orders' => [__('Orders'), $canSearchOrders ? $this->orders($user, $term, $pattern) : collect()],
                'customers' => [__('Customers'), $user->can('customers.view') ? $this->customers($term, $pattern) : collect()],
                'invoices' => [__('Invoices'), $canSearchOrders ? $this->invoices($user, $term, $pattern) : collect()],
                'sales' => [__('POS Sales'), module_enabled('inventory') && $user->can('viewAny', PosSale::class)
                    ? $this->sales($user, $term, $pattern) : collect()],
            ];

            foreach ($results as $key => [$label, $items]) {
                if ($items->isNotEmpty()) {
                    $groups[] = ['key' => $key, 'label' => $label, 'items' => $items->values()];
                }
            }
        }

        return response()->json(['groups' => $groups])->header('Cache-Control', 'private, no-store');
    }

    private function orders(User $user, string $term, string $pattern): Collection
    {
        $query = $this->ordersVisibleTo($user, Order::query())
            ->with('customer:id,name')
            ->when($user->can('orders.view_financials'), fn (Builder $order) => $order->withSum('payments', 'amount'))
            ->where(function (Builder $order) use ($pattern) {
                $this->matchText($order, 'order_no', $pattern)
                    ->orWhereHas('customer', fn (Builder $customer) => $this->matchText($customer, 'name', $pattern));
            });

        return $this->matchingRecords($query, 'order_no', $term)
            ->filter(fn (Order $order) => $user->can('view', $order))
            ->map(function (Order $order) use ($user) {
                $result = [
                    'title' => $order->order_no,
                    'description' => $order->customer?->name,
                    'status' => __($order->status->label()),
                    'url' => route('orders.show', $order, absolute: false),
                ];

                if ($user->can('viewFinancials', $order)) {
                    $amounts = $order->financialSummary();
                    $currency = $order->currency ?: config('app.currency', 'TZS');
                    $result['paid'] = money_currency($amounts['paid'], $currency);
                    $result['balance'] = money_currency($amounts['balance'], $currency);
                }

                return $result;
            });
    }

    private function customers(string $term, string $pattern): Collection
    {
        $query = Customer::query()->select(['id', 'name', 'code']);
        $this->matchText($query, 'name', $pattern);

        return $this->matchingRecords($query, 'name', $term)
            ->map(fn (Customer $customer) => [
                'title' => $customer->name,
                'description' => $customer->code,
                'url' => route('customers.show', $customer, absolute: false),
            ]);
    }

    private function invoices(User $user, string $term, string $pattern): Collection
    {
        $query = Invoice::query()
            ->with('order.customer:id,name')
            ->whereHas('order', fn (Builder $order) => $this->ordersVisibleTo($user, $order)
                ->whereColumn('orders.branch_id', 'invoices.branch_id'))
            ->where(function (Builder $invoice) use ($pattern) {
                $this->matchText($invoice, 'invoice_no', $pattern)
                    ->orWhereHas('order', function (Builder $order) use ($pattern) {
                        $this->matchText($order, 'order_no', $pattern)
                            ->orWhereHas('customer', fn (Builder $customer) => $this->matchText($customer, 'name', $pattern));
                    });
            });

        return $this->matchingRecords($query, 'invoice_no', $term)
            ->filter(fn (Invoice $invoice) => $invoice->order && $user->can('view', $invoice))
            ->map(fn (Invoice $invoice) => [
                'title' => $invoice->invoice_no,
                'description' => $invoice->order->customer?->name ?? $invoice->order->order_no,
                'url' => route('invoices.show', $invoice, absolute: false),
            ]);
    }

    private function sales(User $user, string $term, string $pattern): Collection
    {
        $query = SalesPermissions::applyVisibility(PosSale::query(), $user)
            ->with('customer:id,name')
            ->where(function (Builder $sale) use ($pattern) {
                $this->matchText($sale, 'sale_number', $pattern)
                    ->orWhereHas('customer', fn (Builder $customer) => $this->matchText($customer, 'name', $pattern));
            });

        return $this->matchingRecords($query, 'sale_number', $term)
            ->filter(fn (PosSale $sale) => $user->can('view', $sale))
            ->map(fn (PosSale $sale) => [
                'title' => $sale->sale_number,
                'description' => $sale->customer?->name,
                'url' => route('inventory.sales.show', $sale, absolute: false),
            ]);
    }

    private function ordersVisibleTo(User $user, Builder $query): Builder
    {
        return $query->when(! $user->isGlobalAdmin() && $user->hasRole('tailor'),
            fn (Builder $orders) => $orders->forTailor($user->id));
    }

    private function matchText(Builder $query, string $column, string $pattern): Builder
    {
        return $query->whereRaw("LOWER({$column}) LIKE ? ESCAPE '!'", [$pattern]);
    }

    private function matchingRecords(Builder $query, string $column, string $term): Collection
    {
        return $query->orderByRaw("CASE WHEN LOWER({$column}) = ? THEN 0 ELSE 1 END", [$term])
            ->latest('id')
            ->limit(self::GROUP_LIMIT)
            ->get();
    }
}
