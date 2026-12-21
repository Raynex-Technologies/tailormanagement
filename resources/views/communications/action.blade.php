@component('layouts.public')
    <div class="mx-auto max-w-2xl space-y-5 px-4 py-8 sm:px-6 sm:py-12">
        @if ($example ?? false)
            <flux:card>
                <flux:heading size="xl">{{ __('Customer message preview') }}</flux:heading>
                <flux:text>{{ __('An order update can open a private invoice, receipt, fitting or collection page here.') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="space-y-5">
                <div>
                    <flux:text>{{ $branch->name }}</flux:text>
                    <flux:heading size="xl">{{ __($grant::LABELS[$grant->action]) }}</flux:heading>
                </div>
                @if ($errors->any())
                    <flux:callout variant="danger" role="alert">{{ $errors->first() }}</flux:callout>
                @endif
                @php($directions = filled($branch->address) ? 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($branch->address) : null)
                @if ($grant->action === 'invoice')
                    <flux:text>{{ __('Invoice :number', ['number' => $subject->invoice_no]) }}</flux:text>
                    <div class="flex flex-wrap gap-2">
                        <flux:button :href="route('message-actions.show', [$token, 'view' => 'document'])" target="_blank" rel="noopener noreferrer">{{ __('Open invoice') }}</flux:button>
                        <flux:button variant="primary" :href="route('message-actions.show', [$token, 'download' => 1])">{{ __('Download invoice PDF') }}</flux:button>
                        @if ($paymentPortal)
                            <flux:button :href="$paymentPortal">{{ __('Pay in customer account') }}</flux:button>
                        @endif
                    </div>
                @elseif ($grant->action === 'pay')
                    <flux:text>{{ __('Order :number', ['number' => $subject->order_no]) }}</flux:text>
                    <flux:button variant="primary" :href="$paymentPortal">{{ __('Continue to account payment') }}</flux:button>
                @elseif ($grant->action === 'receipt')
                    @include('communications.receipt-details', ['payment' => $subject])
                    <flux:button variant="primary" :href="route('message-actions.show', [$token, 'download' => 1])">{{ __('Download receipt PDF') }}</flux:button>
                @elseif ($grant->action === 'directions')
                    @if ($directions)
                        <flux:text>{{ $branch->address }}</flux:text>
                        <flux:button variant="primary" :href="$directions" target="_blank" rel="noopener noreferrer">{{ __('Open directions') }}</flux:button>
                    @else
                        <flux:text>{{ __('Contact the branch for directions.') }}</flux:text>
                    @endif
                @elseif ($grant->action === 'fitting')
                    <flux:text>{{ __('Fitting :number · :date', ['number' => $subject->appointment_number, 'date' => $subject->scheduled_start_at->format('d M Y, H:i')]) }}</flux:text>
                    @if ($recorded)
                        <flux:callout role="status">{{ match ($reschedule?->status) {
                            'pending' => __('The branch has received your reschedule request. Your current fitting is reserved until staff confirm the change.'),
                            'declined' => __('The branch declined the requested time. Your current fitting is still reserved.'),
                            'approved' => __('The branch approved your reschedule request.'),
                            default => __('Your fitting confirmation has been recorded.'),
                        } }}</flux:callout>
                    @else
                        <form action="{{ route('message-actions.respond', $token) }}" method="POST">
                            @csrf
                            <flux:button type="submit" variant="primary" name="choice" value="confirm">{{ __('Confirm fitting') }}</flux:button>
                        </form>
                        <div class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <flux:heading>{{ __('Request another time') }}</flux:heading>
                            <form action="{{ route('message-actions.show', $token) }}" method="GET" class="flex flex-wrap items-end gap-2">
                                <flux:input type="date" name="date" :value="$date" :min="today()->toDateString()" :max="today()->addDays(30)->toDateString()" :label="__('Preferred date')" required />
                                <flux:button type="submit">{{ __('Check times') }}</flux:button>
                            </form>
                            @if ($slots->isEmpty())
                                <flux:text>{{ __('No available times on this date.') }}</flux:text>
                            @else
                                <form action="{{ route('message-actions.respond', $token) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <input type="hidden" name="date" value="{{ $date }}">
                                    <flux:select name="slot" :label="__('Available times')" required>
                                        <option value="">{{ __('Choose a time') }}</option>
                                        @foreach ($slots as $slot)
                                            <option value="{{ $slot['start_at'] }}">{{ $slot['label'] }}</option>
                                        @endforeach
                                    </flux:select>
                                    <flux:button type="submit" name="choice" value="reschedule">{{ __('Send reschedule request') }}</flux:button>
                                </form>
                            @endif
                        </div>
                    @endif
                @else
                    <flux:text>{{ __('Order :number', ['number' => $subject->order_no]) }}</flux:text>
                    @if ($recorded)
                        <flux:callout variant="success" role="status">{{ $grant->action === 'collection' ? __('The branch has received your collection confirmation.') : __('Thank you. Your feedback has been recorded.') }}</flux:callout>
                    @elseif ($grant->action === 'collection')
                        <form action="{{ route('message-actions.respond', $token) }}" method="POST">
                            @csrf
                            <flux:button type="submit" variant="primary">{{ __('Confirm I will collect it') }}</flux:button>
                        </form>
                    @else
                        <form action="{{ route('message-actions.respond', $token) }}" method="POST" class="space-y-3">
                            @csrf
                            <flux:select name="rating" :label="__('Rating out of 5')" required>
                                <option value="">{{ __('Choose a rating') }}</option>
                                @foreach (range(5, 1) as $rating)
                                    <option value="{{ $rating }}" @selected((string) old('rating') === (string) $rating)>{{ $rating }}</option>
                                @endforeach
                            </flux:select>
                            <flux:textarea name="comment" :label="__('Comment')" maxlength="1000">{{ old('comment') }}</flux:textarea>
                            <flux:button type="submit" variant="primary">{{ __('Send feedback') }}</flux:button>
                        </form>
                    @endif
                    @if ($grant->action === 'collection' && $directions)
                        <flux:button :href="$directions" target="_blank" rel="noopener noreferrer">{{ __('Get directions') }}</flux:button>
                    @endif
                @endif
            </flux:card>
        @endif
    </div>
@endcomponent
