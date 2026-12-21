<div class="studio-workspace space-y-5">
    <x-studio.workspace-header :title="__('My Tasks')" :subtitle="__('Manage your to-do list, priorities, and task categories.')">

        <x-slot:actions>
            <flux:button
                wire:click="openCategoryModal"
                variant="outline" class="studio-hero-secondary"
            >
                <x-studio.icon name="tag" class="size-4" />
                {{ __('Categories') }}
            </flux:button>
            <button
                wire:click="openModal"
                class="studio-primary"
            >
                <x-studio.icon name="add" class="size-4" />
                {{ __('Add Task') }}
            </button>
        </x-slot:actions>
    </x-studio.workspace-header>

    <x-studio.metrics :aria-label="__('Task counts')">
        <x-studio.metric :label="__('Total Tasks')" :value="$this->stats['total']" />
        <x-studio.metric :label="__('Pending')" :value="$this->stats['pending']" />
        <x-studio.metric :label="__('Completed')" :value="$this->stats['completed']" />
        <x-studio.metric :label="__('Overdue')" :value="$this->stats['overdue']" />
    </x-studio.metrics>

    {{-- Filters & Search --}}
    <div class="studio-panel">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            {{-- Search --}}
            <div class="relative flex-1 max-w-md">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                    <x-studio.icon name="search" class="h-4 w-4 text-zinc-400" />
                </div>
                <input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    aria-label="{{ __('Search tasks') }}"
                    placeholder="{{ __('Search tasks...') }}"
                    class="block w-full rounded-xl border-0 bg-zinc-100 dark:bg-zinc-800 py-2.5 pl-10 pr-3 text-sm text-zinc-900 dark:text-white ring-1 ring-inset ring-zinc-200 dark:ring-zinc-700 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:bg-white dark:focus:bg-zinc-700 focus:ring-2 focus:ring-lime-400"
                />
            </div>

            {{-- Filters --}}
            <div class="flex flex-wrap items-center gap-3">
                {{-- Status Filter --}}
                <select
                    wire:model.live="filterStatus"
                    aria-label="{{ __('Task status') }}"
                    class="rounded-xl border-0 bg-zinc-100 dark:bg-zinc-800 py-2 pl-3 pr-8 text-sm text-zinc-900 dark:text-white ring-1 ring-inset ring-zinc-200 dark:ring-zinc-700 focus:ring-2 focus:ring-lime-400"
                >
                    <option value="all">{{ __('All Status') }}</option>
                    <option value="pending">{{ __('Pending') }}</option>
                    <option value="completed">{{ __('Completed') }}</option>
                </select>

                {{-- Category Filter --}}
                <select
                    wire:model.live="filterCategory"
                    aria-label="{{ __('Task category') }}"
                    class="rounded-xl border-0 bg-zinc-100 dark:bg-zinc-800 py-2 pl-3 pr-8 text-sm text-zinc-900 dark:text-white ring-1 ring-inset ring-zinc-200 dark:ring-zinc-700 focus:ring-2 focus:ring-lime-400"
                >
                    <option value="">{{ __('All Categories') }}</option>
                    @foreach ($this->categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>

                {{-- Priority Filter --}}
                <select
                    wire:model.live="filterPriority"
                    aria-label="{{ __('Task priority') }}"
                    class="rounded-xl border-0 bg-zinc-100 dark:bg-zinc-800 py-2 pl-3 pr-8 text-sm text-zinc-900 dark:text-white ring-1 ring-inset ring-zinc-200 dark:ring-zinc-700 focus:ring-2 focus:ring-lime-400"
                >
                    <option value="">{{ __('All Priorities') }}</option>
                    @foreach ($this->priorities as $p)
                        <option value="{{ $p['value'] }}">{{ $p['label'] }}</option>
                    @endforeach
                </select>

                {{-- Sort --}}
                <select
                    wire:model.blur="sortBy"
                    class="rounded-xl border-0 bg-zinc-100 dark:bg-zinc-800 py-2 pl-3 pr-8 text-sm text-zinc-900 dark:text-white ring-1 ring-inset ring-zinc-200 dark:ring-zinc-700 focus:ring-2 focus:ring-lime-400"
                >
                    <option value="created">{{ __('Sort: Recent') }}</option>
                    <option value="priority">{{ __('Sort: Priority') }}</option>
                    <option value="time">{{ __('Sort: Due Time') }}</option>
                </select>

                @if ($this->stats['completed'] > 0)
                    <button
                        wire:click="clearCompleted"
                        wire:confirm="{{ __('Delete all completed tasks?') }}"
                        class="text-sm text-red-500 hover:text-red-600 font-medium"
                    >
                        {{ __('Clear Completed') }}
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Tasks List --}}
    <div class="studio-panel studio-panel-flush overflow-hidden">
        <div class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
            @forelse ($todos as $todo)
                @php
                    $colors = $todo->getPriorityColors();
                    $remaining = $todo->getRemainingTime();
                    $isOverdue = $todo->isOverdue();
                @endphp
                <div
                    class="group flex items-start gap-3 px-4 py-3 transition-colors {{ $todo->is_done ? 'bg-zinc-50 dark:bg-zinc-800/30' : ($isOverdue ? 'bg-red-50/50 dark:bg-red-900/10' : 'hover:bg-zinc-50 dark:hover:bg-zinc-800/50') }}"
                    wire:key="task-{{ $todo->id }}"
                >
                    {{-- Checkbox --}}
                    <button
                        type="button"
                        wire:click="toggleDone({{ $todo->id }})"
                        wire:loading.attr="disabled"
                        wire:target="toggleDone({{ $todo->id }})"
                        aria-label="{{ $todo->is_done ? __('Reopen :task', ['task' => $todo->title]) : __('Complete :task', ['task' => $todo->title]) }}"
                        class="flex items-center justify-center size-11 shrink-0 rounded-md border transition-all mt-0.5
                            {{ $todo->is_done
                                ? 'border-(--tm-accent) bg-(--tm-accent) text-(--tm-accent-foreground)'
                                : 'border-(--studio-rule) hover:border-(--tm-accent)' }}"
                    >
                        @if ($todo->is_done)
                            <x-studio.icon name="check" class="size-4" />
                        @endif
                    </button>

                    {{-- Content --}}
                    <div class="flex-1 min-w-0">
                        <h3 class="mb-1 text-base font-medium [overflow-wrap:anywhere] {{ $todo->is_done ? 'studio-muted line-through' : '' }}">
                            {{ $todo->title }}
                        </h3>
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            {{-- Priority Badge --}}
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-xs font-semibold {{ $colors['bg'] }} {{ $colors['text'] }}">
                                <span class="size-1.5 rounded-full {{ $colors['dot'] }}"></span>
                                {{ $todo->priority->label() }}
                            </span>

                            @if ($todo->assigned_by)
                                <span class="inline-flex items-center justify-center size-5 rounded-full bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400" title="{{ __('Assigned task') }}">
                                    <i class="fa-duotone fa-crown text-[10px]"></i>
                                </span>
                            @endif

                            {{-- Category Badge --}}
                            @if ($todo->category)
                                @php $catColors = $todo->category->getColorClasses(); @endphp
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-xs font-medium {{ $catColors['bg'] }} {{ $catColors['text'] }}">
                                    <span class="size-1.5 rounded-full {{ $catColors['dot'] }}"></span>
                                    {{ $todo->category->name }}
                                </span>
                            @endif

                            {{-- Due Time / Countdown --}}
                            @if ($remaining && !$todo->is_done)
                                @if ($isOverdue)
                                    <x-studio.status tone="danger">{{ __('Overdue') }}</x-studio.status>
                                @elseif ($todo->getEffectiveDueAt()?->isToday())
                                    <x-studio.status tone="warning">{{ __('Due today') }}</x-studio.status>
                                @endif
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-xs font-medium {{ $isOverdue ? 'bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400' }}"
                                      @if(!$isOverdue && $todo->getRemainingSeconds() && $todo->getRemainingSeconds() < 3600)
                                          x-data="{ 
                                              remaining: {{ $todo->getRemainingSeconds() }},
                                              formatTime(seconds) {
                                                  if (seconds <= 0) return 'Overdue';
                                                  const h = Math.floor(seconds / 3600);
                                                  const m = Math.floor((seconds % 3600) / 60);
                                                  const s = seconds % 60;
                                                  if (h > 0) return h + 'h ' + m + 'm';
                                                  if (m > 0) return m + 'm ' + s + 's';
                                                  return s + 's';
                                              }
                                          }"
                                          x-init="setInterval(() => { remaining = Math.max(0, remaining - 1) }, 1000)"
                                          x-text="formatTime(remaining)"
                                      @endif
                                >
                                    <x-studio.icon name="time" class="size-3" />
                                    {{ $remaining }}
                                </span>
                            @endif
                        </div>

                        {{-- Note --}}
                        @if ($todo->note)
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400 {{ $todo->is_done ? 'line-through' : '' }}">
                                {{ $todo->note }}
                            </p>
                        @endif

                        {{-- Meta --}}
                        <div class="mt-2 flex items-center gap-3 text-xs text-zinc-400">
                            <span>{{ __('Created') }} {{ $todo->created_at->diffForHumans() }}</span>
                            @if ($todo->done_at)
                                <span>• {{ __('Completed') }} {{ $todo->done_at->diffForHumans() }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex flex-col items-center gap-1 sm:flex-row">
                        <button
                            type="button"
                            aria-label="{{ __('Edit :task', ['task' => $todo->title]) }}"
                            title="{{ __('Edit task') }}"
                            wire:click="editTask({{ $todo->id }})"
                            class="studio-muted flex size-10 items-center justify-center rounded-lg hover:bg-(--studio-accent-tint)"
                        >
                            <x-studio.icon name="edit" class="size-4" />
                        </button>
                        <button
                            type="button"
                            aria-label="{{ __('Delete :task', ['task' => $todo->title]) }}"
                            title="{{ __('Delete task') }}"
                            wire:click="deleteTask({{ $todo->id }})"
                            wire:confirm="{{ __('Delete this task?') }}"
                            class="flex items-center justify-center size-8 rounded-lg text-zinc-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all"
                        >
                            <x-studio.icon name="delete" class="size-4" />
                        </button>
                    </div>
                </div>
            @empty
                <div class="py-16 text-center">
                    <div class="flex items-center justify-center size-16 rounded-2xl mx-auto mb-4" style="background: rgba(163, 230, 53, 0.1);">
                        <i class="fa-duotone fa-circle-check size-8" ></i>
                    </div>
                    <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('No tasks found') }}</h3>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        @if ($search || $filterCategory || $filterPriority || $filterStatus !== 'all')
                            {{ __('Try adjusting your filters or search.') }}
                        @else
                            {{ __('Click "Add Task" to create your first task.') }}
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($todos->hasPages())
            <div class="px-4 py-3 border-t border-zinc-100 dark:border-zinc-700/50">
                {{ $todos->links() }}
            </div>
        @endif
    </div>

    @if ($this->canAssignTasks)
        <div wire:poll.15s class="studio-panel">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-white">{{ __('Assigned Tasks Progress') }}</h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Track progress updates from your staff.') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1 rounded-lg bg-zinc-100 dark:bg-zinc-800 px-2 py-1 text-zinc-600 dark:text-zinc-300">
                        <x-studio.icon name="tasks" />
                        {{ $this->assignedTaskStats['total'] }} {{ __('Total') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-blue-50 dark:bg-blue-900/30 px-2 py-1 text-blue-600 dark:text-blue-400">
                        <x-studio.icon name="time" />
                        {{ $this->assignedTaskStats['pending'] }} {{ __('In Progress') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 px-2 py-1 text-emerald-800 dark:text-emerald-300">
                        <x-studio.icon name="done" />
                        {{ $this->assignedTaskStats['completed'] }} {{ __('Completed') }}
                    </span>
                </div>
            </div>

            <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-700/50">
                @forelse ($this->trackedAssignments as $trackedTask)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="min-w-0 flex-1 basis-40 [overflow-wrap:anywhere]">
                            <p class=" text-sm font-medium text-zinc-900 dark:text-white">{{ $trackedTask->title }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ __('Assignee') }}: {{ $trackedTask->user?->name ?? __('Unknown') }}
                                •
                                @if ($trackedTask->is_done && $trackedTask->done_at)
                                    {{ __('Completed') }} {{ $trackedTask->done_at->diffForHumans() }}
                                @else
                                    {{ __('Updated') }} {{ $trackedTask->updated_at->diffForHumans() }}
                                @endif
                            </p>
                        </div>
                        <span class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-semibold {{ $trackedTask->is_done ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400' }}">
                            {{ $trackedTask->is_done ? __('Completed') : __('In Progress') }}
                        </span>
                    </div>
                @empty
                    <div class="py-3 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('No assigned tasks yet.') }}
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Add/Edit Task Modal --}}
    <flux:modal wire:model="showModal" class="max-w-md !rounded-2xl overflow-hidden p-3! sm:p-4!">
        <div class="max-h-[80vh] overflow-y-auto pr-1 custom-scrollbar-light" style="scrollbar-gutter: stable;">
            <div class="space-y-3">
                <div class="pe-8">
                    <flux:heading size="lg">{{ $editingTaskId ? __('Edit Task') : __('Add New Task') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Create a task with priority and due time.') }}</flux:text>
                </div>

                <form wire:submit="saveTask" class="space-y-2.5">
                    {{-- Task Title --}}
                    <flux:field>
                        <flux:label>{{ __('Task Name') }} *</flux:label>
                        <flux:input wire:model="title" placeholder="{{ __('Enter task name...') }}" maxlength="140" />
                        <flux:error name="title" />
                    </flux:field>

                    @if ($this->canAssignTasks)
                        <flux:field>
                            <flux:label>{{ __('Assign To') }}</flux:label>
                            <flux:select wire:model="assigneeId">
                                <flux:select.option value="">{{ __('Select staff') }}</flux:select.option>
                                @foreach ($this->assignees as $assignee)
                                    <flux:select.option value="{{ $assignee->id }}">
                                        @if ((int) $assignee->id === (int) auth()->id())
                                            {{ __('Me') }} - {{ $assignee->name }}
                                        @else
                                            {{ $assignee->name }}
                                        @endif
                                    </flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="assigneeId" />
                        </flux:field>
                    @endif

                    @php
                        $assignedToAnotherStaff = $this->canAssignTasks && $assigneeId && (int) $assigneeId !== (int) auth()->id();
                    @endphp

                    {{-- Category --}}
                    <flux:field>
                        <div class="flex items-center justify-between">
                            <flux:label>{{ __('Category') }}</flux:label>
                            @if (! $assignedToAnotherStaff)
                                <button type="button" wire:click="openCategoryModal" class="text-xs font-medium text-lime-600 hover:text-lime-700">
                                    + {{ __('New') }}
                                </button>
                            @endif
                        </div>
                        <flux:select wire:model="categoryId" :disabled="$assignedToAnotherStaff">
                            <flux:select.option value="">{{ __('No category') }}</flux:select.option>
                            @foreach ($this->categories as $category)
                                <flux:select.option value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        @if ($assignedToAnotherStaff)
                            <flux:text class="mt-1 text-xs">{{ __('Categories are only applied to your own tasks.') }}</flux:text>
                        @endif
                        <flux:error name="categoryId" />
                    </flux:field>

                    {{-- Priority --}}
                    <flux:field>
                        <flux:label>{{ __('Priority') }}</flux:label>
                        <flux:select wire:model="priority">
                            @foreach ($this->priorities as $p)
                                <flux:select.option value="{{ $p['value'] }}">{{ $p['label'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </flux:field>

                    {{-- Due Date & Time --}}
                    <div class="grid grid-cols-2 gap-2.5">
                        <flux:field>
                            <flux:label>{{ __('Due Date') }}</flux:label>
                            <flux:input type="date" wire:model="dueDate" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('Time') }}</flux:label>
                            <flux:input type="time" wire:model="dueTime" />
                        </flux:field>
                    </div>

                    {{-- Note --}}
                    <flux:field>
                        <flux:label>{{ __('Note') }}</flux:label>
                        <flux:textarea wire:model="note" placeholder="{{ __('Additional notes...') }}" rows="3" />
                        <flux:error name="note" />
                    </flux:field>

                    {{-- Actions --}}
                    <div class="flex justify-end gap-2 pt-1">
                        <flux:button type="button" variant="ghost" wire:click="closeModal">
                            {{ __('Cancel') }}
                        </flux:button>
                        <flux:button type="submit" variant="primary">
                            {{ $editingTaskId ? __('Update Task') : __('Add Task') }}
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    </flux:modal>

    {{-- Categories Modal --}}
    <flux:modal wire:model="showCategoryModal" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Manage Categories') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Create and manage your task categories.') }}</flux:text>
            </div>

            <form wire:submit="saveCategory" class="space-y-4">
                <flux:field>
                    <flux:label>{{ __('Category Name') }} *</flux:label>
                    <flux:input wire:model="categoryName" placeholder="{{ __('e.g., Work, Personal...') }}" maxlength="50" />
                    <flux:error name="categoryName" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Color') }}</flux:label>
                    <div class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-6">
                        @foreach ($this->categoryColors as $colorKey => $colorName)
                            <button
                                type="button"
                                wire:click="$set('categoryColor', '{{ $colorKey }}')"
                                class="size-8 rounded-lg transition-all {{ $categoryColor === $colorKey ? 'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-800' : 'hover:scale-110' }}"
                                style="background-color: var(--color-{{ $colorKey }}-500, #71717a);"
                                title="{{ $colorName }}"
                            ></button>
                        @endforeach
                    </div>
                </flux:field>

                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary" size="sm">
                        {{ __('Add Category') }}
                    </flux:button>
                </div>
            </form>

            {{-- Existing Categories --}}
            @if ($this->categories->count() > 0)
                <div class="border-t border-zinc-200 dark:border-zinc-700 pt-4">
                    <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-3">{{ __('Your Categories') }}</p>
                    <div class="space-y-2">
                        @foreach ($this->categories as $cat)
                            @php $catColors = $cat->getColorClasses(); @endphp
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl px-3 py-2 {{ $catColors['bg'] }}">
                                <span class="flex items-center gap-2 text-sm font-medium {{ $catColors['text'] }}">
                                    <span class="size-2.5 rounded-full {{ $catColors['dot'] }}"></span>
                                    {{ $cat->name }}
                                    <span class="text-xs opacity-60">({{ $cat->todos_count }})</span>
                                </span>
                                <button
                                    type="button"
                                    wire:click="deleteCategory({{ $cat->id }})"
                                    wire:confirm="{{ __('Delete this category? Tasks will be uncategorized.') }}"
                                    class="text-zinc-400 hover:text-red-500 transition-colors"
                                >
                                    <x-studio.icon name="delete" class="size-4" />
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex justify-end pt-2">
                <flux:button type="button" variant="ghost" wire:click="closeCategoryModal">
                    {{ __('Done') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
