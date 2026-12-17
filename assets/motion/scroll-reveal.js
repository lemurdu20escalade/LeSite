/**
 * One-time editorial entrances as the reader moves through the page.
 * Content remains visible until the observer is ready.
 */
(() => {
    const main = document.querySelector('.site-main');
    if (!main || !('IntersectionObserver' in window) || !Element.prototype.animate) {
        return;
    }

    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const mobile = matchMedia('(max-width: 899px)');
    const easing = 'cubic-bezier(.22, .72, .24, 1)';
    const revealInset = 36;
    const pending = new Set();
    const active = new Map();
    const seen = new WeakSet();

    const home = main.querySelector('.home-hero');
    const activityHeading = home
        ? main.querySelector('[aria-labelledby="activities-title"] .home-section__heading')
        : null;
    const activityPhotos = home ? [...main.querySelectorAll('.activities-grid .activity-card__photo img')] : [];
    const secondGroup = new Set(activityPhotos.slice(Math.ceil(activityPhotos.length / 2)));
    const wide = matchMedia('(min-width: 1024px)');

    const editorialHeadings = [
        ':is(.block-features__header, .block-values__header, .block-levels__header) > :is(h2, h3)',
        '.block-text-image__title, .block-locations__title, .block-equipment__title',
        '.block-gallery__title, .block-contact__title, .block-stats__title, .block-timeline__title',
        '.collectifs-group__header :is(h2, h3), .collective-single__heading, .collective-aside__title',
        '.faq-category__title, .adhesion-call__title, .error-404-links__title',
        ':is(.page-content__body, .single-post__content) :is(h2, h3)',
    ].join(',');
    const headings = home
        ? (activityHeading ? [activityHeading] : [])
        : [...main.querySelectorAll(editorialHeadings)].filter(element =>
            !element.closest('.collectifs-table, .faq-item, .gym-info, form, [hidden]') &&
            !element.querySelector('button, a, input, select, textarea, [role="button"]')
        );
    const targets = [...headings, ...activityPhotos];

    const observer = new IntersectionObserver(entries => {
        const entering = entries.filter(entry => entry.isIntersecting && pending.has(entry.target));
        const firstPhotoGroup = wide.matches && entering.some(({ target }) =>
            activityPhotos.includes(target) && !secondGroup.has(target)
        );
        const headingArrivesWithPhotos = wide.matches && entering.some(({ target }) => target === activityHeading);

        for (const { target } of entering) {
            const isPhoto = target.dataset.lemurRevealPending === 'photo';
            const style = getComputedStyle(target);
            const distance = style.getPropertyValue('--lemur-reveal-distance').trim() || '0px';
            const opacity = Number(style.opacity);
            const delay = isPhoto
                ? (headingArrivesWithPhotos ? 60 : 0) + (firstPhotoGroup && secondGroup.has(target) ? 60 : 0)
                : 0;
            show(target);

            const frames = isPhoto
                ? [{ opacity }, { opacity: 1 }]
                : [
                    { opacity, transform: `translateY(${distance})` },
                    { opacity: 1, transform: 'translateY(0)' },
                ];
            const duration = isPhoto ? 300 : (mobile.matches ? 280 : 320);
            play(target, frames, duration, delay);
        }
    }, { rootMargin: `0px 0px -${revealInset}px 0px` });

    function play(element, frames, duration, delay = 0) {
        if (reduced.matches || element.contains(document.activeElement)) return;
        const animation = element.animate(frames, { duration, easing, delay, fill: 'backwards' });
        active.set(element, animation);
        animation.finished.catch(() => {}).finally(() => {
            if (active.get(element) === animation) active.delete(element);
        });
    }

    function show(element) {
        observer.unobserve(element);
        pending.delete(element);
        seen.add(element);
        delete element.dataset.lemurRevealPending;
        active.get(element)?.cancel();
    }

    function prepare() {
        observer.disconnect();
        for (const element of pending.values()) delete element.dataset.lemurRevealPending;
        pending.clear();
        active.forEach(animation => animation.cancel());
        if (reduced.matches) return;

        const boundary = innerHeight - revealInset;
        for (const element of targets) {
            if (seen.has(element) || !element.getClientRects().length ||
                element.getBoundingClientRect().top < boundary || element.contains(document.activeElement)) {
                continue;
            }
            pending.add(element);
            element.dataset.lemurRevealPending = activityPhotos.includes(element) ? 'photo' : 'text';
            observer.observe(element);
        }
        revealAnchor();
    }

    function revealAnchor() {
        const anchorId = new URL(location.href).hash.slice(1);
        if (!anchorId) return;
        let anchor;
        try {
            anchor = document.getElementById(decodeURIComponent(anchorId));
        } catch {
            return;
        }
        if (!anchor) return;
        for (const element of [...pending.values(), ...active.keys()]) {
            if (element === anchor || element.contains(anchor) || anchor.contains(element)) show(element);
        }
    }

    function playOpening() {
        if (!home || reduced.matches || scrollY >= 10 || location.hash) return;
        const photo = home.querySelector('.home-hero__media:not([data-hero-slideshow]) picture');
        const image = photo?.querySelector('img');
        if (!image) return;

        const open = () => {
            if (scrollY >= 10) return;
            play(photo, [
                { opacity: .58 },
                { opacity: 1 },
            ], mobile.matches ? 440 : 560);
        };
        if (image.complete && image.naturalWidth) open();
        else image.decode().then(open).catch(() => {});
    }

    main.addEventListener('focusin', ({ target }) => {
        for (const element of [...pending.values(), ...active.keys()]) {
            if (element.contains(target)) show(element);
        }
    });
    window.addEventListener('hashchange', revealAnchor);
    reduced.addEventListener('change', prepare);

    (document.fonts?.ready || Promise.resolve()).then(() => {
        prepare();
        requestAnimationFrame(playOpening);
    });
})();
