export function initOutingMap(map) {
    const root = map.querySelector('.outing-map__root');
    const branches = Array.from(map.querySelectorAll('.outing-map__branches > li'));
    if (!root || !branches.length) return;

    rememberChoices(map, branches);

    const namespace = 'http://www.w3.org/2000/svg';
    const diagram = document.createElementNS(namespace, 'svg');
    const paths = document.createElementNS(namespace, 'path');
    diagram.classList.add('outing-map__connectors');
    diagram.setAttribute('aria-hidden', 'true');
    diagram.setAttribute('focusable', 'false');
    diagram.append(paths);
    map.prepend(diagram);

    const draw = () => {
        const bounds = diagram.getBoundingClientRect();
        if (!bounds.width || !bounds.height) return;
        const origin = root.getBoundingClientRect();
        const rectangles = branches.map(branch => branch.getBoundingClientRect());
        const left = rectangles.filter(rectangle => rectangle.right < origin.left);
        const right = rectangles.filter(rectangle => rectangle.left > origin.right);
        const drawing = [];

        const connect = (rail, start, targets, direction) => {
            if (!targets.length) return;
            const junctions = targets.map((target) => {
                const corner = Math.min(10, Math.abs(target.x - rail) / 2, Math.abs(target.y - start));
                const join = target.y - Math.sign(target.y - start) * corner;
                drawing.push(`M ${rail} ${join} Q ${rail} ${target.y} ${rail + direction * corner} ${target.y} H ${target.x}`);
                return join;
            });
            drawing.push(`M ${rail} ${Math.min(start, ...junctions)} V ${Math.max(start, ...junctions)}`);
        };

        const centerY = rectangle => rectangle.top + rectangle.height / 2 - bounds.top;
        if (left.length && right.length) {
            const start = centerY(origin);
            for (const [direction, group] of [[-1, left], [1, right]]) {
                const edge = (direction < 0 ? origin.left : origin.right) - bounds.left;
                const targets = group.map(rectangle => ({
                    x: (direction < 0 ? rectangle.right : rectangle.left) - bounds.left,
                    y: centerY(rectangle),
                }));
                const rail = (edge + targets[0].x) / 2;
                drawing.push(`M ${edge} ${start} H ${rail}`);
                connect(rail, start, targets, direction);
            }
        } else {
            const targets = rectangles.map(rectangle => ({
                x: rectangle.left - bounds.left,
                y: centerY(rectangle),
            }));
            const rail = (origin.left - bounds.left + targets[0].x) / 2;
            connect(rail, origin.bottom - bounds.top, targets, 1);
        }

        diagram.setAttribute('viewBox', `0 0 ${bounds.width} ${bounds.height}`);
        paths.setAttribute('d', drawing.join(' '));
    };

    const observer = new ResizeObserver(draw);
    for (const element of [map, root, ...branches]) observer.observe(element);
    draw();
}

function rememberChoices(map, branches) {
    const storageKey = `lemur:outing-map:v1:${window.location.pathname.replace(/\/$/, '')}`;
    const controls = new Map();
    for (const branch of branches) {
        const section = branch.querySelector('.outing-map__branch')?.hash;
        if (!section) continue;
        for (const input of branch.querySelectorAll('input[type="checkbox"], input[type="radio"]')) {
            const value = input.getAttribute('value') ?? input.closest('label')?.textContent.trim();
            if (value) controls.set(input, `${section}:${value}`);
        }
    }

    try {
        const saved = JSON.parse(localStorage.getItem(storageKey));
        if (Array.isArray(saved)) {
            const selected = new Set(saved);
            for (const [input, key] of controls) input.checked = selected.has(key);
        }
    } catch {
        // The checklist stays usable if storage is blocked or unreadable.
    }

    map.addEventListener('change', (event) => {
        if (!controls.has(event.target)) return;
        const selected = [];
        for (const [input, key] of controls) {
            if (input.checked) selected.push(key);
        }
        try {
            localStorage.setItem(storageKey, JSON.stringify(selected));
        } catch {
            // Keep the current selection even when the browser cannot save it.
        }
    });
}
