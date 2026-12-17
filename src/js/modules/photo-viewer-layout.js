/**
 * Photo viewer: geometry
 *
 * Sizes of the photos for a given window, and positions along the strip.
 * A position is a number of photos, fractions included: 3.5 is half way
 * between the fourth and the fifth. Indexes run past both ends of the gallery
 * (photo = index modulo count), which is what makes the strip loop without
 * any copied slide.
 *
 * @package Lemur
 */

// Phones, tablets and narrow windows: the photo takes the width, arrows go.
const COMPACT_QUERY = '(max-width: 47.99rem), (pointer: coarse)';

// Landscape phones: the photo takes all the height the bar leaves.
const SHORT_QUERY = '(max-height: 30rem)';

// A photo is never shown larger than this share of its largest file.
const UPSCALE_LIMIT = 1.25;

/**
 * @param {HTMLElement} dialog
 * @returns {{ width: number, height: number, inline: number, reserve: number, gap: number }}
 *   inline: share of the width a photo may take; reserve: height kept for the
 *   buttons and the caption bar; gap: space between two photos.
 */
export function readMetrics(dialog) {
    const compact = window.matchMedia(COMPACT_QUERY).matches;
    const short = window.matchMedia(SHORT_QUERY).matches;
    const width = dialog.clientWidth;

    return {
        width,
        height: dialog.clientHeight,
        inline: compact ? 0.94 : 0.8,
        reserve: short ? 84 : compact ? 144 : 152,
        gap: compact ? 12 : Math.max(16, Math.min(48, width * 0.03)),
    };
}

/**
 * @param {{ ratio: number, maxWidth: number }} photo
 * @param {{ width: number, height: number, inline: number, reserve: number }} metrics
 * @returns {{ width: number, height: number }}
 */
export function photoSize(photo, metrics) {
    const width = Math.min(
        metrics.width * metrics.inline,
        (metrics.height - metrics.reserve) * photo.ratio,
        photo.maxWidth * UPSCALE_LIMIT
    );

    return { width: Math.round(width), height: Math.round(width / photo.ratio) };
}

/**
 * Positions of the photo centres along the strip, in pixels, computed outward
 * from index 0 as they are asked for.
 *
 * @param {(index: number) => number} widthAt Width of the photo at an index
 * @param {number} gap
 */
export function createStrip(widthAt, gap) {
    const centres = new Map([[0, 0]]);
    let lowest = 0;
    let highest = 0;

    function centre(index) {
        while (highest < index) {
            centres.set(highest + 1, centres.get(highest) + widthAt(highest) / 2 + gap + widthAt(highest + 1) / 2);
            highest += 1;
        }
        while (lowest > index) {
            centres.set(lowest - 1, centres.get(lowest) - widthAt(lowest) / 2 - gap - widthAt(lowest - 1) / 2);
            lowest -= 1;
        }

        return centres.get(index);
    }

    function toPixels(position) {
        const index = Math.floor(position);
        const start = centre(index);

        return start + (position - index) * (centre(index + 1) - start);
    }

    /**
     * @param {number} pixels
     * @param {number} near A position close to the answer, to start the search from
     */
    function toPosition(pixels, near) {
        let index = Math.floor(near);

        while (pixels >= centre(index + 1)) {
            index += 1;
        }
        while (pixels < centre(index)) {
            index -= 1;
        }

        const start = centre(index);

        return index + (pixels - start) / (centre(index + 1) - start);
    }

    return { centre, toPixels, toPosition };
}
