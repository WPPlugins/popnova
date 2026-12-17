/**
 * Popnova – English admin screens.
 * The admin scripts build their screens with French texts: this translates them on screen with the
 * dictionary of languages/en.php (window.BApopupI18n), as they appear. Popup previews and anything
 * typed by the user (fields, editable content) are left untouched.
 */
(function () {
    'use strict';

    var cfg = window.BApopupI18n;
    if (!cfg || !cfg.map) return;

    var norm = function (s) { return s.replace(/[  ]/g, ' ').replace(/\s+/g, ' ').trim(); };
    var map = {};
    Object.keys(cfg.map).forEach(function (k) { map[norm(k)] = cfg.map[k]; });
    var patterns = (cfg.patterns || []).map(function (p) { return [new RegExp(p[0]), p[1]]; });

    /** Translated text, or null when there is nothing to translate. */
    function translate(text) {
        if (!text) return null;
        var key = norm(text);
        if (!key) return null;
        var out = map[key];
        if (out === undefined) {
            for (var i = 0; i < patterns.length; i++) {
                if (patterns[i][0].test(key)) { out = key.replace(patterns[i][0], patterns[i][1]); break; }
            }
        }
        if (out === undefined || out === key) return null;
        // Keep the surrounding spaces of the original text node.
        var lead = text.match(/^\s*/)[0], trail = text.match(/\s*$/)[0];
        return lead + out + trail;
    }

    // Popup previews (visitor content), editable content and code are not translated.
    var SKIP = '.bap-root, [contenteditable="true"], script, style, textarea, code, pre';
    var ATTRS = ['placeholder', 'title', 'aria-label', 'data-tip', 'data-tooltip'];

    function walk(node) {
        if (node.nodeType === 3) {
            var parent = node.parentElement;
            if (!parent || parent.closest(SKIP)) return;
            var t = translate(node.nodeValue);
            if (t !== null) node.nodeValue = t;
            return;
        }
        if (node.nodeType !== 1 || node.closest(SKIP)) return;
        for (var a = 0; a < ATTRS.length; a++) {
            if (node.hasAttribute(ATTRS[a])) {
                var v = translate(node.getAttribute(ATTRS[a]));
                if (v !== null) node.setAttribute(ATTRS[a], v);
            }
        }
        if (node.tagName === 'INPUT' && (node.type === 'button' || node.type === 'submit')) {
            var b = translate(node.value);
            if (b !== null) node.value = b;
        }
        for (var c = node.firstChild; c; c = c.nextSibling) walk(c);
    }

    function start() {
        walk(document.body);
        new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                if (m.type === 'characterData') walk(m.target);
                else if (m.type === 'attributes') walk(m.target);
                else m.addedNodes.forEach(walk);
            });
        }).observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS });
    }

    // Confirmation boxes opened by the scripts.
    ['confirm', 'alert'].forEach(function (fn) {
        var original = window[fn];
        window[fn] = function (message) {
            var t = typeof message === 'string' ? translate(message) : null;
            return original.call(window, t !== null ? t : message);
        };
    });

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
