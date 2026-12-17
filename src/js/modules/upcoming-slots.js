const STATIC_FEED_URL = '/api/creneaux.json';
const MAX_SNAPSHOT_AGE = 30 * 60 * 1000;
const MAX_CLOCK_SKEW = 5 * 60 * 1000;
const TIME_PATTERN = /^(?:[01]\d|2[0-3]):[0-5]\d$/;
const DATE_PATTERN = /^\d{4}-\d{2}-\d{2}$/;
const SLOT_TAGS = {
    progression: 'Séance progression',
    caf: 'CAF',
};
const dateFormatter = new Intl.DateTimeFormat('fr-FR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    timeZone: 'Europe/Paris',
});

function isTimeRange(range) {
    return typeof range?.start === 'string' && TIME_PATTERN.test(range.start)
        && typeof range.end === 'string' && TIME_PATTERN.test(range.end) && range.start < range.end;
}

function formatTime(time) {
    const [hours, minutes] = time.split(':');
    return minutes === '00' ? `${Number(hours)} h` : `${Number(hours)} h ${minutes}`;
}

function formatRange({ start, end }) {
    return `${formatTime(start)}–${formatTime(end)}`;
}

function describeStatus(status) {
    switch (status) {
        case 'complete':
            return 'Référent·e présent·e';
        case 'partial':
            return 'Référent·e sur une partie';
        case 'absent':
            return 'Sans référent·e inscrit·e';
        case 'closed':
            return 'Gymnase fermé';
        default:
            return '';
    }
}

function renderTag(type, text) {
    const tag = document.createElement('span');
    tag.className = 'gym-upcoming__tag';
    tag.dataset.tag = type;
    tag.textContent = text;
    return tag;
}

function renderSlot(slot) {
    if (typeof slot?.date !== 'string' || !DATE_PATTERN.test(slot.date)) {
        return null;
    }

    const date = new Date(`${slot.date}T12:00:00Z`);
    const status = describeStatus(slot.status);
    const hasHours = isTimeRange(slot);
    if (Number.isNaN(date.getTime()) || date.toISOString().slice(0, 10) !== slot.date
        || !status || (slot.status !== 'closed' && !hasHours)) {
        return null;
    }

    const row = document.createElement('li');
    row.className = 'gym-upcoming__slot';
    const day = document.createElement('time');
    day.className = 'gym-upcoming__day';
    day.dateTime = slot.date;
    day.textContent = dateFormatter.format(date);
    row.append(day);
    if (hasHours) {
        const hours = document.createElement('span');
        hours.className = 'gym-upcoming__hours';
        hours.textContent = formatRange(slot);
        row.append(hours);
    }

    const details = document.createElement('span');
    details.className = 'gym-upcoming__details';
    row.append(details);

    if (slot.status === 'closed') {
        const closure = document.createElement('span');
        closure.className = 'gym-upcoming__tags';
        closure.append(renderTag('closed', status));
        if (typeof slot.reason === 'string' && slot.reason.trim().length && slot.reason.length <= 100) {
            const reason = document.createElement('span');
            reason.className = 'gym-upcoming__closure-reason';
            reason.textContent = slot.reason;
            closure.append(reason);
        }
        details.append(closure);
        return row;
    }

    const label = document.createElement('span');
    label.className = 'gym-upcoming__status';
    label.dataset.status = slot.status;
    const marker = document.createElement('span');
    marker.className = 'gym-upcoming__marker';
    marker.setAttribute('aria-hidden', 'true');
    label.append(marker, status);
    details.append(label);

    if (slot.status === 'partial' && Array.isArray(slot.coverage)) {
        const ranges = slot.coverage.filter(isTimeRange);
        if (ranges.length) {
            const coverage = document.createElement('span');
            coverage.className = 'gym-upcoming__coverage';
            coverage.textContent = ranges.map(formatRange).join(', ');
            details.append(coverage);
        }
    }

    if (Array.isArray(slot.tags)) {
        const tags = document.createElement('span');
        tags.className = 'gym-upcoming__tags gym-upcoming__tags--activity';
        for (const [type, text] of Object.entries(SLOT_TAGS)) {
            if (slot.tags.includes(type)) tags.append(renderTag(type, text));
        }
        if (tags.childElementCount) details.append(tags);
    }

    return row;
}

function parisDateAndTime(now) {
    const formatter = new Intl.DateTimeFormat('fr-FR', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
        timeZone: 'Europe/Paris',
    });
    const { year, month, day, hour, minute } = Object.fromEntries(
        formatter.formatToParts(now).map(({ type, value }) => [type, value]),
    );
    return { date: `${year}-${month}-${day}`, time: `${hour}:${minute}` };
}

export async function initUpcomingSlots() {
    const section = document.querySelector('[data-upcoming-slots]');
    const feedUrl = section?.dataset.upcomingSlotsFeed;
    const list = section?.querySelector('.gym-upcoming__list');
    const fallback = section?.querySelector('.gym-upcoming__fallback');
    if (!feedUrl || !list || !fallback) {
        return;
    }

    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 4500);
    try {
        const response = await fetch(feedUrl, {
            credentials: 'omit',
            referrerPolicy: 'no-referrer',
            signal: controller.signal,
        });
        if (!response.ok) {
            return;
        }

        const { generatedAt, slots } = await response.json();
        if (!Array.isArray(slots)) {
            return;
        }

        let current;
        if (feedUrl === STATIC_FEED_URL) {
            const now = new Date();
            const age = now.getTime() - Date.parse(generatedAt);
            if (!Number.isFinite(age) || age < -MAX_CLOCK_SKEW || age > MAX_SNAPSHOT_AGE) {
                return;
            }
            current = parisDateAndTime(now);
        }

        const rows = [];
        for (const slot of slots) {
            if (current && (slot?.date < current.date
                || (slot?.date === current.date && isTimeRange(slot) && slot.end <= current.time))) {
                continue;
            }
            const row = renderSlot(slot);
            if (row) rows.push(row);
            if (rows.length === 3) break;
        }

        if (rows.length) {
            list.replaceChildren(...rows);
            fallback.hidden = true;
            list.hidden = false;
        }
    } catch {
        // The usual timetable stays visible if the live feed is unavailable.
    } finally {
        clearTimeout(timeout);
    }
}
