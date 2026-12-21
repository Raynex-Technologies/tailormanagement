@props(['label', 'value', 'detail' => null])

<div {{ $attributes->class('studio-metric') }}>
    <dt>{{ $label }}</dt>
    <dd>{{ $value }}</dd>
    @if ($detail !== null)
        <dd class="studio-metric-detail">{{ $detail }}</dd>
    @endif
</div>
