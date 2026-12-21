document.addEventListener('alpine:init', () => {
    window.Alpine.data('workspaceSearch', (endpoint) => {
        let timer;
        let pending;

        return {
            open: false,
            state: 'idle',
            groups: [],

            openSearch() {
                if (!this.open) this.schedule();
            },

            schedule() {
                this.close();
                this.open = true;

                const term = this.$refs.query.value.trim();
                if (term.length < 2) return;

                this.state = 'loading';
                timer = setTimeout(() => this.search(term), 250);
            },

            async search(term) {
                const controller = new AbortController();
                pending = controller;

                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('q', term);

                try {
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                        signal: controller.signal,
                    });
                    if (!response.ok) throw new Error('Workspace search failed');

                    const { groups } = await response.json();
                    if (pending !== controller) return;

                    this.groups = groups;
                    this.state = groups.length ? 'results' : 'empty';
                } catch {
                    if (pending === controller) this.state = 'error';
                } finally {
                    if (pending === controller) pending = undefined;
                }
            },

            close() {
                clearTimeout(timer);
                pending?.abort();
                pending = undefined;
                this.open = false;
                this.state = 'idle';
                this.groups = [];
            },

            escape(event) {
                if (!this.open) return;

                event.preventDefault();
                event.stopPropagation();
                this.$refs.query.focus();
                this.close();
            },

            moveFocus(event, step) {
                if (!this.open || this.state !== 'results') return;

                const links = [...this.$refs.results.querySelectorAll('a')];
                const index = links.indexOf(document.activeElement) + step;

                event.preventDefault();
                if (index < 0) this.$refs.query.focus();
                else links[index]?.focus();
            },

            submit() {
                if (!this.open) this.openSearch();
                else if (this.state === 'results') this.$refs.results.querySelector('a')?.click();
            },

            destroy() {
                clearTimeout(timer);
                pending?.abort();
                pending = undefined;
            },
        };
    });
});
