<?php

namespace App\Services\Orders;

use App\Models\Customer;
use App\Models\CustomerWearer;
use App\Models\Order;
use App\Support\Orders\OrderMeasurementSnapshot;
use Illuminate\Validation\ValidationException;

final class OrderWearerAssignments
{
    public function __construct(private readonly OrderMeasurementSnapshot $snapshots) {}

    public function supports(array $line): bool
    {
        return empty($line['inventory_item_id'])
            && (($line['measurement_enabled'] ?? false) || ($line['catalog_item_type'] ?? null) === 'garment');
    }

    public function activeWearer(Customer $customer, int $id): ?CustomerWearer
    {
        return $customer->wearers()->whereNull('archived_at')->find($id);
    }

    public function reassignmentBlock(Order $order): ?string
    {
        if ($order->payments()->withTrashed()->exists() || $order->invoice()->withTrashed()->whereNotNull('sent_at')->exists()) {
            return __('The billing customer cannot change after a payment has been recorded or the invoice has been sent.');
        }

        if ($order->lines()->withTrashed()->where(function ($lines): void {
            $lines->whereHas('wearer', fn ($wearers) => $wearers->whereNull('is_personal'))
                ->orWhereHas('earlierWearerMeasurements')
                ->orWhere(fn ($assigned) => $assigned->whereNotNull('customer_wearer_id')->whereHas('measurementSnapshots'));
        })->exists()) {
            return __('The billing customer cannot change while the order contains wearer history.');
        }

        return null;
    }

    /**
     * Resolve the same draft before review and again inside the order transaction.
     * Draft labels are never authoritative.
     */
    public function resolve(Customer $customer, array $lines, ?Order $order, array $confirmedChanges, bool $lock = false): array
    {
        $reassigned = $order && $order->customer_id !== $customer->id;
        if ($reassigned && ($reason = $this->reassignmentBlock($order))) {
            throw ValidationException::withMessages(['customer_id' => $reason]);
        }

        $existing = $order?->lines()->with('measurement')->get()->keyBy('id') ?? collect();
        $originalIds = collect($lines)->pluck('id')->filter()->map(fn ($id): int => (int) $id);
        if ($originalIds->duplicates()->isNotEmpty() || $originalIds->diff($existing->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['lines' => __('One or more garment lines have changed. Reopen the order before saving.')]);
        }

        $wearers = $customer->wearers()
            ->where(fn ($query) => $query->where('is_personal', true)->orWhereIn('id', collect($lines)->pluck('customer_wearer_id')->filter()->unique()))
            ->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()->keyBy('id');
        $personal = $wearers->firstWhere('is_personal', true);

        foreach ($lines as $index => &$line) {
            $stored = $existing->get((int) ($line['id'] ?? 0));
            $selectedId = $line['customer_wearer_id'] ?? null;
            $wearer = filled($selectedId) ? $wearers->get((int) $selectedId) : null;
            $field = "lines.$index.customer_wearer_id";

            if (filled($selectedId) && (! $wearer || ! $this->supports($line))) {
                throw ValidationException::withMessages([$field => __('Select a wearer from this billing customer for this garment.')]);
            }

            if (! $selectedId && $this->supports($line) && (! $stored || ($reassigned && $stored->customer_wearer_id))) {
                $wearer = $personal;
            }

            $previousId = $stored?->customer_wearer_id;
            $wearerId = $wearer?->id;
            $changed = $stored && $previousId !== $wearerId;
            $confirmed = $confirmedChanges[$stored?->id] ?? [];
            $legacyToken = $confirmed['legacy_snapshot'] ?? null;
            if ($changed && ! $wearerId) {
                throw ValidationException::withMessages([$field => __('Choose an active wearer before removing the existing assignment.')]);
            }
            if ($changed && $stored->measurement && ($confirmed['wearer_id'] ?? null) !== $wearerId) {
                throw ValidationException::withMessages([$field => __('Confirm the wearer change before replacing saved measurements.')]);
            }
            if ($legacyToken && (! $changed || $previousId || ! $stored->measurement
                || $legacyToken !== $this->snapshots->legacyAttributionToken($stored->measurement))) {
                throw ValidationException::withMessages([$field => __('The saved fitting changed after you reviewed it. Reopen the order and verify the measurements again.')]);
            }
            if ($wearer?->archived_at && (! $stored || $changed
                || $this->snapshots->signature($line) !== $this->snapshots->signature($this->snapshots->editorState($stored->measurement)))) {
                throw ValidationException::withMessages([$field => __('Archived profiles can only be retained on their existing garments with the saved measurements.')]);
            }

            $line['customer_wearer_id'] = $wearerId;
            $line['wearer_name_snapshot'] = ! $changed && $stored?->wearer_name_snapshot
                ? $stored->wearer_name_snapshot
                : ($wearer ? ($wearer->is_personal ? $customer->name : $wearer->name) : null);
            $line['wearer_reassigned'] = (bool) $changed;
            $line['verified_legacy_attribution'] = $legacyToken !== null;
            $line['wearer'] = $wearer;
        }
        unset($line);

        return $lines;
    }
}
