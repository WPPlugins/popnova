/**
 * Popnova – anonymous popup statistics (views, clicks, closes).
 * One small request per event, sent with sendBeacon so it survives a page change. No cookie, nothing stored here.
 */
(function () {
    'use strict';

    var cfg = window.bapopupProStats;
    if (!cfg || !cfg.ajax) return;

    function send(popupId, event) {
        if (!popupId) return;
        var data = new FormData();
        data.append('action', cfg.action);
        data.append('popup_id', popupId);
        data.append('event', event);
        // Version seen by this visitor when the popup has a running A/B test.
        if (window.BApopupProAB) data.append('variant', window.BApopupProAB.variant(popupId));
        try {
            if (navigator.sendBeacon && navigator.sendBeacon(cfg.ajax, data)) return;
        } catch (e) { /* fall back to fetch */ }
        if (window.fetch) {
            fetch(cfg.ajax, { method: 'POST', body: data, credentials: 'same-origin', keepalive: true }).catch(function () {});
        }
    }

    document.addEventListener('bapopup:shown', function (e) {
        send(e.detail && e.detail.popupId, 'view');
    });

    document.addEventListener('bapopup:hidden', function (e) {
        send(e.detail && e.detail.popupId, 'close');
    });

    // A click on a button or link of the popup (not its close buttons, not the signup form: signups are counted
    // by the server). Counted once per display of the popup.
    document.addEventListener('click', function (e) {
        var target = e.target && e.target.closest ? e.target.closest('a, button') : null;
        if (!target) return;
        var popup = target.closest('.bap-root[data-bap-id]');
        if (!popup || popup.classList.contains('bap-is-preview')) return;
        if (target.matches('[data-bap-close], .bap-close') || target.closest('form[data-bap-form]')) return;
        if (popup.getAttribute('data-bap-clicked')) return;
        popup.setAttribute('data-bap-clicked', '1');
        send(popup.getAttribute('data-bap-id'), 'click');
    }, true);
})();
