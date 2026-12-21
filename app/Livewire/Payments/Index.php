<?php

namespace App\Livewire\Payments;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Services\Orders\OrderPaymentCorrectionService;
use App\Support\Livewire\NormalizesMoneyInputs;
use App\Support\PaymentPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app.sidebar')]
#[Title('Payments')]
class Index extends Component
{
    use NormalizesMoneyInputs;
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $branchFilter = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    #[Url]
    public bool $includeVoided = false;

    public int $perPage = 15;

    public bool $showEditAmountModal = false;

    #[Locked]
    public ?int $editingPaymentId = null;

    #[Locked]
    public int $editingVersion = 0;

    #[Locked]
    public string $originalAmount = '';

    #[Locked]
    public string $editingOrderNo = '';

    #[Locked]
    public bool $voidingPayment = false;

    public ?string $editingAmount = null;

    public string $correctionReason = '';

    public bool $showHistoryModal = false;

    #[Locked]
    public ?int $historyPaymentId = null;

    protected string $paginationTheme = 'tailwind';

    protected function rules(): array
    {
        return [
            'editingAmount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'],
            'correctionReason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can('payments.view'), 403);

        if ($this->search === '' && $this->dateFrom === '') {
            $this->dateFrom = now()->startOfMonth()->toDateString();
        }

        if ($this->search === '' && $this->dateTo === '') {
            $this->dateTo = now()->endOfMonth()->toDateString();
        }

        if (! auth()->user()->isGlobalAdmin()) {
            $this->branchFilter = (string) auth()->user()->branch_id;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedBranchFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedIncludeVoided(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->endOfMonth()->toDateString();
        $this->includeVoided = false;

        if (auth()->user()->isGlobalAdmin()) {
            $this->branchFilter = '';
        } else {
            $this->branchFilter = (string) auth()->user()->branch_id;
        }

        $this->resetPage();
    }

    public function openEditAmountModal(int $paymentId): void
    {
        abort_unless($this->canEditAmounts(), 403);

        $this->openCorrectionModal($paymentId, false);
    }

    public function openVoidPaymentModal(int $paymentId): void
    {
        abort_unless(PaymentPermissions::canVoid(auth()->user()), 403);

        $this->openCorrectionModal($paymentId, true);
    }

    private function openCorrectionModal(int $paymentId, bool $void): void
    {
        $payment = $this->paymentActionQuery()->with('order:id,order_no')->findOrFail($paymentId);

        if ($payment->isGatewayLinked()) {
            throw ValidationException::withMessages(['payment' => 'Gateway-linked payments cannot be corrected or voided manually.']);
        }

        $this->editingPaymentId = $payment->id;
        $this->editingVersion = $payment->correction_version;
        $this->originalAmount = $payment->amount;
        $this->editingOrderNo = $payment->order?->order_no ?? '';
        $this->editingAmount = $payment->amount;
        $this->voidingPayment = $void;
        $this->correctionReason = '';
        $this->resetValidation();
        $this->showEditAmountModal = true;
    }

    public function updateAmount(): void
    {
        $this->normalizeMoneyInputs();
        abort_unless($this->canEditAmounts(), 403);

        $this->correctionReason = trim($this->correctionReason);
        $this->validate();

        $this->runCorrection(fn () => app(OrderPaymentCorrectionService::class)->correct(
            $this->editingPaymentId ?? 0,
            ['amount' => $this->editingAmount, 'reason' => $this->correctionReason],
            $this->editingVersion,
            auth()->user(),
        ));
    }

    public function voidPayment(): void
    {
        abort_unless(PaymentPermissions::canVoid(auth()->user()), 403);

        $this->correctionReason = trim($this->correctionReason);
        $this->validateOnly('correctionReason');

        $this->runCorrection(fn () => app(OrderPaymentCorrectionService::class)->void(
            $this->editingPaymentId ?? 0,
            $this->correctionReason,
            $this->editingVersion,
            auth()->user(),
        ));
    }

    private function runCorrection(callable $operation): void
    {
        try {
            $operation();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())
                ->mapWithKeys(fn ($messages, $field) => [match ($field) {
                    'amount' => 'editingAmount',
                    'reason' => 'correctionReason',
                    default => $field,
                } => $messages])->all());
        }

        $this->showEditAmountModal = false;
        $this->editingPaymentId = null;
        $this->editingAmount = null;
        $this->correctionReason = '';

        session()->flash('success', 'Payment correction saved. The balance and correction history have been updated.');
    }

    public function openHistoryModal(int $paymentId): void
    {
        abort_unless(auth()->user()->can(PaymentPermissions::VIEW), 403);

        $this->paymentActionQuery()->withTrashed()->findOrFail($paymentId);
        $this->historyPaymentId = $paymentId;
        $this->showHistoryModal = true;
    }

    protected function canEditAmounts(): bool
    {
        return PaymentPermissions::canCorrect(auth()->user());
    }

    protected function basePaymentsQuery(): Builder
    {
        $query = OrderPayment::query()
            ->withCount('corrections')
            ->with(['branch:id,name', 'order:id,order_no,customer_id', 'order.customer:id,name', 'receiver:id,name', 'paymentMethod:id,name']);

        if (! auth()->user()->isGlobalAdmin()) {
            $query->where('order_payments.branch_id', auth()->user()->branch_id ?? 0);
        }

        if ($this->includeVoided) {
            $query->withTrashed()->where(fn (Builder $query) => $query
                ->whereNull('order_payments.deleted_at')->orWhere('order_payments.status', 'voided'));
        }

        if ($this->search !== '') {
            $search = trim($this->search);
            $query->where(function (Builder $query) use ($search) {
                $query->where('order_payments.reference', 'like', "%{$search}%")
                    ->orWhereHas('order', fn (Builder $orderQuery) => $orderQuery->where('order_no', 'like', "%{$search}%"));
            });
        }

        if ($this->dateFrom !== '') {
            $query->whereDate('paid_at', '>=', $this->dateFrom);
        }

        if ($this->dateTo !== '') {
            $query->whereDate('paid_at', '<=', $this->dateTo);
        }

        if (auth()->user()->isGlobalAdmin() && $this->branchFilter !== '') {
            $query->where('order_payments.branch_id', (int) $this->branchFilter);
        }

        return $query;
    }

    protected function paymentActionQuery(): Builder
    {
        return app(OrderPaymentCorrectionService::class)->queryForActor(auth()->user());
    }

    protected function matchingOrder(): ?Order
    {
        $search = trim($this->search);
        $actor = auth()->user();

        if ($search === '' || ! $actor->can('orders.view_financials')) {
            return null;
        }

        $order = Order::query()
            ->when(! $actor->isGlobalAdmin(), fn (Builder $query) => $query->where('branch_id', $actor->branch_id ?? 0))
            ->when($actor->isGlobalAdmin() && $this->branchFilter !== '', fn (Builder $query) => $query->where('branch_id', (int) $this->branchFilter))
            ->where('order_no', $search)
            ->withSum('payments', 'amount')
            ->first();

        return $order && $actor->can('viewFinancials', $order) && $actor->can('viewPayments', $order)
            ? $order
            : null;
    }

    public function render()
    {
        abort_unless(auth()->user()->can(PaymentPermissions::VIEW), 403);

        $paymentsQuery = $this->basePaymentsQuery();

        $stats = [
            'total_amount' => (float) (clone $paymentsQuery)->whereNull('order_payments.deleted_at')->sum('amount'),
            'total_count' => (int) (clone $paymentsQuery)->whereNull('order_payments.deleted_at')->count(),
        ];

        $payments = $paymentsQuery
            ->latest('paid_at')
            ->latest('id')
            ->paginate($this->perPage);

        $branches = auth()->user()->isGlobalAdmin()
            ? Branch::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.payments.index', [
            'payments' => $payments,
            'stats' => $stats,
            'branches' => $branches,
            'matchingOrder' => $this->matchingOrder(),
            'canEditAmounts' => $this->canEditAmounts(),
            'canVoidPayments' => PaymentPermissions::canVoid(auth()->user()),
            'historyPayment' => $this->showHistoryModal && $this->historyPaymentId
                ? $this->paymentActionQuery()->withTrashed()->with('corrections')->findOrFail($this->historyPaymentId)
                : null,
        ]);
    }
}
