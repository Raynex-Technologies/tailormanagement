<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Priority;
use App\Livewire\Orders\Board;
use App\Livewire\Orders\Form;
use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Customer;
use App\Models\MeasurementField;
use App\Models\Order;
use App\Services\Measurements\CustomerMeasurementProfileService;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionWorkspaceTest extends TestCase
{
    public function test_board_cards_show_the_payment_tone_for_each_payment_status(): void
    {
        $this->actingAsRole('branch_manager');
        $unpaid = $this->makeOrder();
        $paid = $this->makeOrder(['payment_status' => PaymentStatus::Paid]);
        $partial = $this->makeOrder(['payment_status' => PaymentStatus::Partial]);

        $html = Livewire::test(Board::class)->html();

        $this->assertMatchesRegularExpression('/data-board-order="'.$unpaid->id.'"\s+data-payment-tone="danger"/', $html);
        $this->assertMatchesRegularExpression('/data-board-order="'.$paid->id.'"\s+data-payment-tone="success"/', $html);
        $this->assertMatchesRegularExpression('/data-board-order="'.$partial->id.'"\s+data-payment-tone="warning"/', $html);
    }

    public function test_board_move_has_a_labeled_control_and_preserves_payment_and_priority(): void
    {
        $this->actingAsRole('branch_manager');
        Queue::fake();
        $order = $this->makeOrder();

        Livewire::test(Board::class)
            ->assertSee('Move to In Progress')
            ->assertSee('Balance:')
            ->call('moveOrder', $order->id, 'ready')
            ->assertDispatched('board-toast', variant: 'danger', text: 'Invalid status transition.');
        $this->assertSame(OrderStatus::New, $order->fresh()->status);

        Livewire::test(Board::class)
            ->call('moveOrder', $order->id, 'in_progress')
            ->assertDispatched('board-toast', variant: 'success', text: "Order {$order->order_no} moved to In Progress.")
            ->assertSee('Move to Ready')
            ->call('moveOrder', $order->id, 'in_progress')
            ->assertDispatched('board-toast', variant: 'warning', text: 'Order is already in that column.');

        $order->refresh();
        $this->assertSame(OrderStatus::InProgress, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(Priority::Urgent, $order->priority);
    }

    public function test_tailor_board_hides_financial_and_move_controls_and_other_branch_cannot_move_the_order(): void
    {
        $tailor = $this->actingAsRole('tailor');
        $order = $this->makeOrder(['assigned_tailor_id' => $tailor->id]);

        Livewire::test(Board::class)
            ->assertSee($order->order_no)
            ->assertDontSee('Move to In Progress')
            ->assertDontSee('Balance:')
            ->assertDontSeeHtml('data-payment-tone=')
            ->assertDontSeeHtml('draggable="true"')
            ->call('moveOrder', $order->id, 'in_progress')
            ->assertDispatched('board-toast', variant: 'danger', text: 'You cannot move this order.');

        $this->actingAsRole('branch_manager', $this->otherBranch);
        Livewire::test(Board::class)
            ->assertDontSee($order->order_no)
            ->call('moveOrder', $order->id, 'in_progress')
            ->assertDispatched('board-toast', variant: 'danger', text: 'Order not found.');

        $this->assertSame(OrderStatus::New, $order->fresh()->status);
    }

    public function test_selecting_a_revision_with_no_matching_garment_fields_keeps_the_fitting_draft(): void
    {
        $user = $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();
        $field = MeasurementField::query()->create([
            'name' => 'Waist', 'code' => 'STUDIO_WAIST', 'slug' => 'studio-waist',
            'unit' => 'cm', 'default_unit' => 'cm', 'is_global' => true, 'is_active' => true,
        ]);
        $profile = app(CustomerMeasurementProfileService::class)->createRevision($customer, [[
            'measurement_field_id' => $field->id, 'label' => 'Waist', 'value' => '88', 'unit' => 'cm',
        ]], [], now(), $user);

        Livewire::test(Form::class)
            ->call('selectCustomer', $customer->id)
            ->call('addLine')
            ->set('lines.0.item_name', 'Sample jacket')
            ->call('openMeasurementModal', 0)
            ->set('measurementDraft.measurement_profile_selection', (string) $profile->id)
            ->call('applySelectedDraftMeasurementProfile')
            ->assertHasErrors('measurementDraft.measurement_profile_selection')
            ->assertSet('measurementDraft.measurement_source_profile_id', null)
            ->assertSet('lines.0.item_name', 'Sample jacket')
            ->set('measurementDraft.measurement_field_selection', (string) $field->id)
            ->call('addDraftMeasurement')
            ->call('applySelectedDraftMeasurementProfile')
            ->assertHasNoErrors()
            ->assertSet('measurementDraft.measurements.0.value', '88.00')
            ->call('applyMeasurementModal')
            ->assertSet('lines.0.measurement_source_profile_id', $profile->id);
    }

    public function test_calendar_event_link_returns_to_the_same_day_and_filters(): void
    {
        $this->actingAsRole('branch_manager');
        $order = $this->makeOrder(['due_date' => '2026-12-21']);
        $calendarQuery = ['date' => '2026-12-21', 'view' => 'daily', 'orders' => 1, 'bookings' => 0];
        $orderUrl = route('orders.show', ['order' => $order, 'calendar' => $calendarQuery]);

        $this->get(route('calendar.index', $calendarQuery))
            ->assertOk()
            ->assertSee('Day agenda')
            ->assertSee($orderUrl);
        $this->get($orderUrl)
            ->assertOk()
            ->assertSee('Back to Calendar')
            ->assertSee(route('calendar.index', $calendarQuery));
    }

    public function test_calendar_agenda_shows_fittings_for_the_selected_branch_and_permission(): void
    {
        $this->actingAsRole('branch_manager');
        $type = AppointmentType::query()->create([
            'code' => 'studio-fittings', 'name' => 'Studio fitting', 'default_duration_minutes' => 30,
        ]);
        foreach ([[$this->branch, 'East fitting visitor'], [$this->otherBranch, 'West fitting visitor']] as [$branch, $name]) {
            Appointment::query()->create([
                'appointment_number' => 'APT-'.$branch->id,
                'branch_id' => $branch->id,
                'appointment_type_id' => $type->id,
                'scheduled_start_at' => '2026-12-21 10:30:00',
                'scheduled_end_at' => '2026-12-21 11:00:00',
                'status' => 'confirmed',
                'customer_name' => $name,
            ]);
        }

        $this->get(route('calendar.index', ['date' => '2026-12-21']))
            ->assertOk()
            ->assertSee('Studio fitting')
            ->assertSee('East fitting visitor')
            ->assertDontSee('West fitting visitor');

        $this->get(route('calendar.index', ['date' => '2026-12-21', 'bookings' => 0]))
            ->assertOk()
            ->assertDontSee('East fitting visitor');

        $this->actingAsRole('tailor');
        $this->get(route('calendar.index', ['date' => '2026-12-21']))
            ->assertOk()
            ->assertDontSee('East fitting visitor');
    }

    private function makeOrder(array $attributes = []): Order
    {
        $customer = Customer::factory()->for($this->branch)->create();

        return Order::query()->create(array_merge([
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Unpaid,
            'priority' => Priority::Urgent,
            'subtotal' => 90000,
            'discount' => 0,
            'total' => 90000,
        ], $attributes));
    }
}
