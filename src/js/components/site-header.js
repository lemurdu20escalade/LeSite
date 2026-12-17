/**
 * Site Header Component
 *
 * Hides the fixed header on scroll down, shows it on scroll up, and drives
 * the two disclosures of the header: the mobile panel and the submenus.
 *
 * @package Lemur
 */

const DESKTOP_MEDIA_QUERY = '(min-width: 1024px)';
const SCROLL_THRESHOLD = 100;
const SCROLL_DELTA = 10;
const SUBMENU_ITEM_SELECTOR = '.nav-menu__item.has-submenu';
const SUBMENU_TOGGLE_SELECTOR = ':scope > .nav-menu__toggle';

function isSubmenuOpen(item) {
    return item.querySelector(SUBMENU_TOGGLE_SELECTOR).getAttribute('aria-expanded') === 'true';
}

function setSubmenuOpen(item, isOpen) {
    item.querySelector(SUBMENU_TOGGLE_SELECTOR).setAttribute('aria-expanded', String(isOpen));
}

/**
 * The submenu is shown by CSS from the button's aria-expanded, so the state
 * announced to assistive technologies is always the one displayed.
 */
function bindSubmenu(item, signal) {
    const toggle = item.querySelector(SUBMENU_TOGGLE_SELECTOR);

    toggle.addEventListener('click', () => setSubmenuOpen(item, !isSubmenuOpen(item)), { signal });

    // Touch and pen also fire pointerenter, right before the click that would toggle it back.
    item.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'mouse') setSubmenuOpen(item, true);
    }, { signal });

    item.addEventListener('pointerleave', (event) => {
        if (event.pointerType === 'mouse') setSubmenuOpen(item, false);
    }, { signal });

    item.addEventListener('focusout', (event) => {
        if (!item.contains(event.relatedTarget)) setSubmenuOpen(item, false);
    }, { signal });
}

export function siteHeader() {
    return {
        mobileMenuOpen: false,
        isHidden: false,
        lastScrollY: 0,
        ticking: false,
        submenuItems: [],
        listeners: null,

        get headerBindings() {
            return {
                ':class': `{
                    'site-header--hidden': isHidden,
                    'site-header--mobile-open': mobileMenuOpen
                }`,
            };
        },

        init() {
            this.listeners = new AbortController();
            const { signal } = this.listeners;

            this.submenuItems = [...this.$root.querySelectorAll(SUBMENU_ITEM_SELECTOR)];
            this.submenuItems.forEach((item) => bindSubmenu(item, signal));

            window.addEventListener('scroll', () => this.onScroll(), { passive: true, signal });
            window.matchMedia(DESKTOP_MEDIA_QUERY).addEventListener('change', (event) => {
                if (event.matches) this.mobileMenuOpen = false;
            }, { signal });

            document.addEventListener('keydown', (event) => this.onKeydown(event), { signal });
            document.addEventListener('pointerdown', (event) => this.onPointerDown(event), { signal });
            this.$root.addEventListener('focusout', (event) => this.onFocusOut(event), { signal });
        },

        onKeydown(event) {
            if (event.key !== 'Escape') return;

            if (this.mobileMenuOpen) {
                this.mobileMenuOpen = false;
                this.$refs.burger.focus();
            }

            this.submenuItems.filter(isSubmenuOpen).forEach((item) => {
                const hadFocus = item.contains(document.activeElement);
                setSubmenuOpen(item, false);
                if (hadFocus) item.querySelector(SUBMENU_TOGGLE_SELECTOR).focus();
            });
        },

        // Touch browsers do not move focus on tap, so focusout alone would leave these open.
        onPointerDown(event) {
            if (!this.$root.contains(event.target)) {
                this.mobileMenuOpen = false;
            }

            this.submenuItems
                .filter((item) => !item.contains(event.target))
                .forEach((item) => setSubmenuOpen(item, false));
        },

        // The panel does not trap focus: tabbing past its last link closes it
        // instead of leaving focus on content hidden behind it.
        onFocusOut(event) {
            const next = event.relatedTarget;
            if (next instanceof Node && !this.$root.contains(next)) {
                this.mobileMenuOpen = false;
            }
        },

        onScroll() {
            if (this.ticking) return;

            this.ticking = true;
            window.requestAnimationFrame(() => {
                this.handleScroll();
                this.ticking = false;
            });
        },

        handleScroll() {
            const currentScrollY = window.scrollY;

            if (this.mobileMenuOpen) {
                this.lastScrollY = currentScrollY;
                return;
            }

            if (currentScrollY < SCROLL_THRESHOLD) {
                this.isHidden = false;
            } else if (currentScrollY > this.lastScrollY + SCROLL_DELTA) {
                this.isHidden = true;
            } else if (currentScrollY < this.lastScrollY - SCROLL_DELTA) {
                this.isHidden = false;
            }

            this.lastScrollY = currentScrollY;
        },

        destroy() {
            this.listeners.abort();
        },
    };
}
