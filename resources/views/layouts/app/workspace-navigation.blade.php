{{-- Main Navigation Group --}}
<x-studio.navigation-group name="main" :label="__('Main')">
    <x-studio.navigation-link
        :href="route('dashboard')"
        :label="__('Dashboard')"
        icon="home"
        :current="request()->routeIs('dashboard')"
    />
    @can('todos.use')
        <x-studio.navigation-link
            :href="route('tasks.index')"
            :label="__('My Tasks')"
            icon="tasks"
            :current="request()->routeIs('tasks.*')"
        />
    @endcan
</x-studio.navigation-group>

{{-- Orders Group (Permission-based) --}}
@if ($ordersModuleEnabled)
@canany(['orders.view', 'order_catalog.view', 'customers.view', 'garment-options.view'])
<x-studio.navigation-group name="orders" :label="__('Orders')">
    <x-slot:action>
        @can('create', \App\Models\Order::class)
            <a
                href="{{ route('orders.create') }}"
                wire:navigate
                aria-label="{{ __('Create Order') }}"
                title="{{ __('Create Order') }}"
                class="inline-flex size-8 items-center justify-center rounded-lg transition"
                data-orders-quick-add
            >
                <x-studio.icon name="add" class="size-4" />
            </a>
        @endcan
    </x-slot:action>

    @can('orders.view')
    <x-studio.navigation-link
        :href="route('orders.board')"
        :label="__('Board')"
        icon="board"
        :current="request()->routeIs('orders.board')"
    />

    @canany(['orders.create', 'orders.update'])
    @php($ordersListCurrent = request()->routeIs('orders.index', 'orders.show', 'orders.create', 'orders.edit'))
    <x-studio.navigation-link
        :href="route('orders.index')"
        :label="__('Orders')"
        icon="orders"
        :current="$ordersListCurrent"
        :data-sidebar-active="$ordersListCurrent ? 'true' : null"
        :aria-description="$urgentOpenOrdersCount > 0 ? trans_choice(':count urgent open order|:count urgent open orders', $urgentOpenOrdersCount) : null"
    >
        @if ($urgentOpenOrdersCount > 0)
            <span class="studio-nav-count rounded-full bg-red-500 px-2 py-0.5 text-xs font-semibold text-white" aria-hidden="true">{{ $urgentOpenOrdersCount }}</span>
        @endif
    </x-studio.navigation-link>
    @endcanany

    <x-studio.navigation-link
        :href="route('invoices.index')"
        :label="__('Invoices')"
        icon="invoice"
        :current="request()->routeIs('invoices.*')"
    />

    @can('payments.view')
    <x-studio.navigation-link
        :href="route('payments.index')"
        :label="__('Payments')"
        icon="payment"
        :current="request()->routeIs('payments.*')"
    />
    @endcan
    @endcan

    @can('order_catalog.view')
    <x-studio.navigation-link
        :href="route('order-catalog.index')"
        :label="__('Order Catalog')"
        icon="document"
        :current="request()->routeIs('order-catalog.*', 'admin.garment-*')"
    />
    @endcan

    @can('garment-options.view')
    @cannot('order_catalog.view')
    <x-studio.navigation-link
        :href="route('order-catalog.garment-types.index')"
        :label="__('Garment Types')"
        icon="garment"
        :current="request()->routeIs('order-catalog.garment-types.*', 'admin.garment-*')"
    />
    @endcannot
    @endcan
    @can('customers.view')
    <x-studio.navigation-link
        :href="route('customers.index')"
        :label="__('Customers')"
        icon="people"
        :current="request()->routeIs('customers.*')"
    />
    @endcan
</x-studio.navigation-group>
@endcanany
@endif

@if ($bookingsModuleEnabled)
@canany(['online-bookings.view', 'appointments.view', 'availability.view'])
<x-studio.navigation-group name="bookings" :label="__('Bookings')">
    @can('online-bookings.view')
    <x-studio.navigation-link
        :href="route('admin.online-bookings.index')"
        :label="__('Online Bookings')"
        icon="appointment"
        :current="request()->routeIs('admin.online-bookings.*')"
    />
    @endcan
    @can('appointments.view')
    <x-studio.navigation-link
        :href="route('admin.appointments.index')"
        :label="__('Appointments')"
        icon="appointment"
        :current="request()->routeIs('admin.appointments.*')"
    />
    @endcan
    @can('availability.view')
    <x-studio.navigation-link
        :href="route('admin.availability.index')"
        :label="__('Availability')"
        icon="time"
        :current="request()->routeIs('admin.availability.*')"
    />
    @endcan
</x-studio.navigation-group>
@endcanany
@endif

{{-- Storefront Group --}}
@if ($storefrontModuleEnabled)
@canany(['storefront.settings.manage', 'storefront.catalog.manage', 'storefront.cms.manage', 'storefront.shipping.manage', 'storefront.orders.manage', 'storefront.payments.manage'])
<x-studio.navigation-group name="storefront" :label="__('Storefront')">

    @can('storefront.settings.manage')
    <x-studio.navigation-link
        :href="route('administration.storefront.settings')"
        :label="__('Storefront Settings')"
        icon="store"
        :current="request()->routeIs('administration.storefront.settings')"
    />
    @endcan

    @can('storefront.catalog.manage')
    <x-studio.navigation-link
        :href="route('administration.storefront.products')"
        :label="__('Products')"
        icon="collection"
        :current="request()->routeIs('administration.storefront.products*')"
    />

    @if (Route::has('administration.storefront.categories'))
    <x-studio.navigation-link
        :href="route('administration.storefront.categories')"
        :label="__('Product Categories')"
        icon="inventory"
        :current="request()->routeIs('administration.storefront.categories')"
    />
    @endif
    @endcan

    @can('storefront.cms.manage')
    <x-studio.navigation-link
        :href="route('administration.storefront.cms')"
        :label="__('Storefront CMS')"
        icon="document"
        :current="request()->routeIs('administration.storefront.cms')"
    />
    @endcan

    @can('storefront.shipping.manage')
    <x-studio.navigation-link
        :href="route('administration.storefront.shipping')"
        :label="__('Storefront Shipping')"
        icon="delivery"
        :current="request()->routeIs('administration.storefront.shipping')"
    />
    @endcan
</x-studio.navigation-group>
@endcanany
@endif

{{-- Inventory Group (Permission-based) --}}
@if ($inventoryModuleEnabled)
@canany(['inventory.view', 'pos.view', 'sales.view.own', 'sales.view.branch', 'sales.view.all'])
<x-studio.navigation-group name="inventory" :label="__('Inventory')">

    @can('pos.view')
    <x-studio.navigation-link
        :href="route('pos.index')"
        :label="__('POS')"
        icon="payment"
        :current="request()->routeIs('pos.*')"
    />
    @endcan

    @canany(['sales.view.own', 'sales.view.branch', 'sales.view.all'])
    <x-studio.navigation-link
        :href="route('inventory.sales.index')"
        :label="__('Sales')"
        icon="receipt"
        :current="request()->routeIs('inventory.sales.*')"
    />
    @endcanany

    @can('inventory.view')

    <x-studio.navigation-link
        :href="route('inventory.stock')"
        :label="__('Stock Overview')"
        icon="inventory"
        :current="request()->routeIs('inventory.stock')"
    />

    <x-studio.navigation-link
        :href="route('inventory.items.index')"
        :label="__('Items')"
        icon="inventory"
        :current="request()->routeIs('inventory.items.*')"
    />

    <x-studio.navigation-link
        :href="route('inventory.suppliers.index')"
        :label="__('Suppliers')"
        icon="delivery"
        :current="request()->routeIs('inventory.suppliers.*')"
    />

    <x-studio.navigation-link
        :href="route('inventory.categories.index')"
        :label="__('Categories')"
        icon="inventory"
        :current="request()->routeIs('inventory.categories.*')"
    />

    <x-studio.navigation-link
        :href="route('inventory.units.index')"
        :label="__('Units')"
        icon="measure"
        :current="request()->routeIs('inventory.units.*')"
    />

    <x-studio.navigation-link
        :href="route('inventory.transactions.index')"
        :label="__('Transactions')"
        icon="delivery"
        :current="request()->routeIs('inventory.transactions.*')"
    />
    @endcan
</x-studio.navigation-group>
@endcanany
@endif

{{-- Installments Group --}}
@if ($installmentsModuleEnabled)
@can('installments.view')
<x-studio.navigation-group name="installments" :label="__('Installments')">

    <x-studio.navigation-link
        :href="route('installments.dashboard')"
        :label="__('Dashboard')"
        icon="payment"
        :current="request()->routeIs('installments.dashboard')"
    />

    <x-studio.navigation-link
        :href="route('installments.plans.index')"
        :label="__('Plans')"
        icon="invoice"
        :current="request()->routeIs('installments.plans.*')"
    />

    @can('installments.packages.manage')
    <x-studio.navigation-link
        :href="route('installments.packages.index')"
        :label="__('Packages')"
        icon="inventory"
        :current="request()->routeIs('installments.packages.*')"
    />
    @endcan

    @can('installments.analytics.view')
    <x-studio.navigation-link
        :href="route('installments.analytics')"
        :label="__('Analytics')"
        icon="report"
        :current="request()->routeIs('installments.analytics')"
    />
    @endcan
</x-studio.navigation-group>
@endcan
@endif

{{-- Store Group (for Storekeeper) --}}
@if ($ordersModuleEnabled)
@canany(['stock_requests.review', 'stock_requests.fulfill'])
<x-studio.navigation-group name="store" :label="__('Store')">

    <x-studio.navigation-link
        :href="route('store.stock-requests.index')"
        :label="__('Stock Requests')"
        icon="inventory"
        :current="request()->routeIs('store.stock-requests.*')"
    />
</x-studio.navigation-group>
@endcanany
@endif

{{-- Procurement Group --}}
@can('procurement.view')
<x-studio.navigation-group name="procurement" :label="__('Procurement')">

    @can('capital.view')
    <x-studio.navigation-link
        :href="route('capital.index')"
        :label="__('Capital')"
        icon="payment"
        :current="request()->routeIs('capital.*')"
    />
    @endcan

    <x-studio.navigation-link
        :href="route('procurement.requests.index')"
        :label="__('Purchase Requests')"
        icon="tasks"
        :current="request()->routeIs('procurement.requests.*')"
    />

    @can('procurement.po.manage')
    <x-studio.navigation-link
        :href="route('procurement.pos.index')"
        :label="__('Purchase Orders')"
        icon="cart"
        :current="request()->routeIs('procurement.pos.*')"
    />
    @endcan

    @can('procurement.receive')
    <x-studio.navigation-link
        :href="route('procurement.receiving.index')"
        :label="__('Receiving')"
        icon="delivery"
        :current="request()->routeIs('procurement.receiving.*')"
    />
    @endcan
</x-studio.navigation-group>
@endcan

{{-- Finance Group --}}
@can('expenses.view')
<x-studio.navigation-group name="finance" :label="__('Finance')">

    <x-studio.navigation-link
        :href="route('expenses.index')"
        :label="__('Expenses')"
        icon="receipt"
        :current="(request()->routeIs('expenses.index') || request()->routeIs('expenses.show') || request()->routeIs('expenses.create') || request()->routeIs('expenses.edit'))"
    />

    @can('expenses.categories.manage')
    <x-studio.navigation-link
        :href="route('expenses.categories.index')"
        :label="__('Expense Categories')"
        icon="inventory"
        :current="request()->routeIs('expenses.categories.*')"
    />
    @endcan
</x-studio.navigation-group>
@endcan

{{-- Reports Group --}}
@can('reports.view')
<x-studio.navigation-group name="reports" :label="__('Reports')">

    <x-studio.navigation-link
        :href="route('reports.index')"
        :label="__('Dashboard')"
        icon="report"
        :current="request()->routeIs('reports.index')"
    />

    <x-studio.navigation-link
        :href="route('reports.sales')"
        :label="__('Sales')"
        icon="payment"
        :current="request()->routeIs('reports.sales')"
    />

    <x-studio.navigation-link
        :href="route('reports.orders')"
        :label="__('Orders')"
        icon="document"
        :current="request()->routeIs('reports.orders')"
    />

    <x-studio.navigation-link
        :href="route('reports.expenses')"
        :label="__('Expenses')"
        icon="receipt"
        :current="request()->routeIs('reports.expenses')"
    />

    <x-studio.navigation-link
        :href="route('reports.inventory')"
        :label="__('Inventory')"
        icon="inventory"
        :current="request()->routeIs('reports.inventory')"
    />

    <x-studio.navigation-link
        :href="route('reports.capital')"
        :label="__('Capital Audit')"
        icon="branch"
        :current="request()->routeIs('reports.capital')"
    />
</x-studio.navigation-group>
@endcan

{{-- Administration Group --}}
@canany(['branches.view', 'users.view', 'roles.manage', 'sms.logs.view', 'sms-settings.view'])
<x-studio.navigation-group name="administration" :label="__('Administration')">

    @can('branches.view')
    <x-studio.navigation-link
        :href="route('branches.index')"
        :label="__('Branches')"
        icon="branch"
        :current="request()->routeIs('branches.*')"
    />
    @endcan

    @can('users.view')
    <x-studio.navigation-link
        :href="route('users.index')"
        :label="__('Users')"
        icon="people"
        :current="request()->routeIs('users.*')"
    />
    @endcan

    @can('roles.manage')
    <x-studio.navigation-link
        :href="route('access-control.index')"
        :label="__('Roles & Permissions')"
        icon="shield"
        :current="request()->routeIs('access-control.*')"
    />

    <x-studio.navigation-link
        :href="route('administration.settings')"
        :label="__('Settings')"
        icon="settings"
        :current="request()->routeIs('administration.settings')"
    />
    @endcan

    @if (auth()->user()->can('sms.logs.view') || auth()->user()->can('sms-settings.view'))
        <div class="studio-nav-subgroup" role="group" aria-labelledby="workspace-group-messages">
            <h3 id="workspace-group-messages" class="studio-nav-group-label">{{ __('Messages') }}</h3>
            <div class="studio-nav-group-items">
                @can('sms.logs.view')
                    <x-studio.navigation-link
                        :href="route('sms.logs.index')"
                        :label="__('SMS Logs')"
                        icon="messages"
                        :current="request()->routeIs('sms.logs.*')"
                    />
                @endcan

                @can('sms-settings.view')
                    <x-studio.navigation-link
                        :href="route('beem-configurations.index')"
                        :label="__('SMS Settings')"
                        icon="settings"
                        :current="request()->routeIs('beem-configurations.*')"
                    />
                    <x-studio.navigation-link
                        :href="route('whatsapp-configurations.index')"
                        :label="__('WhatsApp Settings')"
                        icon="messages"
                        :current="request()->routeIs('whatsapp-configurations.*')"
                    />
                    @can('roles.manage')
                        <x-studio.navigation-link
                            :href="route('administration.email-setup')"
                            :label="__('Email Setup')"
                            icon="mail"
                            :current="request()->routeIs('administration.email-setup')"
                        />
                    @endcan
                @endcan
            </div>
        </div>
    @endif
</x-studio.navigation-group>
@endcanany
