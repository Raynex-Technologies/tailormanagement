<flux:main class="studio-workspace space-y-4">
    <x-studio.workspace-header :title="__('Appointments')" :subtitle="__('Review fitting schedules and appointment statuses.')">
        <x-slot:status>
            <flux:badge>{{ number_format($appointments->total()) }} {{ __('appointments') }}</flux:badge>
        </x-slot:status>

        <x-slot:meta>
            {{ __('Time zone') }} &middot; {{ $timezone }}
        </x-slot:meta>
    </x-studio.workspace-header>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
    @endif

    @if ($returnUrl)
        <a href="{{ $returnUrl }}" class="studio-link text-sm font-medium" wire:navigate>{{ $returnLabel }}</a>
    @endif

    <flux:card>
        <div class="grid gap-4 md:grid-cols-6">
            <flux:input wire:model.live.debounce.300ms="search" label="{{ __('Search') }}" icon="magnifying-glass" placeholder="{{ __('Search reference, name, phone') }}" class="md:col-span-2" />
            <flux:input type="date" wire:model.live="date" label="{{ __('Date') }}" />
            <flux:select wire:model.live="status" label="{{ __('Appointment status') }}">
                <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
                @foreach ($statuses as $option)
                    <flux:select.option value="{{ $option }}">{{ str($option)->headline() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="appointmentTypeId" label="{{ __('Appointment type') }}">
                <flux:select.option value="">{{ __('All types') }}</flux:select.option>
                @foreach ($types as $type)
                    <flux:select.option value="{{ $type->id }}">{{ $type->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="branchId" label="{{ __('Branch') }}">
                <flux:select.option value="">{{ __('All branches') }}</flux:select.option>
                @foreach ($branches as $branch)
                    <flux:select.option value="{{ $branch->id }}">{{ $branch->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </flux:card>

    <flux:card>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="{{ __('Appointment schedule') }}">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wider text-zinc-500">
                        <th class="px-4 py-3">{{ __('Reference') }}</th>
                        <th class="px-4 py-3">{{ __('Customer') }}</th>
                        <th class="px-4 py-3">{{ __('Type') }}</th>
                        <th class="px-4 py-3">{{ __('Time') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($appointments as $appointment)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                            <td class="px-4 py-3 font-mono text-xs">{{ $appointment->appointment_number }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $appointment->customer_name ?: '-' }}</div>
                                <div class="text-xs text-zinc-500">{{ $appointment->customer_phone ?: '-' }} @if($appointment->branch) · {{ $appointment->branch->name }} @endif</div>
                            </td>
                            <td class="px-4 py-3">{{ $appointment->type?->name }}</td>
                            <td class="px-4 py-3">{{ $appointment->scheduled_start_at->format('M j, H:i') }}</td>
                            <td class="px-4 py-3"><x-studio.status :tone="$appointment->status_tone">{{ __(str($appointment->status)->headline()->toString()) }}</x-studio.status></td>
                            <td class="px-4 py-3 text-right"><flux:button size="xs" variant="ghost" wire:click="selectAppointment({{ $appointment->id }})">{{ __('Manage') }}</flux:button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-zinc-500">{{ __('No appointments found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($appointments->hasPages())
            <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">{{ $appointments->links() }}</div>
        @endif
    </flux:card>

    <flux:modal wire:model="showDetails" class="max-w-4xl">
        @if ($selectedAppointment)
            <div class="space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">{{ $selectedAppointment->appointment_number }}</flux:heading>
                        <flux:text>{{ $selectedAppointment->type?->name }} · {{ $selectedAppointment->scheduled_start_at->format('M j, Y H:i') }}</flux:text>
                    </div>
                    <x-studio.status :tone="$selectedAppointment->status_tone">{{ __(str($selectedAppointment->status)->headline()->toString()) }}</x-studio.status>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="font-semibold">{{ __('Customer') }}</div>
                        <div class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $selectedAppointment->customer_name }}<br>{{ $selectedAppointment->customer_phone }}<br>{{ $selectedAppointment->customer_email ?: '-' }}</div>
                    </div>
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="font-semibold">{{ __('Schedule') }}</div>
                        <div class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $selectedAppointment->scheduled_start_at->format('M j, Y H:i') }}<br>{{ $selectedAppointment->scheduled_end_at->format('H:i') }}<br>{{ $selectedAppointment->branch?->name ?? __('Global') }}<br>{{ $timezone }}</div>
                    </div>
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="font-semibold">{{ __('Booking') }}</div>
                        <div class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $selectedAppointment->booking?->booking_number ?? '-' }}<br>{{ $selectedAppointment->customer_note ?: '-' }}</div>
                    </div>
                </div>

                @if ($errors->any())
                    <flux:callout variant="danger" icon="exclamation-circle" role="alert">{{ $errors->first() }}</flux:callout>
                @endif

                <flux:textarea label="{{ __('Reason or internal note') }}" wire:model="actionNote" rows="2" placeholder="{{ __('Reason or internal note') }}" />

                @if ($fittingConfirmed)
                    <flux:callout variant="success">{{ __('Customer confirmed this fitting time.') }}</flux:callout>
                @endif
                @foreach ($customerReschedules as $change)
                    <div class="flex flex-wrap items-center gap-2" wire:key="customer-reschedule-{{ $change->id }}">
                        <flux:text>{{ __('Customer requested :date', ['date' => $change->requested_start_at->format('d M Y, H:i')]) }}</flux:text>
                        @can('appointments.reschedule')
                            <flux:button size="sm" wire:click="reviewCustomerReschedule({{ $change->id }}, true)">{{ __('Approve time') }}</flux:button>
                            <flux:button size="sm" wire:click="reviewCustomerReschedule({{ $change->id }}, false)">{{ __('Decline request') }}</flux:button>
                        @endcan
                    </div>
                @endforeach

                <div class="flex flex-wrap gap-2">
                    @if (in_array($selectedAppointment->status, \App\Models\Appointment::REVIEW_STATUSES, true))
                    @can('appointments.approve')
                        <flux:button wire:click="approve" wire:loading.attr="disabled" wire:target="approve" variant="primary">{{ __('Approve') }}</flux:button>
                    @endcan
                    @endif
                    @if (in_array($selectedAppointment->status, \App\Models\Appointment::REVIEW_STATUSES, true))
                    @can('appointments.decline')
                        <flux:button wire:click="decline" wire:loading.attr="disabled" wire:target="decline" variant="danger">{{ __('Decline') }}</flux:button>
                    @endcan
                    @endif
                    @if (in_array($selectedAppointment->status, \App\Models\Appointment::BLOCKING_STATUSES, true))
                    @can('appointments.cancel')
                        <flux:button wire:click="cancel" wire:loading.attr="disabled" wire:target="cancel" variant="ghost" wire:confirm="{{ __('Cancel this appointment?') }}">{{ __('Cancel') }}</flux:button>
                    @endcan
                    @endif
                    @if (in_array($selectedAppointment->status, \App\Models\Appointment::SCHEDULED_STATUSES, true))
                    @can('appointments.complete')
                        <flux:button wire:click="complete" wire:loading.attr="disabled" wire:target="complete" variant="ghost">{{ __('Mark Completed') }}</flux:button>
                    @endcan
                    @endif
                </div>

                @if (in_array($selectedAppointment->status, \App\Models\Appointment::BLOCKING_STATUSES, true))
                    @can('appointments.reschedule')
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="mb-3 font-semibold">{{ __('Reschedule') }}</div>
                        <div class="grid gap-4 md:grid-cols-3">
                            <flux:input type="date" wire:model.live="rescheduleDate" label="{{ __('New date') }}" />
                            <flux:select wire:model="selectedSlot" label="{{ __('New time') }}" class="md:col-span-2">
                                <flux:select.option value="">{{ __('Choose available slot') }}</flux:select.option>
                                @foreach ($availableSlots as $slot)
                                    <flux:select.option value="{{ $slot['start_at'] }}">{{ $slot['label'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        @if (empty($availableSlots))
                            <flux:text class="mt-2 text-sm text-amber-600">{{ __('No slots are available for this date. Choose another date.') }}</flux:text>
                        @endif
                        <div class="mt-4 flex justify-end">
                            <flux:button wire:click="reschedule" wire:loading.attr="disabled" wire:target="reschedule" variant="primary">{{ __('Reschedule') }}</flux:button>
                        </div>
                    </div>
                @endcan
                    @endif

                <div class="flex justify-end">
                    <flux:button type="button" variant="ghost" wire:click="closeDetails">{{ __('Close') }}</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>
</flux:main>
