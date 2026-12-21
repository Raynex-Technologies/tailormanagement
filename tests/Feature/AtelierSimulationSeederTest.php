<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\PosSale;
use App\Support\BranchContext;
use Database\Seeders\AtelierSimulationSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AtelierSimulationSeederTest extends TestCase
{
    public function test_simulation_reconciles_dates_payments_stock_and_repeat_runs(): void
    {
        $actor = $this->actingAsRole('superadmin');
        Http::preventStrayRequests();

        Carbon::withTestNow('2026-12-21 18:00:00', function () use ($actor) {
            $this->seed(AtelierSimulationSeeder::class);
            $orders = Order::with(['lines', 'payments', 'invoice.lines'])
                ->where('notes', 'like', AtelierSimulationSeeder::BATCH.' order %')->get();
            $sales = PosSale::with('items')->where('notes', AtelierSimulationSeeder::BATCH)->get();
            $customers = Customer::where('notes', AtelierSimulationSeeder::BATCH)->get();
            $items = InventoryItem::with('simpleStockUnit.stock')->where('sku', 'like', 'SIM-ATL-%')->get();

            $this->assertCount(80, $orders);
            $this->assertCount(90, $sales);
            $this->assertCount(24, $customers);
            $this->assertCount(18, $items);
            $this->assertCount(6, $items->pluck('inventory_category_id')->unique());
            $this->assertSame(8, $orders->where('status', OrderStatus::Cancelled)->count());
            $this->assertSame('2026-09-21', $orders->min('order_date')->toDateString());
            $this->assertSame('2027-01-21', $orders->max('due_date')->toDateString());
            $this->assertSame('2026-09-21', $sales->min('sold_at')->toDateString());
            $this->assertSame('2026-12-21', $sales->max('sold_at')->toDateString());
            $this->assertCount(24, $orders->where('due_date', '>', now())->all());
            $this->assertTrue($orders->groupBy('customer_id')->every(fn ($rows) => $rows->count() >= 3));
            $this->assertTrue($customers->every(fn ($customer) => $customer->phone === null && ! $customer->whatsapp_opted_in_at));

            foreach ($orders as $order) {
                $summary = $order->financialSummary();
                $this->assertEquals($order->lines->sum('line_total') - $order->discount, $summary['total']);
                $this->assertEquals($summary['total'], $order->invoice->total);
                $this->assertSame($summary['status'], $order->payment_status);
                $this->assertTrue($order->payments->every(fn ($payment) => $payment->paid_at->betweenIncluded($order->created_at, now())));
                if (in_array($order->status, [OrderStatus::Delivered, OrderStatus::Completed], true)) {
                    $this->assertEquals(0, $summary['balance']);
                }
                if ($order->status === OrderStatus::Cancelled) {
                    $this->assertEquals(0, $summary['paid']);
                }
            }
            foreach ($sales as $sale) {
                $this->assertEquals($sale->items->sum('line_total') - $sale->discount_amount + $sale->tax_amount, $sale->total_amount);
                $this->assertEquals($sale->total_amount, $sale->amount_paid);
                $this->assertTrue($sale->sold_at->lessThanOrEqualTo(now()));
            }
            foreach ($items as $item) {
                $unit = $item->simpleStockUnit;
                $ledger = InventoryTransaction::where('inventory_stock_unit_id', $unit->id)->sum('qty');
                $this->assertEquals($ledger, $unit->stock->qty_on_hand);
                $this->assertGreaterThanOrEqual(0, (float) $unit->stock->qty_on_hand);
            }

            $tables = ['customers', 'orders', 'order_lines', 'order_payments', 'invoices', 'invoice_lines',
                'inventory_items', 'inventory_stocks', 'inventory_transactions', 'pos_sales', 'pos_sale_items'];
            $fingerprints = collect($tables)->mapWithKeys(fn ($table) => [$table => hash('sha256', DB::table($table)->orderBy('id')->get()->toJson())]);
            $this->seed(AtelierSimulationSeeder::class);
            foreach ($fingerprints as $table => $fingerprint) {
                $this->assertSame($fingerprint, hash('sha256', DB::table($table)->orderBy('id')->get()->toJson()), $table);
            }
            $this->assertSame($actor->id, auth()->id());
            $this->assertSame($this->branch->id, BranchContext::id());
            $this->assertSame('2026-12-21 18:00:00', now()->toDateTimeString());
        });
    }
}
