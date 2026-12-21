<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = Illuminate\Support\Facades\DB::connection();
if ($db->getDriverName() !== 'mysql') {
    throw new RuntimeException('Expected local MySQL for a read-only compatibility check.');
}
$db->statement('SET TRANSACTION READ ONLY');
$db->beginTransaction();
try {
    $user = App\Models\User::whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->firstOrFail();
    auth()->setUser($user);
    $branch = App\Models\Branch::where('name', 'Main Branch')->firstOrFail();
    App\Support\BranchContext::set($branch->id);
    $method = new ReflectionMethod(App\Livewire\Orders\Index::class, 'monthlyKpis');
    $kpis = $method->invoke(new App\Livewire\Orders\Index(), $user->id, false, true);
    foreach ($kpis as $key => $metric) {
        if (count($metric['series']) !== 5 || $metric['series'][4]['value'] !== $metric['value']) {
            throw new RuntimeException('Inconsistent monthly series.');
        }
    }
    echo json_encode(['mysql_read_only' => 'passed', 'series_per_card' => 5, 'metrics' => array_keys($kpis)], JSON_THROW_ON_ERROR).PHP_EOL;
} finally {
    $db->rollBack();
}
