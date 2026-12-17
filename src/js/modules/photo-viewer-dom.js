/**
 * Photo viewer: markup
 *
 * Builds the dialog and its slides. Behaviour lives in photo-viewer.js.
 *
 * @package Lemur
 */

const LABELS = {
    viewer: 'Visionneuse de photos',
    close: 'Fermer la visionneuse',
    previous: 'Photo précédente',
    next: 'Photo suivante',
    broken: 'Cette photo ne s’affiche pas',
};

const ICONS = {
    close: '<path d="M18 6 6 18M6 6l12 12"/>',
    previous: '<path d="m15 18-6-6 6-6"/>',
    next: '<path d="m9 18 6-6-6-6"/>',
};

const SHORTCUTS = { close: 'Escape', previous: 'ArrowLeft', next: 'ArrowRight' };

// Share of difference in aspect ratio that is not worth a new layout.
const RATIO_TOLERANCE = 0.02;

/**
 * @param {number} photoIndex
 * @param {number} count
 * @returns {string} "Photo 3 sur 25"
 */
export function photoLabel(photoIndex, count) {
    return `Photo ${photoIndex + 1} sur ${count}`;
}

function createButton(name) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = `photo-viewer__button photo-viewer__button--${name}`;
    button.setAttribute('aria-label', LABELS[name]);
    button.setAttribute('aria-keyshortcuts', SHORTCUTS[name]);
    // Icons are fixed markup of this file, never content.
    button.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name]}</svg>`;

    return button;
}

function createElement(tag, className) {
    const element = document.createElement(tag);
    element.className = className;

    return element;
}

export function createViewer() {
    const dialog = createElement('dialog', 'photo-viewer');
    dialog.setAttribute('aria-label', LABELS.viewer);
    // Focused on opening instead of a button: Enter or Space held from the
    // thumbnail would otherwise press "Fermer" straight away.
    dialog.tabIndex = -1;

    const veil = createElement('div', 'photo-viewer__veil');
    const stage = createElement('div', 'photo-viewer__stage');

    const bar = createElement('div', 'photo-viewer__bar');
    const counter = createElement('p', 'photo-viewer__counter');
    // The status region below says it in words; "3 / 25" would be read "3 slash 25".
    counter.setAttribute('aria-hidden', 'true');
    const caption = createElement('p', 'photo-viewer__caption');
    caption.setAttribute('aria-hidden', 'true');
    bar.append(counter, caption);

    const status = createElement('p', 'sr-only');
    status.setAttribute('role', 'status');
    status.setAttribute('aria-atomic', 'true');

    const previous = createButton('previous');
    const next = createButton('next');
    const close = createButton('close');

    dialog.append(veil, stage, bar, previous, next, close, status);

    return { dialog, veil, stage, bar, counter, caption, status, previous, next, close };
}

function showWhenLoaded(slide, image, photo, onReady) {
    image.addEventListener('load', async () => {
        // Keep the preview in place until the larger image is ready to paint.
        await image.decode().catch(() => {});
        if (!slide.isConnected || image.naturalWidth === 0) {
            return;
        }

        const ratio = image.naturalWidth / image.naturalHeight;
        const reshaped = Math.abs(ratio - photo.ratio) / photo.ratio > RATIO_TOLERANCE;
        if (reshaped) {
            photo.ratio = ratio;
        }
        slide.classList.add('is-loaded');
        onReady(reshaped);
    }, { once: true });
    image.addEventListener('error', () => {
        if (!slide.isConnected) {
            return;
        }
        slide.classList.add('is-broken');
        slide.dataset.message = LABELS.broken;
        // The preview would sit under the message and make it unreadable.
        image.parentElement.style.backgroundImage = '';
        image.alt = `${image.alt} : ${LABELS.broken}`;
        onReady(false);
    }, { once: true });
}

/**
 * @param {object} photo               Entry read from a gallery link
 * @param {{ width: number, height: number }} size
 * @param {{ label: string, onReady: (reshaped: boolean) => void }} options
 * @returns {HTMLElement} figure > frame > img: the frame holds the preview and
 *   the photo, and is what flies from and to the thumbnail
 */
export function createSlide(photo, size, { label, onReady }) {
    const slide = createElement('figure', 'photo-viewer__slide');
    slide.style.width = `${size.width}px`;
    slide.style.height = `${size.height}px`;

    const frame = createElement('div', 'photo-viewer__frame');

    // A small version of the same framing, a few kilobytes: the photo
    // sharpens in place instead of popping into an empty box.
    if (photo.preview !== '') {
        frame.style.backgroundImage = `url(${JSON.stringify(photo.preview)})`;
    }

    const image = createElement('img', 'photo-viewer__image');
    image.alt = photo.alt !== '' ? photo.alt : label;
    image.decoding = 'async';
    image.draggable = false;
    frame.append(image);
    slide.append(frame);
    showWhenLoaded(slide, image, photo, onReady);

    return slide;
}

export function loadSlide(slide, photo, size, priority) {
    const image = slide.querySelector('img');
    image.fetchPriority = priority;

    if (image.hasAttribute('src')) {
        return;
    }

    if (photo.srcset !== '') {
        image.sizes = `${size.width}px`;
        image.srcset = photo.srcset;
    }
    image.src = photo.src;
}

/**
 * Stop the download of a slide that leaves the strip, then drop it.
 *
 * @param {HTMLElement} slide
 */
export function discardSlide(slide) {
    const image = slide.querySelector('img');
    slide.remove();
    image.removeAttribute('src');
    image.removeAttribute('srcset');
}
