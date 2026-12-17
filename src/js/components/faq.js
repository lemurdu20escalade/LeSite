/**
 * FAQ Component
 *
 * Alpine.js component for the FAQ page: every theme shown at first, one at a
 * time once picked, and a search that runs across every theme.
 *
 * @package Lemur
 */

const MIN_QUERY_LENGTH = 3;
const HASH_PREFIX = '#faq-theme-';
const ALL_THEMES = '';

/**
 * Lowercase and strip accents so "adhesion" finds "Adhésion".
 *
 * @param {string} text
 * @returns {string}
 */
function normalize(text) {
    return text
        .toLowerCase()
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .trim();
}

export function faqSearch() {
    const listeners = new AbortController();
    return {
        searchQuery: '',
        activeTheme: ALL_THEMES,
        entries: [],

        init() {
            this.entries = [...this.$root.querySelectorAll('.faq-item')].map((item) => ({
                id: item.dataset.faqId,
                theme: item.closest('.faq-category').dataset.theme,
                text: normalize(item.textContent),
            }));
            this.applyAddress();
            this.$root.dataset.faqEnhanced = '';
            window.addEventListener('hashchange', () => this.applyAddress(), { signal: listeners.signal });
        },

        destroy() {
            listeners.abort();
        },

        applyAddress() {
            const hash = window.location.hash;
            const target = document.getElementById(hash.slice(1));
            const question = target?.matches('.faq-item') && this.$root.contains(target) ? target : null;
            const theme = this.themeFromHash();
            this.activeTheme = question?.closest('.faq-category').dataset.theme ?? theme ?? ALL_THEMES;
            if (question || theme !== null) {
                this.searchQuery = '';
            }
            if (!question) {
                return;
            }

            question.querySelector('details').open = true;

            this.$nextTick(() => {
                if (window.location.hash === hash) {
                    question.querySelector('.faq-item__toggle').focus({ preventScroll: true });
                    question.scrollIntoView({ block: 'start', behavior: 'instant' });
                }
            });
        },

        /** Theme named by the address (#faq-theme-club), when the page has it. */
        themeFromHash() {
            const hash = window.location.hash;
            const theme = hash.startsWith(HASH_PREFIX) ? hash.slice(HASH_PREFIX.length) : '';

            return this.entries.some((entry) => entry.theme === theme) ? theme : null;
        },

        get isSearching() {
            return this.searchQuery.trim().length >= MIN_QUERY_LENGTH;
        },

        get matches() {
            if (!this.isSearching) {
                return [];
            }

            const query = normalize(this.searchQuery);

            return this.entries.filter((entry) => entry.text.includes(query));
        },

        get statusMessage() {
            if (!this.isSearching) {
                return '';
            }

            const { resultsNone, resultsOne, resultsMany } = this.$root.dataset;
            const count = this.matches.length;

            if (count === 0) {
                return resultsNone;
            }

            return count === 1 ? resultsOne : resultsMany.replace('%d', String(count));
        },

        isItemVisible(id) {
            return !this.isSearching || this.matches.some((entry) => entry.id === id);
        },

        isThemeVisible(theme) {
            if (this.isSearching) {
                return this.matches.some((entry) => entry.theme === theme);
            }

            return this.activeTheme === ALL_THEMES || theme === this.activeTheme;
        },

        isThemeActive(theme) {
            return !this.isSearching && theme === this.activeTheme;
        },

        selectTheme(theme) {
            this.searchQuery = '';
            this.activeTheme = theme;
            // The address names the theme shown, so that it can be shared.
            const address = theme === ALL_THEMES ? window.location.pathname + window.location.search : HASH_PREFIX + theme;
            history.replaceState(null, '', address);
        },
    };
}
