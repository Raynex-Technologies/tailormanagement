<flux:main class="studio-workspace space-y-4">
    <x-studio.workspace-header :title="__('Payments')" :subtitle="__('Track received payments and review their correction history.')">
        <x-slot:breadcrumbs>
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                <flux:breadcrumbs.item :href="route('orders.index')" wire:navigate>{{ __('Orders') }}</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ __('Payments') }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
        </x-slot:breadcrumbs>
    </x-studio.workspace-header>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('success') }}
        </flux:callout>
    @endif

    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-circle">
            {{ session('error') }}
        </flux:callout>
    @endif

    <flux:card>
        <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6">
            @if ($branches->isNotEmpty())
                <div class="xl:col-span-1">
                    <flux:label for="branchFilter">{{ __('Branch') }}</flux:label>
                    <flux:select id="branchFilter" wire:model.live="branchFilter">
                        <flux:select.option value="">{{ __('All Branches') }}</flux:select.option>
                        @foreach ($branches as $branch)
                            <flux:select.option value="{{ $branch->id }}">{{ $branch->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            @endif

            <div class="{{ $branches->isNotEmpty() ? 'xl:col-span-2' : 'xl:col-span-3' }}">
                <flux:input label="{{ __('Search') }}"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search order or payment reference...') }}"
                    icon="magnifying-glass"
                />
            </div>

            <div class="xl:col-span-1">
                <flux:label for="dateFrom">{{ __('From') }}</flux:label>
                <flux:input id="dateFrom" type="date" wire:model.live="dateFrom" />
            </div>

            <div class="xl:col-span-1">
                <flux:label for="dateTo">{{ __('To') }}</flux:label>
                <flux:input id="dateTo" type="date" wire:model.live="dateTo" />
            </div>

            <div class="flex items-end gap-2 xl:col-span-1">
                <flux:select wire:model.live="perPage" label="{{ __('Rows') }}" class="min-w-16">
                    <flux:select.option value="15">15</flux:select.option>
                    <flux:select.option value="25">25</flux:select.option>
                    <flux:select.option value="50">50</flux:select.option>
                </flux:select>
                <flux:button variant="ghost" wire:click="clearFilters">
                    {{ __('Reset') }}
                </flux:button>
            </div>
        </div>
        <div class="mt-4">
            <flux:checkbox wire:model.live="includeVoided" :label="__('Include voided payment entries')" />
        </div>
    </flux:card>

    <x-studio.metrics aria-label="{{ __('Filtered payment totals') }}">
        <x-studio.metric :label="__('Active payments')" :value="number_format($stats['total_count'])" />
        <x-studio.metric :label="__('Amount received')" :value="money_tzs($stats['total_amount'])" />
    </x-studio.metrics>

    @if ($matchingOrder)
        @php($summary = $matchingOrder->financialSummary())
        <div class="studio-panel flex flex-wrap items-center justify-between gap-3" data-payment-order-summary>
            <a class="studio-link font-semibold" href="{{ route('orders.show', $matchingOrder) }}" wire:navigate>{{ $matchingOrder->order_no }}</a>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                <span>{{ __('Order total') }} <strong class="tabular-nums">{{ money_tzs($summary['total']) }}</strong></span>
                <span>{{ __('Paid to date') }} <strong class="tabular-nums">{{ money_tzs($summary['paid']) }}</strong></span>
                <span>{{ __('Current balance') }} <strong class="tabular-nums">{{ money_tzs($summary['balance']) }}</strong></span>
                <flux:badge size="sm" color="{{ $summary['status']->color() }}">{{ $summary['status']->label() }}</flux:badge>
            </div>
        </div>
    @endif

    @if (! $showEditAmountModal)
        @error('payment')
            <flux:callout variant="danger" icon="exclamation-circle">{{ $message }}</flux:callout>
        @enderror
    @endif

    <flux:card>
        @if ($payments->isEmpty())
            <div class="py-12 text-center">
                <x-icon name="payments" class="mx-auto size-12 text-zinc-300 dark:text-zinc-600" />
                <flux:heading size="lg" class="mt-4">{{ __('No payments found') }}</flux:heading>
                <flux:text class="text-zinc-500">{{ __('Try changing the selected filters.') }}</flux:text>
            </div>
        @else
            <div class="overflow-x-auto custom-scrollbar-light" role="region" aria-label="{{ __('Payments and corrections') }}" tabindex="0">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                    <thead>
                        <tr class="text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Branch') }}</th>
                            <th class="px-4 py-3">{{ __('Order No') }}</th>
                            <th class="px-4 py-3">{{ __('Customer') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Amount') }}</th>
                            <th class="px-4 py-3">{{ __('Method') }}</th>
                            <th class="px-4 py-3">{{ __('Reference') }}</th>
                            <th class="px-4 py-3">{{ __('Received By') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($payments as $payment)
                            <tr class="text-sm text-zinc-900 dark:text-zinc-100 hover:bg-zinc-50 dark:hover:bg-zinc-800/40">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    {{ $payment->paid_at?->format('M d, Y H:i') ?? '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    {{ $payment->branch?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($payment->order)
                                        <a href="{{ route('orders.show', $payment->order) }}" wire:navigate class="text-[var(--tm-accent)] hover:underline">
                                            {{ $payment->order->order_no }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    {{ $payment->order?->customer?->name ?? '-' }}
                                </td>
                                <td @class(['whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums', 'text-zinc-500' => $payment->trashed(), 'text-emerald-700 dark:text-emerald-400' => ! $payment->trashed()])>
                                    {{ money_tzs($payment->amount) }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ $payment->paymentMethod?->name ?? __('Default') }}
                                </td>
                                <td class="px-4 py-3 text-zinc-500">
                                    {{ $payment->reference ?: '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ $payment->receiver?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($payment->trashed())
                                        <flux:badge color="red" size="sm">{{ __('Voided') }}</flux:badge>
                                    @elseif ($payment->isGatewayLinked())
                                        <flux:badge size="sm">{{ __('Gateway payment') }}</flux:badge>
                                    @else
                                        <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        @if ($payment->corrections_count > 0)
                                            <flux:button size="xs" variant="ghost" wire:click="openHistoryModal({{ $payment->id }})">
                                                {{ __('History') }} ({{ $payment->corrections_count }})
                                            </flux:button>
                                        @endif
                                        @if ($canEditAmounts && ! $payment->trashed() && ! $payment->isGatewayLinked())
                                            <flux:button size="xs" variant="ghost" wire:click="openEditAmountModal({{ $payment->id }})">
                                                <x-icon name="edit" class="mr-1 size-4" />
                                                {{ __('Correct Amount') }}
                                            </flux:button>
                                        @endif
                                        @if ($canVoidPayments && ! $payment->trashed() && ! $payment->isGatewayLinked())
                                            <flux:button size="xs" variant="ghost" wire:click="openVoidPaymentModal({{ $payment->id }})">
                                                {{ __('Void Entry') }}
                                            </flux:button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    {{ $payments->links() }}
                </div>
            @endif
        @endif
    </flux:card>

    <flux:modal wire:model="showEditAmountModal" class="w-full max-w-md">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $voidingPayment ? __('Void Payment Entry') : __('Correct Payment Amount') }}</flux:heading>
                <flux:text class="text-zinc-500">
                    {{ __('Order') }}: {{ $editingOrderNo }} · {{ __('Current amount') }}: {{ money_tzs($originalAmount ?: 0) }}
                </flux:text>
                <flux:text class="mt-2 text-zinc-500">
                    {{ $voidingPayment
                        ? __('This entry will be excluded from payment totals. Its original details and the reason will remain in history. This does not refund money.')
                        : __('The order balance will be recalculated. The original amount, your name and reason will remain in history.') }}
                </flux:text>
            </div>

            <form wire:submit="{{ $voidingPayment ? 'voidPayment' : 'updateAmount' }}" class="space-y-4">
                @error('payment')
                    <flux:callout variant="danger">{{ $message }}</flux:callout>
                @enderror
                @if (! $voidingPayment)
                <div>
                    <flux:label for="editingAmount">{{ __('Correct amount') }} *</flux:label>
                    <x-money-input
                        id="editingAmount"
                        step="0.01"
                        min="0.01"
                        wire:model.blur="editingAmount"
                    />
                    @error('editingAmount')
                        <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text>
                    @enderror
                </div>
                @endif

                <div>
                    <flux:label for="correctionReason">{{ __('Reason for correction') }} *</flux:label>
                    <flux:textarea id="correctionReason" wire:model="correctionReason" rows="3" maxlength="1000" placeholder="Explain what was entered incorrectly..." />
                    @error('correctionReason')
                        <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text>
                    @enderror
                </div>

                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showEditAmountModal', false)">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button type="submit" :variant="$voidingPayment ? 'danger' : 'primary'" wire:loading.attr="disabled" wire:target="updateAmount,voidPayment">
                        {{ $voidingPayment ? __('Confirm Void') : __('Save Correction') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    <flux:modal wire:model="showHistoryModal" class="w-full max-w-xl">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Payment Correction History') }}</flux:heading>
            @if ($historyPayment)
                <flux:text>{{ __('Payment entry') }} #{{ $historyPayment->id }}</flux:text>
                @forelse ($historyPayment->corrections as $correction)
                    <div class="space-y-2 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex flex-wrap justify-between gap-2">
                            <flux:heading>{{ $correction->action === 'voided' ? __('Entry Voided') : __('Amount Corrected') }}</flux:heading>
                            <flux:text class="text-sm text-zinc-500">{{ $correction->created_at->format('M d, Y H:i') }}</flux:text>
                        </div>
                        <flux:text>
                            {{ money_tzs($correction->old_amount) }} → {{ $correction->new_amount === null ? __('Voided') : money_tzs($correction->new_amount) }}
                        </flux:text>
                        <flux:text class="whitespace-pre-wrap break-words">{{ $correction->reason }}</flux:text>
                        <flux:text class="text-sm text-zinc-500">{{ __('By') }} {{ $correction->corrected_by_name }}</flux:text>
                    </div>
                @empty
                    <flux:text>{{ __('No corrections recorded.') }}</flux:text>
                @endforelse
            @endif
            <div class="flex justify-end">
                <flux:button variant="ghost" wire:click="$set('showHistoryModal', false)">{{ __('Close') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</flux:main>
