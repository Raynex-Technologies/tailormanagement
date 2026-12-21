<?php

namespace App\Livewire\Procurement\Receiving;

use App\Models\PurchaseOrder;
use App\Services\Procurement\ReceivingService;
use App\Support\Livewire\NormalizesMoneyInputs;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app.sidebar')]
class Show extends Component
{
    use AuthorizesRequests;
    use NormalizesMoneyInputs;

    public PurchaseOrder $purchaseOrder;

    // Receiving form
    public array $receivingItems = [];

    public ?string $note = null;

    #[\Livewire\Attributes\Locked]
    public string $receiptOperationKey;

    public function mount(PurchaseOrder $purchaseOrder): void
    {
        $this->authorize('receive', $purchaseOrder);
        $this->purchaseOrder = $purchaseOrder->load([
            'supplier',
            'branch',
            'purchaseRequest',
            'items.inventoryItem', 'items.stockUnit',
            'goodsReceipts.items.inventoryItem', 'goodsReceipts.receiver',
        ]);

        $this->receiptOperationKey = (string) \Illuminate\Support\Str::uuid();
        // Initialize receiving items
        foreach ($this->purchaseOrder->items as $item) {
            $pendingQty = $item->pending_qty;
            $this->receivingItems[$item->id] = [
                'purchase_order_item_id' => $item->id,
                'qty_received' => $item->selection_warning ? 0 : max(0, $pendingQty),
                'unit_cost' => $item->unit_cost,
            ];
        }
    }

    public function receive(ReceivingService $service): void
    {
        $this->normalizeMoneyInputs();
        $this->authorize('receive', $this->purchaseOrder);

        $this->validate([
            'receivingItems' => ['required', 'array'],
            'receivingItems.*.purchase_order_item_id' => ['required', 'integer'],
            'receivingItems.*.qty_received' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'receivingItems.*.unit_cost' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        // Filter out items with zero qty
        $itemsToReceive = collect($this->receivingItems)
            ->filter(fn ($item) => ($item['qty_received'] ?? 0) > 0)
            ->values()
            ->toArray();

        if (empty($itemsToReceive)) {
            session()->flash('error', 'Please enter quantities to receive.');

            return;
        }

        try {
            $grn = $service->receive(
                $this->purchaseOrder,
                $itemsToReceive,
                auth()->user(),
                $this->note,
                $this->receiptOperationKey
            );

            session()->flash('success', "Goods Receipt {$grn->grn_no} created successfully.");

            // Redirect back to PO show page
            $this->redirect(route('procurement.pos.show', $this->purchaseOrder), navigate: true);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to receive goods: '.$e->getMessage());
        }
    }

    public function render()
    {
        $pendingLines = $this->purchaseOrder->items->filter(fn ($line) => $line->pending_qty > 0);
        $selectedLines = $pendingLines->filter(fn ($line) => (float) ($this->receivingItems[$line->id]['qty_received'] ?? 0) > 0);
        $partial = $pendingLines->contains(fn ($line) => (float) ($this->receivingItems[$line->id]['qty_received'] ?? 0) < $line->pending_qty);

        return view('livewire.procurement.receiving.show', [
            'selectedLineCount' => $selectedLines->count(),
            'partialReceipt' => $partial,
        ])->title("Receive: {$this->purchaseOrder->po_no}");
    }
}
