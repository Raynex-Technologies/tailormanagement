<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Events\OrderPaymentRecorded;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryUnit;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\Inventory\StockMovementService;
use App\Services\Orders\OrderPaymentService;
use App\Services\Pos\PosSaleService;
use App\Support\BranchContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use RuntimeException;

class AtelierSimulationSeeder extends Seeder
{
    public const BATCH = 'ATELIER-SIM-V1';

    private CarbonImmutable $asOf;

    public function run(): void
    {
        if (! app()->environment('local', 'development', 'testing')) {
            throw new RuntimeException('Run the atelier simulation in a local, development or test database.');
        }

        $branch = Branch::where('name', BranchSeeder::MAIN_BRANCH_NAME)->where('is_active', true)->firstOrFail();
        $actor = User::role('superadmin')->orderBy('id')->first()
            ?? User::role('admin')->where('branch_id', $branch->id)->orderBy('id')->firstOrFail();
        $previousActor = Auth::user();
        $previousBranch = BranchContext::id();
        $wasInitialized = BranchContext::isInitialized();
        $this->asOf = CarbonImmutable::now();

        try {
            Auth::setUser($actor);
            BranchContext::set($branch->id);

            // Keep model observers for invoice/stock identities while suppressing payment notifications.
            Event::fakeFor(fn () => DB::transaction(function () use ($branch, $actor) {
                Branch::whereKey($branch->id)->lockForUpdate()->firstOrFail();
                $customers = $this->at($this->asOf->subMonthsNoOverflow(3)->startOfDay()->subDays(2), fn () => $this->customers($branch->id));
                $items = $this->inventory($branch->id, $actor);
                $this->orders($customers, $actor);
                $this->sales($customers, $items, $actor);
            }), [OrderPaymentRecorded::class]);
        } finally {
            $previousActor ? Auth::setUser($previousActor) : Auth::forgetUser();
            $wasInitialized ? BranchContext::set($previousBranch) : BranchContext::clear();
        }

        $this->command?->info('Atelier simulation ready in Main Branch: 24 customers, 80 orders, 18 products, 6 categories and 90 POS sales.');
    }

    private function customers(int $branchId): Collection
    {
        $names = [
            'Erick Kitila', 'Amina Hassan', 'Neema Mushi', 'John Mwakalinga',
            'Grace Mwita', 'David Mollel', 'Fatma Said', 'Peter Mwakasege',
            'Rose Kimaro', 'Joseph Mrema', 'Halima Ally', 'Daniel Masanja',
            'Esther Mbise', 'Michael Nyerere', 'Rehema Juma', 'Paul Makoye',
            'Sarah Kweka', 'Emmanuel Lema', 'Zainab Omari', 'George Msuya',
            'Agnes Nyanda', 'Robert Magesa', 'Upendo Mallya', 'Frank Kisanga',
        ];

        return collect($names)->map(fn (string $name, int $index) => Customer::firstOrCreate(
            ['email' => 'atelier-sim-'.($index + 1).'@example.test', 'branch_id' => $branchId],
            [
                'name' => 'Demo '.$name,
                // No routable phone or consent, so POS receipts cannot message real recipients.
                'phone' => null,
                'notes' => self::BATCH,
            ]
        ));
    }

    private function inventory(int $branchId, User $actor): Collection
    {
        $catalogue = [
            'Fabrics' => [
                ['Cotton shirting white', 'Metres', 7000, 12000],
                ['Natural linen fabric', 'Metres', 12000, 22000],
                ['Charcoal suiting fabric', 'Metres', 18000, 32000],
            ],
            'Threads' => [
                ['Black polyester thread', 'Spools', 1200, 2500],
                ['White cotton thread', 'Spools', 1500, 3000],
                ['Navy embroidery thread', 'Spools', 1800, 3500],
            ],
            'Fastenings' => [
                ['Shirt button set', 'Packs', 1000, 2500],
                ['Invisible zip 20 cm', 'Pieces', 1500, 3500],
                ['Horn coat buttons', 'Packs', 4000, 8500],
            ],
            'Linings and trims' => [
                ['Black satin lining', 'Metres', 4000, 8000],
                ['Elastic tape 25 mm', 'Metres', 1200, 2500],
                ['Fusible interfacing', 'Metres', 3000, 6500],
            ],
            'Tailoring tools' => [
                ['Dressmaking shears', 'Pieces', 18000, 35000],
                ['Tailor measuring tape', 'Pieces', 2000, 5000],
                ['Hand sewing needle set', 'Packs', 1800, 4000],
            ],
            'Atelier accessories' => [
                ['Silver cufflinks', 'Pairs', 12000, 25000],
                ['Silk occasion tie', 'Pieces', 18000, 38000],
                ['Linen pocket square', 'Pieces', 7000, 15000],
            ],
        ];
        $items = collect();

        $this->at($this->asOf->subMonthsNoOverflow(3)->startOfDay()->subDay(), function () use ($catalogue, $branchId, $actor, $items) {
            foreach ($catalogue as $name => $products) {
                $category = InventoryCategory::firstOrCreate([
                    'branch_id' => $branchId,
                    'slug' => 'atelier-sim-'.Str::slug($name),
                ], ['name' => 'Atelier '.$name, 'description' => self::BATCH, 'storefront_is_visible' => false]);

                foreach ($products as [$product, $unitName, $cost, $price]) {
                    $unit = InventoryUnit::firstOrCreate(['branch_id' => $branchId, 'name' => $unitName]);
                    $item = InventoryItem::firstOrCreate(['sku' => sprintf('SIM-ATL-%03d', $items->count() + 1)], [
                        'branch_id' => $branchId,
                        'inventory_category_id' => $category->id,
                        'inventory_unit_id' => $unit->id,
                        'name' => 'Atelier '.$product,
                        'unit' => $unitName,
                        'short_description' => self::BATCH,
                        'default_buy_price' => $cost,
                        'default_sell_price' => $price,
                        'reorder_level' => 20,
                        'track_stock' => true,
                        'is_active' => true,
                        'status' => 'active',
                        'storefront_is_visible' => false,
                    ]);
                    if ($item->wasRecentlyCreated) {
                        app(StockMovementService::class)->receive($item, 500, $cost, self::BATCH.' opening stock', $actor);
                    }
                    $items->push($item);
                }
            }
        });

        return $items;
    }

    private function orders(Collection $customers, User $actor): void
    {
        $garments = [
            ['Two-piece tailored suit', 350000], ['Made-to-measure shirt', 85000],
            ['Tailored trousers', 95000], ['Kitenge occasion dress', 180000],
            ['Bridal alterations', 250000], ['School uniform set', 65000],
            ['Tailored waistcoat', 120000], ['Evening gown', 300000],
        ];
        $historyStatuses = [OrderStatus::Completed, OrderStatus::Delivered, OrderStatus::Cancelled,
            OrderStatus::Ready, OrderStatus::InProgress, OrderStatus::New, OrderStatus::Delivered];
        $futureStatuses = [OrderStatus::New, OrderStatus::InProgress, OrderStatus::Ready];
        $tailors = User::role('tailor')->where('branch_id', BranchContext::id())->orderBy('id')->get();
        $methods = collect([
            ['cash', 'Cash', 'cash'], ['sim_mobile_money', 'Simulation Mobile Money', 'mobile_money'],
            ['sim_bank_transfer', 'Simulation Bank Transfer', 'bank'],
        ])->map(fn (array $method) => PaymentMethod::firstOrCreate(['code' => $method[0]], [
            'name' => $method[1], 'type' => $method[2], 'is_enabled' => true, 'is_online' => false,
        ]));

        for ($index = 0; $index < 80; $index++) {
            $marker = self::BATCH.' order '.($index + 1);
            if (Order::where('notes', $marker)->exists()) {
                continue;
            }
            $future = $index >= 56;
            $status = $future ? $futureStatuses[($index - 56) % 3] : $historyStatuses[$index % 7];
            $placed = $future ? $this->asOf->startOfDay()->subDays(79 - $index) : $this->historyDate($index, 56);
            $due = $future
                ? $this->asOf->startOfDay()->addDays(1 + (int) floor(($index - 56) * ($this->asOf->diffInDays($this->asOf->addMonthNoOverflow()) - 1) / 23))
                : $placed->addDays(10)->min($this->asOf->startOfDay());
            $customer = $customers[$index % $customers->count()];
            $tailor = $tailors->isNotEmpty() ? $tailors[$index % $tailors->count()] : null;
            $lines = [];
            for ($lineIndex = 0; $lineIndex < 1 + $index % 3; $lineIndex++) {
                [$name, $price] = $garments[($index + $lineIndex) % count($garments)];
                $quantity = $lineIndex === 0 && $index % 5 === 0 ? 2 : 1;
                $lines[] = ['item_name' => $name, 'qty' => $quantity, 'unit_price' => $price, 'line_total' => $price * $quantity];
            }
            $subtotal = array_sum(array_column($lines, 'line_total'));
            $total = $subtotal - ($index % 6 === 0 ? 5000 : 0);

            $this->at($placed, function () use ($index, $marker, $status, $placed, $due, $customer, $tailor, $lines, $subtotal, $total, $methods, $actor) {
                $order = Order::create([
                    'branch_id' => BranchContext::id(),
                    'order_no' => sprintf('ORD-%d-SIM-%03d', $placed->year, $index + 1),
                    'order_date' => $placed->toDateString(), 'due_date' => $due->toDateString(),
                    'customer_id' => $customer->id, 'assigned_tailor_id' => $tailor?->id,
                    'status' => $status, 'priority' => ['normal', 'normal', 'high', 'urgent'][$index % 4],
                    'subtotal' => $subtotal, 'discount' => $subtotal - $total, 'total' => $total,
                    'currency' => 'TZS', 'payment_status' => 'unpaid', 'notes' => $marker,
                    'completed_at' => $status === OrderStatus::Completed ? $due : null,
                    'created_by' => $actor->id,
                ]);
                foreach ($lines as $line) {
                    $order->lines()->create($line + [
                        'assigned_tailor_id' => $tailor?->id,
                        'customer_wearer_id' => $customer->personalWearer()->value('id'),
                        'wearer_name_snapshot' => $customer->name,
                    ]);
                }
                Invoice::syncFromOrder($order->fresh(), $actor->id);

                $fullyPaid = in_array($status, [OrderStatus::Delivered, OrderStatus::Completed], true) || $index % 3 === 2;
                if ($status !== OrderStatus::Cancelled && ($fullyPaid || $index % 3 === 1)) {
                    $deposit = (int) ($total * .4);
                    $this->payment($order, $deposit, $methods[$index % 3], $placed, $actor, 'deposit');
                    if ($fullyPaid) {
                        $settled = $placed->addDays(3)->min($due)->min($this->asOf);
                        $this->payment($order, $total - $deposit, $methods[($index + 1) % 3], $settled, $actor, 'settlement');
                    }
                }
            });
        }
    }

    private function payment(Order $order, int $amount, PaymentMethod $method, CarbonImmutable $paidAt, User $actor, string $part): void
    {
        $this->at($paidAt, fn () => app(OrderPaymentService::class)->recordPayment($order, [
            'amount' => $amount, 'payment_method_id' => $method->id, 'paid_at' => $paidAt,
            'reference' => $order->order_no.'-'.$part, 'note' => self::BATCH,
        ], $actor));
    }

    private function sales(Collection $customers, Collection $items, User $actor): void
    {
        for ($index = 0; $index < 90; $index++) {
            $reference = self::BATCH.'-POS-'.($index + 1);
            if (\App\Models\PosSale::where('payment_reference', $reference)->exists()) {
                continue;
            }
            $cart = [];
            $subtotal = 0;
            for ($line = 0; $line < 1 + $index % 3; $line++) {
                $item = $items[($index + $line * 5) % $items->count()];
                $quantity = 1 + ($index + $line) % 4;
                $cart[] = ['inventory_item_id' => $item->id, 'quantity' => $quantity];
                $subtotal += (int) $item->default_sell_price * $quantity;
            }
            $discount = $index % 7 === 0 ? 1000 : 0;
            $this->at($this->historyDate($index, 90), fn () => app(PosSaleService::class)->complete(
                cart: $cart, cashier: $actor, customerId: $index % 5 === 0 ? null : $customers[$index % $customers->count()]->id,
                discountAmount: $discount, taxAmount: 0, amountPaid: $subtotal - $discount,
                paymentMethod: ['cash', 'mobile_money', 'card', 'bank_transfer'][$index % 4],
                paymentReference: $reference, notes: self::BATCH,
            ));
        }
    }

    private function historyDate(int $index, int $count): CarbonImmutable
    {
        $start = $this->asOf->subMonthsNoOverflow(3)->startOfDay();
        $days = (int) $start->diffInDays($this->asOf->startOfDay());

        return $start->addDays((int) floor($index * $days / ($count - 1)));
    }

    private function at(CarbonImmutable $date, callable $callback): mixed
    {
        $previous = Carbon::getTestNow();
        Carbon::setTestNow($date);

        try {
            return $callback();
        } finally {
            Carbon::setTestNow($previous);
        }
    }
}
