<flux:main class="space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item :href="route('dashboard')" icon="home" wire:navigate />
        <flux:breadcrumbs.item :href="route('orders.index')" wire:navigate>{{ __('Orders') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Payments') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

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
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">{{ __('All Payments') }}</flux:heading>
                <flux:text class="text-zinc-500">{{ __('Track received payments and review their correction history.') }}</flux:text>
            </div>
        </div>
    </flux:card>

    <div class="grid gap-4 sm:grid-cols-2">
        <flux:card class="text-center">
            <flux:text class="text-sm text-zinc-500">{{ __('Total Amount (Active Payments)') }}</flux:text>
            <flux:heading size="lg" class="mt-1 font-mono text-emerald-600 dark:text-emerald-400">
                {{ money_tzs($stats['total_amount']) }}
            </flux:heading>
        </flux:card>
        <flux:card class="text-center">
            <flux:text class="text-sm text-zinc-500">{{ __('Total Active Payments') }}</flux:text>
            <flux:heading size="lg" class="mt-1">
                {{ number_format($stats['total_count']) }}
            </flux:heading>
        </flux:card>
    </div>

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
                <flux:label for="search">{{ __('Order Number') }}</flux:label>
                <flux:input
                    id="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by order no..."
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
                <flux:select wire:model.live="perPage" class="w-24">
                    <flux:select.option value="15">15</flux:select.option>
                    <flux:select.option value="25">25</flux:select.option>
                    <flux:select.option value="50">50</flux:select.option>
                </flux:select>
                <flux:button variant="ghost" wire:click="clearFilters">
                    <x-icon name="close" class="size-4" />
                </flux:button>
            </div>
        </div>
        <div class="mt-4">
            <flux:checkbox wire:model.live="includeVoided" :label="__('Include voided payment entries')" />
        </div>
    </flux:card>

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
            <div class="overflow-x-auto custom-scrollbar-light">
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
                                <td class="px-4 py-3 text-right font-medium text-emerald-600 dark:text-emerald-400">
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
