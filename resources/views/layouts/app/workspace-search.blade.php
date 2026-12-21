<form
    class="studio-topbar-search"
    role="search"
    data-workspace-search
    x-data="workspaceSearch(@js(route('workspace.search', absolute: false)))"
    @submit.prevent="submit()"
    @click.outside="close()"
    @focusout="if (!$el.contains($event.relatedTarget)) close()"
    @keydown.escape="escape($event)"
    @keydown.arrow-down="moveFocus($event, 1)"
    @keydown.arrow-up="moveFocus($event, -1)"
>
    <div class="studio-search-field">
        <x-studio.icon name="search" class="size-5 shrink-0" aria-hidden="true" />
        <label for="workspace-search-query" class="sr-only">{{ __('Search workspace') }}</label>
        <input
            id="workspace-search-query"
            x-ref="query"
            type="search"
            placeholder="{{ __('Search workspace') }}"
            autocomplete="off"
            spellcheck="false"
            maxlength="100"
            aria-controls="workspace-search-results"
            @focus="openSearch()"
            @click="openSearch()"
            @input="if (!$event.isComposing) schedule()"
        />
    </div>

    <div
        id="workspace-search-results"
        class="studio-search-results"
        x-ref="results"
        x-show="open"
        x-cloak
    >
        <div class="studio-search-message" role="status" :class="{ 'sr-only': state === 'results' }">
            <span x-show="state === 'idle'">{{ __('Enter at least 2 characters to search.') }}</span>
            <span x-show="state === 'loading'">{{ __('Searching…') }}</span>
            <span x-show="state === 'empty'">{{ __('No matching records found.') }}</span>
            <span x-show="state === 'error'">{{ __('Search is unavailable. Reopen the search or try another query.') }}</span>
            <span x-show="state === 'results'">{{ __('Results available. Use the down arrow or Tab to browse.') }}</span>
        </div>

        <template x-for="group in groups" :key="group.key">
            <section class="studio-search-group" :aria-label="group.label">
                <h2 x-text="group.label"></h2>
                <ul>
                    <template x-for="item in group.items" :key="item.url">
                        <li>
                            <a class="studio-search-result" :href="item.url">
                                <span class="studio-search-result-heading">
                                    <strong x-text="item.title"></strong>
                                    <span class="studio-search-status" x-show="item.status" x-text="item.status"></span>
                                </span>
                                <span class="studio-search-description" x-show="item.description" x-text="item.description"></span>
                                <span class="studio-search-amounts" x-show="item.paid !== undefined">
                                    <span>{{ __('Paid') }} <strong x-text="item.paid"></strong></span>
                                    <span>{{ __('Balance') }} <strong x-text="item.balance"></strong></span>
                                </span>
                            </a>
                        </li>
                    </template>
                </ul>
            </section>
        </template>
    </div>
</form>
