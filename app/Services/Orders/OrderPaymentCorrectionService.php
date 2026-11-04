<?php

namespace App\Services\Orders;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\User;
use App\Support\PaymentPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OrderPaymentCorrectionService
{
    public function queryForActor(User $actor): Builder
    {
        $query = OrderPayment::query();

        // Enforce the actor's own branch even if branch context is missing or stale.
        if (! $actor->isGlobalAdmin()) {
            $query->where('order_payments.branch_id', $actor->branch_id ?? 0);
        }

        return $query;
    }

    public function correct(int $paymentId, array $data, int $expectedVersion, User $actor): OrderPayment
    {
        abort_unless(PaymentPermissions::canCorrect($actor), 403);

        $data['reason'] = trim((string) ($data['reason'] ?? ''));
        $validated = Validator::make($data, [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        return $this->apply($paymentId, $validated, $expectedVersion, $actor, false);
    }

    public function void(int $paymentId, string $reason, int $expectedVersion, User $actor): OrderPayment
    {
        abort_unless(PaymentPermissions::canVoid($actor), 403);

        $validated = Validator::make(['reason' => trim($reason)], [
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        return $this->apply($paymentId, $validated, $expectedVersion, $actor, true);
    }

    private function apply(int $paymentId, array $data, int $expectedVersion, User $actor, bool $void): OrderPayment
    {
        return DB::transaction(function () use ($paymentId, $data, $expectedVersion, $actor, $void) {
            $candidate = $this->queryForActor($actor)->withTrashed()->findOrFail($paymentId);

            // Use the same order-first lock order as payment recording. Every
            // balance check, payment update and history entry commits together.
            $order = Order::query()->where('branch_id', $candidate->branch_id)
                ->lockForUpdate()->findOrFail($candidate->order_id);
            $payment = $this->queryForActor($actor)->withTrashed()
                ->lockForUpdate()->findOrFail($paymentId);

            if ($payment->trashed()) {
                throw ValidationException::withMessages(['payment' => 'This payment has already been voided or removed. Refresh the list.']);
            }

            if ($payment->isGatewayLinked()) {
                throw ValidationException::withMessages(['payment' => 'Gateway-linked payments cannot be corrected or voided manually. Use the payment provider reconciliation or refund process.']);
            }

            if ($payment->correction_version !== $expectedVersion) {
                throw ValidationException::withMessages(['payment' => 'This payment was changed by another user. Close this form and reopen it to review the latest amount.']);
            }

            $oldAmount = $payment->amount;
            $newMinorUnits = $void ? null : $this->minorUnits((string) $data['amount']);
            $newAmount = $void ? null : intdiv($newMinorUnits, 100).'.'.str_pad((string) ($newMinorUnits % 100), 2, '0', STR_PAD_LEFT);

            // Locking reads use the latest committed rows, including receipts
            // recorded while this transaction waited for the order lock.
            $currentPaid = OrderPayment::withoutBranchScope()->where('branch_id', $order->branch_id)
                ->where('order_id', $order->id)->lockForUpdate()->get(['amount'])
                ->sum(fn (OrderPayment $other) => $this->minorUnits($other->amount));
            $newPaid = $currentPaid - $this->minorUnits($oldAmount) + ($newMinorUnits ?? 0);
            $total = $this->minorUnits(number_format($order->payableTotal(), 2, '.', ''));

            if (! $void) {
                if ($this->minorUnits($newAmount) === $this->minorUnits($oldAmount)) {
                    throw ValidationException::withMessages(['amount' => 'Enter an amount different from the current payment.']);
                }

                if ($newPaid > $total) {
                    throw ValidationException::withMessages(['amount' => 'The corrected amount would exceed the order balance. Reduce this payment or void an incorrect entry first.']);
                }
            }

            $payment->correction_version++;

            if ($void) {
                $payment->status = 'voided';
            } else {
                $payment->amount = $newAmount;
            }

            $payment->save();

            $payment->corrections()->create([
                'branch_id' => $payment->branch_id,
                'order_id' => $order->id,
                'version' => $payment->correction_version,
                'action' => $void ? 'voided' : 'corrected',
                'old_amount' => $oldAmount,
                'new_amount' => $newAmount,
                'reason' => $data['reason'],
                'corrected_by' => $actor->id,
                'corrected_by_name' => $actor->name,
            ]);

            if ($void) {
                $payment->delete();
            }

            $order->update(['payment_status' => match (true) {
                $newPaid <= 0 => PaymentStatus::Unpaid,
                $newPaid >= $total => PaymentStatus::Paid,
                default => PaymentStatus::Partial,
            }]);

            // A correction is not a new receipt: do not dispatch OrderPaymentRecorded.
            return $payment;
        }, 3);
    }

    private function minorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
