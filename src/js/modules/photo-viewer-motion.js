/**
 * Photo viewer: opening and closing
 *
 * The opened photo flies out of its thumbnail and back into it, so that the
 * viewer reads as the gallery growing rather than a new screen.
 *
 * @package Lemur
 */

export const DURATION = 240;
const EASING = 'cubic-bezier(0.2, 0.8, 0.2, 1)';
const AT_REST = { transform: 'none', opacity: 1 };

// The flight out of the thumbnail, while it lasts: closing then plays it backwards.
let opening = null;

export function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function isOnScreen(element) {
    const box = element.getBoundingClientRect();

    return box.width > 0 && box.bottom > 0 && box.top < window.innerHeight && box.right > 0 && box.left < window.innerWidth;
}

/**
 * Center the opening or closing photo on its thumbnail, using transform
 * and opacity so the browser can animate it without changing its crop.
 */
function overThumbnail(image, thumbnail) {
    const from = thumbnail.getBoundingClientRect();
    const to = image.getBoundingClientRect();
    const scale = Math.min(from.width / to.width, from.height / to.height);
    const shiftX = from.left + from.width / 2 - (to.left + to.width / 2);
    const shiftY = from.top + from.height / 2 - (to.top + to.height / 2);
    return {
        transform: `translate(${shiftX}px, ${shiftY}px) scale(${scale})`,
        opacity: 0,
    };
}

function fadeAll(elements, keyframes, fill) {
    return elements.map((element) => element.animate(keyframes, { duration: DURATION, easing: 'ease-out', fill }));
}

/**
 * @param {{ image: HTMLElement|null, thumbnail: HTMLElement|null, others: HTMLElement[] }} parts
 *   image: the opened photo; others: everything else that fades in around it
 */
export function playOpening({ image, thumbnail, others }) {
    if (prefersReducedMotion()) {
        return;
    }

    // An empty keyframe ends on whatever opacity each element really has.
    fadeAll(others, [{ opacity: 0 }, {}], 'none');

    if (image !== null && thumbnail !== null && isOnScreen(thumbnail)) {
        opening = image.animate([overThumbnail(image, thumbnail), AT_REST], { duration: DURATION, easing: EASING });
    } else if (image !== null) {
        fadeAll([image], [{ opacity: 0 }, {}], 'none');
    }
}

/**
 * @param {{ image: HTMLElement|null, thumbnail: HTMLElement|null, others: HTMLElement[] }} parts
 * @returns {Promise<void>} Resolved when the viewer has left the screen
 */
export async function playClosing({ image, thumbnail, others }) {
    if (prefersReducedMotion()) {
        return;
    }

    const animations = fadeAll(others, [{}, { opacity: 0 }], 'forwards');

    if (opening?.playState === 'running' && opening.effect.target === image) {
        // Closed before it had finished opening: a new flight would start
        // from the resting place and jump there first.
        // Held on the thumbnail once back there, while the rest fades out.
        opening.effect.updateTiming({ fill: 'both' });
        opening.reverse();
        animations.push(opening);
    } else if (image !== null && thumbnail !== null && isOnScreen(thumbnail)) {
        animations.push(image.animate([AT_REST, overThumbnail(image, thumbnail)], { duration: DURATION, easing: EASING, fill: 'forwards' }));
    } else if (image !== null) {
        animations.push(...fadeAll([image], [{}, { opacity: 0 }], 'forwards'));
    }

    // A cancelled animation rejects: the viewer closes all the same.
    await Promise.allSettled(animations.map((animation) => animation.finished));
    animations.forEach((animation) => animation.cancel());
    opening = null;
}
