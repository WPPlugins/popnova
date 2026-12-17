/**
 * Popnova – A/B tests in the visitor's browser.
 * Each visitor is given version A or B (share of B = the test's split) and keeps it: the choice is stored in this
 * browser (localStorage), with the start of the test, so a restarted test assigns the visitors again.
 */
(function () {
    'use strict';

    var cfg = window.bapopupProAB;
    if (!cfg || !cfg.tests) return;

    function stored(key) { try { return window.localStorage.getItem(key); } catch (e) { return null; } }
    function store(key, value) { try { window.localStorage.setItem(key, value); } catch (e) { /* private mode: new draw each page */ } }

    /** 'a' or 'b' for this visitor, '' when the popup has no running test. */
    function variant(popupId) {
        var test = cfg.tests[String(popupId)];
        if (!test) return '';
        var key = 'bapopup_pro_ab_' + popupId;
        var saved = String(stored(key) || '').split(':');
        if ((saved[0] === 'a' || saved[0] === 'b') && saved[1] === String(test.run)) return saved[0];
        var pick = Math.random() * 100 < (parseInt(test.split, 10) || 50) ? 'b' : 'a';
        store(key, pick + ':' + test.run);
        return pick;
    }

    document.addEventListener('bapopup:beforeshow', function (e) {
        var id = e.detail && e.detail.popupId;
        var test = id && cfg.tests[String(id)];
        if (test && variant(id) === 'b' && test.b) e.detail.design = test.b;
    });

    window.BApopupProAB = { variant: variant };
})();
