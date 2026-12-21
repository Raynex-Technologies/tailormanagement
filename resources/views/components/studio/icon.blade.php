@props(['name'])

<svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false" {{ $attributes->class('studio-icon') }}>
    @include('components.studio.icons.'.$name)
</svg>
