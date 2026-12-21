<?php

namespace App\Livewire\Inventory\Transactions;

use App\Enums\InventoryTransactionType;
use App\Models\GoodsReceipt;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\OrderStockRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app.sidebar')]
#[Title('Inventory Transactions')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $receipt = '';

    #[Url]
    public string $typeFilter = '';

    #[Url]
    public string $itemFilter = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    public int $perPage = 25;

    public function mount(): void
    {
        // Default to last 30 days if no date range set
        if ($this->receipt === '' && empty($this->dateFrom) && empty($this->dateTo)) {
            $this->dateFrom = now()->subDays(30)->format('Y-m-d');
            $this->dateTo = now()->format('Y-m-d');
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedItemFilter(): void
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

    public function clearFilters(): void
    {
        $this->reset(['search', 'receipt', 'typeFilter', 'itemFilter']);
        $this->dateFrom = now()->subDays(30)->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
        $this->resetPage();
    }

    public function render()
    {
        $search = trim($this->search);
        $baseQuery = InventoryTransaction::query()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereHas('item', fn (Builder $itemQuery) => $itemQuery->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
                ->orWhereHas('stockUnit', fn (Builder $unitQuery) => $unitQuery->where('sku', 'like', "%{$search}%"))))
            ->when($this->receipt !== '', fn (Builder $query) => $query
                ->whereHasMorph('reference', [GoodsReceipt::class], fn (Builder $receiptQuery) => $receiptQuery->where('grn_no', $this->receipt)))
            ->when($this->typeFilter, fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->itemFilter, fn ($q) => $q->where('inventory_item_id', $this->itemFilter))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->orderByDesc('created_at')->orderByDesc('id');

        $transactions = (clone $baseQuery)->with([
            'item', 'creator', 'branch', 'stockUnit.variant.selectedValues.option',
            'reference' => fn (MorphTo $reference) => $reference->morphWith([
                GoodsReceipt::class => ['purchaseOrder'],
                OrderStockRequest::class => ['order.lines'],
            ]),
        ])
            ->paginate($this->perPage);

        $transactionTypes = collect(InventoryTransactionType::cases())
            ->mapWithKeys(fn ($type) => [$type->value => $type->label()]);

        $items = InventoryItem::orderBy('name')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->id => "{$item->sku} - {$item->name}"]);

        $movementCounts = $baseQuery->reorder()
            ->selectRaw('type, COUNT(*) as movement_count')
            ->groupBy('type')->get()
            ->mapWithKeys(fn (InventoryTransaction $row) => [$row->type->value => (int) $row->movement_count]);

        return view('livewire.inventory.transactions.index', [
            'transactions' => $transactions,
            'transactionTypes' => $transactionTypes,
            'items' => $items,
            'movementCounts' => $movementCounts,
        ]);
    }

}
