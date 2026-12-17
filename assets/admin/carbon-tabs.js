// Tabs of the Carbon Fields boxes: the open tab is remembered, then reopened after saving.
// Without this the page reloads on the first tab and the one being edited has to be found again.
// Kept in sessionStorage: scoped to the browser tab, forgotten when it closes. Key: the edited
// content (post id, or options page) and the box.
(function () {
  'use strict';

  const TAB = '.cf-container__tabs-item';
  const CURRENT_TAB = '.cf-container__tabs-item--current';
  const TAB_LIST = '.cf-container__tabs-list';
  const BOX = '.postbox';
  const KEY_PREFIX = 'lemur-admin-tab';
  const postId = document.getElementById('post_ID');
  const subject = postId ? postId.value : new URLSearchParams(location.search).get('page');

  function keyOf(box) {
    return `${KEY_PREFIX}:${subject}:${box.id}`;
  }

  function tabsOf(list) {
    return [...list.querySelectorAll(TAB)];
  }

  document.addEventListener('click', (event) => {
    const tab = event.target instanceof Element ? event.target.closest(TAB) : null;
    const box = tab ? tab.closest(BOX) : null;
    if (box) sessionStorage.setItem(keyOf(box), String(tabsOf(tab.closest(TAB_LIST)).indexOf(tab)));
  });

  // Carbon Fields renders its tabs after page load: each list is reopened once, when it appears.
  const restored = new WeakSet();

  function restore(list) {
    const box = list.closest(BOX);
    if (!box || restored.has(list)) return;
    restored.add(list);
    const stored = sessionStorage.getItem(keyOf(box));
    if (stored === null) return;
    const tab = tabsOf(list)[Number(stored)];
    const button = tab ? tab.querySelector('button') : null;
    if (button && !tab.matches(CURRENT_TAB)) button.click();
  }

  function restoreAll() {
    document.querySelectorAll(TAB_LIST).forEach(restore);
  }

  new MutationObserver(restoreAll).observe(document.body, { childList: true, subtree: true });
  restoreAll();
})();
