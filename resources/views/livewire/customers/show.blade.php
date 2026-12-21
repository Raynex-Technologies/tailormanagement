<flux:main class="studio-workspace space-y-5">
    <x-studio.workspace-header :title="$customer->name" :subtitle="__('View this customer\'s contact details, orders, and measurement profiles.')">
        <x-slot:breadcrumbs>
            <flux:breadcrumbs>
                <flux:breadcrumbs.item href="{{ route('dashboard') }}" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                <flux:breadcrumbs.item href="{{ route('customers.index') }}" wire:navigate>{{ __('Customers') }}</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $customer->name }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
        </x-slot:breadcrumbs>

        <x-slot:leading>
            <span class="studio-client-initials" aria-hidden="true">{{ \Illuminate\Support\Str::of($customer->name)->squish()->explode(' ')->take(2)->map(fn ($name) => \Illuminate\Support\Str::substr($name, 0, 1))->implode('') }}</span>
        </x-slot:leading>

        <x-slot:meta>
            <span>{{ $customer->code }}</span>
            @if ($customer->phone)
                <span>{{ $customer->phone }}</span>
            @endif
            @if ($customer->email)
                <span>{{ $customer->email }}</span>
            @endif
        </x-slot:meta>

        <x-slot:actions>
            @if ($canUpdate)
                <flux:button type="button" variant="outline" class="studio-hero-secondary" :href="route('customers.index')" wire:navigate>
                    <x-studio.icon name="edit" class="size-4" /> {{ __('Manage Customers') }}
                </flux:button>
            @endif
        </x-slot:actions>
    </x-studio.workspace-header>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('success') }}
        </flux:callout>
    @endif

    <x-studio.metrics :aria-label="__('Customer totals')">
        <x-studio.metric :label="__('Total Orders')" :value="number_format($stats['total_orders'])" />
        <x-studio.metric :label="__('Completed Orders')" :value="number_format($stats['completed_orders'])" />
        <x-studio.metric :label="__('Open Order Value')" :value="money_tzs($stats['open_order_value'])" />
        <x-studio.metric :label="__('Lifetime Value')" :value="money_tzs($stats['lifetime_value'])" />
    </x-studio.metrics>

    {{-- Measurements and profiles --}}
    <flux:card class="studio-panel">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <flux:heading size="lg" class="flex items-center gap-2"><x-studio.icon name="family" class="size-5" />{{ __('Measurements & Profiles') }}</flux:heading>
            <div class="flex flex-wrap gap-2">
                @if ($canUpdate)
                    <flux:button type="button" size="sm" variant="ghost" wire:click="openWearerForm" icon="plus">
                        {{ __('Add Profile') }}
                    </flux:button>
                    @unless ($wearer?->archived_at)
                        <flux:button type="button" size="sm" variant="primary" :href="route('customers.measurements.record', ['customer' => $customer, 'wearerId' => $wearer?->id])" wire:navigate>
                            {{ $currentMeasurementProfile ? __('Update Measurements') : __('Record Measurements') }}
                        </flux:button>
                    @endunless
                @endif
            </div>
        </div>

        <p class="mt-4 text-sm font-semibold [overflow-wrap:anywhere]">
            {{ $wearer ? __('Fitting profile: :wearer', ['wearer' => $wearer->name]) : __('Personal fitting: :customer', ['customer' => $customer->name]) }}
        </p>
        @if ($wearers->isNotEmpty())
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <div class="w-full min-w-0 sm:max-w-xs">
                    <flux:select wire:model.live="wearerId" size="sm" aria-label="{{ __('Measurement profile') }}">
                        <flux:select.option value="">{{ __(':name (Personal)', ['name' => $customer->name]) }}</flux:select.option>
                        @foreach ($wearers as $option)
                            <flux:select.option :value="$option->id">
                                {{ $option->name }}{{ $option->relationship ? ' · '.$option->relationship : '' }}{{ $option->archived_at ? ' ('.__('Archived').')' : '' }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                @if ($wearer?->archived_at)
                    <flux:badge color="zinc" size="sm">{{ __('Archived') }}</flux:badge>
                @elseif ($canUpdate && $wearer)
                    <flux:button type="button" size="sm" variant="ghost" wire:click="openWearerForm({{ $wearer->id }})">
                        {{ __('Edit Profile') }}
                    </flux:button>
                    <flux:button type="button" size="sm" variant="ghost" wire:click="archiveWearer({{ $wearer->id }})"
                        wire:confirm="{{ __('Archive this profile? Its saved measurements and revision history will still be available.') }}">
                        {{ __('Archive') }}
                    </flux:button>
                @endif
            </div>
        @endif

        @if (! $currentMeasurementProfile)
            <flux:text class="mt-5 border-t border-zinc-200 pt-4 dark:border-white/10">{{ __('No saved measurements yet.') }}</flux:text>
        @else
            <div class="mt-5 grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
                <div>
                    <dl class="grid gap-x-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($currentMeasurementProfile->orderedValues() as $value)
                            <div class="flex items-baseline justify-between gap-2 border-b border-zinc-200 py-2 dark:border-white/10">
                                <dt class="min-w-0 text-sm font-medium">
                                    {{ $value->field_label_snapshot ?: $value->field?->name ?: __('Archived measurement') }}
                                    @if (! ($value->field?->is_active ?? false))
                                        <flux:badge color="zinc" size="sm">{{ __('Archived') }}</flux:badge>
                                    @endif
                                </dt>
                                <dd class="shrink-0 text-sm font-semibold tabular-nums">{{ $value->value }} <span class="text-xs font-normal text-zinc-500">{{ $value->unit }}</span></dd>
                            </div>
                        @endforeach
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-xs text-zinc-500">
                        <span>{{ __('Revision :revision', ['revision' => $currentMeasurementProfile->revision]) }}</span>
                        <span>{{ __('Measured: :date', ['date' => $currentMeasurementProfile->measured_at?->format('M d, Y') ?: __('Not recorded')]) }}</span>
                        <span>{{ __('Recorded by: :name', ['name' => $currentMeasurementProfile->recordedBy?->name ?: __('Former or unavailable user')]) }}</span>
                    </div>
                    @if ($currentMeasurementProfile->notes)
                        <p class="mt-3 whitespace-pre-wrap text-sm text-zinc-600 dark:text-zinc-300">{{ $currentMeasurementProfile->notes }}</p>
                    @endif
                </div>

                <div class="border-t border-zinc-200 pt-5 dark:border-white/10 xl:border-l xl:border-t-0 xl:pl-6 xl:pt-0">
                    <div class="mb-3 text-sm font-medium">{{ __('Revision History') }}</div>
                    <div class="divide-y divide-zinc-200 dark:divide-white/10">
                        @foreach ($measurementHistory as $revision)
                            <a href="{{ route('customers.measurements.show', [$customer, $revision]) }}" wire:navigate class="flex flex-wrap items-center justify-between gap-2 px-2 py-2 text-sm hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-(--tm-accent) dark:hover:bg-white/5">
                                <span>
                                    <span class="font-medium">{{ __('Revision :revision', ['revision' => $revision->revision]) }}</span>
                                    <span class="ml-1 text-xs text-zinc-500">{{ $revision->measured_at?->format('M d, Y') ?: '—' }}</span>
                                </span>
                                @if ($revision->is_current)
                                    <flux:badge color="green" size="sm">{{ __('Current') }}</flux:badge>
                                @else
                                    <span class="text-xs text-zinc-500">{{ __('View') }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    @if ($measurementHistory->onFirstPage() && $measurementHistory->hasMorePages())
                        <p class="mt-3 text-xs text-zinc-500">{{ __('Showing the 8 most recent revisions.') }}</p>
                    @endif
                    {{ $measurementHistory->links() }}
                </div>
            </div>
        @endif
        @if ($garmentHistory?->isNotEmpty())
            <section class="mt-5 border-t border-zinc-200 pt-4 dark:border-white/10">
                <flux:heading size="sm">{{ __('Garment History') }}</flux:heading>
                <ul class="mt-2 divide-y divide-zinc-200 text-sm dark:divide-white/10">
                    @foreach ($garmentHistory as $garment)
                        <li class="flex flex-wrap items-baseline justify-between gap-2 py-2">
                            <span class="font-medium">{{ $garment->item_name }}
                                @if ($garment->trashed())
                                    <span class="text-xs text-zinc-500">{{ __('Removed from order') }}</span>
                                @elseif ($garment->customer_wearer_id !== ($wearer?->id ?? $customer->personalWearer?->id))
                                    <span class="text-xs text-zinc-500">{{ __('Previous wearer') }}</span>
                                @endif
                            </span>
                            <span class="flex items-baseline gap-3 text-zinc-500">
                                {{ $garment->order->order_date?->format('d M Y') }}
                                <flux:link :href="route('orders.show', $garment->order)" wire:navigate>{{ $garment->order->order_no }}</flux:link>
                            </span>
                        </li>
                    @endforeach
                </ul>
                {{ $garmentHistory->links() }}
            </section>
        @endif
    </flux:card>

    @if ($canUpdate)
        <flux:modal wire:model="showWearerForm" class="w-full sm:max-w-md">
            <form wire:submit="saveWearer" class="space-y-5">
                <flux:heading size="lg">{{ $editingWearerId ? __('Edit Profile') : __('Add Profile') }}</flux:heading>
                <flux:input wire:model="wearerName" label="{{ __('Name') }}" maxlength="255" required autofocus />
                <flux:input wire:model="wearerRelationship" label="{{ __('Relationship (optional)') }}" maxlength="100" />
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showWearerForm', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                        {{ $editingWearerId ? __('Save Profile') : __('Add Profile') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    <div class="grid min-w-0 grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
        {{-- Customer Details --}}
        <div class="min-w-0">
            <flux:card class="studio-panel">
                <flux:heading size="lg" class="mb-4">{{ __('Customer Details') }}</flux:heading>

                <dl class="space-y-3 text-sm">
                    <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 [overflow-wrap:anywhere]">
                        <dt class="text-zinc-500">{{ __('Code') }}</dt>
                        <dd class="tabular-nums">{{ $customer->code }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 [overflow-wrap:anywhere]">
                        <dt class="text-zinc-500">{{ __('Phone') }}</dt>
                        <dd>{{ $customer->phone ?: '-' }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 [overflow-wrap:anywhere]">
                        <dt class="text-zinc-500">{{ __('Email') }}</dt>
                        <dd class="[overflow-wrap:anywhere]">{{ $customer->email ?: '-' }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 [overflow-wrap:anywhere]">
                        <dt class="text-zinc-500">{{ __('Date of Birth') }}</dt>
                        <dd>{{ $customer->dob?->format('M d, Y') ?: '-' }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 [overflow-wrap:anywhere]">
                        <dt class="text-zinc-500">{{ __('Branch') }}</dt>
                        <dd>{{ $customer->branch?->name ?: '-' }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 [overflow-wrap:anywhere]">
                        <dt class="text-zinc-500">{{ __('Created') }}</dt>
                        <dd>{{ $customer->created_at->format('M d, Y H:i') }}</dd>
                    </div>
                </dl>

                @if ($customer->whatsapp_phone)
                    <div class="mt-4 space-y-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        <flux:heading>{{ __('WhatsApp consent') }}</flux:heading>
                        <flux:text>{{ __('Order updates') }} · {{ $customer->whatsapp_opted_in_at ? __('Opted in') : __('Off') }}</flux:text>
                        <flux:text>{{ __('Promotions') }} · {{ $customer->whatsapp_marketing_opted_in_at ? __('Opted in') : __('Off') }}</flux:text>
                        @can('customers.update')
                            <flux:text>{{ __('Record only the choices the customer has given for :phone.', ['phone' => $customer->whatsapp_phone]) }}</flux:text>
                            <div class="flex flex-wrap gap-2">
                                <flux:button size="sm" wire:click="saveWhatsAppConsent('{{ $customer->whatsapp_phone }}', true, false)" wire:loading.attr="disabled">{{ __('Order updates only') }}</flux:button>
                                <flux:button size="sm" wire:click="saveWhatsAppConsent('{{ $customer->whatsapp_phone }}', true, true)" wire:loading.attr="disabled">{{ __('Updates and promotions') }}</flux:button>
                                <flux:button size="sm" wire:click="saveWhatsAppConsent('{{ $customer->whatsapp_phone }}', false, false)" wire:loading.attr="disabled">{{ __('Withdraw consent') }}</flux:button>
                            </div>
                            @error('whatsappConsent')<flux:text class="text-red-600">{{ $message }}</flux:text>@enderror
                            @if (session('whatsappConsentSaved'))<flux:text role="status">{{ session('whatsappConsentSaved') }}</flux:text>@endif
                        @endcan
                    </div>
                @endif

                @if ($customer->address)
                    <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        <flux:text class="mb-1 text-sm text-zinc-500">{{ __('Address') }}</flux:text>
                        <flux:text class="text-sm whitespace-pre-wrap">{{ $customer->address }}</flux:text>
                    </div>
                @endif

                @if ($customer->notes)
                    <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        <flux:text class="mb-1 text-sm text-zinc-500">{{ __('Notes') }}</flux:text>
                        <flux:text class="text-sm whitespace-pre-wrap">{{ $customer->notes }}</flux:text>
                    </div>
                @endif
            </flux:card>
        </div>

        {{-- Order History --}}
        <div class="min-w-0">
            <flux:card class="studio-panel">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <flux:heading size="lg">{{ __('Order History') }}</flux:heading>

                    <div class="w-36">
                        <flux:select wire:model.live="ordersPerPage" aria-label="{{ __('Orders per page') }}">
                            <flux:select.option value="10">10 {{ __('per page') }}</flux:select.option>
                            <flux:select.option value="25">25 {{ __('per page') }}</flux:select.option>
                            <flux:select.option value="50">50 {{ __('per page') }}</flux:select.option>
                        </flux:select>
                    </div>
                </div>

                @if ($orders->isEmpty())
                    <div class="py-10 text-center text-zinc-500">
                        {{ __('No order history for this customer yet.') }}
                    </div>
                @else
                    <div class="studio-table-scroll overflow-x-auto" tabindex="0" role="region" aria-label="{{ __('Order history table') }}">
                        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                            <thead>
                                <tr class="text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                    <th class="px-4 py-3">{{ __('Order No') }}</th>
                                    <th class="px-4 py-3">{{ __('Order Date') }}</th>
                                    <th class="px-4 py-3">{{ __('Status') }}</th>
                                    <th class="px-4 py-3">{{ __('Payment') }}</th>
                                    <th class="px-4 py-3">{{ __('Total') }}</th>
                                    <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                                @foreach ($orders as $order)
                                    <tr class="text-sm text-zinc-900 dark:text-zinc-100">
                                        <td class="px-4 py-3 font-medium">{{ $order->order_no }}</td>
                                        <td class="px-4 py-3">{{ $order->order_date?->format('M d, Y') ?? $order->created_at->format('M d, Y') }}</td>
                                        <td class="px-4 py-3">
                                            <flux:badge color="{{ $order->status->color() }}" size="sm">
                                                {{ $order->status->label() }}
                                            </flux:badge>
                                        </td>
                                        <td class="px-4 py-3">
                                            <flux:badge color="{{ $order->payment_status->color() }}" size="sm">
                                                {{ $order->payment_status->label() }}
                                            </flux:badge>
                                        </td>
                                        <td class="px-4 py-3 tabular-nums">{{ money_tzs($order->total) }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <flux:button size="xs" variant="ghost" :href="route('orders.show', $order)" aria-label="{{ __('View order :order', ['order' => $order->order_no]) }}" title="{{ __('View order') }}" wire:navigate>
                                                <x-icon name="visibility" class="size-4" />
                                            </flux:button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        {{ $orders->links() }}
                    </div>
                @endif
            </flux:card>
        </div>
    </div>
</flux:main>
