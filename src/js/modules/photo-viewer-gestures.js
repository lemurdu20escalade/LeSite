/**
 * Photo viewer: gestures
 *
 * Turns pointer and wheel events on the stage into drags and steps.
 * Mouse, touch and pen go through the same pointer events (the stage has
 * touch-action: none), so a drag behaves the same with all three.
 *
 * @package Lemur
 */

// Pointer travel, in pixels, under which a press stays a click. Past it the
// direction of the drag is read: far enough for a swipe that starts a little
// askew to be taken for what it is.
const DRAG_THRESHOLD = 10;

// A drag is a pull (down, to close) only when it is this much more vertical
// than horizontal.
const PULL_STEEPNESS = 1.5;

// Span of recent movement, in milliseconds, the release speed is measured on.
const SPEED_WINDOW = 100;

// A pointer that has stopped for this long, in milliseconds, is not thrown.
const STALE_AFTER = 80;

// Quiet time, in milliseconds, that ends a wheel or trackpad gesture.
const WHEEL_IDLE = 140;

// Wheel travel, in pixels, that counts as one notch.
const WHEEL_NOTCH = 50;

const LINE_HEIGHT = 16;

function releaseSpeed(samples, axis, now) {
    const last = samples.at(-1);

    if (last === undefined || now - last.time > STALE_AFTER) {
        return 0;
    }

    const first = samples.find((sample) => sample.time >= now - SPEED_WINDOW);
    const elapsed = last.time - first.time;

    return elapsed > 0 ? (last[axis] - first[axis]) / elapsed : 0;
}

function bindPointer(stage, handlers) {
    let press = null;
    let dragged = false;
    let paint = null;
    let zooming = false;
    const touches = new Map();

    const cancelDrag = () => {
        cancelAnimationFrame(paint);
        paint = null;
        if (press !== null && press.axis !== null) {
            handlers.dragCancel();
        }
        press = null;
    };

    const touchPoint = (event) => ({ x: event.clientX, y: event.clientY });

    function zoomGesture() {
        const [first, second] = touches.values();
        return second === undefined ? { ...first, distance: 1 } : {
            x: (first.x + second.x) / 2,
            y: (first.y + second.y) / 2,
            distance: Math.max(1, Math.hypot(first.x - second.x, first.y - second.y)),
        };
    }

    function beginZoom() {
        if (!zooming) {
            cancelDrag();
            zooming = true;
            dragged = true;
        }
        handlers.zoomBegin(zoomGesture());
    }

    stage.addEventListener('pointerdown', (event) => {
        if (event.button !== 0 || event.target.closest('button') !== null) {
            return;
        }
        if (event.pointerType === 'touch') {
            touches.set(event.pointerId, touchPoint(event));
            if (zooming || touches.size > 1 || handlers.isZoomed()) {
                for (const id of touches.keys()) stage.setPointerCapture(id);
                beginZoom();
                return;
            }
        }
        if (!event.isPrimary || zooming) return;

        dragged = false;
        press = { id: event.pointerId, x: event.clientX, y: event.clientY, axis: null, samples: [] };
    });

    stage.addEventListener('pointermove', (event) => {
        if (touches.has(event.pointerId)) {
            touches.set(event.pointerId, touchPoint(event));
            if (zooming) {
                handlers.zoomMove(zoomGesture());
                return;
            }
        }
        if (press === null || event.pointerId !== press.id) {
            return;
        }

        const delta = { x: event.clientX - press.x, y: event.clientY - press.y };

        if (press.axis === null) {
            if (Math.hypot(delta.x, delta.y) <= DRAG_THRESHOLD) {
                return;
            }

            press.axis = Math.abs(delta.y) > PULL_STEEPNESS * Math.abs(delta.x) ? 'y' : 'x';
            dragged = true;
            // Captured only once the drag is real: a capture taken on press
            // would redirect the click of a simple press to the stage.
            stage.setPointerCapture(press.id);
            handlers.dragStart(press.axis);
        }

        const samples = press.samples;
        samples.push({ time: event.timeStamp, x: event.clientX, y: event.clientY });
        while (samples[0].time < event.timeStamp - SPEED_WINDOW) {
            samples.shift();
        }

        press.delta = delta[press.axis];
        if (paint === null) {
            paint = requestAnimationFrame(() => {
                paint = null;
                handlers.dragMove(press.axis, press.delta);
            });
        }
    });

    function endTouch(event) {
        if (!touches.delete(event.pointerId) || !zooming) return;
        if (touches.size > 0) {
            // Rebase when a finger lifts so the remaining finger can pan.
            handlers.zoomBegin(zoomGesture());
        } else {
            zooming = false;
            handlers.zoomEnd();
        }
    }

    const release = (event) => {
        endTouch(event);
        if (press === null || event.pointerId !== press.id) {
            return;
        }

        const { axis, samples, x, y } = press;
        press = null;

        if (axis !== null) {
            const delta = axis === 'x' ? event.clientX - x : event.clientY - y;
            cancelAnimationFrame(paint);
            paint = null;
            handlers.dragMove(axis, delta);
            handlers.dragEnd(axis, delta, releaseSpeed(samples, axis, event.timeStamp));
        }
    };

    stage.addEventListener('pointerup', release);
    stage.addEventListener('pointercancel', (event) => {
        endTouch(event);
        if (event.pointerId === press?.id) {
            cancelDrag();
        }
    });

    return {
        endedADrag: () => dragged,
        cancel() {
            cancelDrag();
            touches.clear();
            zooming = false;
            handlers.zoomEnd();
        },
    };
}

function bindWheel(stage, handlers) {
    let idleTimer = null;
    let travelled = 0;
    let stepped = false;

    const reset = () => {
        clearTimeout(idleTimer);
        travelled = 0;
        stepped = false;
    };

    stage.addEventListener('wheel', (event) => {
        event.preventDefault();

        // Ctrl+wheel is how a trackpad pinch arrives: not a request to move.
        if (event.ctrlKey) {
            return;
        }

        clearTimeout(idleTimer);
        idleTimer = setTimeout(reset, WHEEL_IDLE);

        // One step per gesture, whatever its direction: a trackpad sends
        // dozens of events for a single flick, and goes on after the fingers
        // have left.
        if (stepped) {
            return;
        }

        const unit = event.deltaMode === WheelEvent.DOM_DELTA_LINE ? LINE_HEIGHT : 1;
        const delta = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : event.deltaY;

        travelled += delta * unit;
        if (Math.abs(travelled) >= WHEEL_NOTCH) {
            stepped = true;
            handlers.step(Math.sign(travelled));
        }
    }, { passive: false });

    return reset;
}

/**
 * @param {HTMLElement} stage
 * @param {{
 *   dragStart: (axis: 'x'|'y') => void,
 *   dragMove: (axis: 'x'|'y', delta: number) => void,
 *   dragEnd: (axis: 'x'|'y', delta: number, speed: number) => void,
 *   dragCancel: () => void,
 *   isZoomed: () => boolean,
 *   zoomBegin: (gesture: { x: number, y: number, distance: number }) => void,
 *   zoomMove: (gesture: { x: number, y: number, distance: number }) => void,
 *   zoomEnd: () => void,
 *   step: (direction: number) => void,
 * }} handlers Deltas in pixels, speed in pixels per millisecond
 * @returns {{ endedADrag: () => boolean, cancel: () => void }} endedADrag:
 *   whether the last press was a drag, for the click that follows it;
 *   cancel: end any gesture in progress, when the viewer closes or changes size
 */
export function bindGestures(stage, handlers) {
    const resetWheel = bindWheel(stage, handlers);
    const pointer = bindPointer(stage, handlers);

    return {
        endedADrag: pointer.endedADrag,
        cancel() {
            pointer.cancel();
            resetWheel();
        },
    };
}
