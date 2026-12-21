<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Models\MeasurementProfile;
use App\Support\Customers\CustomerAccess;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app.sidebar')]
class MeasurementRevisionShow extends Component
{
    public Customer $customer;

    public MeasurementProfile $measurementProfile;

    public function mount(Customer $customer, MeasurementProfile $measurementProfile): void
    {
        CustomerAccess::authorizeView($customer);

        abort_unless($measurementProfile->customer_id === $customer->id, 404);
        $measurementProfile->load('wearer');
        abort_unless($measurementProfile->customer_wearer_id
            ? $measurementProfile->wearer?->customer_id === $customer->id
            : $measurementProfile->profile_name === 'Default', 404);

        $this->customer = $customer->load('branch');
        $this->measurementProfile = $measurementProfile->load(['values.field', 'recordedBy']);
    }

    public function render()
    {
        CustomerAccess::authorizeView($this->customer);

        $profile = $this->measurementProfile;
        $revisions = filled($profile->lineage_uuid) ? MeasurementProfile::query()
            ->where('customer_id', $this->customer->id)
            ->where('customer_wearer_id', $profile->customer_wearer_id)
            ->where('lineage_uuid', $profile->lineage_uuid) : null;

        return view('livewire.customers.measurement-revision-show', [
            'previousRevision' => $revisions
                ? (clone $revisions)->where('revision', '<', $profile->revision)->orderByDesc('revision')->value('id')
                : null,
            'nextRevision' => $revisions
                ? (clone $revisions)->where('revision', '>', $profile->revision)->orderBy('revision')->value('id')
                : null,
        ])
            ->title(__('Measurement Revision :revision', ['revision' => $this->measurementProfile->revision]));
    }
}
