<?php

namespace App\Livewire\Concerns;

use App\Models\Customer;
use App\Models\CustomerWearer;
use App\Services\Orders\OrderMeasurementService;
use App\Services\Orders\OrderWearerAssignments;
use App\Support\Customers\CustomerAccess;
use App\Support\Orders\OrderMeasurementSnapshot;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

trait ManagesOrderWearers
{
    #[Locked]
    public ?int $defaultWearerId = null;

    #[Locked]
    public array $pendingWearerChange = [];

    #[Locked]
    public array $confirmedWearerChanges = [];

    #[Locked]
    public array $copiedMeasurementLines = [];

    #[Locked]
    public bool $measurementDraftCopied = false;

    public bool $showNewWearerModal = false;

    #[Locked]
    public ?int $newWearerCustomerId = null;

    public string $newWearerName = '';

    public ?string $newWearerRelationship = null;

    public function chooseDefaultWearer(?int $wearerId = null): void
    {
        $this->authorizeMeasurementInteraction();
        $customer = $this->selectedCustomer;
        abort_unless($customer, 404);
        $wearer = $wearerId ? $this->requireActiveWearer($customer, $wearerId) : null;
        $this->defaultWearerId = $wearer?->is_personal ? null : $wearer?->id;
    }

    public function openNewWearerModal(): void
    {
        $this->authorizeMeasurementInteraction();
        $customer = $this->selectedCustomer;
        abort_unless($customer, 404);
        CustomerAccess::authorizeManage($customer);

        $this->reset('newWearerName', 'newWearerRelationship');
        $this->resetValidation(['newWearerName', 'newWearerRelationship']);
        $this->newWearerCustomerId = $customer->id;
        $this->showNewWearerModal = true;
    }

    public function createOrderWearer(): void
    {
        $this->authorizeMeasurementInteraction();
        $customer = $this->selectedCustomer;
        abort_unless($this->showNewWearerModal && $customer && $this->newWearerCustomerId === $customer->id, 404);
        CustomerAccess::authorizeManage($customer);

        $this->newWearerName = trim($this->newWearerName);
        $values = $this->validate([
            'newWearerName' => ['required', 'string', 'max:255'],
            'newWearerRelationship' => ['nullable', 'string', 'max:100'],
        ], attributes: ['newWearerName' => __('name'), 'newWearerRelationship' => __('relationship')]);
        $wearer = $customer->wearers()->create([
            'name' => $values['newWearerName'],
            'relationship' => trim((string) ($values['newWearerRelationship'] ?? '')) ?: null,
        ]);

        $this->defaultWearerId = $wearer->id;
        $this->showNewWearerModal = false;
        $this->reset('newWearerCustomerId', 'newWearerName', 'newWearerRelationship');
    }

    public function requestWearerChange(int $index, int $wearerId): void
    {
        $this->authorizeMeasurementInteraction();
        $customer = $this->selectedCustomer;
        $line = $this->lines[$index] ?? null;
        abort_unless($customer && $line && app(OrderWearerAssignments::class)->supports($line), 404);
        $wearer = $this->requireActiveWearer($customer, $wearerId);
        if ((int) ($line['customer_wearer_id'] ?? 0) === $wearer->id
            || (empty($line['customer_wearer_id']) && empty($line['id']) && $wearer->is_personal)) {
            return;
        }

        $legacySnapshot = $this->retainableLegacySnapshot($line);
        $this->pendingWearerChange = [
            'index' => $index,
            'wearer_id' => $wearer->id,
            'wearer_name' => $wearer->is_personal ? $customer->name : $wearer->name,
            'line' => hash('sha256', json_encode($line, JSON_THROW_ON_ERROR)),
            'legacy_snapshot' => $legacySnapshot,
            'can_keep' => $legacySnapshot !== null || $this->canRetainDraftMeasurements($line),
        ];

        if (app(OrderMeasurementService::class)->hasEnteredValues($line)
            || filled($line['measurement_original_signature'] ?? null)) {
            return;
        }

        $this->confirmWearerChange();
    }

    public function confirmWearerChange(bool $keepMeasurements = false): void
    {
        $this->authorizeMeasurementInteraction();
        $customer = $this->selectedCustomer;
        $index = $this->pendingWearerChange['index'] ?? null;
        $line = $this->lines[$index] ?? null;
        abort_unless($customer && $line
            && $this->pendingWearerChange['line'] === hash('sha256', json_encode($line, JSON_THROW_ON_ERROR)), 404);
        $wearer = $this->requireActiveWearer($customer, $this->pendingWearerChange['wearer_id']);
        $legacySnapshot = $keepMeasurements ? $this->retainableLegacySnapshot($line) : null;
        if ($keepMeasurements && (! $this->pendingWearerChange['can_keep']
            || ($legacySnapshot !== $this->pendingWearerChange['legacy_snapshot'])
            || ($legacySnapshot === null && ! $this->canRetainDraftMeasurements($line)))) {
            $this->addError("lines.$index.customer_wearer_id", __('These measurements can no longer be kept. Review the garment before changing the profile.'));

            return;
        }

        $service = app(OrderMeasurementService::class);
        $this->lines[$index] = $keepMeasurements ? $service->enterManually($line) : $service->resetForWearerChange($line);
        unset($this->copiedMeasurementLines[$this->measurementLineKey($line)]);
        $this->lines[$index]['customer_wearer_id'] = $wearer->id;
        $this->lines[$index]['wearer_name_snapshot'] = $wearer->is_personal ? $customer->name : $wearer->name;
        if (! empty($line['id'])) {
            $this->confirmedWearerChanges[$line['id']] = [
                'wearer_id' => $wearer->id,
                'legacy_snapshot' => $legacySnapshot,
            ];
        }
        $this->cancelMeasurementModal();
        $this->cancelWearerChange();
        $this->resetValidation("lines.$index.customer_wearer_id");
    }

    public function cancelWearerChange(): void
    {
        $this->pendingWearerChange = [];
    }

    private function retainableLegacySnapshot(array $line): ?string
    {
        if (empty($line['id']) || ! empty($line['customer_wearer_id']) || ! $this->order) {
            return null;
        }

        $stored = $this->order->lines()->whereNull('customer_wearer_id')
            ->whereNull('wearer_name_snapshot')->with('measurement')->find($line['id']);
        $snapshots = app(OrderMeasurementSnapshot::class);

        return $stored?->measurement && $snapshots->matchesSavedValues($line, $stored->measurement)
            ? $snapshots->legacyAttributionToken($stored->measurement)
            : null;
    }

    private function canRetainDraftMeasurements(array $line): bool
    {
        return empty($line['id'])
            && ! isset($this->copiedMeasurementLines[$this->measurementLineKey($line)])
            && ! app(OrderMeasurementSnapshot::class)->hasSavedSource($line)
            && ! collect($line['measurements'] ?? [])->contains('value_source', 'profile')
            && app(OrderMeasurementService::class)->hasEnteredValues($line);
    }

    private function measurementLineKey(array $line): string
    {
        return filled($line['id'] ?? null) ? 'line-'.$line['id'] : ($line['draft_key'] ?? '');
    }

    public function duplicateGarment(int $index): void
    {
        $this->authorizeMeasurementInteraction();
        $line = $this->lines[$index] ?? null;
        abort_unless($line && empty($line['package_key']) && app(OrderWearerAssignments::class)->supports($line), 404);
        if ($wearerId = $line['customer_wearer_id'] ?? null) {
            $customer = $this->selectedCustomer;
            abort_unless($customer, 404);
            $this->requireActiveWearer($customer, $wearerId);
        } elseif (! empty($line['id'])) {
            $line = app(OrderMeasurementService::class)->resetForWearerChange($line);
        }

        $copied = isset($this->copiedMeasurementLines[$this->measurementLineKey($line)]);
        $line['id'] = null;
        $line['draft_key'] = (string) Str::uuid();
        if ($copied) {
            $this->copiedMeasurementLines[$this->measurementLineKey($line)] = true;
        }
        $line['measurement_original_signature'] = null;
        $line['measurement_pending_profile_id'] = null;
        array_splice($this->lines, $index + 1, 0, [$line]);
        $this->calculateTotals();
        $this->syncOrderExpensesWithSelectedTailors();
    }

    private function requireActiveWearer(Customer $customer, int $id): CustomerWearer
    {
        $wearer = app(OrderWearerAssignments::class)->activeWearer($customer, $id);
        abort_unless($wearer, 404);

        return $wearer;
    }

    private function applyDraftWearerDefault(array $line): array
    {
        $line['draft_key'] ??= (string) Str::uuid();
        if ($this->defaultWearerId && app(OrderWearerAssignments::class)->supports($line)) {
            $line['customer_wearer_id'] = $this->defaultWearerId;
        }

        return $line;
    }

    private function resetWearersForCustomerChange(): void
    {
        $measurements = app(OrderMeasurementService::class);
        foreach ($this->lines as &$line) {
            if (empty($line['id'])) {
                $line = filled($line['customer_wearer_id'] ?? null) || isset($this->copiedMeasurementLines[$this->measurementLineKey($line)])
                    ? $measurements->resetForWearerChange($line)
                    : $measurements->clearUnsavedProfileValues($line);
            }
            $line['customer_wearer_id'] = null;
            $line['wearer_name_snapshot'] = null;
        }
        unset($line);

        $this->reset('defaultWearerId', 'confirmedWearerChanges', 'copiedMeasurementLines', 'newWearerCustomerId', 'showNewWearerModal', 'newWearerName', 'newWearerRelationship');
        $this->cancelWearerChange();
        $this->cancelMeasurementModal();
    }
}
