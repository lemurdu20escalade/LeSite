/**
 * Section navigation
 *
 * Marks, in a list of in-page links, the one whose section is being read.
 * Opt in with [data-section-nav] on the element wrapping the links.
 *
 * @package Lemur
 */

const NAV_SELECTOR = '[data-section-nav]';
const CURRENT_ATTRIBUTE = 'aria-current';

// Rounding slack: an anchor jump lands the section exactly on its scroll margin.
const LANDING_TOLERANCE = 2;

/**
 * A section turns current where an anchor jump would land it, so clicking a
 * link and scrolling to the same spot always agree.
 *
 * @param {HTMLElement} section
 * @returns {number} Distance from the top of the viewport, in pixels
 */
function activationLine(section) {
    const pagePadding = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
    const sectionMargin = parseFloat(getComputedStyle(section).scrollMarginTop) || 0;

    return pagePadding + sectionMargin + LANDING_TOLERANCE;
}

/**
 * @param {{ link: HTMLAnchorElement, section: HTMLElement }[]} entries
 * @returns {{ link: HTMLAnchorElement, section: HTMLElement } | null}
 */
function findCurrentEntry(entries) {
    const reached = entries.filter(
        ({ section }) => section.getBoundingClientRect().top <= activationLine(section)
    );
    const lastReached = reached.at(-1) ?? null;

    if (lastReached === null || lastReached !== entries.at(-1)) {
        return lastReached;
    }

    // Past the end of the last section, nothing in the list is being read.
    const { section } = lastReached;
    return section.getBoundingClientRect().bottom > activationLine(section) ? lastReached : null;
}

/**
 * @param {HTMLElement} nav
 */
function trackSections(nav) {
    const entries = [...nav.querySelectorAll('a[href^="#"]')]
        .map((link) => ({ link, section: document.getElementById(link.hash.slice(1)) }))
        .filter(({ section }) => section !== null);

    if (entries.length === 0) {
        return;
    }

    let currentEntry = null;
    let updateScheduled = false;

    const update = () => {
        updateScheduled = false;
        const nextEntry = findCurrentEntry(entries);

        if (nextEntry === currentEntry) {
            return;
        }

        currentEntry?.link.removeAttribute(CURRENT_ATTRIBUTE);
        nextEntry?.link.setAttribute(CURRENT_ATTRIBUTE, 'location');

        currentEntry = nextEntry;
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!updateScheduled) {
                updateScheduled = true;
                requestAnimationFrame(update);
            }
        },
        { passive: true }
    );

    update();
}

export function initSectionNav() {
    document.querySelectorAll(NAV_SELECTOR).forEach(trackSections);
}
