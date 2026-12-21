<?php

namespace App\Console\Commands;

use App\Jobs\SendOrderDueDateNotice;
use App\Models\Order;
use Illuminate\Console\Command;

class SendOrderDueDateReminderSms extends Command
{
    protected $signature = 'orders:send-due-date-reminders
                            {--days=1 : Send reminders for orders due in the next N days (default: today and tomorrow)}';

    protected $description = 'Queue notices for orders due soon';

    public function handle(): int
    {
        $start = today();
        $end = $start->copy()->addDays(max(0, (int) $this->option('days')));
        $queued = 0;
        foreach (Order::query()->whereBetween('due_date', [$start, $end->endOfDay()])
            ->whereIn('status', SendOrderDueDateNotice::STATUSES)->lazyById() as $order) {
            SendOrderDueDateNotice::dispatch($order->id, $order->due_date->toDateString());
            $queued++;
        }
        $this->info("Queued {$queued} due date notice check(s).");

        return self::SUCCESS;
    }
}
