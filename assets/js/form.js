/**
 * Popnova – signup form element.
 * Draws the form inside popups (site and admin previews) and sends the signups.
 */
(function (root) {
    'use strict';

    var R = root.BApopupRender;
    if (!R || !R.registerElement) return;
    var esc = R.esc;

    R.registerElement('form', function (d, attrs, opts) {
        var F = d.form;
        if (!F || !F.show) return '';
        opts = opts || {};

        var field = function (type, name, placeholder, autocomplete) {
            return '<input class="bap-form__input" type="' + type + '" name="' + name + '" placeholder="' + esc(placeholder) + '"' +
                ' aria-label="' + esc(placeholder) + '" autocomplete="' + autocomplete + '" required' +
                (type === 'email' ? ' maxlength="190" inputmode="email"' : ' maxlength="100"') + '>';
        };
        var inputs = (F.fields === 'name_email' ? field('text', 'name', F.name_placeholder, 'given-name') : '') +
            field('email', 'email', F.email_placeholder, 'email');

        // Extra fields chosen in the editor (slots 1 to 3): inputs in the row, checkboxes under it.
        var checks = '';
        var extra = 0;
        [1, 2, 3].forEach(function (n) {
            if (!F['field' + n + '_show'] || !F['field' + n + '_label']) return;
            var type = F['field' + n + '_type'], label = F['field' + n + '_label'], req = F['field' + n + '_required'] ? ' required' : '';
            var name = 'f' + n;
            if (type === 'checkbox') {
                checks += '<label class="bap-form__consent bap-form__check"><input type="checkbox" name="' + name + '" value="1"' + req + '> <span>' + esc(label) + '</span></label>';
                return;
            }
            extra++;
            if (type === 'select') {
                var opts = String(F['field' + n + '_options'] || '').split(',').map(function (o) { return o.trim(); }).filter(Boolean);
                inputs += '<select class="bap-form__input bap-form__select" name="' + name + '" aria-label="' + esc(label) + '"' + req + '>' +
                    '<option value="">' + esc(label) + '</option>' +
                    opts.map(function (o) { return '<option value="' + esc(o) + '">' + esc(o) + '</option>'; }).join('') + '</select>';
                return;
            }
            var attrsX = type === 'tel' ? ' inputmode="tel" autocomplete="tel" maxlength="30"' : (type === 'number' ? ' inputmode="decimal" maxlength="20"' : ' maxlength="200"');
            inputs += '<input class="bap-form__input" type="' + (type === 'tel' ? 'tel' : (type === 'number' ? 'number' : 'text')) + '" name="' + name + '"' +
                ' placeholder="' + esc(label) + '" aria-label="' + esc(label) + '"' + attrsX + req + '>';
        });
        var btn = '<button type="submit" class="bap-btn bap-btn-primary bap-fx-' + esc(d.button.effect) + ' bap-idle-' + esc(d.button.idle_effect || 'none') + '">' +
            esc(F.button_text) + '</button>';

        var style = '--bapf-bg:' + F.input_bg + ';--bapf-color:' + F.input_color + ';--bapf-border:' + F.input_border + ';--bapf-radius:' + F.input_radius + 'px;';
        var html = '<form class="bap-form bap-form--' + esc(F.layout) + (F.fields === 'name_email' || extra ? ' bap-form--name' : '') + '" novalidate data-bap-form' +
            ' data-after="' + esc(F.after_success) + '" data-delay="' + esc(F.close_delay) + '" data-redirect="' + esc(F.redirect_url) + '"' +
            (opts.preview ? ' aria-hidden="true"' : '') + ' style="' + esc(style) + '">';
        html += '<div class="bap-form__row">' + inputs + btn + '</div>';
        html += checks;
        if (F.consent_show) {
            html += '<label class="bap-form__consent"><input type="checkbox" name="consent" value="1" required> <span>' + esc(F.consent_text) + '</span></label>';
        }
        // Trap field for bots, hidden from people and screen readers.
        html += '<input class="bap-form__hp" type="text" name="bapf_zx" value="" tabindex="-1" autocomplete="off" aria-hidden="true">';
        html += '<p class="bap-form__msg" role="status" aria-live="polite"></p>';
        html += '</form>';

        return '<div' + attrs('form', 'bap-formbox') + '>' + html + '</div>';
    });

    /* ------------------------------------------------------------------ */
    /*  Sending (site only)                                                */
    /* ------------------------------------------------------------------ */

    var cfg = root.bapopupPro;
    if (!cfg || !cfg.ajax) return;

    function message(form, text, isError) {
        var msg = form.querySelector('.bap-form__msg');
        msg.textContent = text;
        msg.classList.toggle('is-error', !!isError);
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.matches || !form.matches('form[data-bap-form]')) return;
        e.preventDefault();

        var popup = form.closest('.bap-root');
        if (!popup || popup.classList.contains('bap-is-preview') || form.classList.contains('is-sending')) return;

        var email = form.querySelector('input[name="email"]');
        var name = form.querySelector('input[name="name"]');
        var consent = form.querySelector('input[name="consent"]');
        if (!email.value || !email.checkValidity()) { message(form, cfg.i18n.invalid, true); email.focus(); return; }
        if (name && !name.value.trim()) { name.focus(); return; }
        if (consent && !consent.checked) { message(form, cfg.i18n.consent, true); consent.focus(); return; }
        var extras = form.querySelectorAll('[name="f1"], [name="f2"], [name="f3"]');
        for (var i = 0; i < extras.length; i++) {
            var el = extras[i];
            var empty = el.type === 'checkbox' ? !el.checked : !String(el.value).trim();
            if (el.required && empty) { message(form, cfg.i18n.required, true); el.focus(); return; }
        }

        var body = new FormData();
        body.append('action', cfg.action);
        body.append('popup_id', popup.getAttribute('data-bap-id') || '');
        body.append('email', email.value.trim());
        if (name) body.append('name', name.value.trim());
        if (consent && consent.checked) body.append('consent', '1');
        for (var j = 0; j < extras.length; j++) {
            var x = extras[j];
            if (x.type === 'checkbox') { if (x.checked) body.append(x.name, '1'); } else if (String(x.value).trim()) { body.append(x.name, String(x.value).trim()); }
        }
        body.append('bapf_zx', form.querySelector('input[name="bapf_zx"]').value);
        body.append('page', window.location.href);
        if (window.BApopupProAB) body.append('variant', window.BApopupProAB.variant(popup.getAttribute('data-bap-id')));

        var button = form.querySelector('button[type="submit"]');
        var label = button.textContent;
        form.classList.add('is-sending');
        button.disabled = true;
        button.textContent = cfg.i18n.sending;
        message(form, '', false);

        fetch(cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (!json || !json.success) throw json;
                form.classList.add('is-done');
                message(form, json.data.message, false);
                // This visitor has signed up: the popup is not shown to them again.
                document.cookie = 'bapopup_done_' + popup.getAttribute('data-bap-id') + '=1; max-age=' + (365 * 86400) + '; path=/; SameSite=Lax';
                document.dispatchEvent(new CustomEvent('bapopup:subscribed', { detail: { popupId: popup.getAttribute('data-bap-id') } }));

                var after = form.getAttribute('data-after');
                var delay = (parseInt(form.getAttribute('data-delay'), 10) || 3) * 1000;
                if (after === 'redirect' && form.getAttribute('data-redirect')) {
                    setTimeout(function () { window.location.href = form.getAttribute('data-redirect'); }, 1200);
                } else if (after === 'close') {
                    setTimeout(function () {
                        var close = popup.querySelector('[data-bap-close]');
                        if (close) close.click();
                    }, delay);
                }
            })
            .catch(function (err) {
                var code = err && err.data && err.data.code;
                message(form, code === 'invalid' ? cfg.i18n.invalid : (code === 'consent' ? cfg.i18n.consent : (code === 'required' ? cfg.i18n.required : cfg.i18n.error)), true);
                form.classList.remove('is-sending');
                button.disabled = false;
                button.textContent = label;
            });
    });
})(window);
