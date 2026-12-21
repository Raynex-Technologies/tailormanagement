<?php

namespace Tests\Feature\Orders;

use App\Livewire\Orders\Form;
use App\Livewire\Orders\Payments\Panel;
use App\Models\Customer;
use App\Models\MeasurementField;
use App\Models\Order;
use App\Models\OrderCatalogItem;
use App\Models\OrderMeasurement;
use App\Models\OrderPackageTemplate;
use App\Models\PaymentMethod;
use App\Models\SmsLog;
use App\Models\SmsTemplate;
use App\Models\WhatsappIntegration;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use App\Services\Measurements\CustomerMeasurementProfileService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class FamilyOrderWearersTest extends TestCase
{
    public function test_self_order_automatically_uses_the_personal_wearer(): void
    {
        $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();

        Livewire::test(Form::class)
            ->call('selectCustomer', $customer->id)
            ->assertDontSee('Making garments for')
            ->call('addLine')->set('lines.0.item_name', 'Personal jacket')->set('lines.0.unit_price', 9000)
            ->call('save')->assertHasNoErrors();

        $line = Order::query()->sole()->lines()->sole();
        $this->assertSame($customer->personalWearer()->sole()->id, $line->customer_wearer_id);
        $this->assertSame($customer->name, $line->wearer_name_snapshot);
    }

    public function test_mixed_order_reviews_three_people_and_bills_and_notifies_one_customer(): void
    {
        $actor = $this->actingAsRole('branch_manager');
        Http::fake();
        Queue::fake();
        config(['twilio.active' => false]);
        $customer = Customer::factory()->for($this->branch)->create([
            'name' => 'Billing Customer',
            'phone' => '0712345678',
            'whatsapp_opted_in_at' => now(),
        ]);
        $spouse = $customer->wearers()->create(['name' => 'Spouse Fitting']);
        $personal = $customer->personalWearer()->sole();
        $field = $this->waist();
        $profiles = app(CustomerMeasurementProfileService::class);
        $previous = $profiles->createRevision($customer, $this->measurements($field, '70.00'), [], now(), $actor, wearer: $spouse);
        $profiles->createRevision($customer, $this->measurements($field, '71.00'), [], now(), $actor, wearer: $spouse);
        $paymentMethod = PaymentMethod::query()->firstOrCreate(['name' => 'Cash'], ['is_enabled' => true]);
        $this->enableOrderWhatsApp();

        $form = Livewire::test(Form::class)->call('selectCustomer', $customer->id)
            ->call('addLine')->set('lines.0.item_name', 'Jacket')->set('lines.0.unit_price', 10000)
            ->set('lines.0.measurements', $this->measurements($field, '88.00'))
            ->call('chooseDefaultWearer', $spouse->id)
            ->call('addLine')->set('lines.1.item_name', 'Skirt')->set('lines.1.unit_price', 12000)
            ->set('lines.1.measurements', $this->measurements($field, ''))
            ->call('openMeasurementModal', 1)->assertSee('For Spouse Fitting')
            ->set('measurementDraft.measurement_profile_selection', (string) $previous->id)
            ->call('applySelectedDraftMeasurementProfile')
            ->assertSet('measurementDraft.measurements.0.value', '70.00')
            ->set('measurementDraft.measurements.0.value', '72.00')->call('applyMeasurementModal')
            ->call('openNewWearerModal')->set('newWearerName', 'Child Fitting')->call('createOrderWearer')
            ->assertSet('lines.0.item_name', 'Jacket')->assertSet('lines.1.customer_wearer_id', $spouse->id);
        $child = $customer->wearers()->where('name', 'Child Fitting')->sole();
        $form->call('addLine')->set('lines.2.item_name', 'Shirt')->set('lines.2.unit_price', 8000)
            ->assertSet('lines.2.customer_wearer_id', $child->id)
            ->set('lines.2.measurements', $this->measurements($field, '56.00'))
            ->set('deposit_amount', 5000)->set('deposit_payment_method_id', $paymentMethod->id)
            ->call('save')->assertHasNoErrors()->assertSet('showCustomerMeasurementSavebackModal', true);
        $this->assertSame(['personal', 'wearer_'.$spouse->id, 'wearer_'.$child->id], array_keys($form->get('customerMeasurementSaveback')));
        $form->set('selectedMeasurementUpdates.wearer_'.$spouse->id, false)
            ->call('saveOrderWithCustomerMeasurements')->assertHasNoErrors();

        $order = Order::query()->with('lines.measurement')->sole();
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame([$personal->id, $spouse->id, $child->id], $order->lines->pluck('customer_wearer_id')->all());
        $this->assertSame(['88.00', '72.00', '56.00'], $order->lines->map(fn ($line) => $line->measurement->measurements['entries'][0]['value'])->all());
        $this->assertSame('88.00', $profiles->currentFor($customer)->values()->sole()->value);
        $this->assertSame('71.00', $profiles->currentFor($customer, $spouse)->values()->sole()->value);
        $this->assertSame('56.00', $profiles->currentFor($customer, $child)->values()->sole()->value);
        $this->assertSame($previous->id, $order->lines[1]->measurement->source_measurement_profile_id);
        $this->assertSame(25000.0, $order->balance_due);
        $this->assertSame('30000.00', $order->invoice->total);

        Livewire::test(Panel::class, ['order' => $order])->call('openPaymentModal')
            ->set('amount', 3000)->set('payment_method_id', $paymentMethod->id)
            ->call('recordPayment')->assertHasNoErrors();
        $this->assertSame(22000.0, $order->fresh()->balance_due);
        Livewire::test(Form::class, ['order' => $order->fresh()])
            ->call('clearSelectedCustomer')->assertHasErrors('customer_id');

        $sms = SmsLog::query()->where('template_code', 'order_created')->where('provider', 'beem')->sole();
        $whatsApp = WhatsappMessage::query()->sole();
        $this->assertSame($customer->phone, $sms->to);
        $this->assertSame($customer->id, $whatsApp->customer_id);
        $this->assertSame(ltrim($customer->phone, '+'), ltrim($whatsApp->phone, '+'));
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Spouse Fitting')->assertSee('Child Fitting');
        $this->get(route('customers.show', ['customer' => $customer, 'profile' => $child->id]))
            ->assertOk()->assertSee('Garment History')->assertSee('Shirt')->assertDontSee('Skirt');
        $this->get(route('invoices.print', $order->invoice))->assertOk()->assertSee('Billing Customer')
            ->assertDontSee('Spouse Fitting')->assertDontSee('Child Fitting');
    }

    public function test_wearer_change_requires_confirmation_and_preserves_the_old_saved_snapshot(): void
    {
        $actor = $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();
        $old = $customer->wearers()->create(['name' => 'Former wearer']);
        $new = $customer->wearers()->create(['name' => 'Next wearer']);
        $field = $this->waist();
        $revision = app(CustomerMeasurementProfileService::class)
            ->createRevision($customer, $this->measurements($field, '77.00'), [], now(), $actor, wearer: $old);
        Livewire::test(Form::class)->call('selectCustomer', $customer->id)->call('chooseDefaultWearer', $old->id)
            ->call('addLine')->set('lines.0.item_name', 'Coat')->set('lines.0.unit_price', 20000)
            ->set('lines.0.measurements', $this->measurements($field, ''))
            ->set('lines.0.measurement_profile_selection', (string) $revision->id)
            ->call('applySelectedMeasurementProfile', 0)->call('save')->assertHasNoErrors();

        $order = Order::query()->sole();
        $line = $order->lines()->sole();
        $snapshot = $line->measurement;
        $old->update(['archived_at' => now()]);
        $other = Customer::factory()->for($this->branch)->create();
        Livewire::test(Form::class, ['order' => $order])->call('selectCustomer', $other->id)
            ->assertHasErrors('customer_id')->assertSet('customer_id', $customer->id);
        Livewire::test(Form::class, ['order' => $order])
            ->call('requestWearerChange', 0, $new->id)->assertSee('Keep Current Profile')
            ->assertDontSee('Confirm and Keep Measurements')
            ->call('confirmWearerChange', true)->assertHasErrors('lines.0.customer_wearer_id')
            ->call('cancelWearerChange')->assertSet('lines.0.customer_wearer_id', $old->id)
            ->call('requestWearerChange', 0, $new->id)->call('confirmWearerChange')
            ->assertSet('lines.0.measurement_source_profile_id', null)
            ->assertSet('lines.0.measurements', [])
            ->set('lines.0.measurements', $this->measurements($field, '61.00'))
            ->call('save')->call('saveOrderOnly')->assertHasNoErrors();

        $line->refresh();
        $this->assertSame($new->id, $line->customer_wearer_id);
        $this->assertSame('61.00', $line->measurement->measurements['entries'][0]['value']);
        $retired = $line->earlierWearerMeasurements()->sole();
        $this->assertSame($snapshot->id, $retired->id);
        $this->assertSame($old->id, $retired->customer_wearer_id);
        $this->assertSame($revision->id, $retired->source_measurement_profile_id);
        $this->assertSame('77.00', $retired->measurements['entries'][0]['value']);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Former wearer')->assertSee('Next wearer');
        $this->get(route('customers.show', ['customer' => $customer, 'profile' => $old->id]))
            ->assertOk()->assertSee('Previous wearer');
    }

    public function test_foreign_and_archived_assignments_fail_on_save_and_customer_switch_clears_draft_values(): void
    {
        $customer = Customer::factory()->for($this->branch)->create();
        $second = Customer::factory()->for($this->branch)->create();
        $foreign = Customer::factory()->for($this->otherBranch)->create();
        $wrongAccount = $second->wearers()->create(['name' => 'Wrong account']);
        $wrongBranch = $foreign->wearers()->create(['name' => 'Wrong branch']);
        $archived = $customer->wearers()->create(['name' => 'Archived', 'archived_at' => now()]);
        $active = $customer->wearers()->create(['name' => 'Active']);
        $this->actingAsRole('branch_manager');

        $form = Livewire::test(Form::class)->call('selectCustomer', $customer->id)
            ->call('addLine')->set('lines.0.item_name', 'Coat')->set('lines.0.unit_price', 10000);
        foreach ([$wrongAccount, $wrongBranch, $archived] as $invalid) {
            $form->set('lines.0.customer_wearer_id', $invalid->id)->call('save')
                ->assertHasErrors('lines.0.customer_wearer_id');
        }
        $form->set('lines.0.customer_wearer_id', $active->id)
            ->set('lines.0.measurements', $this->measurements($this->waist(), '71.00'))
            ->call('selectCustomer', $second->id)->assertSet('lines.0.customer_wearer_id', null)
            ->assertSet('lines.0.measurements', [])->assertSet('lines.0.item_name', 'Coat');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_package_reconfiguration_keeps_the_wearers_of_retained_physical_lines(): void
    {
        $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();
        $first = $customer->wearers()->create(['name' => 'First wearer']);
        $second = $customer->wearers()->create(['name' => 'Second wearer']);
        $garment = OrderCatalogItem::query()->create([
            'name' => 'Package garment', 'type' => 'garment', 'quantity_behavior' => 'individual',
            'available_all_branches' => true, 'requires_measurements' => true, 'default_selling_price' => 10000,
        ]);
        $package = OrderPackageTemplate::query()->create(['name' => 'Two garment set', 'available_all_branches' => true]);
        $component = $package->items()->create([
            'order_catalog_item_id' => $garment->id, 'minimum_quantity' => '1', 'default_quantity' => '2',
            'maximum_quantity' => '3', 'package_unit_price' => '9000', 'sort_order' => 1,
        ]);

        $form = Livewire::test(Form::class)->call('selectCustomer', $customer->id)->call('chooseDefaultWearer', $first->id)
            ->call('configurePackage', $package->id)->call('confirmPackageConfiguration')
            ->call('requestWearerChange', 1, $second->id)->assertSet('lines.1.customer_wearer_id', $second->id);
        $key = array_key_first($form->get('packages'));
        $form->call('customizePackage', $key)->set('packageQuantities.'.$component->id, '3')
            ->call('confirmPackageConfiguration')->call('save')->assertHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame([$first->id, $second->id, $first->id], $order->lines()->orderBy('id')->pluck('customer_wearer_id')->all());
        $this->assertSame('27000.00', $order->packageInstances()->sole()->configured_package_total);
        $this->assertSame('27000.00', $order->total);
    }

    public function test_stale_reusable_review_preserves_the_order_draft_and_duplication_keeps_the_wearer(): void
    {
        $actor = $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();
        $wearer = $customer->wearers()->create(['name' => 'Repeat wearer']);
        $field = $this->waist();
        $service = app(CustomerMeasurementProfileService::class);
        $service->createRevision($customer, $this->measurements($field, '61.00'), [], now(), $actor, wearer: $wearer);

        $order = Livewire::test(Form::class)->call('selectCustomer', $customer->id)
            ->call('chooseDefaultWearer', $wearer->id)->call('addLine')
            ->set('lines.0.item_name', 'Repeated garment')->set('lines.0.unit_price', 10000)
            ->set('lines.0.measurements', $this->measurements($field, '62.00'))
            ->call('duplicateGarment', 0)->assertSet('lines.1.customer_wearer_id', $wearer->id)
            ->set('lines.1.qty', '2')->call('save')->assertSet('showCustomerMeasurementSavebackModal', true);
        $service->createRevision($customer, $this->measurements($field, '64.00'), [], now(), $actor, wearer: $wearer);
        $order->call('saveOrderWithCustomerMeasurements')->assertHasErrors('measurementReview');
        $this->assertDatabaseCount('orders', 0);
        $order->call('saveOrderOnly')->assertHasNoErrors();
        $saved = Order::query()->sole();
        $this->assertSame('30000.00', $saved->total);
        $this->assertSame([$wearer->id, $wearer->id], $saved->lines()->orderBy('id')->pluck('customer_wearer_id')->all());
        $this->assertSame('64.00', $service->currentFor($customer, $wearer)->values()->sole()->value);
    }

    public function test_unpaid_legacy_order_can_change_billing_customer_without_attributing_its_snapshot(): void
    {
        $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();
        $replacement = Customer::factory()->for($this->branch)->create();
        $order = Order::query()->create([
            'customer_id' => $customer->id, 'branch_id' => $this->branch->id, 'status' => 'new',
            'order_date' => now(), 'payment_status' => 'unpaid', 'subtotal' => 10000, 'discount' => 0, 'total' => 10000,
        ]);
        $line = $order->lines()->create(['item_name' => 'Legacy coat', 'qty' => 1, 'unit_price' => 10000, 'line_total' => 10000]);
        $snapshot = $line->measurement()->create(['measurements' => ['Waist' => '76 cm']]);
        $originalSnapshot = $snapshot->refresh()->getRawOriginal();
        $invoice = \App\Models\Invoice::syncFromOrder($order);

        Livewire::test(Form::class, ['order' => $order])->call('clearSelectedCustomer')
            ->assertHasNoErrors()->assertSet('customer_id', null)
            ->call('selectCustomer', $replacement->id)->assertSet('customer_id', $replacement->id)
            ->call('save')->assertHasNoErrors()->assertRedirect(route('orders.show', $order));

        $this->assertSame($replacement->id, $order->fresh()->customer_id);
        $this->assertNull($line->fresh()->customer_wearer_id);
        $this->assertEquals($originalSnapshot, $snapshot->fresh()->getRawOriginal());
        $this->assertSame($invoice->id, $order->fresh()->invoice->id);
    }

    public function test_verified_legacy_fitting_keeps_the_exact_values_and_original_snapshot_without_a_profile_revision(): void
    {
        $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();
        $profile = $customer->wearers()->create(['name' => 'Verified family member']);
        $garment = $this->unassignedGarment($customer);
        $old = $garment->measurement()->create([
            'measurements' => ['Waist' => '28¼ in (recorded in notebook)', 'Shoulder' => '13.25 in'],
            'notes' => 'Original fitting note',
            'created_at' => now()->subDays(20), 'updated_at' => now()->subDays(19),
        ])->refresh();

        Livewire::test(Form::class, ['order' => $garment->order])
            ->call('requestWearerChange', 0, $profile->id)
            ->assertSee('Do these measurements belong to Verified family member?')
            ->call('confirmWearerChange', true)->assertHasNoErrors()
            ->call('save')->assertHasNoErrors()->assertRedirect(route('orders.show', $garment->order));

        $garment->refresh();
        $current = $garment->measurement;
        $archived = $garment->earlierWearerMeasurements()->sole();
        $this->assertSame($profile->id, $current->customer_wearer_id);
        $this->assertSame($old->measurements, $current->measurements);
        $this->assertSame($old->notes, $current->notes);
        $this->assertNull($current->source_measurement_profile_id);
        $this->assertNull($current->source_profile_lineage);
        $this->assertSame($old->id, $archived->id);
        $this->assertSame($old->measurements, $archived->measurements);
        $this->assertEquals($old->updated_at, $archived->updated_at);
        $this->assertNull($archived->customer_wearer_id);
        $this->assertDatabaseCount('measurement_profiles', 0);
    }

    public function test_verified_legacy_attribution_rejects_a_stale_snapshot_and_existing_revision_provenance(): void
    {
        $actor = $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();
        $profile = $customer->wearers()->create(['name' => 'Other family member']);
        $garment = $this->unassignedGarment($customer);
        $old = $garment->measurement()->create(['measurements' => ['Waist' => '76 cm']]);
        $form = Livewire::test(Form::class, ['order' => $garment->order])
            ->call('requestWearerChange', 0, $profile->id)->call('confirmWearerChange', true);
        $old->update(['measurements' => ['Waist' => '78 cm']]);
        $form->call('save')->assertHasErrors('lines.0.customer_wearer_id');
        $this->assertNull($garment->fresh()->customer_wearer_id);
        $this->assertSame('78 cm', $old->fresh()->measurements['Waist']);

        $revision = app(CustomerMeasurementProfileService::class)
            ->createRevision($customer, $this->measurements($this->waist(), '78.00'), [], now(), $actor);
        $old->update(['source_measurement_profile_id' => $revision->id]);
        Livewire::test(Form::class, ['order' => $garment->order])
            ->call('requestWearerChange', 0, $profile->id)
            ->assertDontSee('Confirm and Keep Measurements')
            ->call('confirmWearerChange', true)->assertHasErrors('lines.0.customer_wearer_id');
        $this->assertSame($revision->id, $old->fresh()->source_measurement_profile_id);
    }

    public function test_draft_profile_correction_can_keep_manual_values_but_never_values_copied_from_another_profile(): void
    {
        $actor = $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->for($this->branch)->create();
        $profile = $customer->wearers()->create(['name' => 'Family member']);
        $field = $this->waist();
        $revision = app(CustomerMeasurementProfileService::class)
            ->createRevision($customer, $this->measurements($field, '86.00'), [], now(), $actor);
        $form = Livewire::test(Form::class)->call('selectCustomer', $customer->id)
            ->call('addLine')->set('lines.0.item_name', 'Manually fitted shirt')->set('lines.0.unit_price', 8000)
            ->set('lines.0.measurements', $this->measurements($field, '62.00'))
            ->call('requestWearerChange', 0, $profile->id)->assertSee('Confirm and Keep Measurements')
            ->call('confirmWearerChange', true)->assertSet('lines.0.measurements.0.value', '62.00')
            ->call('addLine')->set('lines.1.item_name', 'Other garment')->set('lines.1.unit_price', 9000)
            ->set('lines.1.measurements', $this->measurements($field, ''))
            ->call('openMeasurementModal', 1)
            ->set('measurementDraft.measurement_profile_selection', (string) $revision->id)
            ->call('applySelectedDraftMeasurementProfile')
            ->call('enterDraftMeasurementsManually')->call('applyMeasurementModal');
        $form->call('requestWearerChange', 1, $profile->id)->assertDontSee('Confirm and Keep Measurements')
            ->call('confirmWearerChange', true)->assertHasErrors('lines.1.customer_wearer_id')
            ->call('confirmWearerChange')->assertSet('lines.1.measurements', [])
            ->call('save')->call('saveOrderOnly')->assertHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame($profile->id, $order->lines()->firstOrFail()->customer_wearer_id);
        $this->assertSame('62.00', OrderMeasurement::query()->sole()->measurements['entries'][0]['value']);
        $this->assertSame('86.00', $revision->fresh()->values()->sole()->value);
    }

    private function unassignedGarment(Customer $customer): \App\Models\OrderLine
    {
        $order = Order::query()->create([
            'customer_id' => $customer->id, 'branch_id' => $this->branch->id, 'status' => 'new',
            'order_date' => now(), 'payment_status' => 'unpaid', 'subtotal' => 10000, 'discount' => 0, 'total' => 10000,
        ]);

        return $order->lines()->create(['item_name' => 'Legacy coat', 'qty' => 1, 'unit_price' => 10000, 'line_total' => 10000]);
    }

    private function waist(): MeasurementField
    {
        return MeasurementField::query()->create([
            'name' => 'Waist', 'code' => 'FP03_WAIST', 'slug' => 'fp03-waist',
            'unit' => 'cm', 'default_unit' => 'cm', 'is_global' => true, 'is_active' => true,
        ]);
    }

    private function measurements(MeasurementField $field, string $value): array
    {
        return [['measurement_field_id' => $field->id, 'label' => 'Waist', 'value' => $value, 'unit' => 'cm']];
    }

    private function enableOrderWhatsApp(): void
    {
        $integration = WhatsappIntegration::forBranch($this->branch->id);
        $integration->update([
            'enabled' => true, 'waba_id' => '67890', 'phone_number_id' => '12345', 'access_token' => 'test-token',
            'app_secret' => 'test-secret', 'webhook_verify_token' => 'test-verify-token',
        ]);
        $settings = SmsTemplate::defaultTemplateSettings();
        $settings['order_created']['whatsapp_enabled'] = true;
        $settings['order_created']['whatsapp_template_name'] = 'order_created';
        $settings['order_created']['whatsapp_template_language'] = 'en_US';
        SmsTemplate::instance()->update(['template_settings' => $settings]);
        WhatsappTemplate::query()->create([
            'branch_id' => $this->branch->id, 'whatsapp_integration_id' => $integration->id,
            'name' => 'order_created', 'language' => 'en_US', 'category' => 'UTILITY', 'local_state' => 'synced',
            'meta_status' => 'APPROVED', 'components' => [['type' => 'BODY', 'text' => 'Hello {{1}}, order {{2}}']],
            'variable_mappings' => ['1' => 'customer_name', '2' => 'order_number'],
        ]);
    }
}
