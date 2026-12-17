/**
 * Photo viewer: the strip
 *
 * Holds where the strip is and where it is heading, draws the slides around
 * that position and eases one toward the other. Only the slides near the
 * current photo exist: the rest of the gallery is neither built nor
 * downloaded.
 *
 * @package Lemur
 */

import { createSlide, discardSlide, loadSlide, photoLabel } from './photo-viewer-dom.js';
import { readMetrics, photoSize, createStrip } from './photo-viewer-layout.js';
import { prefersReducedMotion } from './photo-viewer-motion.js';

// Slides kept on each side of the current one: enough to fill a wide screen.
const MAX_REACH = 3;

// The strip is pulled to its target by a critically damped spring: it leaves
// without a jolt, arrives without overshoot, and can be given a new target
// mid-flight. Stiffness in 1/s²; the damping follows from it.
const SPRING_RATE = 18;
// Wait for the current photo to paint before fetching larger neighbours.
const NEIGHBOUR_DELAY = 120;

// Distance, in photos, and speed, in photos per second, under which the
// strip is considered arrived.
const REST_DISTANCE = 0.001;
const REST_SPEED = 0.02;

// Neighbours fade and shrink with their distance to the middle.
const FADE = 0.7;
const SHRINK = 0.08;

// Presses are dropped while the target is this many photos ahead of the
// strip: a held key must not queue photos to scroll through once released.
const MAX_LEAD = 3;

// A move longer than this many photos jumps next to its destination and
// slides in from there, instead of flashing through the whole gallery.
const JUMP_BEYOND = 3;
const JUMP_FADE = 200;

// How far, in photos, the strip can be dragged past the end of a gallery too
// short to loop.
const END_SLACK = 0.25;

const wrap = (index, count) => ((index % count) + count) % count;

/**
 * @param {ReturnType<import('./photo-viewer-dom.js').createViewer>} viewer
 * @param {object[]} photos Entries read from the gallery links
 * @param {number} opened   Index of the photo the viewer opens on
 * @param {() => void} onChange
 */
export function createCarousel(viewer, photos, opened, onChange) {
    const count = photos.length;
    // With two photos a loop would show the same one on both sides.
    const loops = count > 2;
    // A short looping gallery would otherwise show the same photo twice.
    const reach = loops ? Math.min(MAX_REACH, Math.floor((count - 1) / 2)) : MAX_REACH;
    const slack = count > 1 ? END_SLACK : 0;
    const slides = new Map();

    let position = opened;
    let target = opened;
    let metrics = null;
    let sizes = [];
    let strip = null;
    let frame = null;
    let layoutFrame = null;
    let preloadTimer = null;
    let lastFrame = 0;
    let speed = 0;

    const clampIndex = (index) => (loops ? index : Math.max(0, Math.min(count - 1, index)));
    const clampPosition = (value) => (loops ? value : Math.max(-slack, Math.min(count - 1 + slack, value)));

    function sizeAt(index) {
        const photoIndex = wrap(index, count);
        sizes[photoIndex] ??= photoSize(photos[photoIndex], metrics);

        return sizes[photoIndex];
    }

    function layOut() {
        metrics = readMetrics(viewer.dialog);
        sizes = [];
        strip = createStrip((index) => sizeAt(index).width, metrics.gap);

        for (const [index, slide] of slides) {
            const size = sizeAt(index);
            slide.style.width = `${size.width}px`;
            slide.style.height = `${size.height}px`;
            // The file picked from srcset follows the new size.
            slide.querySelector('img').sizes = `${size.width}px`;
        }
    }

    function addSlide(index) {
        const photoIndex = wrap(index, count);
        const slide = createSlide(photos[photoIndex], sizeAt(index), {
            label: photoLabel(photoIndex, count),
            onReady(reshaped) {
                if (reshaped && layoutFrame === null) {
                    layoutFrame = requestAnimationFrame(() => {
                        layoutFrame = null;
                        layOut();
                        render();
                    });
                }
                if (index === target) {
                    queueNeighbours();
                }
            },
        });

        slide.dataset.index = String(index);
        markCurrent(slide, index === target);
        slides.set(index, slide);
        viewer.stage.append(slide);

        return slide;
    }

    function markCurrent(slide, current) {
        slide.classList.toggle('is-current', current);
        slide.setAttribute('aria-hidden', String(!current));
    }

    function load(index, priority) {
        const slide = slides.get(index);
        if (slide !== undefined) {
            loadSlide(slide, photos[wrap(index, count)], sizeAt(index), priority);
        }
    }

    function queueNeighbours() {
        clearTimeout(preloadTimer);
        const current = slides.get(target);
        if (current?.matches('.is-loaded, .is-broken')) {
            preloadTimer = setTimeout(() => {
                load(target - 1, 'low');
                load(target + 1, 'low');
            }, NEIGHBOUR_DELAY);
        }
    }

    function render() {
        const middle = Math.round(position);
        const first = clampIndex(middle - reach);
        const last = clampIndex(middle + reach);
        const offset = strip.toPixels(position);
        const limit = metrics.width / 2 + metrics.gap;
        const inRange = (index) => index === target || (index >= first && index <= last && (
            Math.abs(index - middle) <= 1
            || Math.abs(strip.centre(index) - offset) - sizeAt(index).width / 2 <= limit
        ));

        if (!slides.has(target)) {
            addSlide(target);
            load(target, 'high');
        }

        for (const [index, slide] of slides) {
            if (!inRange(index)) {
                discardSlide(slide);
                slides.delete(index);
            }
        }

        for (let index = first; index <= last; index += 1) {
            if (inRange(index) && !slides.has(index)) {
                addSlide(index);
            }
        }

        for (const [index, slide] of slides) {
            const away = Math.abs(index - position);
            const distance = Math.min(1, away);
            // In a short looping gallery slides are added and dropped on
            // screen: they are transparent by then.
            const edge = reach < MAX_REACH ? Math.max(0, Math.min(1, (reach + 0.5 - away) * 2)) : 1;
            const left = strip.centre(index) - offset - sizeAt(index).width / 2;

            slide.style.transform = `translate3d(${left}px, -50%, 0) scale(${1 - SHRINK * distance})`;
            slide.style.opacity = String((1 - FADE * distance) * edge);
        }
    }

    /** The counter and the caption follow the target at once, so that a press shows straight away. */
    function describe() {
        const photoIndex = wrap(target, count);

        viewer.counter.textContent = `${photoIndex + 1} / ${count}`;
        viewer.caption.textContent = photos[photoIndex].caption;
        // A gallery that does not loop has ends. aria-disabled rather than
        // disabled: a disabled button would drop the keyboard focus it holds.
        viewer.previous.setAttribute('aria-disabled', String(!loops && target === 0));
        viewer.next.setAttribute('aria-disabled', String(!loops && target === count - 1));
    }

    /** Said once the strip has arrived: a screen reader hears the destination, not every photo passed. */
    function announce() {
        const photoIndex = wrap(target, count);
        const { caption } = photos[photoIndex];
        const label = photoLabel(photoIndex, count);

        const text = caption !== '' ? `${label} : ${caption}` : label;

        // Written again, the same sentence would be read again.
        if (viewer.status.textContent !== text) {
            viewer.status.textContent = text;
        }
    }

    function stop() {
        cancelAnimationFrame(frame);
        frame = null;
        speed = 0;
    }

    function ease(time) {
        // A tab that was in the background must not resume with one giant step.
        // Nor go back in time: the frame clock can lag behind performance.now().
        const elapsed = Math.max(0, Math.min(0.05, (time - lastFrame) / 1000));
        lastFrame = time;

        // Solve the spring directly so its pace does not depend on frame rate.
        const offset = position - target;
        const drift = speed + SPRING_RATE * offset;
        const decay = Math.exp(-SPRING_RATE * elapsed);
        position = target + (offset + drift * elapsed) * decay;
        speed = (speed - SPRING_RATE * drift * elapsed) * decay;

        if (Math.abs(target - position) < REST_DISTANCE && Math.abs(speed) < REST_SPEED) {
            position = target;
            speed = 0;
        }

        render();

        if (position === target) {
            frame = null;
            queueNeighbours();
            announce();
        } else {
            frame = requestAnimationFrame(ease);
        }
    }

    function moveTo(index) {
        const destination = clampIndex(index);
        if (destination !== target) {
            onChange();
            const previous = slides.get(target);
            if (previous !== undefined) {
                markCurrent(previous, false);
            }
            target = destination;
            const current = slides.get(target);
            if (current !== undefined) {
                markCurrent(current, true);
                load(target, 'high');
            }
            queueNeighbours();
        }
        describe();

        if (prefersReducedMotion()) {
            stop();
            position = target;
            render();
            queueNeighbours();
            announce();
            return;
        }

        if (frame === null) {
            lastFrame = performance.now();
            frame = requestAnimationFrame(ease);
        }
    }

    return {
        layOut,
        stop,
        moveTo,
        step(direction) {
            if (Math.abs(target + direction - position) <= MAX_LEAD) {
                moveTo(target + direction);
            }
        },
        /** Move to a photo of the gallery, counted from its start, without going round the loop. */
        moveToPhoto(photoIndex) {
            const destination = target + photoIndex - wrap(target, count);

            if (Math.abs(destination - position) > JUMP_BEYOND) {
                stop();
                position = destination - Math.sign(destination - position);
                if (!prefersReducedMotion()) {
                    viewer.stage.animate([{ opacity: 0 }, { opacity: 1 }], { duration: JUMP_FADE, easing: 'ease-out' });
                }
            }
            moveTo(destination);
        },
        /**
         * Settle on the nearest photo, or on the next one in the direction of a throw.
         *
         * @param {number} thrown       -1, 0 or 1
         * @param {number} pointerSpeed Speed of the pointer at release, in pixels per millisecond
         */
        release(thrown, pointerSpeed) {
            const from = Math.floor(position);
            const pixelsPerPhoto = strip.centre(from + 1) - strip.centre(from);

            moveTo(thrown < 0 ? from : thrown > 0 ? Math.ceil(position) : Math.round(position));

            // The strip leaves at the speed of the hand (it moves against the
            // pointer), capped where the spring would overshoot its target.
            const limit = SPRING_RATE * Math.abs(target - position);
            speed = Math.max(-limit, Math.min(limit, (-pointerSpeed * 1000) / pixelsPerPhoto));
        },
        /** Where the strip is, in pixels, for a gesture to start from. */
        pixels: () => strip.toPixels(position),
        /** Hold the strip at a place given in pixels, under a pointer or a trackpad. */
        hold(pixels) {
            // A step asked for meanwhile must not fight the hand.
            stop();
            position = clampPosition(strip.toPosition(pixels, position));
            render();
        },
        /** Drop any motion and sit on the target, after a change of layout. */
        snap() {
            stop();
            position = target;
            render();
            describe();
            announce();
        },
        target: () => target,
        count,
        currentPhoto: () => photos[wrap(target, count)],
        currentSlide: () => slides.get(target) ?? null,
        otherSlides: () => [...slides.values()].filter((slide) => slide !== slides.get(target)),
        destroy() {
            stop();
            cancelAnimationFrame(layoutFrame);
            clearTimeout(preloadTimer);
            slides.forEach(discardSlide);
            slides.clear();
            viewer.status.textContent = '';
        },
    };
}
