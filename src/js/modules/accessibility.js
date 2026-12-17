/**
 * Shared keyboard and screen reader helpers.
 *
 * @package Lemur
 */

class LemurAccessibility {
  constructor() {
    this.prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  init() {
    this.initGridNavigation();
    this.initFocusManagement();
    this.initAriaLive();
    this.initReducedMotion();
    this.initSkipLinks();
  }

  initGridNavigation() {
    const grids = document.querySelectorAll('[role="grid"]');
    grids.forEach((grid) => this.setupGridKeyboard(grid));
  }

  /** Roving tabindex: arrow keys move focus between the grid cells. */
  setupGridKeyboard(grid) {
    const cells = grid.querySelectorAll('[role="gridcell"]');
    const columns = parseInt(grid.dataset.columns) || 3;

    cells.forEach((cell, index) => {
      cell.setAttribute('tabindex', index === 0 ? '0' : '-1');

      cell.addEventListener('keydown', (e) => {
        let targetIndex = index;
        const row = Math.floor(index / columns);
        const col = index % columns;

        switch (e.key) {
          case 'ArrowRight':
            e.preventDefault();
            targetIndex = col < columns - 1 && index < cells.length - 1 ? index + 1 : index;
            break;
          case 'ArrowLeft':
            e.preventDefault();
            targetIndex = col > 0 ? index - 1 : index;
            break;
          case 'ArrowDown':
            e.preventDefault();
            targetIndex = index + columns < cells.length ? index + columns : index;
            break;
          case 'ArrowUp':
            e.preventDefault();
            targetIndex = index - columns >= 0 ? index - columns : index;
            break;
          case 'Home':
            e.preventDefault();
            targetIndex = e.ctrlKey ? 0 : row * columns;
            break;
          case 'End':
            e.preventDefault();
            targetIndex = e.ctrlKey ? cells.length - 1 : Math.min((row + 1) * columns - 1, cells.length - 1);
            break;
          default:
            return;
        }

        cells.forEach((c) => c.setAttribute('tabindex', '-1'));
        cells[targetIndex].setAttribute('tabindex', '0');
        cells[targetIndex].focus();
      });
    });
  }

  initFocusManagement() {
    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Tab') return;

      const trapElement = document.querySelector('[data-focus-trap="active"]');
      if (!trapElement) return;

      const focusableElements = trapElement.querySelectorAll(
        'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
      );

      if (focusableElements.length === 0) return;

      const firstElement = focusableElements[0];
      const lastElement = focusableElements[focusableElements.length - 1];

      if (e.shiftKey && document.activeElement === firstElement) {
        e.preventDefault();
        lastElement.focus();
      } else if (!e.shiftKey && document.activeElement === lastElement) {
        e.preventDefault();
        firstElement.focus();
      }
    });

    document.addEventListener('modal-close', (e) => {
      const trigger = e.detail?.trigger;
      if (trigger && typeof trigger.focus === 'function') {
        trigger.focus();
      }
    });
  }

  initAriaLive() {
    if (!document.getElementById('aria-live-region')) {
      const liveRegion = document.createElement('div');
      liveRegion.id = 'aria-live-region';
      liveRegion.className = 'sr-only';
      liveRegion.setAttribute('aria-live', 'polite');
      liveRegion.setAttribute('aria-atomic', 'true');
      document.body.appendChild(liveRegion);
    }

    if (!document.getElementById('aria-alert-region')) {
      const alertRegion = document.createElement('div');
      alertRegion.id = 'aria-alert-region';
      alertRegion.className = 'sr-only';
      alertRegion.setAttribute('role', 'alert');
      alertRegion.setAttribute('aria-live', 'assertive');
      document.body.appendChild(alertRegion);
    }
  }

  static announce(message, priority = 'polite') {
    const regionId = priority === 'assertive' ? 'aria-alert-region' : 'aria-live-region';
    const region = document.getElementById(regionId);

    if (region) {
      region.textContent = '';
      setTimeout(() => {
        region.textContent = message;
      }, 100);
    }
  }

  initReducedMotion() {
    if (this.prefersReducedMotion) {
      document.documentElement.classList.add('reduced-motion');
    }

    window.matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', (e) => {
      document.documentElement.classList.toggle('reduced-motion', e.matches);
      this.prefersReducedMotion = e.matches;
    });
  }

  initSkipLinks() {
    const skipLinks = document.querySelectorAll('.skip-link');

    skipLinks.forEach((link) => {
      link.addEventListener('click', (e) => {
        const targetId = link.getAttribute('href')?.slice(1);
        if (!targetId) return;

        const target = document.getElementById(targetId);
        if (target) {
          e.preventDefault();
          // Without it the target cannot hold the focus it was given.
          target.setAttribute('tabindex', '-1');
          target.focus();
        }
      });
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  window.lemurAccessibility = new LemurAccessibility();
  window.lemurAccessibility.init();
});

export default LemurAccessibility;
