@props(['name', 'label'])

<div class="studio-nav-group" role="group" aria-labelledby="workspace-group-{{ $name }}" data-navigation-group="{{ $name }}">
    <div class="studio-nav-group-header">
        <h2 id="workspace-group-{{ $name }}" class="studio-nav-group-label">{{ $label }}</h2>
        @isset($action)
            <div class="studio-nav-group-action hidden lg:block">{{ $action }}</div>
        @endisset
    </div>

    <div class="studio-nav-group-items">
        {{ $slot }}
    </div>
</div>
