<?php

namespace Tests\Feature\Storefront;

use App\Models\BusinessSetting;
use App\Models\Order;
use Tests\TestCase;

class StorefrontReleaseScopeTest extends TestCase
{
    public function test_storefront_surfaces_are_unavailable_even_with_previous_shop_settings(): void
    {
        BusinessSetting::instance()->update(['storefront_enabled' => true]);

        $this->get('/')->assertRedirect(route('dashboard'));
        $this->get('/booking')->assertOk();

        foreach (['/shop', '/shop/products', '/shop/cart', '/shop/checkout', '/account', '/storefront/payments/pesapal/ipn'] as $path) {
            $this->get($path)->assertNotFound();
        }

        $this->actingAsRole('admin');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Storefront Settings');
        $this->get('/administration/storefront/settings')->assertNotFound();
    }

    public function test_existing_customer_sign_in_leads_to_public_booking(): void
    {
        $user = $this->createUserWithRole('customer', $this->branch);

        $this->withSession(['url.intended' => route('storefront.account.dashboard')])
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('booking.public'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_existing_storefront_order_stays_visible_to_authorized_staff(): void
    {
        $this->actingAsRole('branch_manager', $this->branch);
        $order = Order::factory()->create(['branch_id' => $this->branch->id, 'order_type' => 'storefront']);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_no)
            ->assertDontSee('Storefront Fulfillment');
    }
}
