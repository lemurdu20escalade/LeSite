/**
 * Photo viewer
 *
 * Full-screen carousel opened from gallery links ([data-lightbox], grouped by
 * the attribute's value). The current photo sits in the middle with its
 * neighbours on each side, and the strip loops.
 *
 * The strip is not a scroll container: its position is a number the carousel
 * owns and eases toward a target (see photo-viewer-strip.js). Keys, buttons,
 * drags and the wheel all move that same target, so they can be mixed and
 * repeated without a jump.
 *
 * @package Lemur
 */

import { createViewer } from './photo-viewer-dom.js';
import { bindGestures } from './photo-viewer-gestures.js';
import { DURATION, playOpening, playClosing, prefersReducedMotion } from './photo-viewer-motion.js';
import { createCarousel } from './photo-viewer-strip.js';
import { createPhotoZoom } from './photo-viewer-zoom.js';

const LINK_SELECTOR = 'a[data-lightbox]';

// Release speed, in pixels per millisecond, that throws to the next photo.
const FLING_SPEED = 0.35;

// Pulling the photo down closes the viewer past this distance or speed.
const PULL_DISTANCE = 110;
const PULL_SPEED = 0.5;

// Time, in milliseconds, during which clicks are ignored once the viewer is
// gone: long enough for the second click of a double click, short enough not
// to eat a deliberate click on another thumbnail.
const CLICK_GUARD = 200;

const FALLBACK_RATIO = 1.5;
const FALLBACK_WIDTH = 1200;
const HISTORY_FLAG = 'lemurPhotoViewer';

let viewer = null;
let gestures = null;
let zoom = null;
let carousel = null;
let listeners = null;
let closing = false;
let grabbedAt = 0;
let opener = null;

function readPhotos(group) {
    return [...document.querySelectorAll(`${LINK_SELECTOR}[data-lightbox="${CSS.escape(group)}"]`)].map((link) => {
        const width = Number(link.dataset.width);
        const height = Number(link.dataset.height);
        const srcset = link.dataset.srcset ?? '';
        const widths = [...srcset.matchAll(/ (\d+)w/g)].map((match) => Number(match[1]));
        const thumbnail = link.querySelector('img');

        return {
            link,
            src: link.href,
            srcset,
            preview: link.dataset.preview || thumbnail?.currentSrc || '',
            caption: link.dataset.title ?? '',
            alt: thumbnail?.alt ?? '',
            ratio: width > 0 && height > 0 ? width / height : FALLBACK_RATIO,
            maxWidth: Math.max(width || 0, ...widths) || FALLBACK_WIDTH,
        };
    });
}

function pullDown(distance) {
    const pulled = Math.max(0, distance);
    const faded = Math.min(1, pulled / (PULL_DISTANCE * 3)) * 0.8;

    viewer.stage.style.translate = `0 ${pulled}px`;
    viewer.dialog.style.setProperty('--viewer-presence', String(1 - faded));
}

const gestureHandlers = {
    dragStart(axis) {
        carousel.stop();
        grabbedAt = carousel.pixels();
        viewer.dialog.classList.add(axis === 'x' ? 'is-dragging' : 'is-pulling');
    },
    dragMove(axis, delta) {
        if (axis === 'x') {
            carousel.hold(grabbedAt - delta);
        } else {
            pullDown(delta);
        }
    },
    dragEnd(axis, delta, speed) {
        viewer.dialog.classList.remove('is-dragging', 'is-pulling');

        if (axis === 'x') {
            // Dragging left (negative speed) throws to the next photo.
            carousel.release(Math.abs(speed) > FLING_SPEED ? -Math.sign(speed) : 0, speed);
        } else if (delta > PULL_DISTANCE || speed > PULL_SPEED) {
            close();
        } else {
            pullDown(0);
        }
    },
    dragCancel() {
        viewer.dialog.classList.remove('is-dragging', 'is-pulling');
        carousel.snap();
        pullDown(0);
    },
    isZoomed: () => zoom.active(),
    zoomBegin(gesture) {
        if (closing) return;
        carousel.snap();
        const slide = carousel.currentSlide();
        if (slide !== null && !slide.classList.contains('is-broken')) zoom.begin(slide, gesture);
    },
    zoomMove: (gesture) => zoom.move(gesture),
    zoomEnd: () => zoom.end(),
    step: (direction) => carousel.step(direction),
};

function onStageClick(event) {
    // The click that ends a drag is not a choice.
    if (gestures.endedADrag()) {
        return;
    }

    const slide = event.target.closest('.photo-viewer__slide');

    if (slide !== null) {
        if (!slide.classList.contains('is-current')) {
            carousel.moveTo(Number(slide.dataset.index));
        }
        return;
    }

    const side = sideOfCurrentPhoto(event);

    if (side === 0) {
        close();
    } else {
        carousel.step(side);
    }
}

/**
 * Which side of the current photo a click on the ground fell, within the
 * height of the strip: -1, 1, or 0 when it is above or below. A click between
 * two photos, or on the strip as it moves, was aimed at a photo, not at the
 * ground that closes the viewer.
 */
function sideOfCurrentPhoto(event) {
    const box = carousel.currentSlide()?.getBoundingClientRect();

    if (box === undefined || carousel.count === 1 || event.clientY < box.top || event.clientY > box.bottom) {
        return 0;
    }

    return event.clientX < box.left ? -1 : 1;
}

function onKeydown(event) {
    // Alt+← and the like belong to the browser.
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
        return;
    }

    const moves = {
        ArrowRight: () => carousel.step(1),
        ArrowLeft: () => carousel.step(-1),
        Home: () => carousel.moveToPhoto(0),
        End: () => carousel.moveToPhoto(carousel.count - 1),
    };

    if (event.key in moves) {
        event.preventDefault();
        moves[event.key]();
    }
}

function buildViewer() {
    viewer = createViewer();
    zoom = createPhotoZoom(viewer);
    gestures = bindGestures(viewer.stage, gestureHandlers);

    viewer.stage.addEventListener('click', onStageClick);
    viewer.dialog.addEventListener('keydown', onKeydown);
    // Escape goes through the same exit as every other way out.
    viewer.dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        close();
    });
    viewer.previous.addEventListener('click', () => carousel.step(-1));
    viewer.next.addEventListener('click', () => carousel.step(1));
    viewer.close.addEventListener('click', () => close());

    document.body.append(viewer.dialog);
}

/** What the opening and closing animations move: the current photo, its thumbnail, and everything else. */
function transitionParts() {
    const { link } = carousel.currentPhoto();
    const thumbnail = link === opener.link ? opener.source : link;

    return {
        image: carousel.currentSlide()?.querySelector('.photo-viewer__frame') ?? null,
        thumbnail: zoom.active() ? null : thumbnail.querySelector('img'),
        others: [viewer.veil, viewer.bar, viewer.previous, viewer.next, viewer.close, ...carousel.otherSlides()],
    };
}

function open(link, source = link) {
    if (carousel !== null) {
        return;
    }

    const photos = readPhotos(link.dataset.lightbox);
    const index = photos.findIndex((photo) => photo.link === link);
    if (index === -1) {
        return;
    }

    if (viewer === null) {
        buildViewer();
    }

    opener = {
        link,
        source,
        left: window.scrollX,
        top: window.scrollY,
        scrollRestoration: history.scrollRestoration,
    };
    carousel = createCarousel(viewer, photos, index, zoom.reset);
    closing = false;

    viewer.dialog.classList.toggle('photo-viewer--single', photos.length === 1);
    viewer.dialog.showModal();
    viewer.dialog.focus({ preventScroll: true });
    carousel.layOut();
    carousel.snap();
    playOpening(transitionParts());

    listeners = new AbortController();
    window.addEventListener('resize', () => {
        // A drag measured in the old geometry would jump.
        gestures.cancel();
        zoom.reset();
        carousel.layOut();
        carousel.snap();
    }, { signal: listeners.signal });
    // The Back button closes the viewer instead of leaving the article, and
    // the page must stay where it is when that entry is left.
    history.scrollRestoration = 'manual';
    history.pushState({ [HISTORY_FLAG]: true }, '');
    window.addEventListener('popstate', () => close({ fromHistory: true }), { signal: listeners.signal });
}

function ignoreClicksBriefly() {
    // The second click of a double click would land on the page underneath.
    const stop = (event) => {
        event.preventDefault();
        event.stopPropagation();
    };
    document.addEventListener('click', stop, true);
    // Without the closing animation the viewer is gone that much sooner.
    setTimeout(() => document.removeEventListener('click', stop, true), CLICK_GUARD + (prefersReducedMotion() ? DURATION : 0));
}

async function close({ fromHistory = false } = {}) {
    if (carousel === null || closing) {
        return;
    }

    closing = true;
    listeners.abort();
    gestures.cancel();
    carousel.stop();

    await playClosing(transitionParts());

    // Keep manual restoration until the same-document navigation is complete.
    // Enabling it in popstate can let a fragment scroll after the event.
    if (!fromHistory && history.state?.[HISTORY_FLAG] === true) {
        await new Promise((resolve) => {
            window.addEventListener('popstate', () => {
                restoreViewport();
                requestAnimationFrame(resolve);
            }, { once: true });
            history.back();
        });
    }

    viewer.dialog.close();
    zoom.reset();
    carousel.destroy();
    carousel = null;
    pullDown(0);

    focusOpener();
    restoreViewport();
    history.scrollRestoration = opener.scrollRestoration;
    opener = null;
    ignoreClicksBriefly();
}

function restoreViewport() {
    const { left, top } = opener;
    window.scrollTo({ left, top, behavior: 'instant' });
}

function focusOpener() {
    const { link, source } = opener;
    const rail = source !== link ? link.closest('[data-wall-track]') : null;
    const rect = link.getBoundingClientRect();
    const bounds = rail?.getBoundingClientRect();
    const visible = bounds === undefined || (rect.left >= bounds.left - 1 && rect.right <= bounds.right + 1);
    // The canonical thumbnail may be outside the visible copy of a looping rail.
    (visible ? link : rail).focus({ preventScroll: true });
}

/** The viewer's history entry must never be landed on with the viewer closed: Back would then do nothing. */
function dropStaleHistoryEntry() {
    if (history.state?.[HISTORY_FLAG] === true) {
        history.replaceState(null, '');
    }

    window.addEventListener('popstate', () => {
        if (carousel === null && history.state?.[HISTORY_FLAG] === true) {
            history.back();
        }
    });
}

export function initPhotoViewer() {
    dropStaleHistoryEntry();

    document.addEventListener('click', (event) => {
        const link = event.target.closest?.(LINK_SELECTOR);

        // A modified click keeps its browser meaning (new tab, download).
        if (link == null || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        open(link);
    });

    document.addEventListener('lemur:open-photo', (event) => {
        const { link, source } = event.detail ?? {};
        if (link instanceof HTMLAnchorElement && link.matches(LINK_SELECTOR) && source instanceof HTMLElement) {
            open(link, source);
        }
    });
}
