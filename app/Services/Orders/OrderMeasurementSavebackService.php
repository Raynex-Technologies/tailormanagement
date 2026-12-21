<?php

namespace App\Services\Orders;

use App\Models\Customer;
use App\Models\CustomerWearer;
use App\Models\OrderMeasurement;
use App\Services\Measurements\CustomerMeasurementProfileService;
use App\Support\Orders\OrderMeasurementSnapshot;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class OrderMeasurementSavebackService
{
    public function __construct(
        private readonly CustomerMeasurementProfileService $profiles,
        private readonly OrderMeasurementSnapshot $snapshots,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<string, mixed>|null
     */
    public function proposal(
        Customer $customer,
        array $lines,
        bool $isEdit,
        ?CustomerWearer $wearer = null,
        ?Collection $originals = null,
    ): ?array {
        $current = $this->profiles->currentFor($customer, $wearer);
        $currentValues = $current?->values->keyBy('measurement_field_id') ?? collect();
        $originalByLine = $originals ?? ($isEdit ? $this->originalCanonicalValues($lines) : collect());
        $occurrences = collect();

        foreach ($lines as $lineIndex => $line) {
            foreach ($line['measurements'] ?? [] as $row) {
                $fieldId = (int) ($row['measurement_field_id'] ?? 0);
                $value = trim((string) ($row['value'] ?? ''));
                $unit = trim((string) ($row['unit'] ?? ''));
                if ($fieldId <= 0 || $value === '' || ! in_array($unit, CustomerMeasurementProfileService::UNITS, true)) {
                    continue;
                }

                if ($isEdit && filled($line['id'] ?? null)) {
                    $original = $originalByLine->get((int) $line['id'], collect())->get($fieldId);
                    if ($original && (! ($line['wearer_reassigned'] ?? false) || ($line['verified_legacy_attribution'] ?? false))
                        && $this->sameValue($value, $unit, $original['value'], $original['unit'])) {
                        continue;
                    }
                }

                $occurrences->push([
                    'field_id' => $fieldId,
                    'label' => (string) ($row['label'] ?? __('Measurement')),
                    'value' => $value,
                    'unit' => $unit,
                    'line_index' => $lineIndex,
                    'line_label' => (string) (($line['item_name'] ?? '') ?: __('Order item :number', ['number' => $lineIndex + 1])),
                ]);
            }
        }

        $changes = [];
        $conflicts = [];
        foreach ($occurrences->groupBy('field_id') as $fieldId => $fieldOccurrences) {
            $unique = $fieldOccurrences->unique(fn (array $item): string => $this->comparisonKey($item['value'], $item['unit']))->values();
            $currentValue = $currentValues->get((int) $fieldId);

            if ($unique->count() === 1) {
                $candidate = $unique->first();
                if ($currentValue && $this->sameValue($candidate['value'], $candidate['unit'], (string) $currentValue->value, $currentValue->unit)) {
                    continue;
                }

                $changes[] = $this->presentCandidate($candidate, $currentValue);

                continue;
            }

            $options = $unique->map(function (array $candidate, int $index): array {
                return [
                    ...$this->presentCandidate($candidate, null),
                    'key' => 'option:'.$index,
                ];
            })->all();

            $conflicts[] = [
                'field_id' => (int) $fieldId,
                'label' => (string) ($unique->first()['label'] ?? __('Measurement')),
                'current' => $currentValue ? [
                    'value' => (string) $currentValue->value,
                    'unit' => $currentValue->unit,
                ] : null,
                'options' => $options,
            ];
        }

        if ($changes === [] && $conflicts === []) {
            return null;
        }

        return [
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'current_profile_id' => $current?->id,
            'current_revision' => $current?->revision,
            'has_current' => $current !== null,
            'changes' => $changes,
            'conflicts' => $conflicts,
        ];
    }

    public function groupedProposals(Customer $customer, array $lines, bool $isEdit): array
    {
        $originals = $isEdit ? $this->originalCanonicalValues($lines) : collect();

        return collect($lines)
            ->filter(fn (array $line): bool => ($line['wearer'] ?? null) && ! $line['wearer']->archived_at)
            ->groupBy(fn (array $line): string => $line['wearer']->is_personal ? 'personal' : 'wearer_'.$line['wearer']->id, preserveKeys: true)
            ->map(function (Collection $lines, string $key) use ($customer, $isEdit, $originals): ?array {
                $wearer = $lines->first()['wearer'];
                $proposal = $this->proposal($customer, $lines->all(), $isEdit, $wearer->is_personal ? null : $wearer, $originals);

                return $proposal ? [
                    ...$proposal,
                    'wearer_id' => $wearer->id,
                    'wearer_name' => $wearer->is_personal ? $customer->name : $wearer->name,
                    'choice_prefix' => $key === 'personal' ? '' : $key.'_',
                ] : null;
            })->filter()->all();
    }

    /**
     * @param  array<string, mixed>  $proposal
     * @param  array<int|string, string>  $choices
     * @return list<array{measurement_field_id: int, value: string, unit: string}>
     */
    public function resolvedChanges(array $proposal, array $choices): array
    {
        $resolved = collect($proposal['changes'] ?? [])->map(fn (array $change): array => [
            'measurement_field_id' => (int) $change['field_id'],
            'value' => (string) $change['value'],
            'unit' => (string) $change['unit'],
        ]);

        foreach ($proposal['conflicts'] ?? [] as $conflict) {
            $fieldId = (int) ($conflict['field_id'] ?? 0);
            $choiceKey = ($proposal['choice_prefix'] ?? '').$fieldId;
            $choice = (string) ($choices[$choiceKey] ?? '');
            if ($choice === 'keep') {
                continue;
            }

            $selected = collect($conflict['options'] ?? [])->firstWhere('key', $choice);
            if (! $selected) {
                throw ValidationException::withMessages([
                    "customerMeasurementConflictChoices.$choiceKey" => __('Choose a value to reuse or keep the existing measurement.'),
                ]);
            }

            $resolved->push([
                'measurement_field_id' => $fieldId,
                'value' => (string) $selected['value'],
                'unit' => (string) $selected['unit'],
            ]);
        }

        return $resolved->values()->all();
    }

    /** @param array<int, array<string, mixed>> $lines */
    private function originalCanonicalValues(array $lines): Collection
    {
        $lineIds = collect($lines)->pluck('id')->filter()->map(fn ($id): int => (int) $id)->unique();

        return OrderMeasurement::query()
            ->whereIn('order_line_id', $lineIds)
            ->get()
            ->mapWithKeys(function (OrderMeasurement $measurement): array {
                $values = collect($this->snapshots->present($measurement)['entries'])
                    ->filter(fn (array $entry): bool => ! ($entry['is_custom'] ?? false) && filled($entry['measurement_field_id'] ?? null))
                    ->keyBy(fn (array $entry): int => (int) $entry['measurement_field_id']);

                return [$measurement->order_line_id => $values];
            });
    }

    /** @return array<string, mixed> */
    private function presentCandidate(array $candidate, mixed $current): array
    {
        return [
            'field_id' => (int) $candidate['field_id'],
            'label' => $candidate['label'],
            'value' => $candidate['value'],
            'unit' => $candidate['unit'],
            'line_index' => $candidate['line_index'],
            'line_label' => $candidate['line_label'],
            'current' => $current ? [
                'value' => (string) $current->value,
                'unit' => $current->unit,
            ] : null,
        ];
    }

    private function sameValue(string $leftValue, string $leftUnit, string $rightValue, string $rightUnit): bool
    {
        return $this->comparisonKey($leftValue, $leftUnit) === $this->comparisonKey($rightValue, $rightUnit);
    }

    private function comparisonKey(string $value, string $unit): string
    {
        $normalized = ltrim($value, '0');
        $normalized = $normalized === '' || str_starts_with($normalized, '.') ? '0'.$normalized : $normalized;
        $normalized = str_contains($normalized, '.') ? rtrim(rtrim($normalized, '0'), '.') : $normalized;

        return ($normalized === '' ? '0' : $normalized).'|'.$unit;
    }
}
