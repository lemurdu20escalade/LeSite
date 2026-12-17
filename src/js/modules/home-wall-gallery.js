/**
 * Add mouse dragging, momentum and buttons to the native scrolling wall gallery.
 *
 * @package Lemur
 */

const DRAG_THRESHOLD = 6;
const SCROLL_TOLERANCE = 2;
const SAMPLE_WINDOW = 100;
const FLING_THRESHOLD = 0.4;
const PROJECTION_TIME = 240;
const IMAGE_LOAD_MARGIN = 600;

function initGallery(gallery) {
    const track = gallery.querySelector('[data-wall-track]');
    const controls = gallery.querySelector('[data-wall-controls]');
    const previous = gallery.querySelector('[data-wall-prev]');
    const next = gallery.querySelector('[data-wall-next]');

    if (!track || !controls || !previous || !next) {
        return;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const scrollLimit = () => Math.max(0, track.scrollWidth - track.clientWidth);
    const clampScroll = (left) => Math.max(0, Math.min(scrollLimit(), left));
    const originals = [...track.children];
    const copies = [];
    let frame = 0;
    let destination = 0;
    let period = 0;

    function wrapPosition() {
        if (!period || track.hasAttribute('data-dragging') || track.hasAttribute('data-settling')) {
            return;
        }

        const left = track.scrollLeft;
        // Both outer runs have the same geometry as the original run.
        // Moving by one period keeps the visible photos at the same positions.
        if (left < period - 1) {
            track.scrollLeft = left + period;
        } else if (left >= period * 2 - 1) {
            track.scrollLeft = left - period;
        }
    }

    function copyRun() {
        const fragment = document.createDocumentFragment();
        originals.forEach((slide, index) => {
            const copy = slide.cloneNode(true);
            copy.setAttribute('aria-hidden', 'true');
            const link = copy.querySelector('a');
            link.removeAttribute('data-lightbox');
            link.tabIndex = -1;
            link.dataset.wallCopy = index;
            copies.push(copy);
            fragment.append(copy);
        });
        return fragment;
    }

    function syncLoop() {
        const first = originals[0];
        const oldPeriod = period;
        const phase = oldPeriod ? (track.scrollLeft - oldPeriod) / oldPeriod : 0;
        const width = originals.at(-1).getBoundingClientRect().right - first.getBoundingClientRect().left;
        const needsLoop = width > track.clientWidth + SCROLL_TOLERANCE;

        if (needsLoop && !copies.length) {
            track.prepend(copyRun());
            track.append(copyRun());
        } else if (!needsLoop && copies.length) {
            copies.splice(0).forEach((copy) => copy.remove());
        }

        period = copies.length ? first.getBoundingClientRect().left - copies[0].getBoundingClientRect().left : 0;
        if (period !== oldPeriod) {
            track.scrollLeft = period ? period * (1 + ((phase % 1) + 1) % 1) : 0;
        }
    }

    function loadPreviousPhotos() {
        const left = track.getBoundingClientRect().left;
        const previousSlides = [...track.children]
            .filter((slide) => slide.getBoundingClientRect().right <= left + SCROLL_TOLERANCE)
            .slice(-2);

        // The loop starts after these copies, outside the browser's lazy-loading viewport.
        previousSlides.forEach((slide) => {
            const image = slide.querySelector('img');
            if (image?.loading === 'lazy') {
                image.loading = 'eager';
            }
        });
    }

    function stopGliding(holdPosition = false) {
        cancelAnimationFrame(frame);
        frame = 0;
        if (!holdPosition) {
            track.removeAttribute('data-settling');
        }
    }

    function snapPoints() {
        const [first, ...slides] = track.children;
        const start = first.getBoundingClientRect().left;
        return [...new Set([0, ...slides.map((slide) => (
            clampScroll(slide.getBoundingClientRect().left - start)
        )), scrollLimit()])];
    }

    function updateControls() {
        const limit = scrollLimit();
        const overflow = limit > SCROLL_TOLERANCE;
        controls.hidden = !overflow;
        track.toggleAttribute('data-draggable', overflow);
        previous.setAttribute('aria-disabled', String(!period && track.scrollLeft <= SCROLL_TOLERANCE));
        next.setAttribute('aria-disabled', String(!period && track.scrollLeft >= limit - SCROLL_TOLERANCE));
    }

    function moveTo(left, velocity = 0) {
        // Keep native snap disabled until the next destination is committed.
        stopGliding(true);
        const start = track.scrollLeft;
        const target = clampScroll(left);
        destination = target;
        const distance = target - start;
        if (reducedMotion.matches || Math.abs(distance) <= SCROLL_TOLERANCE) {
            track.scrollLeft = target;
            stopGliding();
            wrapPosition();
            return;
        }

        const speed = Math.abs(velocity);
        const duration = speed >= FLING_THRESHOLD
            ? Math.max(220, Math.min(540, Math.abs(distance) * 3 / speed))
            : Math.min(360, 180 + Math.abs(distance) * 0.35);
        const began = performance.now();
        track.setAttribute('data-settling', '');

        function tick(now) {
            const progress = Math.min(1, (now - began) / duration);
            track.scrollLeft = start + distance * (1 - (1 - progress) ** 3);
            if (progress === 1) {
                stopGliding();
                wrapPosition();
            } else {
                frame = requestAnimationFrame(tick);
            }
        }

        frame = requestAnimationFrame(tick);
    }

    function step(direction) {
        const points = snapPoints();
        // Repeated button presses advance from the destination already in flight.
        const origin = frame ? destination : track.scrollLeft;
        const target = direction > 0
            ? points.find((point) => point > origin + SCROLL_TOLERANCE)
            : points.findLast((point) => point < origin - SCROLL_TOLERANCE);
        if (target !== undefined) {
            moveTo(target);
        }
    }

    function settle(velocity) {
        const points = snapPoints();
        const left = track.scrollLeft;
        const coasts = !reducedMotion.matches && Math.abs(velocity) >= FLING_THRESHOLD;
        const maxTravel = (points[1] ?? track.clientWidth) * 1.35;
        const travel = Math.max(-maxTravel, Math.min(maxTravel, velocity * PROJECTION_TIME));
        const projected = clampScroll(left + (coasts ? travel : 0));
        const ahead = coasts
            ? points.filter((point) => (point - left) * Math.sign(velocity) >= -SCROLL_TOLERANCE)
            : points;
        const candidates = ahead.length ? ahead : points;
        const nearest = candidates.reduce((best, point) => (
            Math.abs(point - projected) < Math.abs(best - projected) ? point : best
        ));
        moveTo(nearest, coasts ? velocity : 0);
    }

    previous.addEventListener('click', () => step(-1));
    next.addEventListener('click', () => step(1));
    track.addEventListener('scroll', updateControls, { passive: true });
    track.addEventListener('wheel', () => stopGliding(), { passive: true });
    reducedMotion.addEventListener('change', () => stopGliding());
    if ('onscrollend' in track) {
        track.addEventListener('scrollend', wrapPosition);
    } else {
        let scrollTimer;
        track.addEventListener('scroll', () => {
            clearTimeout(scrollTimer);
            scrollTimer = setTimeout(wrapPosition, 120);
        }, { passive: true });
    }

    track.addEventListener('keydown', (event) => {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }

        const actions = {
            ArrowLeft: () => step(-1),
            ArrowRight: () => step(1),
            Home: () => moveTo(period),
            End: () => moveTo(period ? period * 2 - snapPoints()[1] : scrollLimit()),
        };
        const action = actions[event.key];
        if (typeof action === 'function') {
            event.preventDefault();
            action();
        }
    });

    let suppressClick = false;
    track.addEventListener('click', (event) => {
        if (suppressClick && event.detail > 0) {
            event.preventDefault();
            event.stopPropagation();
            suppressClick = false;
            return;
        }

        const source = event.target.closest('a[data-wall-copy]');
        if (!source || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        event.preventDefault();
        source.dispatchEvent(new CustomEvent('lemur:open-photo', {
            bubbles: true,
            detail: {
                link: originals[Number(source.dataset.wallCopy)].querySelector('a'),
                source,
            },
        }));
    }, { capture: true });
    track.addEventListener('dragstart', (event) => event.preventDefault());

    track.addEventListener('pointerdown', (event) => {
        suppressClick = false;
        if (event.pointerType !== 'mouse') {
            stopGliding();
            return;
        }
        if (event.button !== 0 || !event.isPrimary
            || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey
            || scrollLimit() <= SCROLL_TOLERANCE) {
            return;
        }

        const { pointerId, clientX, clientY } = event;
        const origin = track.scrollLeft;
        const tracking = new AbortController();
        const { signal } = tracking;
        const heldGlide = frame !== 0;
        const samples = [{ time: performance.now(), left: origin }];
        let dragging = false;
        stopGliding(heldGlide);

        function finish(endEvent) {
            if (endEvent.type !== 'blur' && endEvent.pointerId !== pointerId) {
                return;
            }

            tracking.abort();
            const released = endEvent.type === 'pointerup';
            suppressClick = (dragging || heldGlide) && released;
            if ((dragging || heldGlide) && released) {
                const now = performance.now();
                const last = samples.at(-1);
                const recent = samples.find((sample) => now - sample.time <= SAMPLE_WINDOW);
                const velocity = dragging && recent && last.time > recent.time
                    ? (last.left - recent.left) / (last.time - recent.time)
                    : 0;
                settle(velocity);
            } else {
                stopGliding();
            }
            track.removeAttribute('data-dragging');
        }

        window.addEventListener('pointermove', (moveEvent) => {
            if (moveEvent.pointerId !== pointerId) {
                return;
            }

            const distance = moveEvent.clientX - clientX;
            if (!dragging) {
                if (Math.abs(distance) < DRAG_THRESHOLD
                    || Math.abs(distance) < Math.abs(moveEvent.clientY - clientY)) {
                    return;
                }

                dragging = true;
                track.setAttribute('data-dragging', '');
                track.removeAttribute('data-settling');
                track.setPointerCapture(pointerId);
            }

            moveEvent.preventDefault();
            track.scrollLeft = origin - distance;
            const time = performance.now();
            samples.push({ time, left: track.scrollLeft });
            while (samples.length > 1 && time - samples[0].time > SAMPLE_WINDOW) {
                samples.shift();
            }
        }, { signal });
        window.addEventListener('pointerup', finish, { signal });
        window.addEventListener('pointercancel', finish, { signal });
        window.addEventListener('blur', finish, { signal });
        track.addEventListener('lostpointercapture', finish, { signal });
    });

    new ResizeObserver(() => {
        stopGliding();
        syncLoop();
        updateControls();
    }).observe(track);
    syncLoop();
    updateControls();

    const imageObserver = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
            loadPreviousPhotos();
            imageObserver.disconnect();
        }
    }, { rootMargin: `${IMAGE_LOAD_MARGIN}px 0px` });
    imageObserver.observe(track);
}

export function initHomeWallGallery() {
    document.querySelectorAll('[data-wall-gallery]').forEach(initGallery);
}
