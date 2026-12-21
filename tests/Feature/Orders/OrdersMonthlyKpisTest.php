<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Orders\Index;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Support\BranchContext;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class OrdersMonthlyKpisTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 21)->setTime(12, 0));
        $this->actingAsRole('superadmin');
    }

    public function test_monthly_series_use_order_dates_receipt_dates_and_as_of_balances(): void
    {
        $older = $this->order('2026-11-10', 200000);
        $current = $this->order('2026-12-10', 300000);
        $this->payment($older, 50000, '2026-11-15 10:00:00');
        $this->payment($older, 100000, '2026-12-15 10:00:00');
        $this->payment($current, 120000, '2026-12-16 10:00:00');
        $this->payment($current, 10000, null);
        $this->payment($current, 10000, '2026-12-18 10:00:00')->delete();
        $this->payment($current, 50000, '2027-01-01 10:00:00');
        $this->order('2027-01-01', 900000);

        $component = Livewire::test(Index::class);
        $kpis = $component->viewData('kpis');

        $this->assertSame(['2026-08', '2026-09', '2026-10', '2026-11', '2026-12'], array_column($kpis['orders']['series'], 'month'));
        $this->assertSame([0, 0, 0, 1, 1], array_column($kpis['orders']['series'], 'value'));
        $this->assertSame(300000.0, $kpis['amount']['value']);
        $this->assertSame(50.0, $kpis['amount']['growth']);
        $this->assertSame([0.0, 0.0, 0.0, 50000.0, 230000.0], array_column($kpis['paid']['series'], 'value'));
        $this->assertSame([0.0, 0.0, 0.0, 150000.0, 170000.0], array_column($kpis['balance']['series'], 'value'));
        $component->assertSee('December 2026')->assertSee('Tsh 300K')->assertSee('Tsh 230K')->assertSee('+50.0%');
    }

    public function test_growth_handles_increase_decrease_empty_months_and_zero_baselines(): void
    {
        $empty = Livewire::test(Index::class)->viewData('kpis');
        $this->assertSame(0.0, $empty['orders']['growth']);
        $this->assertSame([0, 0, 0, 0, 0], array_column($empty['orders']['series'], 'value'));

        $this->order('2026-12-01', 100000);
        $new = Livewire::test(Index::class)->assertSee('New this month')->viewData('kpis');
        $this->assertNull($new['orders']['growth']);

        $this->order('2026-11-01', 200000);
        $this->order('2026-11-02', 200000);
        $decreased = Livewire::test(Index::class)->assertSee('-50.0%')->viewData('kpis');
        $this->assertSame(-50.0, $decreased['orders']['growth']);
        $this->assertSame(-75.0, $decreased['amount']['growth']);
    }

    public function test_each_order_balance_is_clamped_and_legacy_payable_and_date_are_supported(): void
    {
        $overpaid = $this->order('2026-12-05', 100000);
        $this->payment($overpaid, 150000, '2026-12-06 10:00:00');
        $this->order('2026-12-07', 80000);
        $legacy = $this->order('2026-12-08', 40000);
        DB::table('orders')->where('id', $legacy->id)->update([
            'order_date' => null, 'created_at' => '2026-12-08 10:00:00',
            'order_type' => 'storefront', 'grand_total' => 45000,
        ]);
        $deleted = $this->order('2026-12-09', 900000);
        $this->payment($deleted, 900000, '2026-12-10 10:00:00');
        $deleted->delete();

        $kpis = Livewire::test(Index::class)->viewData('kpis');
        $this->assertSame(3, $kpis['orders']['value']);
        $this->assertSame(225000.0, $kpis['amount']['value']);
        $this->assertSame(150000.0, $kpis['paid']['value']);
        $this->assertSame(125000.0, $kpis['balance']['value']);
    }

    public function test_branch_search_and_stage_filters_apply_but_list_dates_do_not_redefine_this_month(): void
    {
        $visible = $this->order('2026-12-05', 100000);
        $this->payment($visible, 25000, '2026-12-06 10:00:00');
        $this->order('2026-12-07', 200000)->update(['status' => OrderStatus::Ready]);
        BranchContext::setActiveBranch($this->otherBranch->id);
        $foreign = $this->order('2026-12-08', 900000, $this->otherBranch->id);
        $this->payment($foreign, 900000, '2026-12-09 10:00:00');
        // A malformed cross-branch payment must never join a visible order.
        $this->payment($visible, 500000, '2026-12-09 10:00:00', $this->otherBranch->id);
        $user = $this->actingAsRole('branch_manager');
        $user->givePermissionTo('orders.view_kpis');

        $component = Livewire::test(Index::class)->set('statusFilter', OrderStatus::New->value);
        $this->assertSame(1, $component->viewData('kpis')['orders']['value']);
        $this->assertSame(25000.0, $component->viewData('kpis')['paid']['value']);
        $this->assertSame(75000.0, $component->viewData('kpis')['balance']['value']);
        $component->set('dateFrom', '2026-11-01')->set('dateTo', '2026-11-30');
        $this->assertCount(0, $component->viewData('orders')->items());
        $this->assertSame(1, $component->viewData('kpis')['orders']['value']);
        $component->set('search', 'no matching customer');
        $this->assertSame(0, $component->viewData('kpis')['orders']['value']);
        $this->assertSame(0.0, $component->viewData('kpis')['paid']['value']);
    }

    public function test_tailor_only_sees_assigned_orders_and_no_financial_data_or_queries(): void
    {
        $tailor = $this->createUserWithRole('tailor', $this->branch);
        $tailor->givePermissionTo('orders.view_kpis');
        $assigned = $this->order('2026-12-05', 100000);
        $assigned->update(['assigned_tailor_id' => $tailor->id]);
        $this->payment($assigned, 25000, '2026-12-06 10:00:00');
        $this->order('2026-12-07', 900000);
        $this->actingAs($tailor);
        DB::enableQueryLog();

        $component = Livewire::test(Index::class)->assertDontSee('Paid Amount');

        $this->assertSame(['orders'], array_keys($component->viewData('kpis')));
        $this->assertSame(1, $component->viewData('kpis')['orders']['value']);
        $this->assertFalse(collect(DB::getQueryLog())->contains(fn ($query) => str_contains(strtolower($query['query']), 'order_payments')));
        DB::disableQueryLog();
    }

    private function order(string $date, int $total, ?int $branchId = null): Order
    {
        $branchId ??= $this->branch->id;

        return Order::create([
            'branch_id' => $branchId,
            'customer_id' => Customer::factory()->create(['branch_id' => $branchId])->id,
            'order_date' => $date,
            'due_date' => '2027-01-21',
            'subtotal' => $total,
            'total' => $total,
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Unpaid,
            'created_by' => auth()->id(),
        ]);
    }

    private function payment(Order $order, int $amount, ?string $date, ?int $branchId = null): OrderPayment
    {
        return $order->payments()->create([
            'branch_id' => $branchId ?? $order->branch_id,
            'amount' => $amount,
            'paid_at' => $date,
            'received_by' => auth()->id(),
        ]);
    }
}
