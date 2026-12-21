<div
    class="flex h-[calc(100dvh-4rem)] min-w-0 flex-col"
    x-data="{
        init() {
            this.scrollToBottom();
            Livewire.on('message-sent', () => {
                this.$nextTick(() => this.scrollToBottom());
            });
        },
        scrollToBottom() {
            const container = this.$refs.messagesContainer;
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        }
    }"
    wire:poll.5s="markAsRead"
>
    <x-studio.workspace-header :title="$conversation->getDisplayNameFor(auth()->user())" :subtitle="__('Read and reply to this staff conversation.')" class="shrink-0">
        <x-slot:breadcrumbs>
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('dashboard')" icon="home" :aria-label="__('Dashboard')" wire:navigate />
                <flux:breadcrumbs.item :href="route('messages.index')" wire:navigate>{{ __('Messages') }}</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $conversation->getDisplayNameFor(auth()->user()) }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
        </x-slot:breadcrumbs>

        <x-slot:leading>
            @if ($conversation->isGroup())
                <span class="studio-client-initials" aria-hidden="true"><x-icon name="group" class="size-5" /></span>
            @else
                @php($otherUser = $this->participants->where('id', '!=', auth()->id())->first())
                <flux:avatar
                    :name="$otherUser?->name ?? 'Unknown'"
                    :initials="$otherUser ? Str::of($otherUser->name)->explode(' ')->take(2)->map(fn ($w) => Str::substr($w, 0, 1))->implode('') : '?'"
                />
            @endif
        </x-slot:leading>

        <x-slot:meta>
            {{ __('Staff message').' · '.($conversation->branch?->name ?? __('Branch unavailable')) }}
        </x-slot:meta>

        <x-slot:actions>
            <flux:button variant="outline" class="studio-hero-secondary" icon="arrow-left" :href="route('messages.index')" wire:navigate :aria-label="__('Back to messages')" />

            @if ($conversation->isGroup())
                <flux:button variant="outline" class="studio-hero-secondary" wire:click="$set('showParticipantsModal', true)">
                    {{ trans_choice(':count participant|:count participants', $this->participants->count()) }}
                </flux:button>
                @can('addParticipants', $conversation)
                    <flux:button variant="outline" class="studio-hero-secondary" :aria-label="__('Add participants')" wire:click="openAddParticipantsModal">
                        <x-icon name="person_add" class="size-4" />
                    </flux:button>
                @endcan
            @endif
        </x-slot:actions>
    </x-studio.workspace-header>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="flex-shrink-0 px-4 py-2">
            <flux:callout variant="success" icon="check-circle">
                {{ session('success') }}
            </flux:callout>
        </div>
    @endif

    {{-- Messages Container --}}
    <div
        x-ref="messagesContainer"
        role="log"
        aria-label="{{ __('Conversation history') }}"
        tabindex="0"
        class="min-h-0 flex-1 space-y-4 overflow-y-auto bg-zinc-50 p-4 dark:bg-zinc-900"
    >
        {{-- Load More Button --}}
        @if($this->hasMoreMessages)
            <div class="text-center py-2">
                <flux:button size="sm" variant="ghost" wire:click="loadMoreMessages">
                    <x-icon name="arrow_upward" class="size-4 mr-1" />
                    Load older messages
                </flux:button>
            </div>
        @endif

        {{-- Messages --}}
        @forelse($this->threadMessages as $message)
            @php
                $isOwn = $message->sender_id === auth()->id();
            @endphp

            <div wire:key="conversation-message-{{ $message->id }}" class="flex {{ $isOwn ? 'justify-end' : 'justify-start' }}">
                <div class="flex max-w-[85%] min-w-0 items-end gap-2 {{ $isOwn ? 'flex-row-reverse' : '' }}">
                    {{-- Avatar (for others) --}}
                    @if(!$isOwn)
                        <flux:avatar
                            :name="$message->sender->name"
                            :initials="Str::of($message->sender->name)->explode(' ')->take(2)->map(fn ($w) => Str::substr($w, 0, 1))->implode('')"
                            size="sm"
                            class="flex-shrink-0"
                        />
                    @endif

                    <div class="min-w-0">
                        {{-- Sender Name (for group conversations) --}}
                        @if(!$isOwn && $conversation->isGroup())
                            <span class="text-xs text-zinc-500 dark:text-zinc-400 ml-1 mb-0.5 block">
                                {{ $message->sender->name }}
                            </span>
                        @endif

                        {{-- Message Bubble --}}
                        <div @class([
                            'rounded-2xl border px-4 py-2 text-zinc-900 dark:text-zinc-50',
                            'rounded-br-sm border-[color-mix(in_srgb,var(--tm-accent)_28%,transparent)] bg-[color-mix(in_srgb,var(--tm-accent)_14%,transparent)]' => $isOwn,
                            'rounded-bl-sm border-zinc-200 bg-white dark:border-white/10 dark:bg-zinc-800' => ! $isOwn,
                        ])>
                            <p class="whitespace-pre-wrap wrap-anywhere">{{ $message->body }}</p>
                        </div>

                        {{-- Timestamp --}}
                        <span class="mt-1 block text-xs text-zinc-600 dark:text-zinc-300 {{ $isOwn ? 'text-right' : 'text-left' }}">
                            {{ $message->created_at->format('g:i A') }}
                            @if(!$message->created_at->isToday())
                                · {{ $message->created_at->format('M j') }}
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center h-full text-center py-12">
                <div class="size-16 rounded-full bg-zinc-200 dark:bg-zinc-700 flex items-center justify-center mb-4">
                    <x-icon name="chat" class="size-8 text-zinc-400" />
                </div>
                <h3 class="font-medium text-zinc-900 dark:text-white mb-1">No messages yet</h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    Send a message to start the conversation
                </p>
            </div>
        @endforelse
    </div>

    {{-- Compose Box --}}
    <div class="flex-shrink-0 border-t border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 p-4">
        <form wire:submit="sendMessage" class="flex items-start gap-2 sm:gap-3">
            <div class="min-w-0 flex-1">
                <label for="staff-message" class="sr-only">{{ __('Message') }}</label>
                <textarea
                    id="staff-message"
                    wire:model="messageBody"
                    placeholder="{{ __('Type a message…') }}"
                    rows="1"
                    maxlength="2000"
                    @error('messageBody') aria-invalid="true" aria-describedby="staff-message-error" @enderror
                    class="min-h-11 w-full resize-none rounded-xl border-zinc-300 dark:border-zinc-600 bg-zinc-50 dark:bg-zinc-900 text-zinc-900 dark:text-white placeholder:text-zinc-500 focus:border-[var(--tm-accent)] focus:ring-[var(--tm-accent)]"
                    x-data="{
                        resize() {
                            $el.style.height = 'auto';
                            $el.style.height = Math.min($el.scrollHeight, 150) + 'px';
                        }
                    }"
                    x-on:input="resize()"
                    x-on:keydown.enter="
                        if (!$event.shiftKey && !$event.isComposing) {
                            $event.preventDefault();
                            $el.form.requestSubmit();
                        }
                    "
                ></textarea>
                @error('messageBody')
                    <p id="staff-message-error" role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            </div>

            <flux:button type="submit" variant="primary" class="min-h-11 shrink-0" wire:target="sendMessage" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="sendMessage">{{ __('Send') }}</span>
                <span wire:loading wire:target="sendMessage" role="status">{{ __('Sending…') }}</span>
            </flux:button>
        </form>
    </div>

    {{-- Participants Modal --}}
    <flux:modal wire:model="showParticipantsModal" class="max-w-md">
        <flux:card>
            <flux:heading size="lg" class="mb-4">Participants</flux:heading>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-700 max-h-96 overflow-y-auto">
                @foreach($this->participants as $participant)
                    <div class="flex items-center gap-3 py-3">
                        <flux:avatar
                            :name="$participant->name"
                            :initials="Str::of($participant->name)->explode(' ')->take(2)->map(fn ($w) => Str::substr($w, 0, 1))->implode('')"
                            size="sm"
                        />
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-zinc-900 dark:text-white truncate">
                                {{ $participant->name }}
                                @if($participant->id === auth()->id())
                                    <span class="text-zinc-500 dark:text-zinc-400">(You)</span>
                                @endif
                            </div>
                            <div class="text-sm text-zinc-500 dark:text-zinc-400 truncate">
                                {{ $participant->email }}
                            </div>
                        </div>
                        @if($participant->id === $conversation->created_by)
                            <span class="text-xs bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 px-2 py-1 rounded-full">
                                Creator
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="flex justify-end mt-4">
                <flux:button variant="ghost" wire:click="$set('showParticipantsModal', false)">
                    Close
                </flux:button>
            </div>
        </flux:card>
    </flux:modal>

    {{-- Add Participants Modal --}}
    <flux:modal wire:model="showAddParticipantsModal" class="max-w-md">
        <flux:card>
            <flux:heading size="lg" class="mb-4">Add Participants</flux:heading>

            @if($this->availableUsersToAdd->isEmpty())
                <p class="text-zinc-500 dark:text-zinc-400 text-center py-4">
                    All branch users are already in this conversation.
                </p>
            @else
                <div class="max-h-64 overflow-y-auto border border-zinc-200 dark:border-zinc-700 rounded-lg divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach($this->availableUsersToAdd as $user)
                        <label class="flex items-center gap-3 p-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 cursor-pointer transition-colors">
                            <input
                                type="checkbox"
                                wire:click="toggleUserSelection({{ $user->id }})"
                                @checked(in_array($user->id, $selectedUserIds))
                                class="rounded border-zinc-300 dark:border-zinc-600 text-indigo-600 focus:ring-indigo-500"
                            />
                            <flux:avatar
                                :name="$user->name"
                                :initials="Str::of($user->name)->explode(' ')->take(2)->map(fn ($w) => Str::substr($w, 0, 1))->implode('')"
                                size="sm"
                            />
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $user->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $user->email }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('selectedUserIds')
                    <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span>
                @enderror

                @if(count($selectedUserIds) > 0)
                    <div class="text-sm text-zinc-600 dark:text-zinc-400 mt-2">
                        {{ count($selectedUserIds) }} user(s) selected
                    </div>
                @endif
            @endif

            <div class="flex justify-end gap-2 mt-4">
                <flux:button variant="ghost" wire:click="$set('showAddParticipantsModal', false)">
                    Cancel
                </flux:button>
                @if($this->availableUsersToAdd->isNotEmpty())
                    <flux:button variant="primary" wire:click="addParticipants">
                        Add Selected
                    </flux:button>
                @endif
            </div>
        </flux:card>
    </flux:modal>
</div>
