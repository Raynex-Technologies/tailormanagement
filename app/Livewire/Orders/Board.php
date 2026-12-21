<?php

namespace App\Livewire\Orders;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app.sidebar')]
#[Title('Order Board')]
class Board extends Component
{
    private const BOARD_STATUSES = [
        OrderStatus::New,
        OrderStatus::InProgress,
        OrderStatus::Ready,
    ];

    #[Url]
    public string $search = '';

    public int $perColumn = 10;

    public int $newOffset = 0;

    public int $inProgressOffset = 0;

    public int $readyOffset = 0;

    public function updatedSearch(): void
    {
        $this->resetOffsets();
    }

    public function resetOffsets(): void
    {
        $this->newOffset = 0;
        $this->inProgressOffset = 0;
        $this->readyOffset = 0;
    }

    public function loadMoreNew(): void
    {
        $this->newOffset += $this->perColumn;
    }

    public function loadMoreInProgress(): void
    {
        $this->inProgressOffset += $this->perColumn;
    }

    public function loadMoreReady(): void
    {
        $this->readyOffset += $this->perColumn;
    }

    public function markCompleted(int $orderId): void
    {
        $order = Order::query()->find($orderId);

        if (! $order) {
            $this->pushToast('danger', 'Order not found.');

            return;
        }

        try {
            if (! $this->transitionOrderStatus($order, OrderStatus::Completed, 'markCompleted')) {
                return;
            }

            $this->pushToast('success', "Order {$order->order_no} marked as completed.");
        } catch (Throwable $exception) {
            report($exception);
            $this->pushToast('danger', 'Unable to mark order as completed.');
        }
    }

    public function moveOrder(int $orderId, string $targetStatus): void
    {
        $order = Order::query()->find($orderId);

        if (! $order) {
            $this->pushToast('danger', 'Order not found.');

            return;
        }

        $newStatus = OrderStatus::tryFrom($targetStatus);

        if (! $newStatus || ! in_array($newStatus, self::BOARD_STATUSES, true)) {
            $this->pushToast('danger', 'Invalid destination column.');

            return;
        }

        try {
            if (! $this->transitionOrderStatus($order, $newStatus, 'changeStatus')) {
                return;
            }

            $this->pushToast('success', __('Order :order moved to :stage.', ['order' => $order->order_no, 'stage' => $newStatus->label()]));
        } catch (AuthorizationException) {
            $this->pushToast('danger', __('You cannot move this order.'));
        } catch (Throwable $exception) {
            report($exception);
            $this->pushToast('danger', 'Unable to move this order.');
        }
    }

    protected function getOrdersQuery()
    {
        $user = auth()->user();

        $query = Order::query()
            ->with(['customer', 'lines:id,order_id,item_name,wearer_name_snapshot,assigned_tailor_id'])
            ->when($user->can('orders.view_financials'), fn ($query) => $query->withSum('payments', 'amount'))
            ->search($this->search);

        // For tailors, show only their assigned orders
        if ($user->hasRole('tailor')) {
            $query->forTailor($user->id);
        }

        return $query;
    }

    public function render()
    {
        // Get counts for each column
        $baseQuery = $this->getOrdersQuery();

        // New Orders
        $newOrdersQuery = (clone $baseQuery)->newOrders();
        $newCount = $newOrdersQuery->count();
        $newOrders = $newOrdersQuery->latest()->limit($this->perColumn + $this->newOffset)->get();

        // In Progress Orders
        $inProgressQuery = (clone $baseQuery)->inProgressGroup();
        $inProgressCount = $inProgressQuery->count();
        $inProgressOrders = $inProgressQuery->latest()->limit($this->perColumn + $this->inProgressOffset)->get();

        // Ready Orders
        $readyQuery = (clone $baseQuery)->readyGroup();
        $readyCount = $readyQuery->count();
        $readyOrders = $readyQuery->latest()->limit($this->perColumn + $this->readyOffset)->get();

        return view('livewire.orders.board', [
            'boardStatuses' => self::BOARD_STATUSES,
            'newOrders' => $newOrders,
            'newCount' => $newCount,
            'newHasMore' => $newCount > count($newOrders),
            'inProgressOrders' => $inProgressOrders,
            'inProgressCount' => $inProgressCount,
            'inProgressHasMore' => $inProgressCount > count($inProgressOrders),
            'readyOrders' => $readyOrders,
            'readyCount' => $readyCount,
            'readyHasMore' => $readyCount > count($readyOrders),
        ]);
    }

    protected function transitionOrderStatus(Order $order, OrderStatus $newStatus, string $ability): bool
    {
        return DB::transaction(function () use ($order, $newStatus, $ability): bool {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            $this->authorize('view', $current);
            $this->authorize($ability, $current);

            if ($current->status === $newStatus) {
                $this->pushToast('warning', __('Order is already in that column.'));

                return false;
            }

            if (! $current->canTransitionTo($newStatus)) {
                $this->pushToast('danger', __('Invalid status transition.'));

                return false;
            }

            $oldStatus = $current->status;
            $actor = auth()->user();
            $current->update(['status' => $newStatus]);
            DB::afterCommit(fn () => event(new OrderStatusChanged($current, $oldStatus, $newStatus, $actor)));

            return true;
        });
    }

    protected function pushToast(string $variant, string $text): void
    {
        $this->dispatch('board-toast', variant: $variant, text: $text);
    }
}
