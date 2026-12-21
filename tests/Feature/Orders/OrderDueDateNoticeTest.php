<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Jobs\SendOrderDueDateNotice;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SmsLog;
use App\Services\Sms\SmsService;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class OrderDueDateNoticeTest extends TestCase
{
    public function test_scheduler_queues_due_notice_and_worker_claims_each_due_date_once(): void
    {
        Queue::fake();
        $customer = Customer::factory()->for($this->branch)->create(['phone' => '+255700000013']);
        $order = Order::factory()->for($customer)->create([
            'branch_id' => $this->branch->id,
            'status' => OrderStatus::New,
            'due_date' => today()->addDay(),
        ]);
        $dueDate = $order->due_date->toDateString();

        $this->artisan('orders:send-due-date-reminders')->expectsOutput('Queued 1 due date notice check(s).')->assertSuccessful();
        Queue::assertPushed(SendOrderDueDateNotice::class, fn ($job) => $job->orderId === $order->id && $job->dueDate === $dueDate);
        $sms = $this->mock(SmsService::class);
        $sms->shouldReceive('sendTemplate')->once()->with('order_due_date_reminder', $customer->phone, Mockery::type('array'), Mockery::on(fn ($record) => $record->is($order)))->andReturn(new SmsLog);
        (new SendOrderDueDateNotice($order->id, $dueDate))->handle($sms);
        (new SendOrderDueDateNotice($order->id, $dueDate))->handle($sms);
        $order->update(['due_date' => today()->addDays(2)]);
        (new SendOrderDueDateNotice($order->id, $dueDate))->handle($sms);
        $this->assertDatabaseCount('order_due_date_notice_attempts', 1);
    }
}
