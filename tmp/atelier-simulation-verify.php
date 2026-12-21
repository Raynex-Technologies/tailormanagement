<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (app()->environment() !== 'local' || DB::connection()->getDatabaseName() !== 'tailor2') {
    throw new RuntimeException('Unexpected verification target.');
}
$before = json_decode(file_get_contents('tmp/atelier-simulation-before.json'), true);
$changed = [];
foreach ($before['tables'] as $table => $original) {
    $query = DB::table($table);
    if ($original['ids'] !== null) {
        $query->whereIn('id', $original['ids'])->orderBy('id');
    } else {
        foreach (Schema::getColumnListing($table) as $column) $query->orderBy($column);
    }
    if (! hash_equals($original['hash'], hash('sha256', $query->get()->toJson()))) $changed[] = $table;
}
if ($changed) throw new RuntimeException('Pre-existing rows changed in '.implode(', ', $changed));
$orders = App\Models\Order::with(['payments','lines','invoice.lines'])->where('notes','like',Database\Seeders\AtelierSimulationSeeder::BATCH.' order %')->get();
$sales = App\Models\PosSale::with('items')->where('notes',Database\Seeders\AtelierSimulationSeeder::BATCH)->get();
$items = App\Models\InventoryItem::with('simpleStockUnit.stock')->where('sku','like','SIM-ATL-%')->get();
$problems = [];
foreach ($orders as $order) {
    $summary = $order->financialSummary();
    if ($summary['status'] !== $order->payment_status || $summary['paid'] > $summary['total']
        || (float) $order->invoice->total !== $summary['total']
        || (float) ($order->lines->sum('line_total') - $order->discount) !== $summary['total']) $problems[] = 'order '.$order->id;
}
foreach ($sales as $sale) {
    if ((float) $sale->total_amount !== (float) ($sale->items->sum('line_total')-$sale->discount_amount+$sale->tax_amount)
        || (float) $sale->amount_paid !== (float) $sale->total_amount) $problems[] = 'sale '.$sale->id;
}
foreach ($items as $item) {
    $unit = $item->simpleStockUnit;
    if ((float) App\Models\InventoryTransaction::where('inventory_stock_unit_id',$unit->id)->sum('qty') !== (float) $unit->stock->qty_on_hand
        || $unit->stock->qty_on_hand < 0) $problems[] = 'stock '.$item->id;
}
if ($problems) throw new RuntimeException('Simulation reconciliation failed in '.implode(', ', $problems));
$report = [
 'database' => DB::connection()->getDatabaseName(),
 'branch' => App\Models\Branch::find($orders->first()->branch_id)->name,
 'new_orders' => $orders->count(),
 'new_customers' => App\Models\Customer::where('notes',Database\Seeders\AtelierSimulationSeeder::BATCH)->count(),
 'status_counts' => $orders->groupBy(fn($order)=>$order->status->value)->map->count()->all(),
 'payment_status_counts' => $orders->groupBy(fn($order)=>$order->payment_status->value)->map->count()->all(),
 'order_payments' => $orders->sum(fn($order)=>$order->payments->count()),
 'invoices' => $orders->filter(fn($order)=>$order->invoice !== null)->count(),
 'order_dates' => [$orders->min('order_date')->toDateString(),$orders->max('order_date')->toDateString()],
 'due_dates' => [$orders->min('due_date')->toDateString(),$orders->max('due_date')->toDateString()],
 'new_pos_sales' => $sales->count(),
 'pos_dates' => [$sales->min('sold_at')->toDateString(),$sales->max('sold_at')->toDateString()],
 'pos_payment_methods' => $sales->groupBy('payment_method')->map->count()->all(),
 'inventory_items' => $items->count(),
 'categories' => $items->pluck('inventory_category_id')->unique()->count(),
 'preserved_existing_tables' => count($before['tables']),
 'reconciliation_problems' => $problems,
];
file_put_contents('tmp/atelier-simulation-report.json',json_encode($report,JSON_PRETTY_PRINT));
echo json_encode($report,JSON_PRETTY_PRINT)."\n";

