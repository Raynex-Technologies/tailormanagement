@props(['name', 'variation' => null, 'sku' => null, 'warning' => null])

<div {{ $attributes->class('min-w-0') }}>
    <p class="font-medium wrap-anywhere">{{ $name }}</p>
    @if ($variation)
        <p class="mt-0.5 text-sm text-zinc-600 wrap-anywhere dark:text-zinc-400">{{ $variation }}</p>
    @endif
    @if ($sku)
        <p class="mt-0.5 text-xs text-zinc-500 wrap-anywhere dark:text-zinc-400">{{ __('SKU') }} {{ $sku }}</p>
    @endif
    @if ($warning)
        <p class="mt-1 text-sm text-amber-700 dark:text-amber-300">{{ $warning }}</p>
    @endif
</div>
