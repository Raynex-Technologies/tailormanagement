<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PosSale;
use App\Models\Scopes\BranchScope;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WorkspaceSearchTest extends TestCase
{
    public function test_search_matches_partial_references_and_customer_names_and_links_each_group(): void
    {
        $owner = $this->actingAsRole('superadmin');
        $customer = Customer::factory()->for($this->branch)->create(['name' => 'Erick Kitila']);
        $order = $this->order($customer, 'ORD-2026-058530');
        $invoice = $this->invoice($order, 'INV-2026-087654');
        $sale = $this->sale($customer, $owner, 'SALE-2026-098765');
        $method = PaymentMethod::query()->create(['name' => 'Search Test Method']);
        $order->payments()->create(['amount' => 30000, 'payment_method_id' => $method->id, 'paid_at' => now()]);
        $order->payments()->create(['amount' => 10000, 'payment_method_id' => $method->id, 'paid_at' => now()])->delete();

        foreach (['5853', '58530', 'ORd-2026-058530', ' Erick ', 'Kitila', 'TiLa'] as $term) {
            $this->search($term)->assertOk()
                ->assertJsonPath('groups.0.key', 'orders')
                ->assertJsonPath('groups.0.items.0', [
                    'title' => 'ORD-2026-058530',
                    'description' => 'Erick Kitila',
                    'status' => 'In Progress',
                    'url' => route('orders.show', $order, absolute: false),
                    'paid' => money_currency(30000, 'TZS'),
                    'balance' => money_currency(70000, 'TZS'),
                ]);
        }

        $response = $this->search('tila')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $response->assertJsonPath('groups.1.key', 'customers')
            ->assertJsonPath('groups.1.items.0.url', route('customers.show', $customer, absolute: false))
            ->assertJsonPath('groups.2.key', 'invoices')
            ->assertJsonPath('groups.2.items.0.url', route('invoices.show', $invoice, absolute: false))
            ->assertJsonPath('groups.3.key', 'sales')
            ->assertJsonPath('groups.3.items.0.url', route('inventory.sales.show', $sale, absolute: false));
        $this->search('87654')->assertJsonPath('groups.0.items.0.title', $invoice->invoice_no);
        $this->search('98765')->assertJsonPath('groups.0.items.0.title', $sale->sale_number);
        $this->search('%_')->assertExactJson(['groups' => []]);
        $this->search('a')->assertExactJson(['groups' => []]);
    }

    public function test_tailor_assignment_customer_permission_and_order_financials_are_enforced(): void
    {
        $tailor = $this->actingAsRole('tailor');
        $customer = Customer::factory()->for($this->branch)->create(['name' => 'Erick Kitila']);
        $assigned = $this->order($customer, 'ORD-2026-058530');
        $assigned->lines()->create(['item_name' => 'Shirt', 'qty' => 1, 'assigned_tailor_id' => $tailor->id]);
        $other = $this->order($customer, 'ORD-2026-058531');
        $this->invoice($assigned, 'INV-2026-801');
        $hiddenInvoice = $this->invoice($other, 'INV-2026-802');

        $this->search('tila')->assertOk()->assertJsonCount(2, 'groups')
            ->assertJsonPath('groups.0.items.0.title', $assigned->order_no)
            ->assertJsonMissingPath('groups.0.items.0.paid')
            ->assertJsonMissingPath('groups.0.items.0.balance')
            ->assertJsonMissing(['title' => $other->order_no])
            ->assertJsonMissing(['title' => $hiddenInvoice->invoice_no])
            ->assertJsonPath('groups.1.key', 'invoices');

        config(['modules.orders.enabled' => false]);
        $this->search('tila')->assertExactJson(['groups' => []]);
    }

    public function test_branch_switch_changes_scope_for_every_group(): void
    {
        $owner = $this->actingAsRole('superadmin');

        foreach ([$this->branch, $this->otherBranch] as $branch) {
            $customer = Customer::factory()->for($branch)->create(['name' => 'Search Customer '.$branch->id]);
            $order = $this->order($customer, 'ORD-SEARCH-'.$branch->id);
            $this->invoice($order, 'INV-SEARCH-'.$branch->id);
            $this->sale($customer, $owner, 'SALE-SEARCH-'.$branch->id);
        }

        foreach ([[$this->branch, $this->otherBranch], [$this->otherBranch, $this->branch]] as [$active, $hidden]) {
            $this->withSession(['active_branch_id' => $active->id]);
            $response = $this->search('search')->assertOk()->assertJsonCount(4, 'groups');

            foreach (['ORD-SEARCH-', 'Search Customer ', 'INV-SEARCH-', 'SALE-SEARCH-'] as $index => $prefix) {
                $response->assertJsonCount(1, "groups.{$index}.items")
                    ->assertJsonPath("groups.{$index}.items.0.title", $prefix.$active->id)
                    ->assertJsonMissing(['title' => $prefix.$hidden->id]);
            }
        }
    }

    public function test_pos_own_sales_permission_does_not_expose_other_staff_sales(): void
    {
        $staff = $this->actingAsRole('tailor');
        $staff->givePermissionTo('sales.view.own');
        $other = $this->createUserWithRole('tailor');
        $customer = Customer::factory()->for($this->branch)->create(['name' => 'Search Customer']);
        $own = $this->sale($customer, $staff, 'SALE-SEARCH-OWN');
        $hidden = $this->sale($customer, $other, 'SALE-SEARCH-OTHER');

        $this->search('search')->assertOk()->assertJsonCount(1, 'groups')
            ->assertJsonPath('groups.0.items.0.title', $own->sale_number)
            ->assertJsonMissing(['title' => $hidden->sale_number]);

        config(['modules.inventory.enabled' => false]);
        $this->search('search')->assertExactJson(['groups' => []]);
    }

    public function test_search_requires_authentication(): void
    {
        $this->search('58530')->assertUnauthorized();
    }

    private function search(string $term): TestResponse
    {
        return $this->getJson(route('workspace.search', ['q' => $term]));
    }

    private function order(Customer $customer, string $reference): Order
    {
        return Order::query()->create([
            'branch_id' => $customer->branch_id,
            'customer_id' => $customer->id,
            'order_no' => $reference,
            'status' => 'in_progress',
            'subtotal' => 100000,
            'total' => 100000,
            'currency' => 'TZS',
        ]);
    }

    private function invoice(Order $order, string $reference): Invoice
    {
        $invoice = Invoice::withoutGlobalScope(BranchScope::class)->where('order_id', $order->id)->firstOrFail();
        $invoice->update(['invoice_no' => $reference]);

        return $invoice;
    }

    private function sale(Customer $customer, User $staff, string $reference): PosSale
    {
        return PosSale::query()->create([
            'branch_id' => $customer->branch_id,
            'customer_id' => $customer->id,
            'user_id' => $staff->id,
            'sale_number' => $reference,
            'subtotal' => 10000,
            'total_amount' => 10000,
            'sold_at' => now(),
        ]);
    }
}
