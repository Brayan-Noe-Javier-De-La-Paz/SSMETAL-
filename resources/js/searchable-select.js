/**
 * Selector con alternancia de modo (`Lista` clásica | `Buscar` al instante).
 * Mantiene un único control visible y sincroniza selección con Livewire (`wireModel`).
 */
export function registerSearchableSelect() {
    window.ssmfSearchableSelect = (config = {}) => ({
        wireModel: config.wireModel || null,
        maxVisible: Number(config.maxVisible) || 50,
        rootEl: null,
        mode: 'select',
        options: [],
        lastRawOptions: '',
        selected: String(config.initialValue || ''),
        query: '',
        open: false,
        highlightedIndex: 0,

        init() {
            this.rootEl = this.$refs?.optionsHost || this.$root || this.$el;
            this.syncFromDom();

            if (this.wireModel && this.$wire) {
                const liveValue = this.$wire.get(this.wireModel);
                this.selected = liveValue !== null && liveValue !== undefined ? String(liveValue) : '';

                this.$wire.$watch(this.wireModel, (value) => {
                    this.syncFromDom();
                    const next = value !== null && value !== undefined ? String(value) : '';
                    if (this.selected !== next) {
                        this.selected = next;
                    }
                });
            }
        },

        setMode(nextMode) {
            if (nextMode !== 'select' && nextMode !== 'search') {
                return;
            }

            this.mode = nextMode;

            if (nextMode === 'search') {
                this.syncFromDom();
                this.query = '';
                this.open = true;
                this.highlightedIndex = 0;
                this.$nextTick(() => {
                    this.$refs.searchInput?.focus();
                });
            } else {
                this.open = false;
            }
        },

        syncFromDom() {
            const host = this.$refs?.optionsHost || this.rootEl || this.$root || this.$el?.closest?.('[data-options]');
            if (!host || typeof host.dataset?.options !== 'string') {
                return;
            }

            const raw = host.dataset.options;
            if (raw === this.lastRawOptions) {
                return;
            }
            this.lastRawOptions = raw;

            try {
                const parsed = JSON.parse(raw);
                this.options = Array.isArray(parsed)
                    ? parsed.map((item) => ({
                          id: String(item.id ?? ''),
                          label: String(item.label ?? ''),
                          code: item.code ? String(item.code) : '',
                          secondaryCode: item.secondaryCode ? String(item.secondaryCode) : '',
                          keywords: item.keywords ? String(item.keywords) : '',
                      }))
                    : [];
            } catch {
                this.options = [];
            }
        },

        normalize(value) {
            return String(value || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        },

        get filteredMatches() {
            this.syncFromDom();
            const normalizedQuery = this.normalize(this.query);

            if (normalizedQuery === '') {
                return this.options;
            }

            const terms = normalizedQuery.split(/\s+/).filter(Boolean);

            return this.options.filter((opt) => {
                const haystack = this.normalize(`${opt.label} ${opt.code} ${opt.secondaryCode} ${opt.keywords}`);

                return terms.every((term) => haystack.includes(term));
            });
        },

        get totalMatches() {
            return this.filteredMatches.length;
        },

        get filteredOptions() {
            return this.filteredMatches.slice(0, this.maxVisible);
        },

        openDropdown() {
            this.syncFromDom();
            this.open = true;
            this.highlightedIndex = 0;
        },

        onQueryInput() {
            this.open = true;
            this.highlightedIndex = 0;
        },

        selectOption(opt) {
            if (!opt) {
                return;
            }

            const nextId = String(opt.id || '');
            this.selected = nextId;

            if (this.$refs.nativeSelect) {
                this.$refs.nativeSelect.value = nextId;
                if (!this.wireModel) {
                    this.$refs.nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            if (this.wireModel && this.$wire) {
                this.$wire.set(this.wireModel, nextId);
            }

            this.query = '';
            this.open = false;
            this.mode = 'select';
        },

        clearSearch() {
            this.query = '';
            this.open = true;
            this.highlightedIndex = 0;
            this.$refs.searchInput?.focus();
        },

        closeDropdown() {
            this.open = false;
        },

        moveHighlight(delta) {
            if (!this.open) {
                this.openDropdown();
                return;
            }
            const total = this.filteredOptions.length;
            if (total === 0) {
                return;
            }
            this.highlightedIndex = (this.highlightedIndex + delta + total) % total;
        },

        confirmHighlighted() {
            if (!this.open) {
                this.openDropdown();
                return;
            }
            const list = this.filteredOptions;
            const target = list[this.highlightedIndex] || list[0];
            if (target) {
                this.selectOption(target);
            }
        },
    });
}
