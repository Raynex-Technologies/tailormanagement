<?php

namespace App\Services\WhatsApp;

use App\Enums\OrderStatus;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\CustomerMessageAction;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\PaymentMethod;
use App\Models\Scopes\BranchScope;
use App\Services\Storefront\StorefrontContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CustomerMessageActions
{
    public function issue(string $action, int $branchId, int $customerId, string $phone, Model $context, array $values): ?string
    {
        $subject = match ($action) {
            'invoice' => $context instanceof Order ? $context->invoice()->withoutGlobalScope(BranchScope::class)->first() : null,
            'receipt' => $context instanceof Order ? $context->payments()->withoutGlobalScope(BranchScope::class)
                ->find($values['_order_payment_id'] ?? 0) : null,
            'fitting' => $context instanceof Appointment ? $context : null,
            'collection', 'directions', 'feedback', 'pay' => $context instanceof Order ? $context : null,
            default => null,
        };
        if (! $subject || ! $this->eligible($action, $subject, $branchId, $customerId)) {
            return null;
        }

        $token = Str::random(48);
        CustomerMessageAction::create([
            'token_digest' => hash('sha256', $token),
            'branch_id' => $branchId,
            'customer_id' => $customerId,
            'phone' => $phone,
            'action' => $action,
            'subject_id' => $subject->getKey(),
            'subject_version' => $this->version($subject),
            'expires_at' => now()->addDays(match ($action) {
                'invoice', 'receipt' => 7,
                default => 3,
            }),
        ]);

        return $token;
    }

    public function subject(CustomerMessageAction $grant, bool $lock = false): ?Model
    {
        $class = match ($grant->action) {
            'invoice' => Invoice::class,
            'receipt' => OrderPayment::class,
            'fitting' => Appointment::class,
            'collection', 'directions', 'feedback', 'pay' => Order::class,
            default => null,
        };
        if (! $class || $grant->revoked_at || $grant->expires_at->isPast()) {
            return null;
        }

        $customer = Customer::withoutGlobalScope(BranchScope::class)->where('branch_id', $grant->branch_id)->find($grant->customer_id);
        if (! $customer?->whatsapp_opted_in_at || $customer->whatsapp_phone !== $grant->phone
            || $customer->whatsapp_opted_in_at->gt($grant->created_at)) {
            return null;
        }

        $subject = $class::withoutGlobalScope(BranchScope::class)->where('branch_id', $grant->branch_id)
            ->when($lock, fn ($query) => $query->lockForUpdate())->find($grant->subject_id);

        return $subject && $this->eligible($grant->action, $subject, (int) $grant->branch_id, (int) $grant->customer_id)
            && $this->version($subject) === $grant->subject_version ? $subject : null;
    }

    private function eligible(string $action, Model $subject, int $branchId, int $customerId): bool
    {
        if ((int) $subject->branch_id !== $branchId) {
            return false;
        }
        if ($subject instanceof Appointment) {
            return (int) $subject->customer_id === $customerId && $subject->scheduled_start_at?->isFuture()
                && in_array($subject->status, Appointment::SCHEDULED_STATUSES, true);
        }
        $order = $subject instanceof Order ? $subject : $subject->order()->withoutGlobalScope(BranchScope::class)->first();
        if (! $order || (int) $order->branch_id !== $branchId || (int) $order->customer_id !== $customerId) {
            return false;
        }

        return match ($action) {
            'receipt' => ! in_array($subject->status, ['voided', 'failed', 'pending', 'refunded'], true),
            'collection', 'directions' => $order->status === OrderStatus::Ready,
            'feedback' => $order->status === OrderStatus::Completed,
            'invoice' => $order->status !== OrderStatus::Cancelled,
            'pay' => $this->paymentPortal($order) !== null,
            default => false,
        };
    }

    public function paymentPortal(Order $order): ?string
    {
        if (! module_enabled('storefront') || $order->status === OrderStatus::Cancelled
            || $order->balance_due <= 0.01 || ! $order->customer?->user_id
            || ! PaymentMethod::query()->online()->where('code', 'pesapal')->exists()) {
            return null;
        }
        if ($order->order_type === 'tailoring') {
            return app(StorefrontContext::class)->isCustomPortalEnabled()
                ? route('storefront.account.custom-orders.show', $order) : null;
        }

        return $order->isStorefrontOrder() ? route('storefront.account.orders.show', $order) : null;
    }

    public function version(Model $subject): string
    {
        return match (true) {
            $subject instanceof Appointment => $subject->scheduled_start_at->toDateTimeString().'|'.$subject->scheduled_end_at->toDateTimeString(),
            $subject instanceof OrderPayment => (string) ($subject->correction_version ?? 0),
            default => '-',
        };
    }
}
