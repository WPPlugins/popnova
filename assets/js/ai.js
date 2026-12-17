/**
 * Popnova – Créer avec l'IA (with the owner's own Claude, OpenAI or Gemini API key).
 * A conversation on the left (the request, then changes in a sentence), the live preview of the popup
 * on the right (same renderer as the site), then "save as draft" or "create and publish".
 */
(function ($) {
    'use strict';

    var C = window.BApopupAi;
    var UI = window.BApopupUI;
    if (!C || !UI) return;
    var T = C.t;

    var $root = $('.bap-ai');
    var $thread = $root.find('[data-thread]');
    var $prompt = $root.find('#bap-ai-prompt');
    var $send = $root.find('[data-send]');
    var $thumb = $root.find('[data-thumb]');
    var $loading = $root.find('[data-loading]');
    var $usage = $root.find('[data-usage]');

    /** Current result: { title, summary, design, settings, locations } or null. */
    var current = null;
    var busy = false;
    var ticker = null;

    function fmt(s) {
        var args = Array.prototype.slice.call(arguments, 1), i = 0;
        return String(s).replace(/%(\d)\$[sd]|%[sd]/g, function (m, n) {
            return n ? args[n - 1] : args[i++];
        });
    }

    function ajax(action, data) {
        return $.post(C.ajax, $.extend({ action: action, nonce: C.nonce }, data || {})).then(function (res) {
            if (res && res.success) return res.data;
            return $.Deferred().reject((res && res.data) || { message: T.error }).promise();
        }, function (xhr) {
            var d = xhr.responseJSON && xhr.responseJSON.data;
            return $.Deferred().reject(d || { message: T.error }).promise();
        });
    }

    /* API key ----------------------------------------------------------------------- */

    var own = C.own || { on: false };

    function providerLabel(id) {
        return (C.providers[id] || {}).label || id;
    }

    function showProviderHelp() {
        var id = $root.find('input[name="bap-ai-provider"]:checked').val() || 'claude';
        var p = C.providers[id] || {};
        $root.find('#bap-ai-key').attr('placeholder', (p.prefix || '') + '…');
        $root.find('[data-key-where]').text(fmt(T.keyWhere, p.console || ''));
    }

    function showOwnKey() {
        var on = !!own.on;
        $root.find('[data-note]').text(on ? fmt(T.noteOwn, providerLabel(own.provider)) : T.needKey);
        $root.find('[data-key-state]').text(on ? fmt(T.keyOn, providerLabel(own.provider) + ' · ' + own.hint) : T.keyOff).toggleClass('is-on', on);
        $root.find('[data-key-remove]').prop('hidden', !on || !C.canKey);
        $root.find('[data-key-box]').prop('hidden', !C.canKey && !on);
        // Nothing to show or change in the keys tab for an editor when no key is saved.
        $root.find('[data-tab="keys"]').prop('hidden', !C.canKey && !on);
        $root.find('[data-key-form]').prop('hidden', !C.canKey || on);
        var $sel = $root.find('#bap-ai-model').empty().prop('disabled', !C.canKey);
        (own.models || []).forEach(function (m) { $('<option></option>').val(m).text(m).prop('selected', m === own.model).appendTo($sel); });
        $root.find('[data-key-model]').prop('hidden', !on);
        $usage.prop('hidden', !on).removeClass('is-low').text(on ? T.ownUsage + ' · ' + providerLabel(own.provider) : '');
        if (on) $root.find('input[name="bap-ai-provider"][value="' + own.provider + '"]').prop('checked', true);
        showProviderHelp();
    }

    function saveKey(op) {
        var key = $.trim($root.find('#bap-ai-key').val());
        if (op === 'save' && !key) return;
        if (op === 'remove' && !window.confirm(T.keyRemoveAsk)) return;
        var data = { op: op, key: key, provider: $root.find('input[name="bap-ai-provider"]:checked').val() };
        if (op === 'model') data.model = $root.find('#bap-ai-model').val();
        var $btns = $root.find('[data-key-save], [data-key-remove], #bap-ai-model').prop('disabled', true);
        ajax('bapopup_ai_key', data).then(function (state) {
            own = state;
            $root.find('#bap-ai-key').val('');
            UI.toast(op === 'remove' ? T.keyRemoved : op === 'model' ? T.modelSaved : T.keySaved);
            showOwnKey();
        }, function (err) {
            UI.toast(err.message || T.error, 'error');
            showOwnKey();
        }).always(function () { $btns.prop('disabled', false); });
    }

    /* Tabs: Studio AI / API Keys Agents ----------------------------------------------- */

    var $tabs = $root.find('[data-tab]');

    function showTab(name, focus) {
        var $tab = $tabs.filter('[data-tab="' + name + '"]');
        if (!$tab.length || $tab.prop('hidden')) { name = 'studio'; $tab = $tabs.filter('[data-tab="studio"]'); }
        $tabs.each(function () {
            var on = this === $tab[0];
            $(this).toggleClass('is-active', on).attr({ 'aria-selected': on ? 'true' : 'false', tabindex: on ? null : '-1' });
        });
        $root.find('[data-tab-panel]').each(function () { this.hidden = $(this).data('tab-panel') !== name; });
        if (window.history && history.replaceState) {
            history.replaceState(null, '', name === 'studio' ? location.pathname + location.search : '#' + name);
        }
        if (focus) $tab.trigger('focus');
        if (name === 'studio') $prompt.trigger('focus');
        else if (C.canKey && !own.on) $root.find('#bap-ai-key').trigger('focus');
    }

    $tabs.on('click', function () { showTab($(this).data('tab')); });
    $tabs.on('keydown', function (e) {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
        var $visible = $tabs.filter(':visible');
        var i = $visible.index(this) + (e.key === 'ArrowRight' ? 1 : -1);
        showTab($visible.eq((i + $visible.length) % $visible.length).data('tab'), true);
        e.preventDefault();
    });

    /* Screen state ------------------------------------------------------------------ */

    function refreshLabels() {
        $root.find('[data-send-label]').text(current ? T.refine : T.generate);
        $prompt.attr('placeholder', current ? T.placeholder2 : T.placeholder);
        $root.find('[data-examples]').prop('hidden', !!current || $thread.children().length > 0);
    }

    function empty() {
        $root.find('[data-empty]').html('<span class="dashicons dashicons-superhero-alt"></span><strong></strong><p></p>')
            .find('strong').text(T.emptyTitle).end().find('p').text(T.emptyText);
    }

    function bubble(who, text, kind) {
        var $b = $('<div class="bap-ai-msg"></div>').addClass('bap-ai-msg--' + who).addClass(kind ? 'is-' + kind : '');
        $('<span class="bap-ai-msg__who"></span>').text(who === 'you' ? T.you : T.ai).appendTo($b);
        $('<p></p>').text(text).appendTo($b);
        $thread.append($b);
        $thread.scrollTop($thread[0].scrollHeight);
        return $b;
    }

    function setBusy(on) {
        busy = on;
        $send.prop('disabled', on);
        $root.find('[data-actions] button').prop('disabled', on);
        $loading.prop('hidden', !on);
        $root.toggleClass('is-busy', on);
        clearInterval(ticker);
        if (on) {
            var i = 0;
            $loading.find('[data-loading-text]').text(T.working[0]);
            ticker = setInterval(function () {
                i = Math.min(i + 1, T.working.length - 1);
                $loading.find('[data-loading-text]').text(T.working[i]);
            }, 3500);
        }
    }

    function pageTitle(id) {
        for (var i = 0; i < C.pages.length; i++) if (C.pages[i].id === id) return C.pages[i].title;
        return '#' + id;
    }

    function meta() {
        var s = current.settings;
        var trigger = s.trigger_type === 'delay' ? fmt(T.trigger.delay, s.delay) : T.trigger[s.trigger_type];
        var where = current.locations.map(function (l) {
            var m = /^page_(\d+)$/.exec(l);
            return m ? pageTitle(parseInt(m[1], 10)) : (T.locations[l] || l);
        }).join(', ');
        var when = s.always_show ? T.always : [s.start_date ? fmt(T.from, s.start_date) : '', s.end_date ? fmt(T.to, s.end_date) : ''].join(' ').trim();
        var rows = [
            ['controls-play', T.lTrigger, trigger],
            ['backup', T.lFrequency, T.frequency[s.frequency] || s.frequency],
            ['location', T.lWhere, where],
            ['calendar-alt', T.lWhen, when]
        ];
        if (s.is_age_verification) rows.push(['id-alt', '', fmt(T.age, s.minimum_age)]);
        var $m = $root.find('[data-meta]').empty().prop('hidden', false);
        rows.forEach(function (r) {
            var $r = $('<div class="bap-ai-meta__item"><span class="dashicons"></span><div><small></small><strong></strong></div></div>');
            $r.find('.dashicons').addClass('dashicons-' + r[0]);
            $r.find('small').text(r[1]);
            $r.find('strong').text(r[2]);
            $m.append($r);
        });
    }

    function show() {
        $root.find('[data-empty]').empty();
        UI.thumb($thumb[0], current.design, { stageWidth: 1200, stageHeight: 760 });
        meta();
        $root.find('[data-actions]').prop('hidden', false);
        $root.find('[data-title]').val(current.title);
        refreshLabels();
    }

    /* Actions ------------------------------------------------------------------------- */

    function send() {
        var text = $.trim($prompt.val());
        if (busy || text.length < 3) return;
        bubble('you', text);
        $prompt.val('');
        refreshLabels();
        setBusy(true);
        var data = { prompt: text };
        if (current) {
            data.current = JSON.stringify({ design: current.design, settings: current.settings, locations: current.locations });
        }
        ajax('bapopup_ai_generate', data).then(function (res) {
            var title = current ? $root.find('[data-title]').val() : '';
            current = res;
            if (title) current.title = title; // Keep a name the owner typed.
            bubble('ai', res.summary || '✓');
            if (res.modelChanged) {
                own.model = res.modelChanged;
                showOwnKey();
                UI.toast(fmt(T.modelChanged, res.modelChanged));
            }
            show();
        }, function (err) {
            bubble('ai', err.message || T.error, 'error');
            if (err.code === 'no_key' && C.canKey) {
                $('<button type="button" class="bap-btn-ui bap-btn-ui--ghost"></button>').text(T.addKey)
                    .on('click', function () { showTab('keys', true); })
                    .appendTo($thread.children().last());
            }
            $prompt.val(text);
        }).always(function () {
            setBusy(false);
            $prompt.trigger('focus');
        });
    }

    function create(publish) {
        if (!current || busy) return;
        if (publish && !window.confirm(T.publishAsk)) return;
        setBusy(true);
        $loading.prop('hidden', true);
        ajax('bapopup_ai_create', {
            title: $root.find('[data-title]').val(),
            design: JSON.stringify(current.design),
            settings: JSON.stringify(current.settings),
            locations: JSON.stringify(current.locations),
            publish: publish ? 1 : 0
        }).then(function (res) {
            UI.toast(T.created);
            window.location.href = res.designer;
        }, function (err) {
            UI.toast(err.message || T.error, 'error');
            setBusy(false);
        });
    }

    function restart() {
        if (busy || (current && !window.confirm(T.restartAsk))) return;
        current = null;
        $thread.empty();
        $thumb.find('.bap-thumb__stage').remove();
        $root.find('[data-meta], [data-actions]').prop('hidden', true);
        empty();
        refreshLabels();
        $prompt.val('').trigger('focus');
    }

    /* Init ------------------------------------------------------------------------------ */

    $root.find('[data-restart]').text(T.restart).on('click', restart);
    $root.find('[data-save]').text(T.saveDraft).on('click', function () { create(false); });
    $root.find('[data-publish]').text(T.publish).on('click', function () { create(true); });
    $root.find('[data-form]').on('submit', function (e) { e.preventDefault(); send(); });
    $prompt.on('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); send(); }
    });
    $root.on('click', '.bap-ai-chip', function () {
        $prompt.val($(this).text()).trigger('focus');
    });
    $(window).on('resize', function () {
        var fit = $thumb.data('bapFit');
        if (fit) fit();
    });

    $root.find('[data-key-save]').on('click', function () { saveKey('save'); });
    $root.find('[data-key-remove]').on('click', function () { saveKey('remove'); });
    $root.find('#bap-ai-key').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); saveKey('save'); } });
    $root.on('change', 'input[name="bap-ai-provider"]', showProviderHelp);
    $root.find('#bap-ai-model').on('change', function () { saveKey('model'); });

    empty();
    refreshLabels();
    showOwnKey();
    showTab(location.hash === '#keys' ? 'keys' : 'studio');
})(jQuery);
