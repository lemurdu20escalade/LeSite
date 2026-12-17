/**
 * Lemur Escalade - Main JavaScript
 *
 * @package Lemur
 */

import '../css/main.css';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';

import { siteHeader } from './components/site-header.js';
import { faqSearch } from './components/faq.js';

import { initLazyImages, observeNewImages } from './modules/lazy-images.js';
import { initEmailObfuscator } from './modules/email-obfuscator.js';
import './modules/accessibility.js';
import { initSectionNav } from './modules/section-nav.js';
import { initUpcomingSlots } from './modules/upcoming-slots.js';

function initAlpine() {
    Alpine.plugin(collapse);
    Alpine.plugin(focus);

    Alpine.data('siteHeader', siteHeader);
    Alpine.data('faqSearch', faqSearch);

    Alpine.start();
}

function init() {
    // Alpine handles its own DOM-ready timing.
    initAlpine();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onDOMReady);
    } else {
        onDOMReady();
    }
}

function onDOMReady() {
    initAutoSubmit();

    initLazyImages();

    observeNewImages();

    if (document.querySelector('[data-lightbox]')) {
        import('./modules/photo-viewer.js').then(({ initPhotoViewer }) => initPhotoViewer());
    }

    if (document.querySelector('[data-wall-gallery]')) {
        import('./modules/home-wall-gallery.js').then(({ initHomeWallGallery }) => initHomeWallGallery());
    }

    const wagHeroWordmark = initHeroWordmark();
    const heroSlideshow = document.querySelector('[data-hero-slideshow]');
    if (heroSlideshow) {
        import('./modules/home-hero-slideshow.js').then(({ initHomeHeroSlideshow }) => {
            initHomeHeroSlideshow(heroSlideshow, wagHeroWordmark);
        });
    }

    const adhesionSlideshow = document.querySelector('[data-adhesion-slideshow]');
    if (adhesionSlideshow) {
        import('./modules/adhesion-slideshow.js').then(({ initAdhesionSlideshow }) => initAdhesionSlideshow(adhesionSlideshow));
    }

    initEmailObfuscator();

    if (document.querySelector('.member-kanban')) {
        import('./modules/kanban.js').then(({ initKanban }) => initKanban());
    }

    initSectionNav();

    initTopo();
    initUpcomingSlots();
    const outingMap = document.querySelector('.outing-map');
    if (outingMap) import('./modules/outing-map.js').then(({ initOutingMap }) => initOutingMap(outingMap));
}

function initHeroWordmark() {
    const wordmark = document.querySelector('[data-hero-wordmark]');
    const trigger = wordmark?.querySelector('[data-wordmark-trigger]');
    if (!trigger) return;

    const bands = Array.from(wordmark.querySelectorAll('[data-wordmark-band]'), (element) => {
        const [x, y] = element.dataset.wordmarkBand.split(' ').map(Number);
        return { element, x, y };
    });
    if (bands.length !== 3) return;
    const ears = wordmark.querySelector('[data-wordmark-ears]');
    const earJoints = Array.from(ears?.querySelectorAll('[data-wordmark-ear]') ?? [], (element) => ({
        element,
        x: Number(element.dataset.wordmarkEar),
        rest: element.transform.baseVal.getItem(0).matrix.f,
    }));

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const profiles = [
        { cadence: 5.6, reach: 1.0, lag: 0.65, accent: 0.08, hold: 660 },
        { cadence: 4.3, reach: 1.15, lag: 0.78, accent: -0.07, hold: 790 },
        { cadence: 6.4, reach: 0.82, lag: 0.5, accent: 0.04, hold: 580 },
        { cadence: 5.0, reach: 1.08, lag: 0.72, accent: -0.05, hold: 710 },
    ];
    const baseX = 491;
    const reachX = bands.at(-1).x - baseX;
    let profileIndex = -1;
    let variationAt = 0;
    let pulseUntil = 0;
    let hovering = false;
    let touchPointer = null;
    let touchStartedAt = 0;
    let ignoreTouchClick = false;
    let previousFrame = 0;
    let phase = 0;
    let strength = 0;
    let earProgress = 0;
    let current;
    let frame = null;

    const stop = () => {
        if (frame !== null) cancelAnimationFrame(frame);
        frame = null;
        pulseUntil = 0;
        earProgress = 0;
        for (const { element } of bands) element.removeAttribute('transform');
        for (const { element, rest } of earJoints) element.setAttribute('transform', `translate(0 ${rest})`);
    };
    const updatePreference = () => {
        trigger.hidden = reducedMotion.matches;
        if (reducedMotion.matches) {
            hovering = false;
            touchPointer = null;
            stop();
        }
    };

    const nextProfile = (now) => {
        profileIndex = (profileIndex + 1) % profiles.length;
        const profile = profiles[profileIndex];
        variationAt = now + profile.hold;
        return profile;
    };

    const pose = (now) => {
        const elapsed = Math.max(0, Math.min(34, now - previousFrame));
        previousFrame = now;
        const held = hovering || touchPointer !== null;
        const waving = held || now < pulseUntil;
        if (held && now >= variationAt) nextProfile(now);

        const profile = profiles[profileIndex];
        const blend = 1 - Math.exp(-elapsed / 125);
        for (const key of ['cadence', 'reach', 'lag', 'accent']) {
            current[key] += (profile[key] - current[key]) * blend;
        }
        const response = 1 - Math.exp(-elapsed / (waving ? 75 : 125));
        strength += ((waving ? 1 : 0) - strength) * response;
        if (!waving && strength < 0.028) {
            stop();
            return;
        }

        phase += 2 * Math.PI * current.cadence * elapsed / 1000;
        earProgress = Math.max(0, Math.min(1, earProgress + elapsed / (waving ? 135 : -205)));
        const perk = earProgress ** 3 * (earProgress * (earProgress * 6 - 15) + 10);
        const fold = 1 - perk;
        for (const [index, { element, x, rest }] of earJoints.entries()) {
            const tilt = 4 * perk * Math.sin(phase * 0.54 - index * 0.85);
            const splay = (index === 0 ? 1 : -1) * 14 * fold;
            const height = 1 - 0.42 * fold + 0.06 * Math.sin(Math.PI * perk);
            element.setAttribute('transform',
                `translate(${x} ${37 + rest * fold}) rotate(${tilt}) skewX(${splay}) scale(${1 + 0.12 * fold} ${height}) translate(${-x} -37)`);
        }
        for (const { element, x, y } of bands) {
            const along = (x - baseX) / reachX;
            const delayed = phase - along * current.lag;
            const swing = strength * current.reach * (Math.sin(delayed) + current.accent * Math.sin(2 * delayed));
            // The centre of each band travels on its own arc and stays within the resting reach.
            const arc = along ** 1.6;
            const sweptX = x - 2.8 * arc * swing ** 2;
            const sweptY = y + 13 * arc * swing;
            const tilt = 9 * along * swing;
            const flex = 0.85 * along * swing;
            element.setAttribute('transform',
                `translate(${sweptX} ${sweptY}) rotate(${tilt}) skewX(${flex}) translate(${-x} ${-y})`);
        }
        frame = requestAnimationFrame(pose);
    };

    const start = (now) => {
        if (frame !== null) return;
        current = { ...nextProfile(now) };
        previousFrame = now;
        phase = 0;
        strength = 0;
        frame = requestAnimationFrame(pose);
    };
    const wag = (minimumHold = 0) => {
        if (reducedMotion.matches) return;
        const now = performance.now();
        start(now);
        const hold = Math.max(minimumHold, profiles[profileIndex].hold * 0.71);
        pulseUntil = Math.max(pulseUntil, now + hold);
    };

    trigger.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'mouse' || reducedMotion.matches) return;
        hovering = true;
        start(performance.now());
    });
    trigger.addEventListener('pointerleave', (event) => {
        if (event.pointerType === 'mouse') hovering = false;
    });
    trigger.addEventListener('pointerdown', (event) => {
        ignoreTouchClick = false;
        if (event.pointerType !== 'touch' || !event.isPrimary || reducedMotion.matches) return;
        touchPointer = event.pointerId;
        touchStartedAt = performance.now();
        start(touchStartedAt);
    });
    const releaseTouch = (event) => {
        if (event.pointerId !== touchPointer) return;
        ignoreTouchClick = event.type === 'pointerup' && performance.now() - touchStartedAt >= 250;
        touchPointer = null;
    };
    trigger.addEventListener('pointerup', releaseTouch);
    trigger.addEventListener('pointercancel', releaseTouch);
    trigger.addEventListener('lostpointercapture', releaseTouch);
    trigger.addEventListener('click', (event) => {
        if (ignoreTouchClick && event.detail > 0) {
            ignoreTouchClick = false;
            return;
        }
        wag();
    });
    reducedMotion.addEventListener('change', updatePreference);
    updatePreference();
    return () => wag(880);
}

function initTopo() {
    const topo = document.querySelector('[data-topo]');
    const button = topo?.querySelector('[data-topo-load]');
    const frame = topo?.querySelector('[data-topo-frame]');
    if (!button || !frame) return;

    button.addEventListener('click', () => {
        const panel = frame.parentElement;
        panel.hidden = false;
        frame.replaceWith(frame.content.cloneNode(true));
        button.hidden = true;
        panel.focus();
    }, { once: true });
    button.hidden = false;
}

function initAutoSubmit() {
    document.querySelectorAll('[data-auto-submit]').forEach((input) => {
        input.addEventListener('change', () => {
            const form = input.closest('form');
            if (form) {
                form.submit();
            }
        });
    });
}

init();

if (import.meta.hot) {
    import.meta.hot.accept();
}
