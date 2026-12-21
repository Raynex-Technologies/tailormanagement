<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'inventory_item_id',
        'inventory_stock_unit_id',
        'inventory_item_variant_id',
        'variation_description',
        'sku',
        'item_name',
        'qty_ordered',
        'qty_received',
        'unit_cost',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'qty_ordered' => 'decimal:2',
            'qty_received' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function getSelectionWarningAttribute(): ?string
    {
        if ($this->inventory_stock_unit_id) {
            return $this->stockUnit && app(\App\Services\Inventory\StockUnitResolver::class)->isSellable($this->stockUnit) ? null : 'Requires attention';
        }

        return $this->inventoryItem?->variant_mode === 'variants' ? 'Requires attention: historical selection needs review' : null;
    }

    public function stockUnit(): BelongsTo
    {
        return $this->belongsTo(InventoryStockUnit::class, 'inventory_stock_unit_id');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    /**
     * Get pending quantity to receive.
     */
    public function getPendingQtyAttribute(): float
    {
        return BigDecimal::of($this->qty_ordered ?? '0')->minus($this->qty_received ?? '0')->toFloat();
    }
}
