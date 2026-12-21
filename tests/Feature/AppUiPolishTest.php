<?php

namespace Tests\Feature;

use App\Enums\OrderCatalogItemType;
use App\Livewire\Notifications\NotificationBell;
use App\Livewire\OrderCatalog\ItemForm;
use App\Livewire\OrderCatalog\PackageForm;
use App\Livewire\Orders\Form as OrderForm;
use App\Models\OrderCatalogItem;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AppUiPolishTest extends TestCase
{
    public function test_order_forms_keep_one_submit_area_at_the_end_and_defer_money_updates_until_blur(): void
    {
        $this->actingAsRole('admin');

        $itemHtml = Livewire::test(ItemForm::class)->html();
        $this->assertSame(1, substr_count($itemHtml, 'data-form-actions="catalog-item"'));
        $this->assertGreaterThan(strpos($itemHtml, 'Availability'), strpos($itemHtml, 'data-form-actions="catalog-item"'));
        $this->assertStringContainsString('wire:model.blur="defaultSellingPrice"', $itemHtml);
        $this->assertStringContainsString('data-money-input', $itemHtml);
        $this->assertStringContainsString('inputmode="decimal"', $itemHtml);
        $this->assertStringNotContainsString('form="catalog-item-form"', $itemHtml);

        $catalogItem = OrderCatalogItem::create([
            'name' => 'UI Polish Suit',
            'type' => OrderCatalogItemType::Garment,
            'available_all_branches' => true,
            'default_selling_price' => 125000,
            'requires_measurements' => true,
        ]);
        $packageHtml = Livewire::test(PackageForm::class)
            ->call('addCatalogItem', $catalogItem->id)
            ->html();
        $this->assertSame(1, substr_count($packageHtml, 'data-form-actions="package-template"'));
        $this->assertStringContainsString('wire:model.blur="components.0.package_unit_price"', $packageHtml);
        $this->assertStringNotContainsString('sticky bottom-3', $packageHtml);

        $orderHtml = Livewire::test(OrderForm::class)->call('addLine')->html();
        $this->assertSame(1, substr_count($orderHtml, 'data-form-actions="order"'));
        $this->assertGreaterThan(strpos($orderHtml, 'Deposit'), strpos($orderHtml, 'data-form-actions="order"'));
        $this->assertStringContainsString('wire:model.blur="discount"', $orderHtml);
        $this->assertStringContainsString('wire:model.blur="lines.0.unit_price"', $orderHtml);
        $this->assertStringContainsString('wire:model.blur="deposit_amount"', $orderHtml);
        $this->assertStringContainsString('data-order-additional-information', $orderHtml);
        $this->assertStringContainsString('data-order-expenses', $orderHtml);
        $this->assertStringContainsString('data-order-deposit', $orderHtml);
        $this->assertStringNotContainsString('form="order-form"', $orderHtml);

        $moneyScript = file_get_contents(resource_path('js/modules/money-inputs.js'));
        $this->assertStringContainsString("addEventListener('blur'", $moneyScript);
        $this->assertStringNotContainsString("addEventListener('input'", $moneyScript);
    }

    public function test_orders_workspace_uses_the_shared_accent_and_active_navigation_markers(): void
    {
        $this->actingAsRole('admin');

        $studio = file_get_contents(resource_path('css/studio.css'));

        $this->assertStringContainsString('var(--tm-accent)', $studio);
        $this->assertStringContainsString('.sidebar-nav-groups a.studio-nav-current', $studio);

        $response = $this->get(route('orders.create'))
            ->assertOk()
            ->assertSeeHtml('data-workspace-page-header')
            ->assertSee('data-sidebar-active', false)
            ->assertSee('aria-labelledby="workspace-group-messages"', false)
            ->assertSee('aria-labelledby="workspace-group-orders"', false)
            ->assertSee('<h2 id="workspace-group-orders"', false)
            ->assertDontSee('aria-controls="workspace-group-orders"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('aria-controls="workspace-navigation"', false)
            ->assertSee('data-workspace-search', false)
            ->assertSeeHtml('aria-label="Account menu"')
            ->assertSee('role="switch"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'data-sidebar-active'));

        $storefront = file_get_contents(resource_path('views/livewire/storefront/admin/product-manager.blade.php'));
        $this->assertStringContainsString('wire:model.blur="couponDiscountValue" type="number"', $storefront);
        $this->assertStringNotContainsString('data-money-input wire:model.blur="couponDiscountValue"', $storefront);
    }

    public function test_workspace_pages_render_the_shared_header_below_the_top_navigation(): void
    {
        $this->actingAsRole('admin');

        $pages = [
            'tasks.index' => 'My Tasks',
            'orders.board' => 'Order Board',
            'orders.index' => 'Orders Management',
            'invoices.index' => 'Invoices',
            'payments.index' => 'Payments',
            'order-catalog.index' => 'Order Catalog',
            'customers.index' => 'Customers',
            'admin.online-bookings.index' => 'Online Bookings',
            'admin.appointments.index' => 'Appointments',
            'admin.availability.index' => 'Availability Settings',
            'inventory.sales.index' => 'Sales',
            'inventory.stock' => 'Stock Overview',
            'inventory.items.index' => 'Inventory Items',
            'inventory.suppliers.index' => 'Suppliers',
            'inventory.categories.index' => 'Inventory Categories',
            'inventory.units.index' => 'Inventory Units',
            'inventory.transactions.index' => 'Inventory Transactions',
            'installments.dashboard' => 'Installments Dashboard',
            'installments.plans.index' => 'Installment Plans',
            'installments.packages.index' => 'Installment Packages',
            'installments.analytics' => 'Installment Analytics',
            'store.stock-requests.index' => 'Stock Requests Inbox',
            'procurement.receiving.index' => 'Goods Receiving',
            'expenses.index' => 'Expenses',
            'reports.index' => 'Reports Dashboard',
            'users.index' => 'Users',
            'administration.settings' => 'Business Settings',
            'profile.edit' => 'Profile',
        ];

        foreach ($pages as $route => $title) {
            Livewire::flushState();
            $response = $this->get(route($route));
            $this->assertSame(200, $response->status(), $route);
            $response->assertSeeInOrder(['data-workspace-topbar', 'data-workspace-page-header', '<h1 class="studio-title">'.$title.'</h1>', 'data-workspace-header-subtitle'], false);
        }

        Livewire::flushState();
        $this->get(route('dashboard'))->assertOk()->assertDontSeeHtml('data-workspace-page-header');
    }

    public function test_sidebar_branch_switcher_requires_multiple_active_branches_and_a_global_admin(): void
    {
        $this->actingAsRole('admin');
        $this->otherBranch->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-sidebar-branch-switcher', false);

        $this->otherBranch->update(['is_active' => true]);
        $this->get(route('dashboard'))->assertOk()->assertSee('data-sidebar-branch-switcher', false);

        $this->actingAsRole('branch_manager');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-sidebar-branch-switcher', false);
        Livewire::test(\App\Livewire\Admin\BranchSwitcher::class)
            ->call('switchBranch', $this->otherBranch->id)
            ->assertForbidden();
    }

    public function test_notification_dropdown_exposes_permission_states_and_preserves_read_actions(): void
    {
        $user = $this->actingAsRole('admin');
        $firstId = (string) Str::uuid();
        $secondId = (string) Str::uuid();

        foreach ([$firstId, $secondId] as $index => $id) {
            $user->notifications()->create([
                'id' => $id,
                'type' => self::class,
                'data' => [
                    'title' => 'UI notification '.($index + 1),
                    'message' => 'Notification regression coverage',
                ],
            ]);
        }

        $component = Livewire::test(NotificationBell::class)
            ->assertSeeHtml('data-notification-panel')
            ->assertSee('Enable browser notifications')
            ->assertSee('Browser notifications enabled')
            ->assertSee('Browser notifications are blocked. Enable them from your browser/site settings.')
            ->assertSee('This browser does not support browser notifications.')
            ->assertSeeHtml('requestBrowserPermission()')
            ->assertDontSeeHtml('new Notification');

        $component->call('markAsRead', $firstId)->assertHasNoErrors();
        $this->assertNotNull($user->notifications()->findOrFail($firstId)->read_at);

        $component->call('markAllAsRead')->assertHasNoErrors();
        $this->assertSame(0, $user->unreadNotifications()->count());
    }
}
