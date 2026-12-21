<?php

namespace App\Reports;

use App\Enums\InventoryTransactionType;
use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class InventoryReport
{
    public function __construct(protected array $filters = [])
    {
        $this->filters += [
            'date_from' => Carbon::now()->startOfMonth()->toDateString(),
            'date_to' => Carbon::now()->endOfMonth()->toDateString(),
        ];
    }

    public function summary(): array
    {
        $stock = $this->stockQuery();
        $movements = $this->movementQuery()
            ->whereHas('item', fn (Builder $items) => $this->filterItems($items));

        return [
            'stock_rows' => (clone $stock)->count(),
            'low_stock_count' => $stock->whereColumn('inventory_stocks.qty_on_hand', '<=', 'inventory_items.reorder_level')->count(),
            'receipts' => (clone $movements)->where('type', InventoryTransactionType::Receive)->count(),
            'issues' => $movements->where('type', InventoryTransactionType::Issue)->count(),
        ];
    }

    public function stockLevels(int $perPage = 15): LengthAwarePaginator
    {
        return $this->stockQuery()->paginate($perPage);
    }

    public function movementSummary(int $perPage = 15): LengthAwarePaginator
    {
        return $this->movementSummaryQuery()->paginate($perPage);
    }

    public function exportStockLevels(): array
    {
        $data = [['SKU', 'Item', 'Branch', 'Category', 'Unit', 'On Hand', 'Reserved', 'Reorder Level', 'Low Stock']];

        foreach ($this->stockQuery()->get() as $row) {
            $data[] = [
                $row->sku, $row->item_name, $row->branch_name, $row->category_name ?? '', $row->unit,
                $row->qty_on_hand, $row->qty_reserved, $row->reorder_level,
                $row->qty_on_hand <= $row->reorder_level ? 'Yes' : 'No',
            ];
        }

        return $data;
    }

    public function exportMovements(): array
    {
        $data = [['Item', 'SKU', 'Branch', 'Unit', 'From', 'To', 'Received', 'Issued', 'Returned', 'Adjusted']];

        foreach ($this->movementSummaryQuery()->get() as $row) {
            $data[] = [
                $row->name, $row->sku, $row->branch_name, $row->unit,
                $this->filters['date_from'] ?? '', $this->filters['date_to'] ?? '',
                $row->received_qty, $row->issued_qty, $row->returned_qty, $row->adjusted_qty,
            ];
        }

        return $data;
    }

    protected function stockQuery(): Builder
    {
        $query = InventoryStock::query()
            ->select([
                'inventory_stocks.*', 'inventory_items.name as item_name', 'inventory_items.unit',
                'inventory_items.reorder_level', 'inventory_categories.name as category_name', 'branches.name as branch_name',
            ])
            ->selectRaw('COALESCE(inventory_stock_units.sku, inventory_items.sku) AS sku')
            ->join('inventory_items', 'inventory_stocks.inventory_item_id', '=', 'inventory_items.id')
            ->join('branches', 'inventory_stocks.branch_id', '=', 'branches.id')
            ->leftJoin('inventory_stock_units', 'inventory_stocks.inventory_stock_unit_id', '=', 'inventory_stock_units.id')
            ->leftJoin('inventory_categories', 'inventory_items.inventory_category_id', '=', 'inventory_categories.id')
            ->when($this->filters['low_stock_only'] ?? false, fn ($stock) => $stock
                ->whereColumn('inventory_stocks.qty_on_hand', '<=', 'inventory_items.reorder_level'));

        return $this->filterItems($query, exactStockUnit: true)
            ->orderBy('inventory_items.name')->orderBy('inventory_stocks.id');
    }

    protected function movementSummaryQuery(): Builder
    {
        $movements = $this->movementQuery();
        $query = InventoryItem::query()
            ->select(['inventory_items.id', 'inventory_items.name', 'inventory_items.sku', 'inventory_items.unit', 'branches.name as branch_name'])
            ->join('branches', 'inventory_items.branch_id', '=', 'branches.id');

        foreach (InventoryTransactionType::cases() as $type) {
            $alias = match ($type) {
                InventoryTransactionType::Receive => 'received_qty',
                InventoryTransactionType::Issue => 'issued_qty',
                InventoryTransactionType::Adjust => 'adjusted_qty',
                InventoryTransactionType::Return => 'returned_qty',
            };

            $query->selectSub((clone $movements)->selectRaw('COALESCE(SUM(qty), 0)')
                ->whereColumn('inventory_transactions.inventory_item_id', 'inventory_items.id')
                ->where('type', $type), $alias);
        }

        $query->selectSub((clone $movements)->selectRaw('MAX(created_at)')
            ->whereColumn('inventory_transactions.inventory_item_id', 'inventory_items.id'), 'last_movement_at');

        return $this->filterItems($query)->orderBy('inventory_items.name')->orderBy('inventory_items.id');
    }

    protected function movementQuery(): Builder
    {
        return InventoryTransaction::query()
            ->when($this->filters['date_from'] ?? null, fn ($query, $from) => $query->whereDate('inventory_transactions.created_at', '>=', $from))
            ->when($this->filters['date_to'] ?? null, fn ($query, $to) => $query->whereDate('inventory_transactions.created_at', '<=', $to))
            ->when($this->filters['search'] ?? null, fn (Builder $query, string $term) => $query->where(fn (Builder $matches) => $matches
                ->whereHas('item', fn (Builder $items) => $items->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"))
                ->orWhereHas('stockUnit', fn (Builder $units) => $units->where('sku', 'like', "%{$term}%"))));
    }

    protected function filterItems(Builder $query, bool $exactStockUnit = false): Builder
    {
        $query->when($this->filters['category_id'] ?? null, fn ($items, $categoryId) => $items
            ->where('inventory_items.inventory_category_id', $categoryId));

        return $query->when($this->filters['search'] ?? null, function (Builder $items, string $term) use ($exactStockUnit) {
            $items->where(function (Builder $matches) use ($term, $exactStockUnit) {
                $matches->where('inventory_items.name', 'like', "%{$term}%")
                    ->orWhere('inventory_items.sku', 'like', "%{$term}%");

                if ($exactStockUnit) {
                    $matches->orWhere('inventory_stock_units.sku', 'like', "%{$term}%");
                } else {
                    $matches->orWhereHas('stockUnits', fn (Builder $units) => $units->where('sku', 'like', "%{$term}%"));
                }
            });
        });
    }
}
