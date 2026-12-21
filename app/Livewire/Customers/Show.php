<?php

namespace App\Livewire\Customers;

use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\CustomerWearer;
use App\Models\Order;
use App\Models\OrderLine;
use App\Services\Measurements\CustomerMeasurementProfileService;
use App\Support\Customers\CustomerAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app.sidebar')]
class Show extends Component
{
    use AuthorizesRequests, WithPagination;

    public Customer $customer;

    #[Url(as: 'profile')]
    public ?int $wearerId = null;

    public bool $showWearerForm = false;

    #[Locked]
    public ?int $editingWearerId = null;

    public string $wearerName = '';

    public ?string $wearerRelationship = null;

    public int $ordersPerPage = 10;

    protected string $paginationTheme = 'tailwind';

    public function mount(Customer $customer): void
    {
        CustomerAccess::authorizeView($customer);

        $this->customer = $customer->load('branch');
    }

    public function updatingOrdersPerPage(): void
    {
        $this->resetPage('ordersPage');
    }

    public function saveWhatsAppConsent(string $phone, bool $service, bool $marketing): void
    {
        CustomerAccess::authorizeManage($this->customer);
        $this->customer = DB::transaction(function () use ($phone, $service, $marketing): Customer {
            $customer = Customer::query()->lockForUpdate()->findOrFail($this->customer->id);
            CustomerAccess::authorizeManage($customer);
            if ($customer->whatsapp_phone !== $phone || blank($phone)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['whatsappConsent' => __('The customer’s number changed. Reload this page before recording consent.')]);
            }
            $marketing = $service && $marketing;
            if ($service === (bool) $customer->whatsapp_opted_in_at && $marketing === (bool) $customer->whatsapp_marketing_opted_in_at) {
                return $customer->load('branch');
            }
            $customer->update([
                'whatsapp_opted_in_at' => $service ? ($customer->whatsapp_opted_in_at ?? now()) : null,
                'whatsapp_marketing_opted_in_at' => $marketing ? ($customer->whatsapp_marketing_opted_in_at ?? now()) : null,
            ]);
            DB::table('whatsapp_consent_changes')->insert([
                'branch_id' => $customer->branch_id,
                'customer_id' => $customer->id,
                'actor_id' => auth()->id(),
                'service' => $service,
                'marketing' => $marketing,
                'created_at' => now(),
            ]);

            return $customer->load('branch');
        });
        session()->flash('whatsappConsentSaved', __('WhatsApp preferences saved.'));
    }

    public function updatedWearerId(): void
    {
        CustomerAccess::authorizeView($this->customer);
        $this->selectedWearer();
        $this->resetPage('revisionsPage');
        $this->resetPage('garmentsPage');
    }

    public function openWearerForm(?int $wearerId = null): void
    {
        CustomerAccess::authorizeManage($this->customer);
        $wearer = $wearerId === null ? null : $this->editableWearer($wearerId);

        $this->resetValidation();
        $this->editingWearerId = $wearer?->id;
        $this->wearerName = $wearer?->name ?? '';
        $this->wearerRelationship = $wearer?->relationship;
        $this->showWearerForm = true;
    }

    public function saveWearer(): void
    {
        CustomerAccess::authorizeManage($this->customer);
        $this->wearerName = trim($this->wearerName);
        $validated = $this->validate([
            'wearerName' => ['required', 'string', 'max:255'],
            'wearerRelationship' => ['nullable', 'string', 'max:100'],
        ], attributes: ['wearerName' => __('name'), 'wearerRelationship' => __('relationship')]);

        $attributes = [
            'name' => $validated['wearerName'],
            'relationship' => trim((string) $validated['wearerRelationship']) ?: null,
        ];
        $wearer = DB::transaction(function () use ($attributes): CustomerWearer {
            if ($this->editingWearerId === null) {
                return $this->customer->wearers()->create($attributes);
            }

            $wearer = $this->editableWearer($this->editingWearerId, lock: true);
            $wearer->update($attributes);

            return $wearer;
        }, 3);

        $this->wearerId = $wearer->id;
        $this->showWearerForm = false;
        $this->resetPage('revisionsPage');
        $this->resetPage('garmentsPage');
        session()->flash('success', $this->editingWearerId === null ? __('Profile added.') : __('Profile updated.'));
        $this->editingWearerId = null;
    }

    public function archiveWearer(int $wearerId): void
    {
        CustomerAccess::authorizeManage($this->customer);
        DB::transaction(function () use ($wearerId): void {
            $this->editableWearer($wearerId, lock: true)->update(['archived_at' => now()]);
        }, 3);

        session()->flash('success', __('Profile archived.'));
    }

    private function selectedWearer(): ?CustomerWearer
    {
        if ($this->wearerId === null) {
            return null;
        }

        $wearer = $this->customer->wearers()->whereNull('is_personal')->find($this->wearerId);
        abort_unless($wearer, 404);

        return $wearer;
    }

    private function editableWearer(int $wearerId, bool $lock = false): CustomerWearer
    {
        $wearer = $this->customer->wearers()
            ->whereNull('is_personal')
            ->whereNull('archived_at')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->find($wearerId);
        abort_unless($wearer, 404);

        return $wearer;
    }

    public function render(CustomerMeasurementProfileService $profiles)
    {
        CustomerAccess::authorizeView($this->customer);
        $wearer = $this->selectedWearer();
        $ordersQuery = $this->customer->orders()
            ->with(['assignedTailor', 'creator'])
            ->orderByDesc('order_date')
            ->orderByDesc('created_at');

        $stats = [
            'total_orders' => (clone $ordersQuery)->count(),
            'completed_orders' => (clone $ordersQuery)->where('status', 'completed')->count(),
            'open_order_value' => (clone $ordersQuery)
                ->whereIn('payment_status', [PaymentStatus::Unpaid->value, PaymentStatus::Partial->value])
                ->sum('total'),
            'lifetime_value' => (clone $ordersQuery)->sum('total'),
        ];

        $orders = $ordersQuery->paginate($this->ordersPerPage, ['*'], 'ordersPage');
        $currentMeasurementProfile = $profiles->currentFor($this->customer, $wearer);
        $measurementHistory = $profiles->revisionsFor($this->customer, $wearer)
            ->where('lineage_uuid', $currentMeasurementProfile?->lineage_uuid)
            ->with('recordedBy')
            ->orderByDesc('revision')
            ->simplePaginate(8, ['*'], 'revisionsPage');
        $garmentHistory = $this->garmentHistory($wearer ?? $this->customer->personalWearer()->first());

        return view('livewire.customers.show', [
            'orders' => $orders,
            'stats' => $stats,
            'currentMeasurementProfile' => $currentMeasurementProfile,
            'measurementHistory' => $measurementHistory,
            'garmentHistory' => $garmentHistory,
            'wearer' => $wearer,
            'wearers' => $this->customer->wearers()->whereNull('is_personal')
                ->orderByRaw('archived_at IS NOT NULL')->orderBy('name')->orderBy('id')->get(),
            'canUpdate' => auth()->user()?->can('customers.update') ?? false,
        ])->title("Customer: {$this->customer->name}");
    }

    private function garmentHistory(?CustomerWearer $wearer): ?\Illuminate\Contracts\Pagination\Paginator
    {
        $user = auth()->user();
        if (! $wearer || ! $user?->can('orders.view')) {
            return null;
        }

        return OrderLine::query()->withTrashed()
            ->whereHas('order', fn ($orders) => $orders->where('customer_id', $this->customer->id)
                ->when($user->hasRole('tailor'), fn ($query) => $query->forTailor($user->id)))
            ->where(fn ($lines) => $lines->where('customer_wearer_id', $wearer->id)
                ->orWhereHas('earlierWearerMeasurements', fn ($measurements) => $measurements->where('customer_wearer_id', $wearer->id)))
            ->with('order:id,order_no,order_date')
            ->orderByDesc(Order::select('order_date')->whereColumn('orders.id', 'order_lines.order_id'))
            ->orderByDesc('id')
            ->simplePaginate(8, ['*'], 'garmentsPage');
    }
}
