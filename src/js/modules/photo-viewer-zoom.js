/**
 * Touch zoom for the current fullscreen photo. The carousel still owns the
 * slide's position; only the photo frame moves under the fingers.
 */

const MAX_SCALE = 3;
const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

export function createPhotoZoom(viewer) {
    let photo = null;
    let scale = 1;
    let x = 0;
    let y = 0;
    let start = null;

    return {
        active: () => scale > 1,

        begin(slide, gesture) {
            if (photo === null) {
                const frame = slide.querySelector('.photo-viewer__frame');
                const image = frame.querySelector('img');
                photo = { slide, frame, image, sizes: image.getAttribute('sizes'), detail: 1 };
            }
            const viewport = viewer.dialog.getBoundingClientRect();
            start = {
                gesture, scale, x, y,
                width: photo.frame.offsetWidth,
                height: photo.frame.offsetHeight,
                viewport,
            };
        },

        move({ x: centreX, y: centreY, distance }) {
            if (start === null) return;

            const { gesture, viewport, width, height } = start;
            scale = clamp(start.scale * distance / gesture.distance, 1, MAX_SCALE);
            const ratio = scale / start.scale;
            const anchorX = gesture.x - viewport.left - viewport.width / 2;
            const anchorY = gesture.y - viewport.top - viewport.height / 2;
            const limitX = Math.max(0, (width * scale - viewport.width) / 2);
            const limitY = Math.max(0, (height * scale - viewport.height) / 2);
            x = clamp(start.x * ratio + centreX - gesture.x + anchorX * (1 - ratio), -limitX, limitX);
            y = clamp(start.y * ratio + centreY - gesture.y + anchorY * (1 - ratio), -limitY, limitY);

            photo.slide.classList.toggle('is-zoomed', scale > 1);
            // Opening and closing can still animate the frame's transform.
            photo.frame.style.translate = scale > 1 ? `${x}px ${y}px` : '';
            photo.frame.style.scale = scale > 1 ? String(scale) : '';
            // Ask srcset for more detail in steps, only on the zoomed photo.
            const detail = Math.round(scale);
            if (photo.sizes !== null && detail > photo.detail) {
                photo.detail = detail;
                photo.image.sizes = `${width * detail}px`;
            }
        },

        end() {
            start = null;
        },

        reset() {
            if (photo !== null) {
                photo.frame.style.removeProperty('translate');
                photo.frame.style.removeProperty('scale');
                photo.slide.classList.remove('is-zoomed');
                if (photo.detail > 1) photo.image.sizes = photo.sizes;
            }
            photo = null;
            start = null;
            scale = 1;
            x = 0;
            y = 0;
        },
    };
}
