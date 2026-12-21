<?php

namespace Tests\Feature\WhatsApp;

use App\Contracts\WhatsAppProvider;
use App\Enums\OrderStatus;
use App\Jobs\SendWhatsappMessage;
use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\OfficeAvailabilityWindow;
use App\Models\Customer;
use App\Models\CustomerMessageAction;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\User;
use App\Models\WhatsappIntegration;
use App\Services\WhatsApp\CustomerMessageActions;
use App\Services\WhatsApp\Templates\WhatsappTemplateService;
use App\Services\WhatsApp\WhatsAppPhoneNormalizer;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CustomerMessageActionTest extends TestCase
{
    public function test_link_is_scoped_and_confirmation_is_idempotent_across_two_messages(): void
    {
        [$customer, $order] = $this->order();
        $first = $this->issue('collection', $customer, $order);
        $second = $this->issue('collection', $customer, $order);
        $this->get(route('message-actions.show', $first))->assertOk()->assertSee('Confirm I will collect it')
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post(route('message-actions.respond', $first))->assertRedirect(route('message-actions.show', $first));
        $this->post(route('message-actions.respond', $second))->assertRedirect();
        $this->assertSame(1, CustomerMessageAction::query()->whereNotNull('responded_at')->count());
        $this->assertSame(OrderStatus::Ready, $order->fresh()->status);
        $this->get(route('message-actions.show', str_repeat('x', 48)))->assertNotFound();
        $this->actingAs(User::factory()->forBranch($this->otherBranch)->create());
        $this->get(route('message-actions.show', $first))->assertNotFound();
        auth()->logout();
        $customer->update(['whatsapp_opted_in_at' => null]);
        $customer->update(['whatsapp_opted_in_at' => now()]);
        $this->get(route('message-actions.show', $first))->assertNotFound();
    }

    public function test_invoice_pdf_and_exact_receipt_expire_and_revoke(): void
    {
        [$customer, $order] = $this->order();
        $order->invoice()->firstOrFail()->update(['invoice_no' => 'COM03-PDF', 'total' => 3000]);
        $payment = OrderPayment::create(['branch_id' => $order->branch_id, 'order_id' => $order->id, 'amount' => 1000, 'paid_at' => now()]);
        $invoiceToken = $this->issue('invoice', $customer, $order);
        $receiptToken = $this->issue('receipt', $customer, $order, ['_order_payment_id' => $payment->id]);
        $this->get(route('message-actions.show', $invoiceToken))->assertOk()->assertSee('COM03-PDF');
        $this->get(route('message-actions.show', [$invoiceToken, 'download' => 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('message-actions.show', [$receiptToken, 'download' => 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $payment->update(['status' => 'voided']);
        $this->get(route('message-actions.show', $receiptToken))->assertNotFound();
        $this->travel(8)->days();
        $this->get(route('message-actions.show', $invoiceToken))->assertNotFound();
    }

    public function test_approved_url_button_uses_the_twilio_content_variable_for_the_actual_action(): void
    {
        Queue::fake();
        Http::preventStrayRequests();
        config(['app.url' => 'https://tailor.example.test']);
        [$customer, $order] = $this->order();
        $integration = WhatsappIntegration::forBranch($order->branch_id);
        $integration->update(['enabled' => true, 'twilio_account_sid' => 'AC'.str_repeat('a', 32), 'twilio_auth_token' => 'test', 'twilio_from' => '+255700000099']);
        $templates = app(WhatsappTemplateService::class);
        $template = $templates->saveDraft($integration, [
            'name' => 'collection_action', 'category' => 'UTILITY', 'language' => 'en',
            'components' => [['type' => 'BODY', 'text' => 'Your order is ready.'], ['type' => 'CUSTOMER_ACTION', 'action' => 'collection']],
        ]);
        $this->actingAsRole('admin');
        \Livewire\Livewire::test(\App\Livewire\WhatsApp\Templates\Builder::class, ['template' => $template->id])
            ->assertSet('customerAction', 'collection')
            ->set('language', 'sw')->assertSee('Thibitisha Kuchukua')
            ->assertSee(route('message-actions.example'));
        auth()->logout();
        $this->get(route('message-actions.example'))->assertOk()->assertSee('Customer message preview');
        $sid = 'HX'.str_repeat('a', 32);
        Http::fake([
            '*/Content' => Http::response(['sid' => $sid], 201),
            '*/ApprovalRequests' => Http::response(['whatsapp' => ['status' => 'approved']]),
            '*/Messages.json' => Http::response(['sid' => 'SM'.str_repeat('a', 32)], 201),
        ]);
        $this->assertTrue($templates->validate($template)->valid());
        $this->assertTrue($templates->submit($template->fresh())['success']);
        Http::assertSent(fn ($request) => data_get($request->data(), 'types.twilio/call-to-action.actions.0.url') === 'https://tailor.example.test/message-actions/{{1}}');
        $integration->forceFill(['notification_routes' => ['order_ready' => ['mode' => 'whatsapp', 'template_id' => $template->id]]])->save();
        $queued = app(WhatsAppService::class)->queueTemplate($order->branch_id, $customer->phone, $template->fresh(), [], $customer->id, $order, ['notification_code' => 'order_ready']);
        $this->assertTrue($queued['success']);
        $job = new SendWhatsappMessage($queued['message_id']);
        $job->handle(app(WhatsAppProvider::class), app(WhatsAppPhoneNormalizer::class));
        $outbound = Http::recorded()->first(fn ($pair) => str_ends_with($pair[0]->url(), '/Messages.json'));
        $token = json_decode($outbound[0]['ContentVariables'], true)[1];
        $this->get(route('message-actions.show', $token))->assertOk()->assertSee($order->order_no);
    }

    public function test_feedback_and_fitting_use_current_business_state(): void
    {
        [$customer, $order] = $this->order();
        $order->update(['status' => OrderStatus::Completed]);
        $feedback = $this->issue('feedback', $customer, $order);
        $this->post(route('message-actions.respond', $feedback), ['rating' => 5, 'comment' => 'Great fit'])->assertRedirect();
        $this->get(route('message-actions.show', $feedback))->assertOk()->assertSee('feedback has been recorded');

        $type = AppointmentType::query()->create([
            'code' => 'test-fitting', 'name' => 'Fitting', 'default_duration_minutes' => 30,
            'is_active' => true, 'is_public' => true,
        ]);
        $date = today()->addDays(2);
        OfficeAvailabilityWindow::query()->create([
            'branch_id' => $order->branch_id, 'appointment_type_id' => $type->id, 'day_of_week' => $date->dayOfWeekIso,
            'start_time' => '09:00', 'end_time' => '11:00', 'slot_interval_minutes' => 30, 'capacity' => 1, 'is_active' => true,
        ]);
        $appointment = Appointment::query()->create([
            'appointment_number' => 'COM03-FIT', 'branch_id' => $order->branch_id, 'customer_id' => $customer->id,
            'appointment_type_id' => $type->id, 'status' => 'confirmed',
            'scheduled_start_at' => $date->copy()->setHour(10), 'scheduled_end_at' => $date->copy()->setTime(10, 30),
        ]);
        $link = app(CustomerMessageActions::class)->issue('fitting', $order->branch_id, $customer->id, $customer->phone, $appointment, []);
        $this->get(route('message-actions.show', [$link, 'date' => $date->toDateString()]))->assertOk()->assertSee('09:00');
        $response = ['choice' => 'reschedule', 'date' => $date->toDateString(), 'slot' => $date->copy()->setHour(9)->toIso8601String()];
        $this->post(route('message-actions.respond', $link), $response)->assertRedirect();
        $this->post(route('message-actions.respond', $link), $response)->assertRedirect();
        $this->assertDatabaseCount('appointment_reschedule_requests', 1);
        $this->assertSame('10:00', $appointment->fresh()->scheduled_start_at->format('H:i'));
        $this->actingAsRole('admin');
        \Livewire\Livewire::test(\App\Livewire\Appointments\Index::class)
            ->call('selectAppointment', $appointment->id)
            ->assertSee('Customer requested')
            ->call('reviewCustomerReschedule', \App\Models\AppointmentRescheduleRequest::sole()->id, true)
            ->assertHasNoErrors();
        $this->assertSame('09:00', $appointment->fresh()->scheduled_start_at->format('H:i'));
        auth()->logout();
        $this->get(route('message-actions.show', $link))->assertNotFound();
    }

    public function test_pay_now_links_to_existing_owner_checkout_only_when_enabled(): void
    {
        [$customer, $order] = $this->order();
        $customer->update(['user_id' => User::factory()->forBranch($this->branch)->create()->id]);
        $order->update(['order_type' => 'tailoring', 'total' => 10000, 'subtotal' => 10000]);
        $actions = app(CustomerMessageActions::class);
        $this->assertNull($actions->issue('pay', $order->branch_id, $customer->id, $customer->phone, $order, []));

        config(['modules.storefront.enabled' => true]);
        \App\Models\BusinessSetting::instance()->update(['custom_order_portal_enabled' => true]);
        \App\Models\PaymentMethod::query()->updateOrCreate(['code' => 'pesapal'], [
            'name' => 'Pesapal', 'is_enabled' => true, 'is_online' => true,
        ]);
        $token = $this->issue('pay', $customer, $order->fresh());
        $this->get(route('message-actions.show', $token))->assertOk()
            ->assertSee(route('storefront.account.custom-orders.show', $order));
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    private function order(): array
    {
        $this->setBranchContext();
        $customer = Customer::factory()->for($this->branch)->create([
            'phone' => '+255700000003', 'whatsapp_opted_in_at' => now(),
        ]);
        $order = Order::factory()->for($customer)->create([
            'branch_id' => $this->branch->id,
            'status' => OrderStatus::Ready,
            'payment_status' => \App\Enums\PaymentStatus::Unpaid,
        ]);

        return [$customer, $order];
    }

    private function issue(string $action, Customer $customer, Order $order, array $values = []): string
    {
        return app(CustomerMessageActions::class)->issue($action, $order->branch_id, $customer->id, $customer->whatsapp_phone, $order, $values);
    }
}
