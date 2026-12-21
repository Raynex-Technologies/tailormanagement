<?php

namespace App\Livewire\Appointments;

use App\Actions\Appointments\ApproveAppointmentAction;
use App\Actions\Appointments\CancelAppointmentAction;
use App\Actions\Appointments\DeclineAppointmentAction;
use App\Actions\Appointments\RescheduleAppointmentAction;
use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Branch;
use App\Services\Appointments\AppointmentAvailabilityService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app.sidebar')]
class Index extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $date = '';

    #[Url]
    public string $status = '';

    #[Url]
    public ?int $branchId = null;

    #[Url]
    public ?int $appointmentTypeId = null;
    public int $perPage = 15;

    public ?int $selectedAppointmentId = null;

    public bool $showDetails = false;

    #[Locked]
    public ?string $returnUrl = null;

    #[Locked]
    public ?string $returnLabel = null;
    public string $actionNote = '';
    public string $rescheduleDate = '';
    public string $selectedSlot = '';
    public array $availableSlots = [];

    protected string $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $this->authorize('viewAny', Appointment::class);
        if (! request()->has('date') && $this->date === '') {
            $this->date = now(AppointmentAvailabilityService::DEFAULT_TIMEZONE)->toDateString();
        }
        $this->rescheduleDate = now(AppointmentAvailabilityService::DEFAULT_TIMEZONE)->addDay()->toDateString();

        $from = request()->query('from');
        $this->returnUrl = match ($from) {
            'calendar' => route('calendar.index', [
                'date' => request()->string('calendar_date')->value(),
                'view' => request()->string('calendar_view')->value(),
                'month' => request()->string('calendar_month')->value(),
                'orders' => (int) request()->boolean('calendar_orders', true),
                'bookings' => (int) request()->boolean('calendar_bookings', true),
            ]),
            'bookings' => route('admin.online-bookings.index', request()->only([
                'search', 'status', 'bookingType', 'branchId', 'urgentOnly', 'page', 'booking',
            ])),
            default => null,
        };
        $this->returnLabel = match ($from) {
            'calendar' => __('Back to Calendar'),
            'bookings' => __('Back to Booking Queue'),
            default => null,
        };
        if ($id = request()->integer('appointment')) {
            $this->selectAppointment($id);
        }
    }

    public function updating($property): void
    {
        if (in_array($property, ['search', 'date', 'status', 'branchId', 'appointmentTypeId', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function selectAppointment(int $appointmentId): void
    {
        $appointment = $this->baseAppointmentQuery()->findOrFail($appointmentId);
        $this->authorize('view', $appointment);

        $this->selectedAppointmentId = $appointment->id;
        $this->showDetails = true;
        $this->resetValidation();
        $this->actionNote = '';
        $this->rescheduleDate = $appointment->scheduled_start_at->copy()->addDay()->toDateString();
        $this->selectedSlot = '';
        $this->refreshSlots();
    }

    public function approve(ApproveAppointmentAction $action): void
    {
        $appointment = $this->selectedAppointmentOrFail();
        $this->authorize('approve', Appointment::class);
        $action->execute($appointment, auth()->id());
        session()->flash('success', 'Appointment approved.');
        $this->closeDetails();
    }

    public function decline(DeclineAppointmentAction $action): void
    {
        $this->validate(['actionNote' => ['required', 'string', 'max:1000']]);
        $appointment = $this->selectedAppointmentOrFail();
        $this->authorize('decline', Appointment::class);
        $action->execute($appointment, $this->actionNote, auth()->id());
        session()->flash('success', 'Appointment declined.');
        $this->closeDetails();
    }

    public function cancel(CancelAppointmentAction $action): void
    {
        $this->validate(['actionNote' => ['nullable', 'string', 'max:1000']]);
        $appointment = $this->selectedAppointmentOrFail();
        $this->authorize('cancel', Appointment::class);
        $action->execute($appointment, $this->actionNote ?: 'Appointment cancelled.', auth()->id());
        session()->flash('success', 'Appointment cancelled.');
        $this->closeDetails();
    }

    public function complete(): void
    {
        $appointment = $this->selectedAppointmentOrFail();
        $this->authorize('complete', Appointment::class);
        $old = $appointment->status;
        $appointment->forceFill(['status' => 'completed'])->save();
        $appointment->statusHistories()->create([
            'old_status' => $old,
            'new_status' => 'completed',
            'changed_by' => auth()->id(),
            'note' => 'Appointment completed.',
        ]);
        session()->flash('success', 'Appointment marked completed.');
        $this->closeDetails();
    }

    public function updatedRescheduleDate(): void
    {
        $this->selectedSlot = '';
        $this->refreshSlots();
    }

    public function refreshSlots(): void
    {
        $appointment = $this->selectedAppointment();
        if (! $appointment || ! $this->rescheduleDate || ! auth()->user()->can('appointments.reschedule')
            || ! in_array($appointment->status, Appointment::BLOCKING_STATUSES, true)) {
            $this->availableSlots = [];
            return;
        }

        $this->availableSlots = app(AppointmentAvailabilityService::class)
            ->slots($appointment->branch_id, $appointment->appointment_type_id, $this->rescheduleDate, null, $appointment->id)
            ->where('available', true)
            ->values()
            ->all();
    }

    public function reschedule(RescheduleAppointmentAction $action): void
    {
        $appointment = $this->selectedAppointmentOrFail();
        $this->authorize('reschedule', Appointment::class);
        $this->validate([
            'rescheduleDate' => ['required', 'date', 'after_or_equal:today'],
            'selectedSlot' => ['required', 'string'],
            'actionNote' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->refreshSlots();
        $slot = collect($this->availableSlots)->firstWhere('start_at', $this->selectedSlot);
        try {
            if (! $slot) {
                throw ValidationException::withMessages(['selectedSlot' => __('That time is no longer available.')]);
            }
            $action->execute($appointment, $slot['start_at'], $slot['end_at'], $this->actionNote ?: null, auth()->id());
        } catch (ValidationException $exception) {
            if (! isset($exception->errors()['selectedSlot']) && ! isset($exception->errors()['rescheduleStartAt'])) {
                throw $exception;
            }

            $this->selectedSlot = '';
            $this->refreshSlots();
            $this->addError('selectedSlot', __('That time is no longer available. Choose another time.'));

            return;
        }
        session()->flash('success', 'Appointment rescheduled.');
        $this->closeDetails();
    }

    public function closeDetails(): void
    {
        $this->reset(['showDetails', 'selectedAppointmentId', 'actionNote', 'selectedSlot', 'availableSlots']);
        $this->resetValidation();
    }

    public function reviewCustomerReschedule(int $requestId, bool $approve, RescheduleAppointmentAction $action): void
    {
        $appointment = $this->selectedAppointmentOrFail();
        $this->authorize('reschedule', Appointment::class);
        \Illuminate\Support\Facades\DB::transaction(function () use ($requestId, $approve, $action, $appointment): void {
            $current = $this->baseAppointmentQuery()->lockForUpdate()->findOrFail($appointment->id);
            $change = \App\Models\AppointmentRescheduleRequest::where('appointment_id', $current->id)
                ->where('requested_by_type', 'customer')->where('requested_by_id', $current->customer_id)->lockForUpdate()->findOrFail($requestId);
            if ($change->status !== 'pending') {
                return;
            }
            if ($approve) {
                $version = app(\App\Services\WhatsApp\CustomerMessageActions::class)->version($current);
                $valid = \App\Models\CustomerMessageAction::query()->where('branch_id', $current->branch_id)
                    ->where('subject_id', $current->id)->where('action', 'fitting')->where('subject_version', $version)
                    ->where('customer_id', $current->customer_id)->where('response->request_id', $change->id)->exists();
                if (! $valid || ! in_array($current->status, Appointment::SCHEDULED_STATUSES, true) || ! $change->requested_start_at->isFuture()) {
                    throw ValidationException::withMessages(['rescheduleStartAt' => __('This request no longer matches the current fitting.')]);
                }
                $action->execute($current, $change->requested_start_at->toIso8601String(), $change->requested_end_at->toIso8601String(), userId: auth()->id());
            }
            $change->update([
                'status' => $approve ? 'approved' : 'declined',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
        }, attempts: 3);
        session()->flash('success', $approve ? __('Reschedule approved.') : __('Reschedule declined.'));
    }

    public function updatedShowDetails(bool $open): void
    {
        if (! $open) {
            $this->closeDetails();
        }
    }

    public function render()
    {
        $appointments = $this->appointmentQuery()
            ->with(['type', 'branch', 'booking'])
            ->orderBy('scheduled_start_at')
            ->paginate($this->perPage);

        $selected = $this->selectedAppointment();
        $responses = $selected ? \App\Models\CustomerMessageAction::query()->where('action', 'fitting')
            ->where('branch_id', $selected->branch_id)->where('customer_id', $selected->customer_id)
            ->where('subject_id', $selected->id)->whereNotNull('responded_at')->latest('responded_at')->get() : collect();

        return view('livewire.appointments.index', [
            'appointments' => $appointments,
            'selectedAppointment' => $selected,
            'fittingConfirmed' => $selected && $responses->contains(fn ($response) => $response->subject_version === app(\App\Services\WhatsApp\CustomerMessageActions::class)->version($selected)
                && data_get($response->response, 'choice') === 'confirm'),
            'customerReschedules' => $selected ? \App\Models\AppointmentRescheduleRequest::where('appointment_id', $selected->id)
                ->where('requested_by_type', 'customer')->where('requested_by_id', $selected->customer_id)
                ->where('status', 'pending')->orderBy('id')->get() : collect(),
            'branches' => Branch::query()->active()
                ->when(! auth()->user()->isGlobalAdmin(), fn ($query) => $query->whereKey(auth()->user()->branch_id))
                ->orderBy('name')->get(['id', 'name']),
            'timezone' => AppointmentAvailabilityService::DEFAULT_TIMEZONE,
            'types' => AppointmentType::query()->orderBy('sort_order')->get(['id', 'name']),
            'statuses' => ['requested', 'pending_approval', 'confirmed', 'declined', 'reschedule_requested', 'rescheduled', 'cancelled', 'completed', 'no_show'],
        ])->title(__('Appointments'));
    }

    protected function selectedAppointmentOrFail(): Appointment
    {
        return $this->selectedAppointment() ?? abort(404);
    }

    protected function selectedAppointment(): ?Appointment
    {
        if (! $this->selectedAppointmentId) {
            return null;
        }

        return $this->baseAppointmentQuery()
            ->with(['type', 'branch', 'booking', 'statusHistories'])
            ->find($this->selectedAppointmentId);
    }

    protected function appointmentQuery()
    {
        return $this->baseAppointmentQuery()
            ->when($this->search !== '', fn ($query) => $query->where(function ($search) {
                $search->where('appointment_number', 'like', "%{$this->search}%")
                    ->orWhere('customer_name', 'like', "%{$this->search}%")
                    ->orWhere('customer_phone', 'like', "%{$this->search}%");
            }))
            ->when($this->date !== '', fn ($query) => $query->whereDate('scheduled_start_at', $this->date))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->branchId, fn ($query) => $query->where('branch_id', $this->branchId))
            ->when($this->appointmentTypeId, fn ($query) => $query->where('appointment_type_id', $this->appointmentTypeId));
    }

    protected function baseAppointmentQuery()
    {
        $user = auth()->user();

        return Appointment::query()
            ->when(! $user?->isGlobalAdmin(), fn ($query) => $query->where(function ($branch) use ($user) {
                $branch->whereNull('branch_id')->orWhere('branch_id', $user?->branch_id);
            }));
    }
}
