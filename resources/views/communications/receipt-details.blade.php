<dl>
    <dt>{{ __('Order') }}</dt>
    <dd>{{ $payment->order->order_no }}</dd>
    <dt>{{ __('Amount received') }}</dt>
    <dd>{{ money_currency($payment->amount, $payment->order->currency ?: 'TZS') }}</dd>
    <dt>{{ __('Payment date') }}</dt>
    <dd>{{ $payment->paid_at?->format('d M Y, H:i') ?? $payment->created_at->format('d M Y, H:i') }}</dd>
    @if ($payment->paymentMethod)
        <dt>{{ __('Payment method') }}</dt>
        <dd>{{ $payment->paymentMethod->name }}</dd>
    @endif
</dl>
