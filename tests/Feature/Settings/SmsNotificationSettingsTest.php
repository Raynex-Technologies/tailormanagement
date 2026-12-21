<?php

namespace Tests\Feature\Settings;

use App\Livewire\Sms\BeemConfigurations;
use App\Models\BeemConfig;
use App\Models\Customer;
use App\Models\SmsTemplate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class SmsNotificationSettingsTest extends TestCase
{
    public function test_authorized_user_can_view_sms_settings(): void
    {
        $this->actingAsRole('admin');

        $this->get(route('beem-configurations.index'))
            ->assertOk()
            ->assertSee('SMS Settings');
    }

    public function test_unauthorized_user_cannot_view_sms_settings(): void
    {
        $this->actingAsRole('sales');

        $this->get(route('beem-configurations.index'))->assertForbidden();
    }

    public function test_marketing_review_preserves_the_draft_and_respects_customer_branch_scope(): void
    {
        $this->actingAsRole('admin');
        Http::fake();
        Queue::fake();
        $local = Customer::factory()->create(['branch_id' => $this->branch->id]);
        $remote = Customer::factory()->create(['branch_id' => $this->otherBranch->id]);
        $text = 'Synthetic studio update for {customer_name}';

        Livewire::test(BeemConfigurations::class)
            ->set('tab', 'marketing')
            ->set('marketingMessage', $text)
            ->set('selectedCustomerIds', [$remote->id])
            ->call('reviewMarketingDraft')
            ->assertHasErrors(['selectedCustomerIds'])
            ->set('selectedCustomerIds', [$local->id])
            ->call('reviewMarketingDraft')
            ->assertHasNoErrors()
            ->assertSee('Draft reviewed for 1 recipient.')
            ->assertSet('marketingMessage', $text)
            ->assertSet('selectedCustomerIds', [$local->id]);

        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_authorized_user_can_update_global_and_template_toggles(): void
    {
        $this->actingAsRole('admin');

        Livewire::test(BeemConfigurations::class)
            ->set('sms_enabled', false)
            ->set('templateEnabled.order_created', true)
            ->set('templateEnabled.order_status_change', false)
            ->call('saveNotificationSettings')
            ->assertHasNoErrors()
            ->assertSee('SMS notification settings updated successfully.');

        $this->assertFalse(BeemConfig::instance()->fresh()->sms_enabled);

        $settings = SmsTemplate::normalizeTemplateSettings(SmsTemplate::instance()->fresh()->template_settings);
        $this->assertTrue($settings['order_created']['sms_enabled']);
        $this->assertFalse($settings['order_status_change']['sms_enabled']);
    }

    public function test_notification_template_toggles_render_with_stable_unique_keys(): void
    {
        $this->actingAsRole('admin');

        Livewire::test(BeemConfigurations::class)
            ->set('tab', 'notifications')
            ->assertSee('sms-template-toggle-pos_sale_completed', false)
            ->assertSee('sms-template-toggle-booking_verification', false)
            ->assertSee('sms-template-toggle-custom_campaign', false)
            ->assertSee('sms-template-toggle-promotional_message', false);
    }

    public function test_unauthorized_user_cannot_update_sms_notification_settings(): void
    {
        $this->actingAsRole('sales');

        Livewire::test(BeemConfigurations::class)
            ->assertForbidden();
    }
}
