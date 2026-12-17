/* Carbon Fields' jQuery requests need the REST nonce for cookie authentication. */
(function ($, settings) {
  'use strict';

  const namespace = new URL(settings.root, location.href);
  const prefix = namespace.searchParams.get('rest_route') || namespace.pathname;

  $.ajaxPrefilter(function (options, _original, request) {
    const url = new URL(options.url, location.href);
    if (url.origin !== location.origin) return;

    const route = namespace.searchParams.has('rest_route')
      ? url.searchParams.get('rest_route')
      : url.pathname;
    if (route?.startsWith(prefix)) request.setRequestHeader('X-WP-Nonce', settings.nonce);
  });
})(window.jQuery, window.lemurCarbonRest);
