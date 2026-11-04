<?php

// Standalone multi-process MySQL probe. Creates a new isolated *_testing schema;
// never resets, migrates or writes to the configured application database.

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPaymentRecorded;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\User;
use App\Services\Orders\OrderPaymentCorrectionService;
use App\Services\Orders\OrderPaymentService;
use App\Support\BranchContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('local', 'testing')) {
    throw new RuntimeException('This probe may only run in local or testing environments.');
}

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

if (($argv[1] ?? '') === '--worker') {
    check(preg_match('/^tmhub_payment_correction_[0-9_]+_testing$/D', DB::connection()->getDatabaseName()) === 1, 'Unsafe worker database.');
    $actor = User::findOrFail((int) $argv[2]);
    auth()->login($actor);
    BranchContext::set($actor->branch_id);
    $marker = $argv[5];
    DB::listen(function (QueryExecuted $query) use ($marker): void {
        if (str_contains($query->sql, 'from `order_payments`') && ! file_exists($marker)) {
            file_put_contents($marker, 'candidate-read');
        }
    });

    try {
        $service = app(OrderPaymentCorrectionService::class);
        $argv[4] === 'void'
            ? $service->void((int) $argv[3], 'Concurrent void correction.', 0, $actor)
            : $service->correct((int) $argv[3], ['amount' => $argv[4], 'reason' => 'Concurrent amount correction.'], 0, $actor);
        echo json_encode(['result' => 'saved']);
    } catch (ValidationException $exception) {
        echo json_encode(['result' => 'rejected', 'fields' => array_keys($exception->errors())]);
    }
    exit;
}

check(config('database.default') === 'mysql', 'Configure a local MySQL connection before running this probe.');
$database = 'tmhub_payment_correction_'.date('Ymd_His').'_'.random_int(1000, 9999).'_testing';
check(preg_match('/^tmhub_payment_correction_[0-9_]+_testing$/D', $database) === 1, 'Unsafe test schema name.');
DB::statement('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
config(['database.connections.mysql.database' => $database]);
DB::purge('mysql');
config(['cache.default' => 'array', 'mail.default' => 'array', 'queue.default' => 'sync']);
Artisan::call('migrate', ['--force' => true]);
Artisan::call('db:seed', ['--class' => Database\Seeders\RolesAndPermissionsSeeder::class, '--force' => true]);
Event::fake([OrderPaymentRecorded::class]);

$branch = Branch::factory()->create(['name' => 'Payment correction race tests']);
$actor = User::factory()->forBranch($branch)->create();
$actor->assignRole('accountant');
$actor->givePermissionTo(['payments.correct', 'payments.void']);
auth()->login($actor);
BranchContext::set($branch->id);
$directory = storage_path('framework/testing/'.$database);
mkdir($directory, 0777, true);

function fixture(User $actor): OrderPayment
{
    $customer = Customer::factory()->create(['branch_id' => $actor->branch_id]);
    $order = Order::create([
        'branch_id' => $actor->branch_id,
        'customer_id' => $customer->id,
        'created_by' => $actor->id,
        'status' => OrderStatus::InProgress,
        'payment_status' => PaymentStatus::Partial,
        'subtotal' => 100,
        'total' => 100,
    ]);

    return OrderPayment::create([
        'branch_id' => $actor->branch_id,
        'order_id' => $order->id,
        'amount' => 20,
        'received_by' => $actor->id,
        'paid_at' => now(),
    ]);
}

function race(OrderPayment $payment, string $amountOrVoid, callable $whileLocked): array
{
    global $actor, $database, $directory;
    $marker = $directory.'/'.$payment->id.'.ready';
    $worker = new Process([PHP_BINARY, __FILE__, '--worker', (string) $actor->id, (string) $payment->id, $amountOrVoid, $marker], base_path(), [
        'APP_ENV' => 'testing',
        'APP_CONFIG_CACHE' => $directory.'/unused-config.php',
        'DB_CONNECTION' => 'mysql',
        'DB_DATABASE' => $database,
        'CACHE_STORE' => 'array',
        'MAIL_MAILER' => 'array',
        'QUEUE_CONNECTION' => 'sync',
    ]);
    $worker->setTimeout(30);

    DB::beginTransaction();
    try {
        Order::query()->lockForUpdate()->findOrFail($payment->order_id);
        $worker->start();
        $deadline = microtime(true) + 15;
        while (! file_exists($marker) && $worker->isRunning() && microtime(true) < $deadline) {
            usleep(50000);
        }
        check(file_exists($marker), 'Worker failed to read the payment before the lock was released: '.$worker->getErrorOutput());
        $whileLocked();
        DB::commit();
        $worker->wait();
        check($worker->isSuccessful(), 'Worker failed: '.$worker->getErrorOutput());
        $result = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        check(is_array($result), 'Worker returned invalid data.');

        return $result;
    } catch (Throwable $exception) {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        $worker->stop(0);
        throw $exception;
    }
}

$method = App\Models\PaymentMethod::query()->firstOrFail();
$record = function (OrderPayment $payment) use ($actor, $method): void {
    app(OrderPaymentService::class)->recordPayment($payment->order, [
        'amount' => 50,
        'payment_method_id' => $method->id,
    ], $actor);
};

$payment = fixture($actor);
$result = race($payment, '60.00', fn () => $record($payment));
check($result['result'] === 'rejected' && in_array('amount', $result['fields'], true), 'Concurrent receipt failed to block overpayment.');
check($payment->fresh()->amount === '20.00' && $payment->corrections()->count() === 0, 'Rejected correction wrote data.');
echo "PASS: receipt/correction overpayment race\n";

$payment = fixture($actor);
$result = race($payment, '50.00', fn () => $record($payment));
check($result['result'] === 'saved', 'Valid concurrent correction failed.');
check($payment->order->fresh()->payment_status === PaymentStatus::Paid, 'Payment status used a stale snapshot.');
check((float) $payment->order->fresh()->paid_amount === 100.0, 'Paid total is inconsistent.');
echo "PASS: receipt/correction payment status race\n";

foreach (['30.00', 'void'] as $operation) {
    $payment = fixture($actor);
    $result = race($payment, $operation, fn () => app(OrderPaymentCorrectionService::class)->correct(
        $payment->id, ['amount' => '40.00', 'reason' => 'First correction wins.'], 0, $actor,
    ));
    check($result['result'] === 'rejected' && in_array('payment', $result['fields'], true), 'Stale concurrent correction was accepted.');
    check($payment->fresh()->amount === '40.00' && $payment->corrections()->count() === 1, 'Winning correction was overwritten.');
    echo 'PASS: correction/'.($operation === 'void' ? 'void' : 'correction')." stale revision race\n";
}

echo 'Isolated MySQL schema retained: '.$database."\n";
