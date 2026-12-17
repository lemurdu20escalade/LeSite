/**
 * Reveal an email address as a text link at the position of its button.
 */

import LemurAccessibility from './accessibility.js';

function revealAddress(button) {
    const { u, d } = button.dataset;
    let user;
    let domain;
    try {
        user = atob(u ?? '');
        domain = atob(d ?? '');
    } catch {
        user = '';
    }

    if (!user || !domain) {
        const message = window.lemurEmailConfig?.unavailable ?? 'Adresse e-mail indisponible';
        button.textContent = message;
        button.setAttribute('aria-label', message);
        button.setAttribute('aria-disabled', 'true');
        LemurAccessibility.announce(message);
        return;
    }

    const link = document.createElement('a');
    link.className = 'lemur-email__link';
    link.href = `mailto:${encodeURIComponent(user)}@${domain}`;
    link.append(user, document.createElement('wbr'), `@${domain}`);

    const hadFocus = document.activeElement === button;
    button.replaceWith(link);
    if (hadFocus) {
        link.focus({ preventScroll: true });
    }
}

export function initEmailObfuscator() {
    document.addEventListener('click', event => {
        const trigger = event.target.closest?.('button.lemur-email__trigger');
        if (trigger && trigger.getAttribute('aria-disabled') !== 'true') {
            revealAddress(trigger);
        }
    });
}
