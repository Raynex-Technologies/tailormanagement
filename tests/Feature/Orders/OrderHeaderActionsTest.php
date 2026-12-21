<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Livewire\Orders\Show;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SmsTemplate;
use App\Services\Sms\Templates\OrderSmsTemplates;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class OrderHeaderActionsTest extends TestCase
{
    public function test_header_actions_are_inside_the_menu_and_each_stage_has_its_icon(): void
    {
        $this->actingAsRole('admin');

        foreach (OrderStatus::cases() as $status) {
            $order = $this->order($status);
            $component = Livewire::test(Show::class, ['order' => $order])
                ->assertSeeHtml('data-order-stage="'.$status->value.'"');
            $document = new DOMDocument;
            @$document->loadHTML($component->html());
            $xpath = new DOMXPath($document);
            $header = '//header[@data-workspace-page-header]';

            $this->assertSame(1, $xpath->query($header.'//*[@role="img" and @aria-label="Order status: '.$status->label().'"]')->length);
            $this->assertStringNotContainsString('Billed to', $xpath->query($header)->item(0)->textContent);
            $this->assertStringNotContainsString('No promised date', $xpath->query($header)->item(0)->textContent);
            $this->assertStringNotContainsString('Payment:', $xpath->query($header)->item(0)->textContent);

            $change = $xpath->query($header.'//*[@*[name()="wire:click"]="openStatusModal"]');
            $this->assertSame(count($order->getNextStatuses()) > 0 ? 1 : 0, $change->length);
            $this->assertSame($change->length, $xpath->query($header.'//ui-menu//*[@*[name()="wire:click"]="openStatusModal"]')->length);
            $this->assertSame(1, $xpath->query($header.'//ui-menu//*[@*[name()="wire:click"]="openAssignTailorModal"]')->length);
        }
    }

    public function test_tailor_sees_the_status_icon_without_management_actions(): void
    {
        $tailor = $this->actingAsRole('tailor');
        $order = $this->order(OrderStatus::InProgress);
        $order->update(['assigned_tailor_id' => $tailor->id]);

        Livewire::test(Show::class, ['order' => $order])
            ->assertSeeHtml('data-order-stage="in_progress"')
            ->assertDontSee('More order actions')
            ->call('openStatusModal')->assertForbidden();
    }

    public function test_ready_and_delivered_keep_distinct_transitions_and_templates(): void
    {
        Event::fake([OrderStatusChanged::class]);
        $this->actingAsRole('admin');
        $order = $this->order(OrderStatus::Ready);
        $order->payments()->create(['branch_id' => $this->branch->id, 'amount' => 10000]);

        Livewire::test(Show::class, ['order' => $order])
            ->assertViewHas('nextStatuses', fn ($statuses) => $statuses->has('delivered'))
            ->call('openStatusModal')
            ->set('newStatus', 'delivered')
            ->call('changeStatus')
            ->assertHasNoErrors()
            ->assertSeeHtml('data-order-stage="delivered"');

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertNotSame(OrderStatus::Ready->icon(), OrderStatus::Delivered->icon());
        $this->assertSame('order_ready', OrderSmsTemplates::templateCodeForStatus('ready'));
        $this->assertSame('order_delivered', OrderSmsTemplates::templateCodeForStatus('delivered'));
        $this->assertArrayHasKey('order_ready', SmsTemplate::categoryLabels());
        $this->assertArrayHasKey('order_delivered', SmsTemplate::categoryLabels());
    }

    private function order(OrderStatus $status): Order
    {
        $customer = Customer::factory()->for($this->branch)->create();

        return Order::create([
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'status' => $status,
            'priority' => 'normal',
            'payment_status' => 'unpaid',
            'subtotal' => 10000,
            'total' => 10000,
        ]);
    }
}
