<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Scopes\BranchScope;
use App\Services\Sms\SmsService;
use App\Services\Sms\Templates\OrderSmsTemplates;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SendOrderDueDateNotice implements ShouldQueue
{
    use Queueable;

    public const STATUSES = [OrderStatus::New, OrderStatus::InProgress, OrderStatus::Ready];

    public function __construct(public int $orderId, public string $dueDate) {}

    public function handle(SmsService $sms): void
    {
        $order = Order::withoutGlobalScope(BranchScope::class)->with('customer')->find($this->orderId);
        if (! $order || ! in_array($order->status, self::STATUSES, true)
            || $order->due_date?->toDateString() !== $this->dueDate || $this->dueDate < today()->toDateString()
            || ! $order->customer?->phone || (int) $order->customer->branch_id !== (int) $order->branch_id) {
            return;
        }

        // Claim before submitting. An interrupted provider request requires reconciliation.
        if (! DB::table('order_due_date_notice_attempts')->insertOrIgnore([
            'order_id' => $order->id,
            'due_date' => $this->dueDate,
            'started_at' => now(),
        ])) {
            return;
        }

        $sms->sendTemplate('order_due_date_reminder', $order->customer->phone, OrderSmsTemplates::replacementsForOrder($order), $order);
    }
}
