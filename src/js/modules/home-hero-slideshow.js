const HOLD_MS = 6000;
const FADE_MS = 800;
const PRELOAD_LEAD_MS = 850;
const TIMING_OVERLAP_MS = 240;
const MAX_SURFACE_EDGE = 2000;
const FILL_EASE = 'cubic-bezier(0.36, 0.1, 0.64, 0.9)';
const RETRACT_EASE = 'cubic-bezier(0.42, 0, 0.24, 1)';

function renderSurface(image, bitmap, tint) {
    const canvas = document.createElement('canvas');
    const ratio = Math.min(1, MAX_SURFACE_EDGE / Math.max(bitmap.width, bitmap.height));
    canvas.width = Math.max(1, Math.round(bitmap.width * ratio));
    canvas.height = Math.max(1, Math.round(bitmap.height * ratio));
    const context = canvas.getContext('2d', { willReadFrequently: true });
    if (!context) return null;

    // Apply the same grayscale, contrast and screen tint as the static image.
    // The animation then composites pixels without repainting a live SVG filter.
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    const tinted = context.getImageData(0, 0, canvas.width, canvas.height);
    const pixels = tinted.data;
    for (let i = 0; i < pixels.length; i += 4) {
        const gray = pixels[i] * 0.2126 + pixels[i + 1] * 0.7152 + pixels[i + 2] * 0.0722;
        const light = Math.max(0, Math.min(1, (gray / 255) * 1.2 - 0.1)) * (pixels[i + 3] / 255);
        pixels[i] = tint[0] + (255 - tint[0]) * light;
        pixels[i + 1] = tint[1] + (255 - tint[1]) * light;
        pixels[i + 2] = tint[2] + (255 - tint[2]) * light;
        pixels[i + 3] = 255;
    }
    context.putImageData(tinted, 0, 0);

    canvas.className = image.className;
    canvas.dataset.source = image.getAttribute('src') || '';
    const surface = document.createElement('div');
    surface.className = 'home-hero__surface';
    surface.setAttribute('aria-hidden', 'true');
    surface.append(canvas);
    return surface;
}

export function initHomeHeroSlideshow(media, onPhotoChange) {
    const slides = [...media.querySelectorAll('.home-hero__slide')];
    if (slides.length < 2) return;

    const timingFills = [...media.querySelectorAll('[data-hero-timing]')];
    const timingAnimations = [];
    const tile = media.parentElement.querySelector('.home-hero__collectives');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const tint = getComputedStyle(media).backgroundColor.match(/[\d.]+/g).map(Number);
    let active = 0;
    let next = 1;
    let inView = false;
    let running = false;
    let cycle = 0;
    let timer;
    let preloadTimer;
    let transition;
    let timingIndex = 0;

    function animateTiming(retract, lead = 0) {
        timingAnimations[timingIndex]?.cancel();
        const origin = retract ? 'right' : 'left';
        timingAnimations[timingIndex] = timingFills[timingIndex]?.animate([
            { transform: retract ? 'scaleX(1)' : 'scaleX(0)', transformOrigin: origin },
            { transform: retract ? 'scaleX(0)' : 'scaleX(1)', transformOrigin: origin },
        ], {
            delay: lead ? FADE_MS - lead : 0,
            duration: retract ? FADE_MS : HOLD_MS + lead,
            easing: retract ? RETRACT_EASE : FILL_EASE,
            fill: 'both',
        });
    }

    function schedule(timingAlreadyStarted = false) {
        if (!timingAlreadyStarted) animateTiming(false);
        preloadTimer = window.setTimeout(() => {
            prepare(slides[next], cycle).catch(() => {});
        }, HOLD_MS - PRELOAD_LEAD_MS);
        timer = window.setTimeout(advance, HOLD_MS);
    }

    async function prepare(slide, expectedCycle) {
        if (slide.hasAttribute('data-ready')) return;
        const template = slide.querySelector('template');
        if (template) {
            const content = template.content.cloneNode(true);
            const image = content.querySelector('img');
            const width = Number(image.getAttribute('width'));
            const height = Number(image.getAttribute('height'));
            if (width > 0 && height > 0) {
                // Cover may crop most of a landscape photo in the tall desktop frame.
                const coverWidth = Math.max(slide.clientWidth, slide.clientHeight * width / height);
                image.sizes = `${Math.ceil(coverWidth)}px`;
            }
            template.replaceWith(content);
        }
        const image = slide.querySelector('img');
        await image.decode();
        if (expectedCycle !== cycle || slide.hasAttribute('data-ready')) return;
        let bitmap;
        try {
            // naturalWidth is density-corrected for srcset; use the actual decoded pixels.
            bitmap = await createImageBitmap(image);
            if (expectedCycle !== cycle || slide.hasAttribute('data-ready')) return;
            const surface = renderSurface(image, bitmap, tint);
            if (surface) slide.append(surface);
        } catch {
            // The original image and its CSS filter remain available as a fallback.
        } finally {
            bitmap?.close();
        }
        if (expectedCycle !== cycle) return;
        slide.setAttribute('data-ready', '');
    }

    async function advance() {
        const currentCycle = cycle;
        const index = next;
        const slide = slides[index];
        const needsPaint = !slide.hasAttribute('data-ready');
        try {
            await prepare(slide, currentCycle);
        } catch {
            if (currentCycle !== cycle) return;
            next = (index + 1) % slides.length;
            schedule();
            return;
        }
        if (needsPaint && currentCycle === cycle) {
            // If preloading ran late, leave the current photo up while the incoming layer is painted.
            await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        }
        if (currentCycle !== cycle) return;

        next = (index + 1) % slides.length;
        if (index !== active) {
            animateTiming(true);
            timingIndex = (timingIndex + 1) % 2;
            animateTiming(false, TIMING_OVERLAP_MS);
            slide.setAttribute('data-entering', '');
            transition = slide.animate([{ opacity: 0 }, { opacity: 1 }], {
                duration: FADE_MS,
                easing: 'ease-in-out',
                fill: 'both',
            });
            const incomingSource = slide.querySelector('img')?.src;
            if (incomingSource && incomingSource !== slides[active].querySelector('img')?.src) {
                onPhotoChange?.();
            }
            try {
                await transition.finished;
            } catch {
                return;
            }
            if (currentCycle !== cycle) return;
            const outgoing = slides[active];
            slide.setAttribute('data-active', '');
            slide.removeAttribute('data-entering');
            outgoing.removeAttribute('data-active');
            outgoing.removeAttribute('data-ready');
            transition.cancel();
            transition = undefined;
            outgoing.querySelector('.home-hero__surface')?.remove();
            active = index;
            schedule(true);
            return;
        }
        schedule();
    }

    function sync() {
        const shouldRun = inView && !document.hidden && !reduced.matches;
        if (shouldRun !== running) {
            running = shouldRun;
            media.toggleAttribute('data-timing-active', running);
            if (running) {
                const currentCycle = cycle;
                const start = () => {
                    if (currentCycle !== cycle) return;
                    schedule();
                };
                prepare(slides[active], currentCycle).then(start, start);
            } else {
                cycle += 1;
                window.clearTimeout(timer);
                window.clearTimeout(preloadTimer);
                for (const animation of timingAnimations) animation?.cancel();
                transition?.cancel();
                transition = undefined;
                media.querySelector('[data-entering]')?.removeAttribute('data-entering');
                next = (active + 1) % slides.length;
            }
        }
        if (reduced.matches && active !== 0) {
            slides[active].removeAttribute('data-active');
            slides[0].setAttribute('data-active', '');
            active = 0;
            next = 1;
        }
    }

    if (tile && timingFills.length) {
        const alignTiming = () => {
            const start = tile.getBoundingClientRect().right - media.getBoundingClientRect().left;
            media.style.setProperty('--hero-timing-start', `${Math.max(0, start)}px`);
        };
        alignTiming();
        const resize = new ResizeObserver(alignTiming);
        resize.observe(tile);
        resize.observe(media);
    }

    const observer = new IntersectionObserver(([entry]) => {
        inView = entry.intersectionRatio >= 0.15;
        sync();
    }, { threshold: 0.15 });

    observer.observe(media);
    reduced.addEventListener('change', sync);
    document.addEventListener('visibilitychange', sync);
}
