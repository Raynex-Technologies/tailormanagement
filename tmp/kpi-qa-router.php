<?php

use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MeasurementField;
use App\Models\Order;
use App\Models\User;
use App\Services\Measurements\CustomerMeasurementProfileService;
use App\Support\BranchContext;
use Database\Seeders\InvoiceTemplateSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

$root = dirname(__DIR__);
$runtime = $root.'/tmp/ux-phase-zero/kpi-qa';
$database = $runtime.'/baseline.sqlite';
$command = $argv[1] ?? null;
$isServer = PHP_SAPI === 'cli-server';

if ($isServer) {
    $pathname = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $public = realpath($root.'/public');
    $static = realpath($public.$pathname);
    if ($static && str_starts_with($static, $public.DIRECTORY_SEPARATOR) && is_file($static) && $pathname !== '/index.php') {
        return false;
    }
}

if (! $isServer && $command === 'seed') {
    if (is_file($database)) {
        exit("The isolated baseline already exists. Reuse it or archive its directory before reseeding.\n");
    }
    foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
        if (! is_dir($runtime.'/'.$directory)) {
            mkdir($runtime.'/'.$directory, 0700, true);
        }
    }
    file_put_contents($runtime.'/.gitignore', "*\n");
    touch($database);
    file_put_contents($runtime.'/app.key', 'base64:'.base64_encode(random_bytes(32)));
}

if (! is_file($database) || ! is_file($runtime.'/app.key')) {
    exit("Initialize the isolated baseline first with php scripts/ux-phase-zero.php seed.\n");
}

foreach ([
    'APP_ENV' => 'local',
    'APP_DEBUG' => 'false',
    'APP_URL' => 'http://127.0.0.1:8796',
    'APP_KEY' => file_get_contents($runtime.'/app.key'),
    'APP_CONFIG_CACHE' => $runtime.'/config.php',
    'APP_ROUTES_CACHE' => $runtime.'/routes.php',
    'APP_EVENTS_CACHE' => $runtime.'/events.php',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $database,
    'DB_URL' => '',
    'SESSION_DRIVER' => 'file',
    'SESSION_COOKIE' => 'tailorpro_ux_phase_zero',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'database',
    'MAIL_MAILER' => 'array',
    'LOG_CHANNEL' => 'single',
    'TWILIO_ACCOUNT_SID' => '',
    'TWILIO_AUTH_TOKEN' => '',
    'BCRYPT_ROUNDS' => '4',
] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}

define('LARAVEL_START', microtime(true));
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->loadEnvironmentFrom('.env.ux-phase-zero.unused')->useStoragePath($runtime);
$app->make(Kernel::class)->bootstrap();
config(['twilio.active' => false]);
Http::preventStrayRequests();

if (config('database.default') !== 'sqlite'
    || config('database.connections.sqlite.database') !== $database
    || filled(config('database.connections.sqlite.url'))
    || config('queue.default') !== 'database'
    || config('mail.default') !== 'array') {
    throw new RuntimeException('Phase 0 requires its isolated SQLite, queue and mail configuration.');
}

if ($command === 'prepare-kpis') {
    \Carbon\Carbon::setTestNow('2026-12-21 12:00:00');
    $owner = User::where('email', 'owner@phase-zero.test')->firstOrFail();
    $owner->syncRoles(['superadmin']);
    auth()->setUser($owner);
    $branch = Branch::where('name', 'Studio East')->firstOrFail();
    BranchContext::setActiveBranch($branch->id);
    $customer = Customer::where('branch_id', $branch->id)->firstOrFail();
    foreach (range(4, 0) as $offset) {
        $month = now()->startOfMonth()->subMonths($offset);
        foreach (range(1, 6 - $offset) as $number) {
            $order = Order::create([
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'order_no' => 'KPI-'.$month->format('Ym').'-'.$number,
                'order_date' => $month->addDays($number)->toDateString(),
                'due_date' => $month->addDays(25)->toDateString(),
                'subtotal' => 75000 * $number,
                'total' => 75000 * $number,
                'status' => 'new',
                'payment_status' => 'partial',
                'priority' => 'normal',
                'created_by' => $owner->id,
            ]);
            $order->payments()->create([
                'branch_id' => $branch->id, 'amount' => 25000 * $number,
                'paid_at' => $month->addDays(10), 'received_by' => $owner->id,
            ]);
        }
    }
    echo "Synthetic KPI preview ready.\n";
    return;
}

if ($isServer) {
    $app->handleRequest(Request::capture());

    return;
}

if (in_array($command, ['alternate', 'default'], true)) {
    BusinessSetting::instance()->update([
        'ui_primary_color' => $command === 'alternate' ? '#3D263B' : '#17333F',
        'ui_secondary_color_1' => $command === 'alternate' ? '#794523' : '#1C6354',
        'ui_secondary_color_2' => $command === 'alternate' ? '#79437B' : '#2B7761',
    ]);

    return;
}

if ($command !== 'seed') {
    exit("Use seed, default or alternate.\n");
}

foreach ([
    ['migrate', ['--force' => true]],
    ['db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]],
    ['db:seed', ['--class' => InvoiceTemplateSeeder::class, '--force' => true]],
] as [$artisanCommand, $flags]) {
    if (Artisan::call($artisanCommand, $flags) !== 0) {
        throw new RuntimeException(Artisan::output());
    }
}

$studio = Branch::factory()->create(['name' => 'Studio East', 'code' => 'UX-EAST']);
$other = Branch::factory()->create(['name' => 'Studio West', 'code' => 'UX-WEST']);
BusinessSetting::instance()->update([
    'business_name' => 'TailorPro',
    'ui_primary_color' => '#17333F',
    'ui_secondary_color_1' => '#1C6354',
    'ui_secondary_color_2' => '#2B7761',
]);

$accounts = [];
foreach ([
    ['owner', 'admin', null],
    ['reception', 'branch_manager', $studio],
    ['tailor', 'tailor', $studio],
    ['west', 'branch_manager', $other],
] as [$alias, $role, $branch]) {
    $accounts[$alias] = User::factory()->create([
        'name' => ucfirst($alias).' Baseline',
        'email' => $alias.'@phase-zero.test',
        'branch_id' => $branch?->id,
        'password' => Hash::make('local-ux-baseline'),
    ]);
    $accounts[$alias]->assignRole($role);
}

BranchContext::setActiveBranch($studio->id);
auth()->setUser($accounts['reception']);
$ordinary = Customer::factory()->for($studio)->create([
    'name' => 'Jordan Sample', 'email' => 'jordan@example.test', 'phone' => null,
]);
$family = Customer::factory()->for($studio)->create([
    'name' => 'Amara Sample With A Long Customer Name', 'email' => 'amara@example.test', 'phone' => null,
]);
$familyMember = $family->wearers()->create(['name' => 'Riley Sample']);
$field = MeasurementField::query()->create([
    'name' => 'Waist', 'code' => 'UX_WAIST', 'slug' => 'ux-waist',
    'unit' => 'cm', 'default_unit' => 'cm', 'is_global' => true, 'is_active' => true,
]);
$makeRows = fn (string $value): array => [[
    'measurement_field_id' => $field->id, 'label' => 'Waist', 'value' => $value, 'unit' => 'cm',
]];
$profiles = app(CustomerMeasurementProfileService::class);
$profiles->createRevision($ordinary, $makeRows('80.00'), [], now()->subDays(10), $accounts['reception']);
$selfRevision = $profiles->createRevision($family, $makeRows('88.00'), [], now()->subDays(7), $accounts['reception']);
$familyRevision = $profiles->createRevision($family, $makeRows('70.00'), [], now()->subDays(15), $accounts['reception'], wearer: $familyMember);
$profiles->createRevision($family, $makeRows('71.00'), [], now()->subDays(3), $accounts['reception'], wearer: $familyMember);

$createOrder = function (Customer $customer, string $reference, string $status, string $priority, int $amount, int $daysDue) use ($accounts): Order {
    return Order::query()->create([
        'branch_id' => $customer->branch_id, 'customer_id' => $customer->id, 'order_no' => $reference,
        'order_date' => now()->subDays(2), 'due_date' => now()->addDays($daysDue),
        'status' => $status, 'priority' => $priority, 'payment_status' => 'unpaid',
        'subtotal' => $amount, 'discount' => 0, 'total' => $amount,
        'created_by' => $accounts['reception']->id, 'assigned_tailor_id' => $accounts['tailor']->id,
    ]);
};

$repeat = $createOrder($ordinary, 'UX-REPEAT', 'new', 'urgent', 90000, 2);
$repeat->lines()->create([
    'item_name' => 'Repeat jacket', 'qty' => 1, 'unit_price' => 90000, 'line_total' => 90000,
    'customer_wearer_id' => $ordinary->personalWearer()->sole()->id, 'wearer_name_snapshot' => $ordinary->name,
]);
$mixed = $createOrder($family, 'UX-FAMILY', 'in_progress', 'urgent', 1250000, -1);
foreach ([
    ['Ceremony coat', 800000, $family->personalWearer()->sole(), $selfRevision, '88.00'],
    ['Ceremony trousers', 450000, $familyMember, $familyRevision, '70.00'],
] as [$garment, $amount, $wearer, $revision, $value]) {
    $line = $mixed->lines()->create([
        'item_name' => $garment, 'qty' => 1, 'unit_price' => $amount, 'line_total' => $amount,
        'customer_wearer_id' => $wearer->id, 'wearer_name_snapshot' => $wearer->name,
    ]);
    $line->measurement()->create([
        'customer_wearer_id' => $wearer->id, 'wearer_name_snapshot' => $wearer->name,
        'measurements' => ['version' => 2, 'entries' => $makeRows($value)],
        'source_measurement_profile_id' => $revision->id,
        'source_profile_lineage' => $revision->lineage_uuid,
        'source_profile_revision' => $revision->revision,
        'source_measured_at' => $revision->measured_at,
    ]);
}
$legacy = $createOrder($ordinary, 'UX-LEGACY', 'ready', 'normal', 50000, 1);
$legacy->lines()->create(['item_name' => 'Historical shirt', 'qty' => 1, 'unit_price' => 50000, 'line_total' => 50000])
    ->measurement()->create(['measurements' => ['Waist' => '32 in']]);

for ($count = 1; $count <= 10; $count++) {
    $createOrder($ordinary, 'UX-URGENT-'.$count, 'new', 'urgent', 35000, 4);
}

foreach ([$repeat, $mixed, $legacy] as $order) {
    Invoice::syncFromOrder($order);
}

$westCustomer = Customer::factory()->for($other)->create([
    'name' => 'West Sample Customer', 'email' => 'west-customer@example.test', 'phone' => null,
]);
BranchContext::setActiveBranch($other->id);
auth()->setUser($accounts['west']);
Order::query()->create([
    'branch_id' => $other->id, 'customer_id' => $westCustomer->id, 'order_no' => 'UX-WEST',
    'order_date' => now(), 'due_date' => now()->addDays(2), 'status' => 'new',
    'priority' => 'normal', 'payment_status' => 'unpaid', 'subtotal' => 10000, 'discount' => 0, 'total' => 10000,
]);

echo "Created the synthetic baseline.\n";
