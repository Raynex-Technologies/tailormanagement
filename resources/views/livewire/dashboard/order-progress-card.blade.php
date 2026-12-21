@php
    $progress = $this->progressData;
    $stages = [
        ['in_progress', __('In Progress or Ready'), 'in-progress', 'time'],
        ['completed', __('Delivered or Completed'), 'completed', 'done'],
        ['upcoming', __('New'), 'upcoming', 'orders'],
    ];
@endphp

<div class="studio-panel">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold">{{ __('Progress statistics') }}</h2>
            <p class="studio-muted text-sm">{{ $progress['period_label'] }}</p>
        </div>

        <div class="w-full sm:w-44">
            <flux:select wire:model.live="range" size="sm" aria-label="{{ __('Production progress period') }}">
                @foreach ($this->rangeOptions as $key => $label)
                    <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <div class="studio-progress-total">
        <strong>{{ $progress['progress_percent'] }}%</strong>
        <span>{{ __('Orders delivered or completed') }}</span>
    </div>

    <div class="studio-progress-track" aria-hidden="true">
        @foreach ($stages as [$key, , $tone])
            @if ($progress[$key.'_width'] > 0)
                <span data-progress="{{ $tone }}" style="width: {{ $progress[$key.'_width'] }}%"></span>
            @endif
        @endforeach
    </div>

    <dl class="studio-progress-stages">
        @foreach ($stages as [$key, $label, $tone, $icon])
            <div class="studio-progress-stage" data-progress="{{ $tone }}">
                <dt class="studio-muted order-3 text-sm">{{ $label }}</dt>
                <dd class="text-2xl font-bold tabular-nums">
                    <span class="studio-progress-icon" aria-hidden="true"><x-studio.icon :name="$icon" class="size-5" /></span>
                    {{ number_format($progress[$key.'_count']) }}
                </dd>
            </div>
        @endforeach
    </dl>

    @if ($progress['requires_branch_selection'])
        <p class="mt-3 text-xs text-amber-600 dark:text-amber-400">{{ __('Select a branch to see progress statistics.') }}</p>
    @endif
</div>
