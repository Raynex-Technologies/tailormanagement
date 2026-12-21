<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Payment receipt') }}</title>
    <style>body { font-family: DejaVu Sans, sans-serif; font-size: 12px; } dt { font-weight: bold; } dd { margin: 0 0 1em; }</style>
</head>
<body>
    <h1>{{ __('Payment receipt') }}</h1>
    <p>{{ __('Receipt :number', ['number' => $payment->id]) }}</p>
    <p>{{ $payment->order->branch?->name }}</p>
    @include('communications.receipt-details', ['payment' => $payment])
</body>
</html>
