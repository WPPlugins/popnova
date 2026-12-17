/**
 * BApopup – admin screens (dashboard, template gallery, settings, popup edit screen).
 */
(function ($) {
    'use strict';

    var A = window.BApopupAdmin || {};
    var R = window.BApopupRender;

    /* ------------------------------------------------------------------ */
    /*  Shared helpers (also used by designer.js)                          */
    /* ------------------------------------------------------------------ */

    var Bap = window.BApopupUI = window.BApopupUI || {};

    Bap.fontStacks = function () {
        var map = {};
        $.each(A.fonts || {}, function (key, f) { map[key] = f.stack; });
        return map;
    };

    var loadedFonts = {};
    Bap.loadFonts = function (design) {
        if (!design) return;
        [design.frame.font, design.content.title_font, design.button.font].forEach(function (key) {
            var f = (A.fonts || {})[key];
            if (!f || !f.google || loadedFonts[key]) return;
            loadedFonts[key] = true;
            $('<link rel="stylesheet">').attr('href', 'https://fonts.googleapis.com/css2?family=' + f.google + '&display=swap').appendTo('head');
        });
    };

    Bap.merge = function (design) {
        return R.merge(A.defaults, design || {});
    };

    Bap.placeholderContent = function () {
        return '<div class="bap-editor-placeholder"><span class="dashicons dashicons-editor-paragraph"></span>' +
            '<strong>Contenu de l’éditeur</strong><span>Le contenu WordPress du popup s’affiche ici.</span></div>';
    };

    /**
     * Render a scaled-down popup inside `el`.
     * The popup is laid out on a virtual desktop stage then scaled to fit.
     */
    Bap.thumb = function (el, design, opts) {
        opts = opts || {};
        var $el = $(el);
        var stageW = opts.stageWidth || 1200;
        var stageH = opts.stageHeight || 760;

        $el.find('.bap-thumb__stage').remove();
        if (!design) {
            $el.addClass('is-classic');
            if (!$el.find('.bap-thumb__classic').length) {
                $el.prepend('<div class="bap-thumb__classic"><span class="dashicons dashicons-format-aside"></span><span>Affichage classique</span></div>');
            }
            return;
        }
        $el.removeClass('is-classic').find('.bap-thumb__classic').remove();

        design = Bap.merge(design);
        Bap.loadFonts(design);

        var $stage = $('<div class="bap-thumb__stage" aria-hidden="true"><div class="bap-fake-site"><span></span><span></span><span></span><span></span></div></div>')
            .css({ width: stageW, height: stageH });
        $stage.append(R.build(design, {
            preview: true,
            open: true,
            contentHtml: opts.contentHtml || Bap.placeholderContent()
        }));
        $stage.find('a, button').attr('tabindex', '-1');
        $el.prepend($stage);

        var fit = function () {
            var w = $el.innerWidth();
            var h = $el.innerHeight();
            var scale = Math.min(w / stageW, h / stageH);
            $stage.css({
                transform: 'scale(' + scale + ')',
                left: (w - stageW * scale) / 2,
                top: (h - stageH * scale) / 2
            });
        };
        fit();
        $el.data('bapFit', fit);
    };

    Bap.ajax = function (action, data) {
        return $.post(A.ajax, $.extend({ action: action, nonce: A.nonce }, data || {})).then(function (res) {
            if (!res || !res.success) {
                return $.Deferred().reject((res && res.data && res.data.message) || 'Une erreur est survenue.').promise();
            }
            return res.data;
        }, function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Erreur réseau, veuillez réessayer.';
            return $.Deferred().reject(msg).promise();
        });
    };

    Bap.toast = function (message, type) {
        var $wrap = $('.bap-toasts');
        if (!$wrap.length) $wrap = $('<div class="bap-toasts" role="status"></div>').appendTo('body');
        var $t = $('<div class="bap-toast"></div>').addClass('bap-toast--' + (type || 'success')).text(message).appendTo($wrap);
        setTimeout(function () { $t.addClass('is-visible'); }, 10);
        setTimeout(function () { $t.removeClass('is-visible'); setTimeout(function () { $t.remove(); }, 300); }, 3200);
    };

    /** Small modal with a text field. Resolves with the entered value. */
    Bap.prompt = function (title, label, value, confirmText) {
        var d = $.Deferred();
        var $m = $(
            '<div class="bap-modal" role="dialog" aria-modal="true">' +
                '<div class="bap-modal__box">' +
                    '<h3></h3>' +
                    '<label class="bap-field"><span class="bap-field__label"></span><input type="text" class="bap-input"></label>' +
                    '<div class="bap-modal__actions">' +
                        '<button type="button" class="bap-btn-ui bap-btn-ui--ghost" data-cancel>Annuler</button>' +
                        '<button type="button" class="bap-btn-ui bap-btn-ui--primary" data-ok></button>' +
                    '</div>' +
                '</div>' +
            '</div>'
        );
        $m.find('h3').text(title);
        $m.find('.bap-field__label').text(label);
        $m.find('input').val(value || '');
        $m.find('[data-ok]').text(confirmText || 'Valider');
        $m.appendTo('body');
        setTimeout(function () { $m.addClass('is-open'); $m.find('input').trigger('focus').trigger('select'); }, 10);

        function close() { $m.removeClass('is-open'); setTimeout(function () { $m.remove(); }, 200); }
        $m.on('click', '[data-cancel]', function () { close(); d.reject(); });
        $m.on('click', function (e) { if (e.target === $m[0]) { close(); d.reject(); } });
        $m.on('click', '[data-ok]', function () {
            var v = $.trim($m.find('input').val());
            if (!v) { $m.find('input').trigger('focus'); return; }
            close();
            d.resolve(v);
        });
        $m.on('keydown', function (e) {
            if (e.key === 'Enter') $m.find('[data-ok]').trigger('click');
            if (e.key === 'Escape') { close(); d.reject(); }
        });
        return d.promise();
    };

    Bap.templates = function () {
        return window.BApopupTemplates ? window.BApopupTemplates(A.img) : [];
    };

    /**
     * Opens the media library to upload or choose one image.
     * Resolves with { url, alt }, rejects when the window is closed without a choice.
     */
    Bap.pickImage = function (title) {
        var d = $.Deferred();
        if (!window.wp || !wp.media) {
            Bap.toast('La médiathèque n’est pas disponible.', 'error');
            return d.reject().promise();
        }
        var frame = wp.media({
            title: title || 'Importer ou choisir une image',
            library: { type: 'image' },
            multiple: false,
            button: { text: 'Utiliser cette image' }
        });
        frame.on('select', function () {
            var att = frame.state().get('selection').first().toJSON();
            d.resolve({ url: att.sizes && att.sizes.large ? att.sizes.large.url : att.url, alt: att.alt || '' });
        });
        // The library closes before it reports the selection: wait a tick before treating it as cancelled.
        frame.on('close', function () {
            setTimeout(function () { if (d.state() === 'pending') d.reject(); }, 0);
        });
        frame.open();
        return d.promise();
    };

    /** Template design with the chosen image (templates flagged "pickImage" ask for the visitor-facing image). */
    Bap.withImage = function (design, image) {
        design.image.url = image.url;
        design.image.alt = image.alt;
        return design;
    };

    /** Template card element (used by the gallery page and the designer). */
    Bap.templateCard = function (tpl, actionLabel) {
        var $card = $(
            '<article class="bap-tpl" tabindex="0">' +
                '<div class="bap-thumb bap-tpl__thumb"></div>' +
                '<div class="bap-tpl__body"><strong></strong><span></span></div>' +
                '<span class="bap-tpl__cta"></span>' +
            '</article>'
        );
        $card.attr('data-id', tpl.id).attr('data-category', tpl.category || '');
        $card.find('strong').text(tpl.name);
        $card.find('.bap-tpl__body span').text(tpl.description || '');
        $card.find('.bap-tpl__cta').text(tpl.pickImage ? 'Importer une image' : (actionLabel || 'Utiliser'));
        return $card;
    };

    Bap.renderThumbs = function ($scope) {
        ($scope || $(document)).find('.bap-thumb[data-source]').each(function () {
            var $t = $(this);
            var design = $t.data('design');
            Bap.thumb(this, design && typeof design === 'object' ? design : null);
        });
    };

    $(window).on('resize', function () {
        $('.bap-thumb').each(function () {
            var fit = $(this).data('bapFit');
            if (fit) fit();
        });
    });

    if (R && A.fonts) R.setFonts(Bap.fontStacks());

    /* ------------------------------------------------------------------ */
    /*  Page initialisation                                                */
    /* ------------------------------------------------------------------ */

    $(function () {
        Bap.renderThumbs();

        // Status toggle (dashboard cards and WordPress list table)
        $(document).on('change', '.bapopup-status-toggle', function () {
            var $toggle = $(this);
            Bap.ajax('bapopup_toggle_status', { post_id: $toggle.data('post-id') })
                .done(function (data) {
                    $toggle.prop('checked', !!data.enabled);
                    Bap.toast(data.enabled ? 'Popup activé' : 'Popup désactivé');
                })
                .fail(function (msg) {
                    $toggle.prop('checked', !$toggle.prop('checked'));
                    Bap.toast(msg, 'error');
                });
        });

        // Dashboard search
        $('#bap-popup-search').on('input', function () {
            var q = $(this).val().toLowerCase();
            $('.bap-popup-card').each(function () {
                $(this).toggle(String($(this).data('search')).indexOf(q) !== -1);
            });
        });

        initGallery();
        initMetaBoxes();
        initTools();
        initSettingsModal();
    });

    /* Dashboard: popup settings in a modal ------------------------------- */

    var TRIGGERS = [
        ['immediate', 'dashicons-controls-play', 'Immédiat', 'Dès le chargement de la page'],
        ['delay', 'dashicons-clock', 'Après un délai', 'Après X secondes'],
        ['scroll', 'dashicons-arrow-down-alt', 'Au défilement', 'À 20 % de la page'],
        ['exit_intent', 'dashicons-migrate', 'Intention de sortie', 'Quand la souris quitte la page']
    ];
    var DURATIONS = [['0', 'À chaque visite'], ['0.021', '30 minutes'], ['0.042', '1 heure'], ['0.167', '4 heures'], ['1', '1 jour'], ['7', '1 semaine'], ['30', '1 mois'], ['365', '1 an']];

    function esc(s) { return R.esc(s); }

    function toggleRow(key, title, help, checked) {
        return '<div class="bap-mb__row"><div><strong>' + title + '</strong>' + (help ? '<p>' + help + '</p>' : '') + '</div>' +
            '<label class="bap-toggle"><input type="checkbox" data-k="' + key + '"' + (checked ? ' checked' : '') + '><span></span></label></div>';
    }

    function settingsModalHtml(data) {
        var s = data.settings;
        var loc = data.locations || [];
        var everywhere = loc.indexOf('everywhere') !== -1;
        var h = '';

        h += '<div class="bap-modal bap-modal--settings" role="dialog" aria-modal="true"><div class="bap-modal__box bap-modal__box--lg">';
        h += '<header class="bap-modal__head"><div><span class="bap-eyebrow">Réglages du popup</span><h3>' + esc(data.title || '(sans titre)') + '</h3></div>' +
             '<button type="button" class="bap-icon-btn" data-cancel title="Fermer"><span class="dashicons dashicons-no-alt"></span></button></header>';
        h += '<div class="bap-modal__body bap-mb">';

        // General
        h += '<div class="bap-mb__section"><h4><span class="dashicons dashicons-admin-generic"></span>Général</h4>';
        h += '<label class="bap-field"><span class="bap-field__label">Nom du popup</span><input type="text" class="bap-input" data-k="title" value="' + esc(data.title) + '"></label>';
        h += toggleRow('enabled', 'Popup actif', 'Désactivez-le pour le masquer sans le supprimer.', s.enabled);
        h += '<div class="bap-mb__row"><div><strong>Statut</strong><p>Seuls les popups publiés s’affichent sur le site.</p></div>' +
             '<select class="bap-select bap-select--auto" data-k="status"' + (data.canPublish ? '' : ' disabled') + '>' +
             '<option value="publish"' + (data.status === 'publish' ? ' selected' : '') + '>Publié</option>' +
             '<option value="draft"' + (data.status !== 'publish' ? ' selected' : '') + '>Brouillon</option></select></div>';
        h += '</div>';

        // Trigger
        h += '<div class="bap-mb__section"><h4><span class="dashicons dashicons-controls-play"></span>Déclenchement</h4><div class="bap-choice-grid">';
        TRIGGERS.forEach(function (t) {
            h += '<label class="bap-choice"><input type="radio" name="bapm_trigger" value="' + t[0] + '"' + (s.trigger_type === t[0] ? ' checked' : '') + '>' +
                 '<span class="bap-choice__card"><span class="dashicons ' + t[1] + '"></span><strong>' + t[2] + '</strong><small>' + t[3] + '</small></span></label>';
        });
        h += '</div><div class="bap-mb__inline" data-show="delay"' + (s.trigger_type === 'delay' ? '' : ' hidden') + '><label>Délai (secondes)</label>' +
             '<input type="number" min="0" class="bap-input bap-input--sm" data-k="delay" value="' + (s.delay || 0) + '"></div></div>';

        // Locations
        h += '<div class="bap-mb__section"><h4><span class="dashicons dashicons-location"></span>Emplacement d’affichage</h4>';
        h += '<div class="bap-mb__row"><div><strong>Tout le site</strong><p>Afficher le popup sur toutes les pages.</p></div>' +
             '<label class="bap-toggle"><input type="checkbox" data-loc="everywhere"' + (everywhere ? ' checked' : '') + '><span></span></label></div>';
        h += '<div data-show="specific"' + (everywhere ? ' hidden' : '') + '><div class="bap-pill-group">';
        [['home', 'Page d’accueil'], ['posts', 'Tous les articles'], ['pages', 'Toutes les pages']].forEach(function (o) {
            h += '<label class="bap-pill"><input type="checkbox" data-loc="' + o[0] + '"' + (loc.indexOf(o[0]) !== -1 ? ' checked' : '') + '><span>' + o[1] + '</span></label>';
        });
        h += '</div>';
        var pages = window.BApopupPages || [];
        if (pages.length) {
            h += '<div class="bap-pages"><div class="bap-pages__head"><strong>Pages spécifiques</strong><div class="bap-search bap-search--sm">' +
                 '<span class="dashicons dashicons-search"></span><input type="text" data-page-search placeholder="Rechercher une page…"></div></div><div class="bap-pages__list">';
            pages.forEach(function (p) {
                h += '<label class="bap-check"><input type="checkbox" data-loc="page_' + p.id + '"' + (loc.indexOf('page_' + p.id) !== -1 ? ' checked' : '') + '><span>' + esc(p.title) + '</span></label>';
            });
            h += '</div></div>';
        }
        h += '</div></div>';

        // Schedule
        h += '<div class="bap-mb__section"><h4><span class="dashicons dashicons-calendar-alt"></span>Planification</h4>';
        h += toggleRow('always_show', 'Toujours afficher', 'Ignorer la période de diffusion.', s.always_show);
        h += '<div class="bap-date-grid" data-show="dates"' + (s.always_show ? ' hidden' : '') + '>' +
             '<label>Date de début<input type="date" class="bap-input" data-k="start_date" value="' + esc(s.start_date) + '"></label>' +
             '<label>Date de fin<input type="date" class="bap-input" data-k="end_date" value="' + esc(s.end_date) + '"></label></div></div>';

        // Frequency
        h += '<div class="bap-mb__section"><h4><span class="dashicons dashicons-backup"></span>Fréquence d’affichage</h4>';
        h += toggleRow('override_cookie', 'Fréquence spécifique', 'Remplace le réglage global pour ce popup.', s.override_cookie);
        h += '<div class="bap-mb__inline" data-show="cookie"' + (s.override_cookie ? '' : ' hidden') + '><label>Réafficher</label><select class="bap-select bap-select--auto" data-k="cookie_duration">';
        DURATIONS.forEach(function (d) {
            h += '<option value="' + d[0] + '"' + (parseFloat(s.cookie_duration) === parseFloat(d[0]) ? ' selected' : '') + '>' + d[1] + '</option>';
        });
        h += '</select></div></div>';

        // Age verification
        h += '<div class="bap-mb__section"><h4><span class="dashicons dashicons-id-alt"></span>Vérification d’âge</h4>';
        h += toggleRow('is_age_verification', 'Utiliser comme vérification d’âge', 'Le popup s’affiche tant que le visiteur n’a pas confirmé son âge.', s.is_age_verification);
        h += '<div class="bap-mb__inline" data-show="age"' + (s.is_age_verification ? '' : ' hidden') + '><label>Âge minimum</label>' +
             '<input type="number" min="1" max="100" class="bap-input bap-input--sm" data-k="minimum_age" value="' + (s.minimum_age || 18) + '"></div></div>';

        h += '</div>';
        h += '<footer class="bap-modal__foot">' +
             '<span></span>' +
             '<div class="bap-modal__actions"><button type="button" class="bap-btn-ui bap-btn-ui--ghost" data-cancel>Annuler</button>' +
             '<button type="button" class="bap-btn-ui bap-btn-ui--primary" data-save><span class="dashicons dashicons-saved"></span>Enregistrer</button></div></footer>';
        h += '</div></div>';
        return h;
    }

    /**
     * Popup settings modal (trigger, locations, schedule, frequency, age verification).
     * Used by the dashboard cards and by the designer ("Réglages d’affichage du popup").
     * @param {object}   data     settings payload (see Admin::settings_payload())
     * @param {number}   popupId
     * @param {function} onSaved  called with the server response after a successful save
     */
    function openSettingsModal(data, popupId, onSaved) {
        if (!data || typeof data !== 'object' || !data.settings) return;
        data = $.extend(true, {}, data);

        var $m = $(settingsModalHtml(data)).appendTo('body');
        setTimeout(function () { $m.addClass('is-open'); }, 10);

        function close() {
            $m.removeClass('is-open');
            $(document).off('keydown.bapSettings');
            setTimeout(function () { $m.remove(); }, 200);
        }
        function k(key) { return $m.find('[data-k="' + key + '"]'); }

        $m.on('click', '[data-cancel]', close);
        $m.on('mousedown', function (e) { if (e.target === $m[0]) close(); });
        $(document).on('keydown.bapSettings', function (e) { if (e.key === 'Escape') close(); });

        $m.on('change', 'input[name="bapm_trigger"]', function () { $m.find('[data-show="delay"]').prop('hidden', this.value !== 'delay'); });
        $m.on('change', '[data-loc="everywhere"]', function () { $m.find('[data-show="specific"]').prop('hidden', this.checked); });
        k('always_show').on('change', function () { $m.find('[data-show="dates"]').prop('hidden', this.checked); });
        k('override_cookie').on('change', function () { $m.find('[data-show="cookie"]').prop('hidden', !this.checked); });
        k('is_age_verification').on('change', function () { $m.find('[data-show="age"]').prop('hidden', !this.checked); });
        $m.on('input', '[data-page-search]', function () {
            var q = this.value.toLowerCase();
            $m.find('.bap-pages__list label').each(function () { $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1); });
        });
        k('start_date').on('change', function () {
            k('end_date').attr('min', this.value);
            if (k('end_date').val() && k('end_date').val() < this.value) k('end_date').val('');
        });

        $m.on('click', '[data-save]', function () {
            var $btn = $(this).prop('disabled', true);
            var locations = $m.find('[data-loc]:checked').map(function () { return $(this).data('loc'); }).get();
            if (locations.indexOf('everywhere') !== -1) locations = ['everywhere'];

            var payload = {
                title: $.trim(k('title').val()),
                status: k('status').val(),
                locations: locations,
                settings: {
                    enabled: k('enabled').prop('checked'),
                    trigger_type: $m.find('input[name="bapm_trigger"]:checked').val() || 'immediate',
                    delay: parseInt(k('delay').val(), 10) || 0,
                    always_show: k('always_show').prop('checked'),
                    start_date: k('start_date').val(),
                    end_date: k('end_date').val(),
                    override_cookie: k('override_cookie').prop('checked'),
                    cookie_duration: k('cookie_duration').val(),
                    is_age_verification: k('is_age_verification').prop('checked'),
                    minimum_age: parseInt(k('minimum_age').val(), 10) || 18
                }
            };

            Bap.ajax('bapopup_save_settings', { popup_id: popupId, settings: JSON.stringify(payload) })
                .done(function (res) {
                    if (onSaved) onSaved(res);
                    Bap.toast(res.message);
                    close();
                })
                .fail(function (msg) { Bap.toast(msg, 'error'); $btn.prop('disabled', false); });
        });
    }

    Bap.openSettingsModal = openSettingsModal;

    /** Dashboard card: open the modal, then refresh the card with the saved values. */
    function openCardSettings($card) {
        var data = $card.data('settings');
        if (!data || typeof data !== 'object') return;
        data = $.extend(true, {}, data);
        data.settings.enabled = $card.find('.bapopup-status-toggle').prop('checked');
        openSettingsModal(data, $card.data('id'), function (res) {
            $card.data('settings', res.payload);
            $card.attr('data-search', String(res.title || '').toLowerCase());
            $card.find('[data-card="title"]').text(res.title || '(sans titre)');
            $card.find('[data-card="status"]').text(res.statusLabel)
                .toggleClass('bap-chip--green', res.status === 'publish').toggleClass('bap-chip--amber', res.status !== 'publish');
            $card.find('[data-card="trigger"]').text(res.trigger);
            $card.find('[data-card="location"]').text(res.location);
            $card.find('.bapopup-status-toggle').prop('checked', !!res.enabled);
        });
    }

    function initSettingsModal() {
        $(document).on('click', '[data-bap-settings]', function () {
            openCardSettings($(this).closest('.bap-popup-card'));
        });
    }

    /* Template gallery (Nouveau popup) ---------------------------------- */

    function initGallery() {
        var $grid = $('#bap-template-grid[data-context="create"]');
        if (!$grid.length) return;

        var templates = Bap.templates();
        var cats = window.BApopupTemplateCategories || { all: 'Tous' };
        var $filters = $('#bap-template-filters');

        $.each(cats, function (key, label) {
            if (key !== 'all' && !templates.some(function (t) { return t.category === key; })) return;
            $('<button type="button" class="bap-filter"></button>').attr('data-filter', key).text(label)
                .toggleClass('is-active', key === 'all').appendTo($filters);
        });

        templates.forEach(function (tpl) {
            var $card = Bap.templateCard(tpl, 'Utiliser ce modèle').appendTo($grid);
            Bap.thumb($card.find('.bap-thumb')[0], tpl.design);
        });

        $filters.on('click', '.bap-filter', function () {
            var f = $(this).data('filter');
            $filters.find('.bap-filter').removeClass('is-active');
            $(this).addClass('is-active');
            $grid.find('.bap-tpl').each(function () {
                $(this).toggle(f === 'all' || $(this).data('category') === f);
            });
            $grid.find('.bap-thumb').each(function () { var fit = $(this).data('bapFit'); if (fit) fit(); });
        });

        function create(mode, design, name) {
            Bap.prompt('Nommer le popup', 'Nom interne (visible uniquement dans l’administration)', name, 'Créer et personnaliser')
                .done(function (title) {
                    $('body').addClass('bap-busy');
                    Bap.ajax('bapopup_create_popup', { title: title, mode: mode, design: JSON.stringify(design || {}) })
                        .done(function (data) { window.location.href = data.redirect; })
                        .fail(function (msg) { $('body').removeClass('bap-busy'); Bap.toast(msg, 'error'); });
                });
        }

        $grid.on('click keydown', '.bap-tpl', function (e) {
            if (e.type === 'keydown' && e.key !== 'Enter') return;
            var tpl = templates.filter(function (t) { return t.id === $(this).data('id'); }, this)[0];
            if (!tpl) return;
            if (tpl.pickImage) {
                // Image-only templates: import / choose the image first.
                Bap.pickImage('Importez l’image de votre popup').done(function (image) {
                    create('custom', Bap.withImage(Bap.merge(tpl.design), image), tpl.name);
                });
                return;
            }
            create('custom', Bap.merge(tpl.design), tpl.name);
        });

        $('[data-bap-create="site"]').on('click', function () {
            create('site', null, 'Nouveau popup');
        });
    }

    /* Popup edit screen meta boxes -------------------------------------- */

    function initMetaBoxes() {
        if (!$('.bap-mb').length) return;

        $('input[name="bapopup_locations[]"][value="everywhere"]').on('change', function () {
            $('#specific-locations').stop(true, true)[this.checked ? 'slideUp' : 'slideDown'](180);
        });

        $('input[name="bapopup_trigger_type"]').on('change', function () {
            $('.bapopup-delay-field').stop(true, true)[$(this).val() === 'delay' ? 'slideDown' : 'slideUp'](180);
        });

        $('#bapopup-always-show').on('change', function () {
            $('.date-settings').stop(true, true)[this.checked ? 'slideUp' : 'slideDown'](180);
            $('.bapopup-date-input').prop('disabled', this.checked);
        });

        $('#bapopup-override-cookie').on('change', function () {
            $('#individual-cookie-settings').stop(true, true)[this.checked ? 'slideDown' : 'slideUp'](180);
        });

        $('#bapopup_is_age_verification').on('change', function () {
            $('.age-verification-settings').stop(true, true)[this.checked ? 'slideDown' : 'slideUp'](180);
        });

        $('#specific-pages-input').on('input', function () {
            var q = $(this).val().toLowerCase();
            $('.bapopup-pages-list label').each(function () {
                $(this).toggle($(this).find('.bapopup-checkbox-text').text().toLowerCase().indexOf(q) !== -1);
            });
        });

        var $start = $('input[name="bapopup_start_date"]');
        var $end = $('input[name="bapopup_end_date"]');
        function syncMin() {
            if (!$start.val()) return;
            $end.attr('min', $start.val());
            if ($end.val() && $end.val() < $start.val()) $end.val('');
        }
        $start.on('change', syncMin);
        syncMin();
    }

    /* Settings: import / export / reset --------------------------------- */

    function initTools() {
        $('#bap-export').on('click', function () {
            var payload = {
                plugin: 'bapopup',
                version: 3,
                exported: new Date().toISOString(),
                site_design: A.siteDesign || null,
                presets: (A.presets || []).map(function (p) { return { name: p.name, design: p.design }; })
            };
            var blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'popnova-designs-' + new Date().toISOString().slice(0, 10) + '.json';
            document.body.appendChild(a);
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 100);
        });

        $('#bap-import').on('change', function () {
            var file = this.files && this.files[0];
            var input = this;
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function () {
                Bap.ajax('bapopup_import', { payload: String(reader.result) })
                    .done(function (data) { Bap.toast(data.message); setTimeout(function () { window.location.reload(); }, 1200); })
                    .fail(function (msg) { Bap.toast(msg, 'error'); });
                input.value = '';
            };
            reader.readAsText(file);
        });

        $('#bap-reset-site').on('click', function () {
            if (!window.confirm('Supprimer le design du site ? Les popups qui l’utilisent reviendront à l’affichage classique.')) return;
            Bap.ajax('bapopup_reset_site_design')
                .done(function (data) { Bap.toast(data.message); })
                .fail(function (msg) { Bap.toast(msg, 'error'); });
        });
    }

    // Saving the settings changes the display rules: clear this browser's popup cookies.
    $(function () {
        $('#bapopupSettings').on('submit', function () {
            document.cookie.split(';').forEach(function (cookie) {
                var name = cookie.split('=')[0].trim();
                if (name.indexOf('bapopup_') === 0) {
                    document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
                }
            });
        });
    });
})(jQuery);
