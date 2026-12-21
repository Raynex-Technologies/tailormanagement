@props(['value', 'unit' => null])

<span {{ $attributes->class('tabular-nums') }}>
    @if ($value === null)
        <span aria-label="{{ __('Pending review') }}">—</span>
    @else
        {{ rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.') }}@if ($unit) <span class="text-xs font-normal">{{ $unit }}</span>@endif
    @endif
</span>
