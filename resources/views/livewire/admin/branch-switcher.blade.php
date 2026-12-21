<div @if ($branches->count() > 1) class="studio-sidebar-footer" data-sidebar-branch-switcher @endif>
    @if ($branches->count() > 1)
        <div class="studio-branch-field">
            <label for="sidebar-active-branch" class="studio-branch-label">{{ __('Active branch') }}</label>
            <div class="relative">
                <x-studio.icon name="branch" class="studio-branch-icon size-4" />
                <select
                    id="sidebar-active-branch"
                    wire:model.live="selectedBranchId"
                    class="studio-branch-select w-full appearance-none py-2 pl-8 pr-7 text-sm font-medium"
                >
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
                <x-studio.icon name="down" class="studio-branch-chevron size-3" />
            </div>
        </div>
        <x-studio.navigation-tooltip :label="__('Show branch switcher')">
            <button
                type="button"
                class="studio-branch-rail studio-shell-action"
                aria-label="{{ __('Show branch switcher') }}"
                @click="desktopSidebarCollapsed = false; $nextTick(() => document.getElementById('sidebar-active-branch').focus())"
            >
                <x-studio.icon name="branch" class="size-5" />
            </button>
        </x-studio.navigation-tooltip>
    @endif
</div>
