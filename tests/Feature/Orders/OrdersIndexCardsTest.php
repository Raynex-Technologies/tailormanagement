<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Livewire\Orders\Index;
use App\Models\Customer;
use App\Models\Order;
use Livewire\Livewire;
use Tests\TestCase;

class OrdersIndexCardsTest extends TestCase
{
    public function test_cards_show_each_production_stage_and_actual_payment_balance(): void
    {
        $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();

        foreach (OrderStatus::cases() as $status) {
            $order = Order::create([
                'branch_id' => $this->branch->id,
                'customer_id' => $customer->id,
                'status' => $status,
                'subtotal' => 120000,
                'total' => 120000,
                'payment_status' => 'unpaid',
            ]);
            $order->payments()->create(['branch_id' => $this->branch->id, 'amount' => 30000]);
        }

        $component = Livewire::test(Index::class)
            ->assertSee($customer->name)
            ->assertSee(money_currency(90000, 'TZS'))
            ->assertSee('Partial');

        foreach (OrderStatus::cases() as $status) {
            $component->assertSeeHtml('data-order-status="'.$status->value.'"')
                ->assertSee($status->label());
        }
    }

    public function test_tailor_cards_hide_financials_and_exclude_unassigned_and_other_branch_orders(): void
    {
        $tailor = $this->actingAsRole('tailor');
        $customer = Customer::factory()->for($this->branch)->create();
        $assigned = Order::create([
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'assigned_tailor_id' => $tailor->id,
            'subtotal' => 135791,
            'total' => 135791,
        ]);
        $unassigned = Order::create([
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'subtotal' => 0,
            'total' => 0,
        ]);
        $this->actingAsRole('superadmin');
        $otherCustomer = Customer::factory()->for($this->otherBranch)->create();
        $otherBranch = Order::create([
            'branch_id' => $this->otherBranch->id,
            'customer_id' => $otherCustomer->id,
            'assigned_tailor_id' => $tailor->id,
            'subtotal' => 0,
            'total' => 0,
        ]);

        $this->actingAs($tailor);
        $this->setBranchContext();

        Livewire::test(Index::class)
            ->assertSee($assigned->order_no)
            ->assertDontSee($unassigned->order_no)
            ->assertDontSee($otherBranch->order_no)
            ->assertDontSeeHtml('studio-order-card-financials')
            ->assertDontSee(money_currency(135791, 'TZS'))
            ->assertDontSee('Edit Order');
    }
}
