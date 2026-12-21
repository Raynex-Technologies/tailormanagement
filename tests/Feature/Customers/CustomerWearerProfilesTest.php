<?php

namespace Tests\Feature\Customers;

use App\Livewire\Customers\MeasurementForm;
use App\Livewire\Customers\Show;
use App\Models\Customer;
use App\Models\MeasurementField;
use App\Models\MeasurementProfile;
use App\Models\User;
use App\Services\Measurements\CustomerMeasurementProfileService;
use App\Services\Orders\OrderMeasurementService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerWearerProfilesTest extends TestCase
{
    public function test_profiles_can_be_added_with_a_name_and_manage_independent_histories(): void
    {
        $actor = $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->create(['branch_id' => $this->branch->id]);
        $personal = $customer->personalWearer()->sole();
        $this->assertNull($customer->currentMeasurementProfile()->first());

        $component = Livewire::test(Show::class, ['customer' => $customer])
            ->assertDontSeeHtml('aria-label="Measurement profile"')
            ->call('openWearerForm')
            ->set('wearerName', '   ')->call('saveWearer')->assertHasErrors(['wearerName' => 'required'])
            ->set('wearerName', 'Default')->call('saveWearer')->assertHasNoErrors();
        $wearer = $customer->wearers()->whereNull('is_personal')->sole();
        $component->assertSet('wearerId', $wearer->id);
        $this->assertNull($wearer->relationship);
        $this->assertSame(0, $wearer->measurementRevisions()->count());

        $field = $this->waistField();
        $service = app(CustomerMeasurementProfileService::class);
        $self = $service->createRevision($customer, $this->waist($field, '87.50'), [], now(), $actor);
        $this->assertSame($personal->id, $self->customer_wearer_id);

        $formUrl = route('customers.measurements.record', ['customer' => $customer, 'wearerId' => $wearer->id]);
        $this->get($formUrl)->assertOk()->assertSee('Default');
        Livewire::test(MeasurementForm::class, ['customer' => $customer, 'wearerId' => $wearer->id])
            ->set('selectedMeasurementFieldId', (string) $field->id)->call('addMeasurement')
            ->set('rows.0.value', '45.50')->call('save')->assertHasNoErrors()
            ->assertRedirect(route('customers.show', ['customer' => $customer, 'profile' => $wearer->id]));
        $first = $wearer->measurementRevisions()->sole();

        $editor = Livewire::test(MeasurementForm::class, ['customer' => $customer, 'wearerId' => $wearer->id])
            ->assertSet('rows.0.value', '45.50');
        $staleEditor = Livewire::test(MeasurementForm::class, ['customer' => $customer, 'wearerId' => $wearer->id]);
        $editor->set('rows.0.value', '48.25')->call('save')->assertHasNoErrors();
        $staleEditor->set('rows.0.value', '50.00')->call('save')->assertHasErrors('rows');
        $current = $wearer->measurementRevisions()->current()->sole();

        $this->assertSame(2, $current->revision);
        $this->assertSame($first->lineage_uuid, $current->lineage_uuid);
        $this->assertSame('45.50', $first->values()->sole()->value);
        $this->assertSame('48.25', $current->values()->sole()->value);
        $this->assertSame($self->id, $customer->currentMeasurementProfile()->sole()->id);
        $this->assertSame('87.50', $self->values()->sole()->value);

        $component->set('wearerId', null)->assertSee('87.50')->assertDontSee('48.25')
            ->set('wearerId', $wearer->id)->assertSee('48.25')->assertDontSee('87.50')
            ->call('openWearerForm', $wearer->id)->set('wearerName', 'Mina')
            ->set('wearerRelationship', 'Child')->call('saveWearer')->assertHasNoErrors()
            ->call('archiveWearer', $wearer->id)->assertSee('Archived')->assertSee('48.25')
            ->assertDontSee('Update Measurements');
        $this->assertSame('Mina', $wearer->fresh()->name);
        $this->assertSame('Child', $wearer->fresh()->relationship);
        $this->get($formUrl)->assertNotFound();
        $this->get(route('customers.measurements.show', [$customer, $first]))
            ->assertOk()->assertSee('Mina')->assertSee('45.50');

        $this->assertSame([$self->id], app(OrderMeasurementService::class)->boundedProfileOptions($customer)->modelKeys());
    }

    public function test_profile_actions_and_revision_routes_enforce_account_branch_and_role(): void
    {
        $customer = Customer::factory()->create(['branch_id' => $this->branch->id]);
        $otherCustomer = Customer::factory()->create(['branch_id' => $this->branch->id]);
        $foreignCustomer = Customer::factory()->create(['branch_id' => $this->otherBranch->id]);
        $manager = $this->actingAsRole('branch_manager');
        $wearer = $otherCustomer->wearers()->create(['name' => 'Other account']);
        $foreign = $foreignCustomer->wearers()->create(['name' => 'Other branch']);
        $revision = app(CustomerMeasurementProfileService::class)
            ->createRevision($otherCustomer, $this->waist($this->waistField(), '54.00'), [], now(), $manager, wearer: $wearer);

        $this->get(route('customers.show', ['customer' => $customer, 'profile' => $wearer->id]))->assertNotFound();
        $this->get(route('customers.measurements.record', [$customer, $wearer->id]))->assertNotFound();
        $this->get(route('customers.measurements.record', [$foreignCustomer, $foreign->id]))->assertNotFound();
        $this->get(route('customers.measurements.show', [$customer, $revision]))->assertNotFound();
        Livewire::test(Show::class, ['customer' => $customer])->call('openWearerForm', $wearer->id)->assertNotFound();
        Livewire::test(Show::class, ['customer' => $customer])->call('archiveWearer', $wearer->id)->assertNotFound();
        Livewire::test(Show::class, ['customer' => $customer])
            ->call('archiveWearer', $customer->personalWearer()->sole()->id)->assertNotFound();

        $viewer = User::factory()->forBranch($this->branch)->create();
        $viewer->givePermissionTo('customers.view');
        $this->actingAs($viewer);
        $this->get(route('customers.show', ['customer' => $otherCustomer, 'profile' => $wearer->id]))
            ->assertOk()->assertSee('54.00')->assertDontSee('Add Profile');
        $this->get(route('customers.measurements.record', [$otherCustomer, $wearer->id]))->assertForbidden();
        Livewire::test(Show::class, ['customer' => $otherCustomer])->call('saveWearer')->assertForbidden();
    }

    public function test_backfill_keeps_revision_ids_and_only_attaches_the_existing_default_lineage(): void
    {
        $actor = $this->actingAsRole('branch_manager');
        $customer = Customer::factory()->create(['branch_id' => $this->branch->id]);
        $personal = $customer->personalWearer()->sole();
        $service = app(CustomerMeasurementProfileService::class);
        $field = $this->waistField();
        $first = $service->createRevision($customer, $this->waist($field, '82.00'), [], now(), $actor);
        $current = $service->createRevision($customer, $this->waist($field, '83.00'), [], now(), $actor);
        DB::table('measurement_profiles')->whereIn('id', [$first->id, $current->id])->update(['customer_wearer_id' => null]);
        $legacyNamed = MeasurementProfile::query()->create([
            'customer_id' => $customer->id,
            'profile_name' => 'Imported profile',
            'lineage_uuid' => fake()->uuid(),
            'revision' => 1,
        ]);
        $legacyUnowned = MeasurementProfile::query()->create(['profile_name' => 'Imported without owner']);
        $before = DB::table('measurement_values')->orderBy('id')->get()->toArray();
        $migration = require database_path('migrations/2026_12_17_000001_add_customer_wearer_profiles.php');
        $migration->up();
        $migration->up();

        $this->assertSame($personal->id, $first->fresh()->customer_wearer_id);
        $this->assertSame($personal->id, $current->fresh()->customer_wearer_id);
        $this->assertNull($legacyNamed->fresh()->customer_wearer_id);
        $this->assertNull($legacyUnowned->fresh()->customer_wearer_id);
        $this->assertSame($current->id, $service->currentFor($customer)->id);
        $this->assertEquals($before, DB::table('measurement_values')->orderBy('id')->get()->toArray());
        $this->assertSame(1, $customer->wearers()->count());
    }

    private function waistField(): MeasurementField
    {
        return MeasurementField::query()->create([
            'name' => 'Waist',
            'code' => 'FP02_WAIST',
            'slug' => 'fp02-waist',
            'unit' => 'cm',
            'default_unit' => 'cm',
            'is_global' => true,
            'is_active' => true,
        ]);
    }

    private function waist(MeasurementField $field, string $value): array
    {
        return [['measurement_field_id' => $field->id, 'value' => $value, 'unit' => 'cm']];
    }
}
