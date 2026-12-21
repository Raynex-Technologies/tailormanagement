@props(['tone' => 'neutral'])

<span {{ $attributes->class('studio-status') }} data-tone="{{ $tone }}">{{ $slot }}</span>
