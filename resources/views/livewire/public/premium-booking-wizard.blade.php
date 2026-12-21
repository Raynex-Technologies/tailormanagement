<div class="studio-workspace min-h-dvh px-3 py-5 sm:px-6 sm:py-8">
    <div class="mx-auto max-w-6xl">
        <header class="studio-workspace-header mx-auto mb-4 flex flex-wrap items-center justify-between gap-3" data-theme-hero>
            <div>
                <h1 class="studio-title">{{ __('Book your tailoring experience') }}</h1>
            </div>
            @if (! in_array($stage, ['service', 'complete'], true))
                <flux:button variant="outline" icon="arrow-left" wire:click="back">{{ __('Back') }}</flux:button>
            @endif
        </header>

        @if ($errors->any())
            <flux:callout class="mb-4" variant="danger" icon="exclamation-circle" role="alert">{{ $errors->first() }}</flux:callout>
        @endif

        <div class="studio-panel mx-auto max-w-4xl p-0" x-data
            x-effect="$wire.stage; $nextTick(() => { $el.querySelector('h2')?.focus({ preventScroll: true }); window.scrollTo(0, 0) })">
            @if ($stage === 'service')
                <section class="p-4 sm:p-8">
                    <div class="max-w-2xl"><h2 tabindex="-1" class="mt-2 text-2xl font-semibold">{{ __('How can we help?') }}</h2><p class="mt-2 text-zinc-500">{{ __('Choose the tailoring service you need today.') }}</p></div>
                    <div class="mt-8 grid gap-4 md:grid-cols-2">
                        @foreach ($this->services() as $key => $meta)
                            <button wire:click="chooseService('{{ $key }}')" class="group rounded-3xl border border-zinc-200 p-6 text-left transition hover:border-[var(--tm-accent)] focus-visible:ring-2 focus-visible:ring-[var(--tm-accent)]">
                                <span class="flex size-12 items-center justify-center rounded-2xl bg-[var(--tm-accent)] text-[var(--tm-accent-foreground)]"><i class="fa-duotone {{ $meta['icon'] }}"></i></span>
                                <span class="mt-5 block text-lg font-semibold">{{ $meta['name'] }}</span><span class="mt-2 block text-sm leading-6 text-zinc-500">{{ $meta['description'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </section>
            @elseif ($stage === 'contact')
                <section class="mx-auto max-w-3xl p-4 sm:p-8">
                    <h2 tabindex="-1" class="text-2xl font-semibold">{{ __('Let us know how to reach you') }}</h2>
                    <div class="mt-8 grid gap-5 sm:grid-cols-2">
                        <flux:input wire:model="fullName" label="{{ __('Full name') }}" required />
                        <x-phone-input wire:model="phone" label="{{ __('Mobile number') }}" placeholder="0712 345 678" required />
                        <flux:input wire:model="email" type="email" label="{{ __('Email (optional)') }}" />
                        <flux:input wire:model="location" label="{{ __('Location (optional)') }}" />
                    </div>
                    <div class="mt-8 flex justify-end"><flux:button wire:click="sendContactCode" variant="primary">{{ __('Send verification code') }}</flux:button></div>
                </section>
            @elseif ($stage === 'contact_verification')
                <section class="mx-auto max-w-xl p-4 text-center sm:p-10">
                    <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-amber-100 text-amber-800"><i class="fa-duotone fa-message-dots text-xl"></i></div>
                    <h2 tabindex="-1" class="mt-5 text-2xl font-semibold">{{ __('Verify your mobile number') }}</h2><p class="mt-2 text-zinc-500">{{ __('Enter the six-digit code sent to :phone.', ['phone' => $phone]) }}</p>
                    <flux:input wire:model="verificationCode" inputmode="numeric" autocomplete="one-time-code" label="{{ __('Verification code') }}" maxlength="6" class="mx-auto mt-7 max-w-xs text-center text-2xl tracking-[0.4em]" />
                    <div class="mt-6 flex flex-wrap justify-center gap-3"><flux:button wire:click="verifyContact" variant="primary">{{ __('Verify and continue') }}</flux:button><flux:button wire:click="resendContactCode" variant="ghost">{{ __('Resend') }}</flux:button></div>
                </section>
            @elseif ($stage === 'order_lookup')
                <section class="mx-auto max-w-xl p-6 sm:p-12">
                    <p class="text-sm font-semibold text-amber-700">{{ __('Existing order') }}</p><h2 tabindex="-1" class="mt-2 text-2xl font-semibold">{{ __('Enter your order number') }}</h2><p class="mt-2 text-zinc-500">{{ __('We will send another code to the mobile number recorded on that order.') }}</p>
                    <flux:input wire:model="orderNumber" class="mt-7" label="{{ __('Order number') }}" placeholder="ORD-000001" />
                    <div class="mt-7 flex justify-end"><flux:button wire:click="confirmOrder" variant="primary">{{ __('Confirm order') }}</flux:button></div>
                </section>
            @elseif ($stage === 'order_verification')
                <section class="mx-auto max-w-xl p-4 text-center sm:p-10">
                    <h2 tabindex="-1" class="text-2xl font-semibold">{{ __('Confirm this order belongs to you') }}</h2><p class="mt-2 text-zinc-500">{{ __('We sent a code to :phone.', ['phone' => $orderPhoneMasked]) }}</p>
                    <flux:input wire:model="orderVerificationCode" inputmode="numeric" autocomplete="one-time-code" label="{{ __('Verification code') }}" maxlength="6" class="mx-auto mt-7 max-w-xs text-center text-2xl tracking-[0.4em]" />
                    <div class="mt-6"><flux:button wire:click="verifyOrder" variant="primary">{{ __('Verify order') }}</flux:button></div>
                </section>
            @elseif ($stage === 'customize')
                <section class="p-4 sm:p-8">
                    <p class="text-sm font-semibold text-amber-700">{{ __('Create your garment') }}</p><h2 tabindex="-1" class="mt-2 text-2xl font-semibold">{{ __('Choose a garment') }}</h2>
                    <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4">
                        @foreach ($categories as $category)
                            <button wire:click="$set('garmentCategoryId', {{ $category->id }})" class="overflow-hidden rounded-2xl border text-left {{ $garmentCategoryId === $category->id ? 'border-[var(--tm-accent)] ring-2 ring-[var(--tm-accent)]' : 'border-zinc-200' }}">
                                <div class="aspect-square bg-zinc-100">@if($category->image_url)<img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="size-full object-cover">@else<div class="flex size-full items-center justify-center text-3xl text-zinc-300"><i class="fa-duotone fa-shirt"></i></div>@endif</div>
                                <span class="block p-3 text-sm font-semibold">{{ $category->name }}</span>
                            </button>
                        @endforeach
                    </div>
                    @if ($garmentCategoryId)
                        <h3 class="mt-10 text-lg font-semibold">{{ __('Choose your fabric') }}</h3>
                        <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
                            @forelse ($fabricVariants as $variant)
                                <button wire:click="$set('fabricVariantId', {{ $variant->id }})" class="rounded-2xl border p-3 text-left {{ $fabricVariantId === $variant->id ? 'border-[var(--tm-accent)] ring-2 ring-[var(--tm-accent)]' : 'border-zinc-200' }}">
                                    <div class="aspect-square overflow-hidden rounded-xl bg-zinc-100">@if($variant->image_url)<img src="{{ $variant->image_url }}" alt="{{ $variant->name }}" class="size-full object-cover">@else<div class="size-full" style="background: {{ $variant->swatch_hex ?: '#e4e4e7' }}"></div>@endif</div>
                                    <span class="mt-3 block font-semibold">{{ $variant->fabric?->name }}</span><span class="text-sm text-zinc-500">{{ $variant->name }}</span>
                                </button>
                            @empty
                                <div class="col-span-full rounded-2xl bg-amber-50 p-5 text-sm text-amber-800">{{ __('No fabrics have been configured for this garment yet.') }}</div>
                            @endforelse
                        </div>
                        @foreach ($groups as $group)
                            <div class="mt-9"><h3 class="font-semibold">{{ $group->name }} @if($group->is_required)<span class="text-red-500">*</span>@endif</h3><div class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4">
                                @foreach ($group->options as $choice)
                                    <button wire:click="$set('selectedChoices.{{ $group->id }}', {{ $choice->id }})" class="overflow-hidden rounded-2xl border text-left {{ ($selectedChoices[$group->id] ?? null) === $choice->id ? 'border-[var(--tm-accent)] ring-2 ring-[var(--tm-accent)]' : 'border-zinc-200' }}">
                                        <div class="aspect-[4/3] bg-zinc-100">@if($choice->image_url)<img src="{{ $choice->image_url }}" alt="{{ $choice->label }}" class="size-full object-cover">@else<div class="flex size-full items-center justify-center text-zinc-300"><i class="fa-duotone fa-swatchbook text-2xl"></i></div>@endif</div><span class="block p-3 text-sm font-semibold">{{ $choice->label }}</span>
                                    </button>
                                @endforeach
                            </div></div>
                        @endforeach
                        <div class="mt-9 grid gap-5 sm:grid-cols-2"><flux:input wire:model="quantity" type="number" min="1" label="{{ __('Quantity') }}" /><flux:input wire:model="uploads" type="file" multiple accept="image/jpeg,image/png,image/webp" label="{{ __('Inspiration images (optional)') }}" /></div>
                        <div class="mt-8 flex justify-end"><flux:button wire:click="continueCustomization" variant="primary">{{ __('Review booking') }}</flux:button></div>
                    @endif
                </section>
            @elseif ($stage === 'schedule')
                <section class="mx-auto max-w-3xl p-4 sm:p-8">
                    <h2 tabindex="-1" class="text-2xl font-semibold">{{ __('Choose a time') }}</h2>
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $branchName ?? __('Branch to be confirmed') }} &middot; {{ $timezone }}</p>
                    <flux:input wire:model.live="appointmentDate" type="date" class="mt-5" label="{{ __('Appointment date') }}" />

                    <fieldset class="mt-4">
                        <legend class="mb-2 text-sm font-medium">{{ __('Appointment times') }}</legend>
                        <div wire:loading.delay wire:target="appointmentDate" role="status">{{ __('Checking availability?') }}</div>
                        @if (! collect($availableSlots)->contains('available', true))
                            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('No times are available on this date. Choose another date.') }}</p>
                        @endif
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3" wire:loading.class="opacity-50" wire:target="appointmentDate">
                            @foreach ($availableSlots as $slot)
                                <button type="button" wire:key="slot-{{ $slot['start_at'] }}"
                                    @disabled(! $slot['available']) wire:loading.attr="disabled" wire:target="appointmentDate"
                                    wire:click="$set('selectedSlot', '{{ $slot['start_at'] }}')"
                                    aria-pressed="{{ $selectedSlot === $slot['start_at'] ? 'true' : 'false' }}"
                                    @class(['min-h-12 rounded-lg border px-2 py-2 text-sm font-medium disabled:opacity-55', 'border-[var(--tm-accent)] bg-[var(--tm-accent)] text-[var(--tm-accent-foreground)]' => $selectedSlot === $slot['start_at'], 'border-zinc-300 dark:border-zinc-600' => $selectedSlot !== $slot['start_at']])>
                                    <span class="block">{{ $slot['label'] }}</span>
                                    @unless ($slot['available']) <span class="block text-xs">{{ __('Unavailable') }}</span> @endunless
                                </button>
                            @endforeach
                        </div>
                    </fieldset>

                    <flux:textarea wire:model="notes" class="mt-5" label="{{ __('Notes (optional)') }}" />
                    <div class="mt-6 flex justify-end">
                        <flux:button wire:click="continueSchedule" variant="primary" wire:loading.attr="disabled" wire:target="continueSchedule,appointmentDate" class="w-full sm:w-auto">{{ __('Review appointment') }}</flux:button>
                    </div>
                </section>
            @elseif ($stage === 'review')
                <section class="mx-auto max-w-3xl p-4 sm:p-8">
                    <h2 tabindex="-1" class="text-2xl font-semibold">{{ __('Review your request') }}</h2>
                    <dl class="mt-5 grid grid-cols-2 gap-3">
                        @foreach ([
                            __('Service') => $this->services()[$service]['name'] ?? '',
                            __('Branch') => $branchName ?? __('Branch to be confirmed'),
                            __('Date') => $selectedSlotLabel ? \Carbon\CarbonImmutable::parse($appointmentDate, $timezone)->format('D, d M Y') : null,
                            __('Time') => $selectedSlotLabel ? $selectedSlotLabel.' ('.$timezone.')' : null,
                            __('Order') => $orderNumber ?: null,
                            __('Customer') => $fullName,
                            __('Mobile') => $phone,
                            __('Notes') => $notes ?: null,
                        ] as $label => $value)
                            @if ($value !== null)
                                <div @class(['min-w-0 rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800', 'col-span-2' => $label === __('Notes')])>
                                    <dt class="text-sm text-zinc-600 dark:text-zinc-400">{{ $label }}</dt>
                                    <dd class="mt-1 font-medium wrap-anywhere">{{ $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                    <div class="mt-6 flex justify-end">
                        <flux:button wire:click="submit" variant="primary" wire:loading.attr="disabled" wire:target="submit" class="w-full sm:w-auto">{{ __('Submit request') }}</flux:button>
                    </div>
                </section>
            @elseif ($stage === 'complete')
                <section class="mx-auto max-w-xl p-6 text-center sm:p-10" aria-live="polite">
                    <x-studio.status :tone="$appointmentOutcome === 'confirmed' ? 'success' : 'warning'">
                        {{ $appointmentOutcome === 'confirmed' ? __('Confirmed') : __('Pending review') }}
                    </x-studio.status>
                    <h2 tabindex="-1" class="mt-4 text-2xl font-semibold">{{ $appointmentOutcome === 'confirmed' ? __('Appointment confirmed') : __('Request received') }}</h2>
                    <p class="mt-3 text-zinc-600 dark:text-zinc-400">
                        @if ($appointmentOutcome === 'confirmed')
                            {{ $branchName }} &middot; {{ \Carbon\CarbonImmutable::parse($appointmentDate, $timezone)->format('D, d M Y') }} &middot; {{ $selectedSlotLabel }} ({{ $timezone }})
                        @elseif ($appointmentOutcome)
                            {{ __('Your requested time is awaiting approval. The studio will confirm your appointment separately.') }}
                        @else
                            {{ __('The studio will review your request and contact you.') }}
                        @endif
                    </p>
                    <p class="mt-5 text-sm font-medium">{{ __('Booking reference') }}</p>
                    <p class="mt-1 font-mono text-lg font-semibold wrap-anywhere">{{ $confirmationNumber }}</p>
                </section>
            @endif
        </div>
    </div>
</div>
