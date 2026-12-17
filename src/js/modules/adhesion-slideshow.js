const PHOTO_DURATION = 6000;

export function initAdhesionSlideshow(slideshow) {
    const slides = [...slideshow.querySelectorAll('.adhesion-call__slide')];
    const controls = slideshow.querySelector('[data-slideshow-controls]');
    const playback = slideshow.querySelector('[data-slideshow-playback]');
    const status = slideshow.querySelector('[data-slideshow-status]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let active = 0;
    let playing = !reducedMotion.matches;
    let inView = false;
    let hovered = false;
    let switching = false;
    let timer;

    function schedule() {
        window.clearTimeout(timer);
        if (playing && inView && !hovered && !document.hidden) {
            timer = window.setTimeout(advance, PHOTO_DURATION);
        }
    }

    function setPlaying(value) {
        playing = value;
        playback.querySelector('[data-slideshow-pause]').hidden = !playing;
        playback.querySelector('[data-slideshow-play]').hidden = playing;
        schedule();
    }

    async function advance(manual = false) {
        if (switching) return;
        switching = true;
        const next = (active + 1) % slides.length;
        const deferred = slides[next].querySelector('template');
        if (deferred) {
            deferred.replaceWith(deferred.content);
        }
        const image = slides[next].querySelector('img');
        image.loading = 'eager';
        try {
            await image.decode();
            if (manual || (playing && inView && !hovered && !document.hidden)) {
                slides[active].removeAttribute('data-active');
                slides[active].setAttribute('aria-hidden', 'true');
                active = next;
                slides[active].setAttribute('data-active', '');
                slides[active].removeAttribute('aria-hidden');
                if (manual) status.textContent = image.alt;
            }
        } catch {
            // Keep the remaining photo visible when a slide is unavailable.
        } finally {
            switching = false;
            schedule();
        }
    }

    controls.hidden = false;
    setPlaying(playing);
    playback.addEventListener('click', () => setPlaying(!playing));
    controls.querySelector('[data-slideshow-next]').addEventListener('click', () => {
        setPlaying(false);
        advance(true);
    });
    slideshow.addEventListener('pointerenter', event => {
        if (event.pointerType === 'mouse') {
            hovered = true;
            schedule();
        }
    });
    slideshow.addEventListener('pointerleave', () => {
        hovered = false;
        schedule();
    });
    document.addEventListener('visibilitychange', schedule);
    reducedMotion.addEventListener('change', event => {
        if (event.matches) setPlaying(false);
    });
    new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting && entry.intersectionRatio >= 0.25;
        schedule();
    }, { threshold: 0.25 }).observe(slideshow);
}
