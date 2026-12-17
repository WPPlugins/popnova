/**
 * Popnova – targeting rules checked in the visitor's browser (they also work on cached pages).
 * Keeps, in this browser only and never sent anywhere: the date of the first visit (localStorage),
 * the page the visitor came from and the number of pages viewed during this visit (sessionStorage).
 */
(function () {
    'use strict';

    var KEY = 'bapopup_pro_';
    var store = {
        get: function (s, k) { try { return window[s].getItem(KEY + k); } catch (e) { return null; } },
        set: function (s, k, v) { try { window[s].setItem(KEY + k, v); } catch (e) { /* private mode: rules use defaults */ } }
    };

    // First page of this visit: remember where the visitor came from and whether they had been here before.
    if (store.get('sessionStorage', 'visit') === null) {
        var returning = store.get('localStorage', 'first') !== null;
        store.set('sessionStorage', 'visit', returning ? 'returning' : 'new');
        store.set('sessionStorage', 'ref', document.referrer || '');
        store.set('sessionStorage', 'landing', window.location.href);
        if (!returning) store.set('localStorage', 'first', String(Date.now()));
    }
    var pages = (parseInt(store.get('sessionStorage', 'pages'), 10) || 0) + 1;
    store.set('sessionStorage', 'pages', String(pages));

    var SEARCH = /(^|\.)(google|bing|yahoo|duckduckgo|ecosia|qwant|yandex|baidu|startpage|search\.brave|lilo)\./i;
    var SOCIAL = /(^|\.)(facebook|fb|messenger|instagram|threads|twitter|x|t|linkedin|lnkd|pinterest|tiktok|youtube|reddit|snapchat|whatsapp|telegram|discord)\.(com|net|me|co|in|org|it)$/i;

    function host(url) {
        try { return new URL(url).hostname.replace(/^www\./, ''); } catch (e) { return ''; }
    }

    function source() {
        var ref = host(store.get('sessionStorage', 'ref') || '');
        if (!ref || ref === host(window.location.href)) return { kind: 'direct', host: '' };
        if (SEARCH.test(ref + '.')) return { kind: 'search', host: ref };
        if (SOCIAL.test(ref) || ref === 't.co' || ref === 'lnkd.in') return { kind: 'social', host: ref };
        return { kind: 'site', host: ref };
    }

    function device() {
        var w = window.innerWidth || document.documentElement.clientWidth;
        return w <= 640 ? 'mobile' : (w <= 1024 ? 'tablet' : 'desktop');
    }

    function cartNotEmpty() {
        return /(?:^|;\s*)woocommerce_items_in_cart=1/.test(document.cookie);
    }

    /** True when this visitor matches the popup's targeting rules. */
    function matches(t) {
        if (!t) return true;
        if (!t['device_' + device()]) return false;

        var visit = store.get('sessionStorage', 'visit');
        if (t.visitor === 'new' && visit !== 'new') return false;
        if (t.visitor === 'returning' && visit !== 'returning') return false;

        if ((parseInt(t.pages_min, 10) || 0) > pages) return false;

        if (t.source && t.source !== 'all') {
            var value = String(t.source_value || '').trim().toLowerCase();
            if (t.source === 'campaign') {
                var landing = String(store.get('sessionStorage', 'landing') || window.location.href).toLowerCase();
                if (!value || landing.indexOf(value) === -1) return false;
            } else {
                var src = source();
                if (t.source === 'site') {
                    if (!value || src.host.indexOf(value.replace(/^https?:\/\//, '').replace(/^www\./, '').replace(/\/.*$/, '')) === -1) return false;
                } else if (src.kind !== t.source) {
                    return false;
                }
            }
        }

        if (t.woo_cart === 'not_empty' && !cartNotEmpty()) return false;
        if (t.woo_cart === 'empty' && cartNotEmpty()) return false;
        return true;
    }

    document.addEventListener('bapopup:beforeshow', function (e) {
        var design = e.detail && e.detail.design;
        if (design && !matches(design.targeting)) e.preventDefault();
    });

    window.BApopupProTargeting = { matches: matches, device: device, source: source };
})();
