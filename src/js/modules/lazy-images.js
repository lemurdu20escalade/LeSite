/**
 * Lazy Images Module
 *
 * Enhances native lazy loading with fade-in effects and error handling.
 * Note: Actual lazy loading is handled by the browser via loading="lazy".
 *
 * @package Lemur
 */

/** Images stay visible by default (CSS) if this script never runs. */
export function initLazyImages() {
  const images = document.querySelectorAll('img[loading="lazy"]');

  images.forEach((img) => {
    setupLazyImage(img);
  });
}

function handleImageError(img) {
  // Once only: a placeholder that fails too would loop back here.
  if (img.dataset.errorHandled) {
    return;
  }
  img.dataset.errorHandled = 'true';

  img.classList.add('error');
  img.classList.remove('loaded');

  if (img.dataset.noFallback) {
    return;
  }

  const width = parseInt(img.width || img.getAttribute('width'), 10) || 400;
  const height = parseInt(img.height || img.getAttribute('height'), 10) || 300;

  img.src = generatePlaceholder(width, height);
  img.classList.add('loaded');
}

function generatePlaceholder(width, height, color = '#e5e5e5') {
  // Validate hex color to prevent SVG injection
  if (!/^#[0-9a-fA-F]{3,8}$/.test(color)) {
    color = '#e5e5e5';
  }

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}"><rect width="100%" height="100%" fill="${color}"/></svg>`;

  return 'data:image/svg+xml;base64,' + btoa(svg);
}

export function observeNewImages() {
  const observer = new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
      mutation.addedNodes.forEach((node) => {
        if (node.nodeName === 'IMG' && node.loading === 'lazy') {
          setupLazyImage(node);
        }

        if (node.querySelectorAll) {
          const images = node.querySelectorAll('img[loading="lazy"]');
          images.forEach(setupLazyImage);
        }
      });
    });
  });

  observer.observe(document.body, {
    childList: true,
    subtree: true,
  });

  return observer;
}

function setupLazyImage(img) {
  if (img.classList.contains('lazy-fade')) {
    return;
  }

  img.classList.add('lazy-fade');

  // A cached image has already fired its load event.
  if (img.complete && img.naturalHeight !== 0) {
    img.classList.add('loaded');
    return;
  }

  img.addEventListener('load', () => {
    img.classList.add('loaded');
  });

  img.addEventListener('error', () => {
    handleImageError(img);
  });
}
