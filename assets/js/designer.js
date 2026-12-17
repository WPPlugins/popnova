/**
 * BApopup – visual designer.
 *
 * Left: settings panels generated from the PANELS config below.
 * Right: live preview rendered with BApopupRender (same renderer as the front end).
 */
(function ($) {
    'use strict';

    var A = window.BApopupAdmin || {};
    var D = window.BApopupDesigner || {};
    var R = window.BApopupRender;
    var UI = window.BApopupUI;

    var DEVICES = {
        desktop: { w: 1280, h: 800, label: 'Ordinateur', icon: 'dashicons-desktop' },
        tablet:  { w: 820,  h: 1080, label: 'Tablette', icon: 'dashicons-tablet' },
        mobile:  { w: 390,  h: 780, label: 'Mobile', icon: 'dashicons-smartphone' }
    };

    var state = {
        target: D.target || 'popup',
        design: UI.merge(D.design),
        mode: D.mode || 'custom',
        title: D.title || '',
        presets: (A.presets || []).slice(),
        siteDesign: D.siteDesign ? UI.merge(D.siteDesign) : null,
        panel: D.target === 'site' ? (D.isNew ? 'templates' : 'frame') : (D.hasDesign ? 'frame' : 'templates'),
        device: 'desktop',
        dirty: false,
        saving: false,
        keepContent: true,
        tabs: { btn: 'normal', btn2: 'normal' } // open tab of each "tabs" field (UI only, not saved)
    };

    // The site design always uses the visual editor content (the WordPress content source is no longer offered).
    if (state.target === 'site') state.design.content.source = 'builder';

    var undoStack = [];
    var redoStack = [];
    var lastPush = { key: null, t: 0 };
    var $app, $panelBody, $stage, $stageInner;

    /* ------------------------------------------------------------------ */
    /*  Helpers                                                            */
    /* ------------------------------------------------------------------ */

    function get(obj, key) {
        var p = key.split('.');
        return obj[p[0]] ? obj[p[0]][p[1]] : undefined;
    }

    function set(obj, key, value) {
        var p = key.split('.');
        obj[p[0]] = obj[p[0]] || {};
        obj[p[0]][p[1]] = value;
    }

    function clone(o) { return JSON.parse(JSON.stringify(o)); }

    function esc(s) { return R.esc(s); }

    function isLocked() {
        return state.target === 'popup' && state.mode === 'site';
    }

    /** Keys that belong to the popup even when its style follows the site design (see Design::content_keys). */
    var POPUP_KEYS = ['content.source', 'content.badge', 'content.title', 'content.text', 'content.footnote',
        'content.badge_show', 'content.title_show', 'content.text_show', 'content.footnote_show', 'image.url', 'image.alt', 'image.link_url', 'image.link_new_tab',
        'buttons.primary_show', 'buttons.primary_text', 'buttons.primary_action', 'buttons.primary_url', 'buttons.primary_new_tab',
        'buttons.secondary_show', 'buttons.secondary_text', 'buttons.secondary_action', 'buttons.secondary_url', 'buttons.secondary_new_tab'];

    /** Site style + this popup's content when locked, the popup's own design otherwise. */
    function previewDesign() {
        if (!isLocked()) return state.design;
        var base = state.siteDesign ? clone(state.siteDesign) : UI.merge({});
        POPUP_KEYS.forEach(function (k) { set(base, k, get(state.design, k)); });
        return base;
    }

    function isPopupKey(key) { return POPUP_KEYS.indexOf(key) !== -1; }

    function panelById(id) {
        return PANELS.filter(function (p) { return p.id === id; })[0] || {};
    }

    function fontOptions() {
        var out = [];
        $.each(A.fonts || {}, function (key, f) { out.push([key, f.label]); });
        return out;
    }

    var ALIGN_OPTIONS = [
        ['inherit', 'Auto'],
        ['left', '<span class="dashicons dashicons-editor-alignleft" title="Gauche"></span>'],
        ['center', '<span class="dashicons dashicons-editor-aligncenter" title="Centre"></span>'],
        ['right', '<span class="dashicons dashicons-editor-alignright" title="Droite"></span>']
    ];
    // [name, label, is the element displayed?]
    var ELEMENT_LABELS = [
        ['logo', 'Logo / image en ligne', function (d) { return !!d.image.url && d.image.position === 'inline' && d.layout.mode !== 'bar'; }],
        ['badge', 'Badge', function (d) { return d.content.badge_show !== false && !!d.content.badge; }],
        ['title', 'Titre', function (d) { return d.content.title_show !== false && !!d.content.title; }],
        ['text', 'Texte', function (d) { return d.content.text_show !== false && !!d.content.text; }],
        ['buttons', 'Boutons', function (d) { return (d.buttons.primary_show && !!d.buttons.primary_text) || (d.buttons.secondary_show && !!d.buttons.secondary_text); }],
        ['footnote', 'Petite mention', function (d) { return d.content.footnote_show !== false && !!d.content.footnote; }]
    ];
    var BORDER_STYLES = [['solid', 'Pleine'], ['dashed', 'Tirets'], ['dotted', 'Points'], ['double', 'Double']];
    var WEIGHTS = [['300', 'Light'], ['400', 'Normal'], ['500', 'Medium'], ['600', 'Semi-bold'], ['700', 'Gras'], ['800', 'Extra-gras'], ['900', 'Black']];

    /* Schematic icons ---------------------------------------------------- */

    function svg(inner) { return '<svg viewBox="0 0 48 36" class="bapd-schem" aria-hidden="true">' + inner + '</svg>'; }
    var BOX = '<rect x="1" y="1" width="46" height="34" rx="4" class="o"/>';
    var FRAME = '<rect x="11" y="7" width="26" height="22" rx="3" class="f"/>';
    function dot(x, y) { return '<circle cx="' + x + '" cy="' + y + '" r="3.2" class="d"/>'; }

    var SCHEM = {
        modal: svg(BOX + '<rect x="14" y="9" width="20" height="18" rx="2" class="f"/>'),
        fullscreen: svg('<rect x="1" y="1" width="46" height="34" rx="4" class="f"/><rect x="16" y="15" width="16" height="2.5" class="l"/><rect x="19" y="20" width="10" height="2.5" class="l"/>'),
        bar: svg(BOX + '<rect x="1.5" y="26" width="45" height="8.5" class="f"/>'),
        slidein: svg(BOX + '<rect x="27" y="19" width="17" height="13" rx="2" class="f"/>'),

        'img-none': svg('<rect x="9" y="5" width="30" height="26" rx="3" class="f"/><rect x="15" y="13" width="18" height="2.5" class="l"/><rect x="17" y="18" width="14" height="2" class="l"/><rect x="19" y="23" width="10" height="3" rx="1" class="l"/>'),
        'img-top': svg('<rect x="9" y="5" width="30" height="26" rx="3" class="f"/><rect x="9" y="5" width="30" height="11" rx="3" class="m"/><rect x="15" y="20" width="18" height="2.5" class="l"/><rect x="18" y="25" width="12" height="2" class="l"/>'),
        'img-left': svg('<rect x="5" y="6" width="38" height="24" rx="3" class="f"/><rect x="5" y="6" width="16" height="24" rx="3" class="m"/><rect x="25" y="13" width="14" height="2.5" class="l"/><rect x="25" y="18" width="10" height="2" class="l"/>'),
        'img-right': svg('<rect x="5" y="6" width="38" height="24" rx="3" class="f"/><rect x="27" y="6" width="16" height="24" rx="3" class="m"/><rect x="9" y="13" width="14" height="2.5" class="l"/><rect x="9" y="18" width="10" height="2" class="l"/>'),
        'img-bg': svg('<rect x="9" y="5" width="30" height="26" rx="3" class="m"/><rect x="15" y="13" width="18" height="2.5" class="l"/><rect x="17" y="18" width="14" height="2" class="l"/><rect x="19" y="23" width="10" height="3" rx="1" class="l"/>'),
        'img-inline': svg('<rect x="9" y="5" width="30" height="26" rx="3" class="f"/><rect x="20" y="9" width="8" height="8" rx="2" class="m"/><rect x="15" y="20" width="18" height="2.5" class="l"/><rect x="18" y="25" width="12" height="2" class="l"/>'),

        'x-inside-right': svg(FRAME + dot(32, 12)),
        'x-inside-left': svg(FRAME + dot(16, 12)),
        'x-outside-right': svg(FRAME + dot(34, 3.5)),
        'x-outside-left': svg(FRAME + dot(14, 3.5)),
        'x-corner-right': svg(FRAME + dot(37, 7)),
        'x-corner-left': svg(FRAME + dot(11, 7))
    };

    var X_ICONS = {
        'x': '<svg viewBox="0 0 24 24" width="16" height="16"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
        'x-thin': '<svg viewBox="0 0 24 24" width="16" height="16"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="1.25" stroke-linecap="round"/></svg>',
        'x-bold': '<svg viewBox="0 0 24 24" width="16" height="16"><path d="M6.5 6.5l11 11M17.5 6.5l-11 11" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/></svg>',
        'text': '<span style="font-size:11px;font-weight:600">Texte</span>'
    };

    /* ------------------------------------------------------------------ */
    /*  Panels configuration                                               */
    /* ------------------------------------------------------------------ */

    function notMode() {
        var modes = Array.prototype.slice.call(arguments);
        return function (d) { return modes.indexOf(d.layout.mode) === -1; };
    }
    function builder(d) { return d.content.source === 'builder'; }
    function imgPos() {
        var list = Array.prototype.slice.call(arguments);
        return function (d) { return list.indexOf(d.image.position) !== -1; };
    }
    /** The image can carry a link: shown as a picture (top, side or background), not as the inline logo. */
    function imageLinkable(d) {
        return !!d.image.url && ['top', 'left', 'right', 'background'].indexOf(d.image.position) !== -1 && d.layout.mode !== 'bar';
    }

    /** Image positions whose size is set on the image itself (not taken from the frame). */
    function ownSize() {
        var inPos = imgPos.apply(null, arguments);
        return function (d) { return inPos(d) && !d.image.fit_frame; };
    }

    /** Ranges per unit for the px / % size fields. */
    var SIZE = {
        imgW: { px: { min: 40, max: 1400, step: 10, def: 400 }, '%': { min: 10, max: 100, step: 1, def: 100 } },
        imgH: { px: { min: 0, max: 1000, step: 10, def: 220 }, '%': { min: 0, max: 100, step: 1, def: 40 } }
    };

    function shownC(name) { return function (d) { return d.content[name + '_show'] !== false; }; }

    var PANELS = [
        { id: 'templates', label: 'Modèles', icon: 'dashicons-layout', title: 'Modèles & designs', intro: 'Choisissez un modèle de départ ou un de vos designs enregistrés.' },
        {
            id: 'layout', label: 'Disposition', icon: 'dashicons-editor-expand', title: 'Disposition', intro: 'Type de popup, position à l’écran, animation et fond.',
            groups: [
                { title: 'Type de popup', fields: [
                    { type: 'cards', key: 'layout.mode', cols: 4, options: [['modal', 'Fenêtre', SCHEM.modal], ['fullscreen', 'Plein écran', SCHEM.fullscreen], ['bar', 'Barre', SCHEM.bar], ['slidein', 'Slide-in', SCHEM.slidein]] }
                ] },
                { title: 'Position', when: notMode('fullscreen'), fields: [
                    { type: 'position', key: 'layout.position', label: 'Emplacement à l’écran' },
                    { type: 'range', key: 'layout.margin', label: 'Marge avec les bords', min: 0, max: 120, unit: 'px', when: notMode('bar') }
                ] },
                { title: 'Animation', fields: [
                    { type: 'select', key: 'layout.animation', label: 'Effet d’apparition', options: [['none', 'Aucune'], ['fade', 'Fondu'], ['zoom', 'Zoom'], ['slide-up', 'Glisser vers le haut'], ['slide-down', 'Glisser vers le bas'], ['slide-left', 'Glisser vers la gauche'], ['slide-right', 'Glisser vers la droite'], ['flip', 'Bascule 3D']] },
                    { type: 'range', key: 'layout.duration', label: 'Durée', min: 0, max: 2000, step: 50, unit: 'ms', when: function (d) { return d.layout.animation !== 'none'; } },
                    { type: 'action', label: 'Rejouer l’animation', icon: 'dashicons-controls-repeat', run: replay }
                ] },
                { title: 'Fond de page (overlay)', fields: [
                    { type: 'toggle', key: 'overlay.show', label: 'Assombrir la page', help: 'Désactivez-le pour une barre ou un slide-in discret.' },
                    { type: 'color', key: 'overlay.color', label: 'Couleur', when: function (d) { return d.overlay.show; } },
                    { type: 'range', key: 'overlay.opacity', label: 'Opacité', min: 0, max: 100, unit: '%', when: function (d) { return d.overlay.show; } },
                    { type: 'range', key: 'overlay.blur', label: 'Flou d’arrière-plan', min: 0, max: 20, unit: 'px', when: function (d) { return d.overlay.show; } },
                    { type: 'toggle', key: 'overlay.close_on_click', label: 'Fermer au clic sur le fond', when: function (d) { return d.overlay.show; } }
                ] }
            ]
        },
        {
            id: 'frame', label: 'Cadre', icon: 'dashicons-admin-appearance', title: 'Cadre du popup', intro: 'Dimensions, arrière-plan, bordures, arrondis et ombre.',
            groups: [
                { title: 'Dimensions', fields: [
                    { type: 'range', device: true, key: 'frame.width', label: 'Largeur', unitKey: 'frame.width_unit', units: {
                        px: { min: 240, max: 1400, step: 10, def: 520 }, '%': { min: 10, max: 100, step: 1, def: 80 } },
                        help: '% = part de la largeur de l’écran. Sur mobile, le popup prend toute la largeur tant qu’aucune largeur mobile n’est réglée.', when: notMode('fullscreen', 'bar') },
                    { type: 'segmented', key: 'frame.height_mode', label: 'Hauteur', options: [['auto', 'Automatique'], ['fixed', 'Fixe']], when: notMode('fullscreen', 'bar') },
                    { type: 'range', device: true, key: 'frame.height', label: 'Hauteur fixe', unitKey: 'frame.height_unit', units: {
                        px: { min: 120, max: 1200, step: 10, def: 420 }, '%': { min: 10, max: 100, step: 1, def: 70 } },
                        help: '% = part de la hauteur de l’écran.', when: function (d) { return d.frame.height_mode === 'fixed' && d.layout.mode !== 'fullscreen' && d.layout.mode !== 'bar'; } },
                    { type: 'range', key: 'frame.padding', label: 'Marge intérieure', min: 0, max: 120, unit: 'px' }
                ] },
                { title: 'Arrière-plan', fields: [
                    { type: 'segmented', key: 'frame.bg_type', options: [['color', 'Couleur'], ['gradient', 'Dégradé'], ['image', 'Image']] },
                    { type: 'color', key: 'frame.bg_color', label: 'Couleur de fond', when: function (d) { return d.frame.bg_type !== 'gradient'; } },
                    { type: 'color', key: 'frame.gradient_from', label: 'Couleur de départ', when: function (d) { return d.frame.bg_type === 'gradient'; } },
                    { type: 'color', key: 'frame.gradient_to', label: 'Couleur d’arrivée', when: function (d) { return d.frame.bg_type === 'gradient'; } },
                    { type: 'range', key: 'frame.gradient_angle', label: 'Angle', min: 0, max: 360, step: 5, unit: '°', when: function (d) { return d.frame.bg_type === 'gradient'; } },
                    { type: 'image', key: 'frame.bg_image', label: 'Image de fond', when: function (d) { return d.frame.bg_type === 'image'; } },
                    { type: 'segmented', key: 'frame.bg_size', label: 'Taille', options: [['cover', 'Couvrir'], ['contain', 'Contenir'], ['auto', 'Originale']], when: function (d) { return d.frame.bg_type === 'image'; } },
                    { type: 'select', key: 'frame.bg_position', label: 'Position', options: [['center', 'Centre'], ['top', 'Haut'], ['bottom', 'Bas'], ['left', 'Gauche'], ['right', 'Droite']], when: function (d) { return d.frame.bg_type === 'image'; } },
                    { type: 'color', key: 'frame.bg_overlay_color', label: 'Voile sur l’image', transparent: true, when: function (d) { return d.frame.bg_type === 'image'; } },
                    { type: 'range', key: 'frame.bg_overlay_opacity', label: 'Opacité du voile', min: 0, max: 100, unit: '%', when: function (d) { return d.frame.bg_type === 'image'; } },
                    { type: 'range', key: 'frame.bg_opacity', label: 'Opacité du fond', min: 0, max: 100, unit: '%', help: 'Réduisez-la pour un effet verre dépoli.' }
                ] },
                { title: 'Bordure & arrondis', fields: [
                    { type: 'range', key: 'frame.radius', label: 'Arrondi des coins', min: 0, max: 80, unit: 'px', when: notMode('fullscreen') },
                    { type: 'range', key: 'frame.border_width', label: 'Épaisseur de bordure', min: 0, max: 20, unit: 'px' },
                    { type: 'segmented', key: 'frame.border_style', label: 'Style', options: [['solid', 'Plein'], ['dashed', 'Tirets'], ['dotted', 'Points'], ['double', 'Double']], when: function (d) { return d.frame.border_width > 0; } },
                    { type: 'color', key: 'frame.border_color', label: 'Couleur de bordure', when: function (d) { return d.frame.border_width > 0; } }
                ] },
                { title: 'Ombre', fields: [
                    { type: 'segmented', key: 'frame.shadow', options: [['none', 'Aucune'], ['soft', 'Douce'], ['medium', 'Moyenne'], ['strong', 'Forte'], ['glow', 'Halo']] }
                ] },
                { title: 'Texte', fields: [
                    { type: 'segmented', key: 'layout.align', label: 'Alignement', options: [['left', '<span class="dashicons dashicons-editor-alignleft"></span>'], ['center', '<span class="dashicons dashicons-editor-aligncenter"></span>'], ['right', '<span class="dashicons dashicons-editor-alignright"></span>']] },
                    { type: 'color', key: 'frame.text_color', label: 'Couleur du texte' },
                    { type: 'select', key: 'frame.font', label: 'Police', options: fontOptions }
                ] }
            ]
        },
        {
            id: 'content', content: true, label: 'Contenu', icon: 'dashicons-editor-textcolor', title: 'Contenu', intro: 'Badge, titre, texte et mentions.',
            groups: [
                // Only shown for popups created before the designer, whose content comes from the WordPress editor.
                { title: 'Contenu WordPress', when: function (d) { return d.content.source === 'editor'; }, fields: [
                    { type: 'note', html: function () {
                        var links = '';
                        if (D.editUrl) links += '<a href="' + esc(D.editUrl) + '" class="bap-btn-ui bap-btn-ui--ghost bap-btn-ui--sm">Éditeur WordPress</a> ';
                        return 'Le contenu du popup (éditeur WordPress) est placé dans le cadre. Le cadre, l’image et le bouton X restent personnalisables ici.' + (links ? '<div class="bapd-note__links">' + links + '</div>' : '');
                    } }
                ] },
                { title: 'Badge', when: builder, fields: [
                    { type: 'toggle', key: 'content.badge_show', label: 'Afficher le badge' },
                    { type: 'text', key: 'content.badge', label: 'Texte du badge', placeholder: 'Ex. : Offre limitée', when: shownC('badge') },
                    { type: 'color', key: 'content.badge_bg', label: 'Fond', when: function (d) { return d.content.badge_show && !!d.content.badge; } },
                    { type: 'color', key: 'content.badge_color', label: 'Texte', when: function (d) { return d.content.badge_show && !!d.content.badge; } }
                ] },
                { title: 'Titre', when: builder, fields: [
                    { type: 'toggle', key: 'content.title_show', label: 'Afficher le titre' },
                    { type: 'text', key: 'content.title', label: 'Titre', when: shownC('title') },
                    { type: 'select', key: 'content.title_font', label: 'Police', options: fontOptions, when: shownC('title') },
                    { type: 'range', key: 'content.title_size', label: 'Taille', min: 12, max: 96, unit: 'px', when: shownC('title') },
                    { type: 'select', key: 'content.title_weight', label: 'Graisse', options: WEIGHTS, when: shownC('title') },
                    { type: 'color', key: 'content.title_color', label: 'Couleur', when: shownC('title') }
                ] },
                { title: 'Texte', when: builder, fields: [
                    { type: 'toggle', key: 'content.text_show', label: 'Afficher le texte' },
                    { type: 'richtext', key: 'content.text', label: 'Message', when: shownC('text') },
                    { type: 'range', key: 'content.text_size', label: 'Taille du texte', min: 10, max: 40, unit: 'px', when: shownC('text') },
                    { type: 'color', key: 'content.text_color', label: 'Couleur du message', fallback: 'frame.text_color', help: 'Vide = couleur du texte du cadre.', when: shownC('text') },
                    { type: 'range', key: 'content.gap', label: 'Espacement des éléments', min: 0, max: 60, unit: 'px' }
                ] },
                { title: 'Petite mention', when: builder, fields: [
                    { type: 'toggle', key: 'content.footnote_show', label: 'Afficher la petite mention' },
                    { type: 'text', key: 'content.footnote', label: 'Texte', placeholder: 'Ex. : Pas de spam, désinscription en un clic.', when: shownC('footnote') },
                    { type: 'color', key: 'content.footnote_color', label: 'Couleur', fallback: 'frame.text_color', help: 'Vide = couleur du texte du cadre (atténuée).', when: shownC('footnote') }
                ] }
            ]
        },
        {
            id: 'image', content: true, label: 'Image', icon: 'dashicons-format-image', title: 'Image', intro: 'Ajoutez une image ou un logo et choisissez sa place.',
            groups: [
                { title: 'Image', fields: [
                    { type: 'image', key: 'image.url', label: 'Fichier', altKey: 'image.alt' },
                    { type: 'text', key: 'image.alt', label: 'Texte alternatif', placeholder: 'Description pour l’accessibilité', when: function (d) { return !!d.image.url; } },
                    { type: 'text', key: 'image.link_url', label: 'Lien au clic sur l’image', placeholder: 'https:// (facultatif)', when: imageLinkable },
                    { type: 'toggle', key: 'image.link_new_tab', label: 'Ouvrir dans un nouvel onglet', when: function (d) { return imageLinkable(d) && !!d.image.link_url; } }
                ] },
                { title: 'Disposition', when: function (d) { return !!d.image.url; }, fields: [
                    { type: 'note', when: function (d) { return d.layout.mode === 'bar'; }, html: 'Les images ne s’affichent pas en mode « Barre ».' },
                    { type: 'cards', key: 'image.position', cols: 3, options: [['none', 'Masquée', SCHEM['img-none']], ['top', 'En haut', SCHEM['img-top']], ['background', 'Arrière-plan', SCHEM['img-bg']], ['left', 'À gauche', SCHEM['img-left']], ['right', 'À droite', SCHEM['img-right']], ['inline', 'Logo', SCHEM['img-inline']]] },
                    { type: 'color', key: 'image.overlay_color', label: 'Voile sur l’image', transparent: true, when: function (d) { return d.image.position === 'background'; } },
                    { type: 'range', key: 'image.overlay_opacity', label: 'Opacité du voile', min: 0, max: 100, unit: '%', help: 'Assombrit l’image pour garder le texte lisible.', when: function (d) { return d.image.position === 'background'; } },
                    { type: 'toggle', key: 'image.fit_frame', label: 'Adapter l’image au cadre', help: 'L’image prend la largeur et la hauteur du cadre (Cadre › Dimensions), sans bandes vides. Idéal pour un popup composé d’une seule image.', when: imgPos('top', 'background') },
                    // Sizes: each one is set for the device chosen at the top of the preview (Ordinateur / Tablette / Mobile).
                    { type: 'note', html: 'Les tailles ci-dessous s’appliquent à l’appareil choisi en haut de l’aperçu (ordinateur, tablette ou mobile). Sans réglage propre, la tablette reprend l’ordinateur et le mobile reprend la tablette.', when: function (d) { return d.image.position !== 'none' && d.layout.mode !== 'bar'; } },
                    // Background
                    { type: 'range', device: true, key: 'image.bg_width', label: 'Largeur de l’image', unitKey: 'image.bg_width_unit', units: SIZE.imgW,
                        help: '% = part de la largeur du popup.', when: ownSize('background') },
                    { type: 'range', device: true, key: 'image.top_height', label: 'Hauteur minimale', unitKey: 'image.top_height_unit', units: SIZE.imgH,
                        help: '0 = automatique. % = part de la hauteur de l’écran.', when: ownSize('background') },
                    // Left / right
                    { type: 'range', device: true, key: 'image.side_width', label: 'Largeur de l’image', unitKey: 'image.side_width_unit', units: {
                        px: { min: 80, max: 1000, step: 10, def: 240 }, '%': { min: 10, max: 100, step: 1, def: 45 } },
                        help: '% = part de la largeur du popup. Sur mobile, l’image passe au-dessus du texte.', when: imgPos('left', 'right') },
                    { type: 'range', device: true, key: 'image.side_height', label: 'Hauteur de l’image', unitKey: 'image.side_height_unit', units: {
                        px: { min: 0, max: 1000, step: 10, def: 0 }, '%': { min: 0, max: 100, step: 1, def: 0 } },
                        help: '0 = s’adapte à la hauteur du popup. % = part de la hauteur de l’écran.', when: imgPos('left', 'right') },
                    // Top
                    { type: 'range', device: true, key: 'image.top_width', label: 'Largeur de l’image', unitKey: 'image.top_width_unit', units: SIZE.imgW,
                        help: '% = part de la largeur du popup.', when: ownSize('top') },
                    { type: 'range', device: true, key: 'image.top_height', label: 'Hauteur de l’image', unitKey: 'image.top_height_unit', units: SIZE.imgH,
                        help: '0 = automatique (image entière, proportions conservées). % = part de la hauteur de l’écran.', when: ownSize('top') },
                    { type: 'segmented', key: 'image.fit', label: 'Recadrage', options: [['cover', 'Remplir'], ['contain', 'Image entière']], when: function (d) { return ['top', 'left', 'right', 'background'].indexOf(d.image.position) !== -1; } },
                    { type: 'range', device: true, key: 'image.inline_width', label: 'Largeur du logo', unitKey: 'image.inline_width_unit', units: {
                        px: { min: 24, max: 600, step: 1, def: 120 }, '%': { min: 5, max: 100, step: 1, def: 30 } },
                        help: '% = part de la largeur du popup.', when: imgPos('inline') },
                    { type: 'range', device: true, key: 'image.inline_height', label: 'Hauteur du logo', unitKey: 'image.inline_height_unit', units: {
                        px: { min: 0, max: 600, step: 1, def: 0 }, '%': { min: 0, max: 100, step: 1, def: 0 } },
                        help: '0 = automatique (garde les proportions).', when: imgPos('inline') },
                    { type: 'range', key: 'image.radius', label: 'Arrondi', min: 0, max: 300, unit: 'px', when: function (d) { return d.image.position === 'inline'; } },
                    { type: 'toggle', key: 'image.hide_mobile', label: 'Masquer sur mobile', when: function (d) { return d.image.position !== 'none'; } }
                ] }
            ]
        },
        {
            id: 'close', label: 'Bouton X', icon: 'dashicons-dismiss', title: 'Bouton de fermeture', intro: 'Position, forme, couleurs, taille et comportement.',
            groups: [
                { title: 'Affichage', fields: [
                    { type: 'toggle', key: 'close.show', label: 'Afficher le bouton X' },
                    { type: 'range', key: 'close.delay', label: 'Apparition retardée', min: 0, max: 60, unit: 's', help: '0 = visible immédiatement.', when: function (d) { return d.close.show; } },
                    { type: 'toggle', key: 'close.esc', label: 'Fermer avec la touche Échap' }
                ] },
                { title: 'Position', when: function (d) { return d.close.show; }, fields: [
                    { type: 'cards', key: 'close.position', cols: 3, options: [
                        ['inside-left', 'Intérieur gauche', SCHEM['x-inside-left']], ['inside-right', 'Intérieur droite', SCHEM['x-inside-right']], ['corner-right', 'Coin droit', SCHEM['x-corner-right']],
                        ['outside-left', 'Extérieur gauche', SCHEM['x-outside-left']], ['outside-right', 'Extérieur droite', SCHEM['x-outside-right']], ['corner-left', 'Coin gauche', SCHEM['x-corner-left']]
                    ] },
                    { type: 'range', key: 'close.offset', label: 'Décalage', min: 0, max: 60, unit: 'px' }
                ] },
                { title: 'Forme & icône', when: function (d) { return d.close.show; }, fields: [
                    { type: 'segmented', key: 'close.shape', label: 'Forme', options: [['circle', 'Rond'], ['rounded', 'Arrondi'], ['square', 'Carré'], ['none', 'Sans fond']] },
                    { type: 'segmented', key: 'close.icon', label: 'Icône', options: [['x', X_ICONS.x], ['x-thin', X_ICONS['x-thin']], ['x-bold', X_ICONS['x-bold']], ['text', X_ICONS.text]] },
                    { type: 'text', key: 'close.label', label: 'Texte / libellé accessible' },
                    { type: 'range', key: 'close.size', label: 'Taille du bouton', min: 16, max: 80, unit: 'px' },
                    { type: 'range', key: 'close.icon_size', label: 'Taille de l’icône', min: 8, max: 48, unit: 'px' }
                ] },
                { title: 'Couleurs', when: function (d) { return d.close.show; }, fields: [
                    { type: 'color', key: 'close.color', label: 'Icône' },
                    { type: 'color', key: 'close.bg', label: 'Fond', transparent: true, when: function (d) { return d.close.shape !== 'none'; } },
                    { type: 'color', key: 'close.hover_color', label: 'Icône au survol' },
                    { type: 'color', key: 'close.hover_bg', label: 'Fond au survol', transparent: true, when: function (d) { return d.close.shape !== 'none'; } },
                    { type: 'range', key: 'close.border_width', label: 'Bordure', min: 0, max: 6, unit: 'px' },
                    { type: 'color', key: 'close.border_color', label: 'Couleur de bordure', when: function (d) { return d.close.border_width > 0; } }
                ] }
            ]
        },
        {
            id: 'buttons', content: true, label: 'Boutons', icon: 'dashicons-button', title: 'Boutons d’action', intro: 'Textes, liens, couleurs, typographie et effets.',
            groups: [
                // Each button has its own style. The secondary one can also follow a preset based on the main button.
                { title: 'Bouton principal', when: builder, fields: buttonFields('primary').concat(buttonStyleFields('button', 'btn', function (d) { return d.buttons.primary_show; })) },
                { title: 'Bouton secondaire', when: builder, fields: buttonFields('secondary').concat([
                    { type: 'segmented', key: 'button.secondary_style', label: 'Style', wrap: true, when: function (d) { return d.buttons.secondary_show; },
                        options: [['custom', 'Personnalisé'], ['outline', 'Contour'], ['soft', 'Doux'], ['ghost', 'Discret'], ['link', 'Lien']],
                        help: 'Personnalisé : couleurs, bordure, texte et effets propres à ce bouton. Les autres styles suivent les couleurs du bouton principal.' }
                ]).concat(buttonStyleFields('button2', 'btn2', function (d) { return d.buttons.secondary_show && d.button.secondary_style === 'custom'; })) },
                { title: 'Disposition', when: builder, fields: [
                    { type: 'segmented', deviceChoice: true, key: 'buttons.layout', label: 'Agencement', options: [['inline', 'Côte à côte'], ['stacked', 'Empilés']] },
                    { type: 'segmented', deviceChoice: true, boolDesktop: true, key: 'buttons.full_width', label: 'Pleine largeur', options: [['no', 'Non'], ['yes', 'Oui']] },
                    { type: 'segmented', deviceChoice: true, key: 'button.align', label: 'Position', options: [['inherit', 'Auto'], ['left', 'Gauche'], ['center', 'Centre'], ['right', 'Droite']], help: 'Auto : suit l’alignement du contenu.' }
                ] },
                { title: 'Boutons', when: function (d) { return !builder(d); }, fields: [
                    { type: 'note', html: 'Le contenu provient de l’éditeur WordPress : ajoutez-y vos textes et vos boutons.' }
                ] }
            ]
        },
        {
            id: 'elements', label: 'Position', icon: 'dashicons-move', title: 'Position des éléments', intro: 'Ordre, alignement et position verticale des éléments dans le cadre.',
            groups: [
                { title: 'Position verticale', fields: [
                    { type: 'segmented', deviceChoice: true, key: 'elements.valign', label: 'Placer le contenu', options: [['top', 'En haut'], ['center', 'Au milieu'], ['bottom', 'En bas']],
                        help: 'Visible quand le cadre est plus haut que son contenu (hauteur fixe, plein écran, image sur le côté).' }
                ] },
                { title: 'Ordre des éléments', when: builder, fields: [
                    { type: 'order', deviceChoice: true, key: 'elements.order', label: 'Du haut vers le bas', items: ELEMENT_LABELS, help: 'Chaque appareil peut avoir son ordre (choisissez l’appareil en haut de l’aperçu). Sans réglage, la tablette suit l’ordinateur et le mobile suit la tablette.' }
                ] },
                { title: 'Alignement horizontal', when: builder, fields: [
                    { type: 'note', html: 'Auto : suit l’alignement général du cadre (Cadre › Texte).<br>Chaque appareil a son propre alignement : choisissez Ordinateur, Tablette ou Mobile en haut de l’aperçu. Tant qu’il n’est pas réglé, la tablette reprend le choix de l’ordinateur et le mobile celui de la tablette.', when: function (d) { return d.layout.mode !== 'bar'; } },
                    { type: 'note', html: 'En mode barre, les éléments sont alignés sur une ligne : l’alignement par élément ne s’applique pas.', when: function (d) { return d.layout.mode === 'bar'; } },
                    alignField('logo', 'Logo / image en ligne'),
                    alignField('badge', 'Badge'),
                    alignField('title', 'Titre'),
                    alignField('text', 'Texte'),
                    { type: 'segmented', deviceChoice: true, key: 'button.align', label: 'Boutons', options: ALIGN_OPTIONS, when: notBar },
                    alignField('footnote', 'Petite mention')
                ] }
            ]
        }
    ];

    function notBar(d) { return d.layout.mode !== 'bar'; }

    function alignField(name, label) {
        return { type: 'segmented', deviceChoice: true, key: 'elements.' + name + '_align', label: label, options: ALIGN_OPTIONS, when: notBar };
    }

    /**
     * Style fields of one button: sec = "button" (main button) or "button2" (custom secondary button),
     * tabId = its own Normal / Survol / Texte tabs, shown = when the fields apply.
     */
    function buttonStyleFields(sec, tabId, shown) {
        var B = function (d) { return d[sec] || {}; };
        var on = function (more) { return function (d) { return shown(d) && (!more || more(d)); }; };
        var t = function (name) { return tabId + ':' + name; };
        return [
            { type: 'tabs', id: tabId, when: on(), options: [['normal', 'Normal'], ['hover', 'Survol'], ['text', 'Texte & taille']] },
            // Normal
            { type: 'color', tab: t('normal'), when: on(), key: sec + '.bg', label: 'Fond', transparent: true },
            { type: 'color', tab: t('normal'), when: on(), key: sec + '.color', label: 'Texte' },
            { type: 'range', tab: t('normal'), when: on(), key: sec + '.border_width', label: 'Bordure', min: 0, max: 6, unit: 'px' },
            { type: 'segmented', tab: t('normal'), key: sec + '.border_style', label: 'Style de bordure', options: BORDER_STYLES, when: on(function (d) { return B(d).border_width > 0; }) },
            { type: 'color', tab: t('normal'), key: sec + '.border_color', label: 'Couleur de bordure', when: on(function (d) { return B(d).border_width > 0; }) },
            { type: 'range', tab: t('normal'), when: on(), key: sec + '.radius', label: 'Arrondi', min: 0, max: 60, unit: 'px' },
            { type: 'segmented', tab: t('normal'), when: on(), key: sec + '.shadow', label: 'Ombre', options: [['none', 'Aucune'], ['soft', 'Légère'], ['medium', 'Moyenne'], ['strong', 'Forte']] },
            { type: 'segmented', tab: t('normal'), when: on(), key: sec + '.idle_effect', label: 'Effet permanent', wrap: true, options: [['none', 'Aucun'], ['pulse', 'Pulsation'], ['glow', 'Lueur'], ['shake', 'Secousse'], ['bounce', 'Rebond'], ['wobble', 'Balancement']] },
            // Hover
            { type: 'color', tab: t('hover'), when: on(), key: sec + '.hover_bg', label: 'Fond', transparent: true },
            { type: 'color', tab: t('hover'), when: on(), key: sec + '.hover_color', label: 'Texte' },
            { type: 'toggle', tab: t('hover'), when: on(), key: sec + '.hover_border_custom', label: 'Épaisseur de bordure différente' },
            { type: 'range', tab: t('hover'), key: sec + '.hover_border_width', label: 'Bordure', min: 0, max: 6, unit: 'px', when: on(function (d) { return B(d).hover_border_custom; }) },
            { type: 'color', tab: t('hover'), key: sec + '.hover_border_color', label: 'Couleur de bordure', fallback: sec + '.border_color', help: 'Vide = même couleur qu’en normal.',
                when: on(function (d) { return B(d).hover_border_custom ? B(d).hover_border_width > 0 : B(d).border_width > 0; }) },
            { type: 'range', tab: t('hover'), when: on(), key: sec + '.hover_x', label: 'Déplacement horizontal', min: -20, max: 20, unit: 'px' },
            { type: 'range', tab: t('hover'), when: on(), key: sec + '.hover_y', label: 'Déplacement vertical', min: -20, max: 20, unit: 'px' },
            { type: 'segmented', tab: t('hover'), when: on(), key: sec + '.effect', label: 'Effet au survol', wrap: true, options: [['none', 'Aucun'], ['lift', 'Élévation'], ['grow', 'Agrandir'], ['shrink', 'Réduire'], ['shadow', 'Ombre'], ['glow', 'Lueur'], ['shine', 'Reflet']] },
            { type: 'range', tab: t('hover'), when: on(), key: sec + '.duration', label: 'Durée de la transition', min: 0, max: 1000, step: 50, unit: 'ms' },
            // Text & size
            { type: 'select', tab: t('text'), when: on(), key: sec + '.font', label: 'Police', options: fontOptions },
            { type: 'range', tab: t('text'), when: on(), key: sec + '.font_size', label: 'Taille', min: 10, max: 32, unit: 'px' },
            { type: 'select', tab: t('text'), when: on(), key: sec + '.font_weight', label: 'Graisse', options: WEIGHTS },
            { type: 'segmented', tab: t('text'), when: on(), key: sec + '.transform', label: 'Casse', options: [['none', 'Aa'], ['uppercase', 'AA'], ['capitalize', 'Aa Bb']] },
            { type: 'range', tab: t('text'), when: on(), key: sec + '.letter_spacing', label: 'Espacement des lettres', min: 0, max: 10, unit: '' },
            { type: 'range', tab: t('text'), when: on(), key: sec + '.padding_y', label: 'Hauteur (marge verticale)', min: 4, max: 40, unit: 'px' },
            { type: 'range', tab: t('text'), when: on(), key: sec + '.padding_x', label: 'Largeur (marge horizontale)', min: 8, max: 80, unit: 'px' }
        ];
    }

    function buttonFields(kind) {
        var k = 'buttons.' + kind + '_';
        var shown = function (d) { return d.buttons[kind + '_show']; };
        return [
            { type: 'toggle', key: k + 'show', label: 'Afficher ce bouton' },
            { type: 'text', key: k + 'text', label: 'Texte', when: shown },
            { type: 'select', key: k + 'action', label: 'Action au clic', when: shown, options: [['link', 'Ouvrir un lien'], ['close', 'Fermer le popup'], ['age_confirm', 'Confirmer l’âge']] },
            { type: 'text', key: k + 'url', label: 'Lien (URL)', placeholder: 'https://', when: function (d) { return shown(d) && d.buttons[kind + '_action'] === 'link'; } },
            { type: 'toggle', key: k + 'new_tab', label: 'Ouvrir dans un nouvel onglet', when: function (d) { return shown(d) && d.buttons[kind + '_action'] === 'link'; } }
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  State changes & history                                            */
    /* ------------------------------------------------------------------ */

    function change(key, value) {
        if (get(state.design, key) === value) return;
        var now = Date.now();
        if (lastPush.key !== key || now - lastPush.t > 800) {
            pushHistory();
        }
        lastPush = { key: key, t: now };
        set(state.design, key, value);
        afterChange();
    }

    function pushHistory() {
        undoStack.push(JSON.stringify({ design: state.design, mode: state.mode }));
        if (undoStack.length > 80) undoStack.shift();
        redoStack = [];
    }

    function restore(snapshot) {
        var s = JSON.parse(snapshot);
        state.design = s.design;
        state.mode = s.mode;
        lastPush = { key: null, t: 0 };
        afterChange();
        renderPanel();
        renderTop();
    }

    function undo() {
        if (!undoStack.length) return;
        redoStack.push(JSON.stringify({ design: state.design, mode: state.mode }));
        restore(undoStack.pop());
    }

    function redo() {
        if (!redoStack.length) return;
        undoStack.push(JSON.stringify({ design: state.design, mode: state.mode }));
        restore(redoStack.pop());
    }

    function afterChange() {
        setDirty(true);
        schedulePreview();
        refreshConditions();
        updateHistoryButtons();
    }

    function setDirty(v) {
        state.dirty = v;
        $app.find('[data-save]').toggleClass('is-dirty', v).find('.bapd-save__label').text(state.saving ? 'Enregistrement…' : (v ? 'Enregistrer' : 'Enregistré'));
    }

    function updateHistoryButtons() {
        $app.find('[data-undo]').prop('disabled', !undoStack.length);
        $app.find('[data-redo]').prop('disabled', !redoStack.length);
    }

    function applyDesign(design, message) {
        pushHistory();
        state.design = UI.merge(design);
        if (state.target === 'popup') state.mode = 'custom';
        lastPush = { key: null, t: 0 };
        afterChange();
        renderPanel();
        renderTop();
        replay();
        if (message) UI.toast(message);
    }

    /* ------------------------------------------------------------------ */
    /*  Layout                                                             */
    /* ------------------------------------------------------------------ */

    function build() {
        $app = $('#bap-designer').empty().addClass('is-ready');

        var title = state.target === 'site'
            ? '<div class="bapd-title"><span class="bapd-title__eyebrow">Design du site</span><strong>' + esc(D.site || '') + '</strong></div>'
            : '<div class="bapd-title"><span class="bapd-title__eyebrow">Popup' + (D.status ? ' · ' + esc(D.status) : '') + '</span>' +
              '<input type="text" class="bapd-title__input" data-title value="' + esc(state.title) + '" aria-label="Nom du popup"></div>';

        var devices = '';
        $.each(DEVICES, function (key, dev) {
            devices += '<button type="button" class="bapd-icon" data-device="' + key + '" title="' + dev.label + '"><span class="dashicons ' + dev.icon + '"></span></button>';
        });

        $app.append(
            '<header class="bapd-top">' +
                '<a class="bapd-back" href="' + esc(A.urls.dashboard) + '" title="Retour au tableau de bord"><span class="dashicons dashicons-arrow-left-alt2"></span></a>' +
                title +
                '<div class="bapd-devices">' + devices + '</div>' +
                '<div class="bapd-top__actions">' +
                    '<button type="button" class="bapd-icon" data-undo title="Annuler (Ctrl+Z)" disabled><span class="dashicons dashicons-undo"></span></button>' +
                    '<button type="button" class="bapd-icon" data-redo title="Rétablir (Ctrl+Maj+Z)" disabled><span class="dashicons dashicons-redo"></span></button>' +
                    '<button type="button" class="bapd-icon" data-replay title="Rejouer l’animation"><span class="dashicons dashicons-controls-repeat"></span></button>' +
                    '<div class="bapd-menu">' +
                        '<button type="button" class="bapd-icon" data-menu title="Plus d’options"><span class="dashicons dashicons-ellipsis"></span></button>' +
                        '<div class="bapd-menu__list" hidden>' +
                            '<button type="button" data-save-preset><span class="dashicons dashicons-star-filled"></span>Enregistrer dans « Mes designs »</button>' +
                            '<button type="button" data-export><span class="dashicons dashicons-download"></span>Exporter ce design (JSON)</button>' +
                            '<label><span class="dashicons dashicons-upload"></span>Importer un design…<input type="file" accept="application/json,.json" data-import hidden></label>' +
                            (state.target === 'popup' && D.settings && UI.openSettingsModal
                                ? '<button type="button" data-popup-settings><span class="dashicons dashicons-admin-settings"></span>Réglages d’affichage du popup</button>'
                                : (state.target === 'popup' && D.editUrl ? '<a href="' + esc(D.editUrl) + '"><span class="dashicons dashicons-admin-settings"></span>Réglages d’affichage du popup</a>' : '')) +
                            '<button type="button" data-reset class="is-danger"><span class="dashicons dashicons-image-rotate"></span>Réinitialiser le design</button>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" class="bap-btn-ui bap-btn-ui--primary bapd-save" data-save><span class="dashicons dashicons-saved"></span><span class="bapd-save__label">Enregistré</span></button>' +
                '</div>' +
            '</header>' +
            '<div class="bapd-main">' +
                '<nav class="bapd-rail" aria-label="Sections"></nav>' +
                '<aside class="bapd-panel"><div class="bapd-panel__head"></div><div class="bapd-panel__body"></div></aside>' +
                '<main class="bapd-stage-wrap"><div class="bapd-stage"><div class="bapd-stage__inner"></div></div>' +
                    '<div class="bapd-stage-hint"><span class="dashicons dashicons-info-outline"></span>Cliquez sur un élément de l’aperçu pour le modifier.</div>' +
                '</main>' +
            '</div>'
        );

        var $rail = $app.find('.bapd-rail');
        PANELS.forEach(function (p) {
            $rail.append('<button type="button" data-panel="' + p.id + '"><span class="dashicons ' + p.icon + '"></span><span>' + p.label + '</span></button>');
        });

        $panelBody = $app.find('.bapd-panel__body');
        $stage = $app.find('.bapd-stage');
        $stageInner = $app.find('.bapd-stage__inner');


        if (isLocked() && state.siteDesign && !panelById(state.panel).content && state.panel !== 'templates') {
            state.panel = 'content';
        }

        bindTop();
        bindStage();
        renderTop();
        renderPanel();
        renderPreview();
        setDevice(state.device);
        setDirty(false);
        updateHistoryButtons();

        if (state.target === 'site' && D.isNew) {
            UI.toast('Choisissez un modèle pour démarrer le design de ce site.', 'info');
        }
    }

    function renderTop() {
        $app.find('[data-panel]').removeClass('is-active').filter('[data-panel="' + state.panel + '"]').addClass('is-active');

        // When following the site design, only content panels stay available.
        var locked = isLocked() && !!state.siteDesign;
        PANELS.forEach(function (p) {
            $app.find('.bapd-rail [data-panel="' + p.id + '"]').toggleClass('is-hidden', locked && !p.content && p.id !== 'templates');
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Panels                                                             */
    /* ------------------------------------------------------------------ */

    function renderPanel() {
        var panel = PANELS.filter(function (p) { return p.id === state.panel; })[0] || PANELS[0];
        $app.find('[data-panel]').removeClass('is-active').filter('[data-panel="' + panel.id + '"]').addClass('is-active');
        $app.find('.bapd-panel__head').html('<h2>' + esc(panel.title) + '</h2><p>' + esc(panel.intro) + '</p>');
        $panelBody.empty().scrollTop(0);

        var locked = isLocked();

        if (locked && panel.id !== 'templates' && (!state.siteDesign || !panel.content)) {
            $panelBody.append(lockedNotice());
            return;
        }

        if (panel.id === 'templates') {
            renderTemplatesPanel();
            return;
        }

        if (locked) {
            $panelBody.append(
                '<div class="bapd-locked bapd-locked--compact"><span class="dashicons dashicons-admin-appearance"></span>' +
                '<p>Le style suit le <strong>design du site</strong>. Ici, vous modifiez uniquement le contenu propre à ce popup.</p>' +
                '<button type="button" class="bap-btn-ui bap-btn-ui--ghost bap-btn-ui--sm" data-mode="custom">Personnaliser le style</button></div>'
            );
        }

        var shown = 0;
        panel.groups.forEach(function (g) {
            var fields = g.fields.filter(function (f) {
                return !locked || (f.key ? isPopupKey(f.key) : f.type === 'note');
            });
            if (!fields.length || (locked && !fields.some(function (f) { return f.key; }))) return;

            var $g = $('<section class="bapd-group"></section>');
            if (g.when) $g.data('when', g.when);
            var $head = $('<button type="button" class="bapd-group__head" aria-expanded="true"><span></span><span class="dashicons dashicons-arrow-down-alt2"></span></button>');
            $head.find('span').first().text(g.title);
            var $body = $('<div class="bapd-group__body"></div>');
            fields.forEach(function (f) { $body.append(field(f)); });
            $g.append($head, $body).appendTo($panelBody);
            if (shown++ > 2 && !locked) collapse($g, true);
        });
        refreshConditions();
    }

    function collapse($g, collapsed) {
        $g.toggleClass('is-collapsed', collapsed).find('.bapd-group__head').attr('aria-expanded', String(!collapsed));
    }

    function lockedNotice() {
        var hasSite = !!state.siteDesign;
        return $(
            '<div class="bapd-locked">' +
                '<span class="dashicons dashicons-lock"></span>' +
                '<h3>Ce popup suit le design du site</h3>' +
                '<p>' + (hasSite
                    ? 'Toute modification du design du site s’appliquera aussi à ce popup. Pour lui donner un style unique, personnalisez-le.'
                    : 'Aucun design de site n’est encore défini : ce popup utilise l’affichage classique sur votre site.') + '</p>' +
                '<button type="button" class="bap-btn-ui bap-btn-ui--primary" data-mode="custom">Personnaliser ce popup</button>' +
                '<a class="bap-btn-ui bap-btn-ui--ghost" href="' + esc(A.urls.siteDesign) + '">Modifier le design du site</a>' +
            '</div>'
        );
    }

    function refreshConditions() {
        var d = previewDesign();
        $panelBody.find('.bapd-group, .bapd-field').each(function () {
            var when = $(this).data('when');
            var tab = $(this).data('tab');
            var hidden = (when && !when(d)) || (tab && state.tabs[tab.split(':')[0]] !== tab.split(':')[1]);
            if (when || tab) $(this).toggleClass('is-hidden', !!hidden);
        });
        previewHoverState();
    }

    /** While the "Survol" tab of the button style is open, the preview shows the buttons in their hover state. */
    function previewHoverState() {
        if (!$stageInner) return;
        var onButtons = state.panel === 'buttons';
        var customSecondary = state.design.button && state.design.button.secondary_style === 'custom';
        $stageInner.find('.bap-btn').each(function () {
            var secondary = $(this).hasClass('bap-btn-secondary');
            var tab = secondary && customSecondary ? state.tabs.btn2 : state.tabs.btn;
            $(this).toggleClass('is-hover', onButtons && tab === 'hover');
        });
    }

    /* Field factory ------------------------------------------------------ */

    function field(f) {
        var $f = $('<div class="bapd-field"></div>').addClass('bapd-field--' + f.type);
        if (f.when) $f.data('when', f.when);
        if (f.tab) $f.data('tab', f.tab);
        var value = f.key ? get(state.design, f.key) : null;
        var label = f.label ? '<label class="bapd-label">' + esc(f.label) + '</label>' : '';

        switch (f.type) {
            case 'range': {
                // Sizes with a px / % switch: f.units = { px: {min, max, step, def}, '%': {...} }, f.unitKey = where the unit is stored.
                var src = f;
                var unitHtml = '<em>' + (f.unit || '') + '</em>';
                var cur;

                // Per-device sizes (frame, image): edit the "_t" (tablet) / "_m" (mobile) variant of the key for the device
                // shown in the preview. Until it is set, the variant shows the inherited value.
                var devSize = null;
                if (f.device) {
                    var sfx = { desktop: '', tablet: '_t', mobile: '_m' }[state.device] || '';
                    devSize = R.deviceSize(state.design, f.key, state.device);
                    f = $.extend({}, f, { key: f.key + sfx, unitKey: f.key + sfx + '_unit' });
                    value = devSize.value;
                    cur = devSize.unit === '%' ? '%' : 'px';
                    label = '<label class="bapd-label">' + esc(src.label) +
                        ' <span class="bapd-dev-tag" title="Réglage pour cet appareil">' + esc(DEVICES[state.device].label) + '</span></label>';
                    if (sfx && devSize.set) {
                        label += '<button type="button" class="bapd-dev-reset" data-dev-reset title="Revenir à la taille par défaut de cet appareil">↺</button>';
                    }
                    label = '<span class="bapd-dev-label">' + label + '</span>';
                }
                // First change on a device that inherits its size: store the inherited unit with the value.
                var setValue = function (v) {
                    if (devSize && !devSize.set) {
                        set(state.design, f.unitKey, cur);
                        devSize.set = true;
                    }
                    change(f.key, v);
                };

                if (f.unitKey) {
                    cur = cur || (get(state.design, f.unitKey) === '%' ? '%' : 'px');
                    f = $.extend({}, f, f.units[cur]);
                    unitHtml = '<span class="bapd-unit" role="radiogroup">' + ['px', '%'].map(function (u) {
                        return '<button type="button" data-unit="' + u + '" class="' + (u === cur ? 'is-active' : '') + '" aria-checked="' + (u === cur) + '">' + u + '</button>';
                    }).join('') + '</span>';
                }
                $f.html(
                    '<div class="bapd-row">' + label +
                    '<span class="bapd-num"><input type="number" min="' + f.min + '" max="' + f.max + '" step="' + (f.step || 1) + '" value="' + value + '">' + unitHtml + '</span></div>' +
                    '<input type="range" class="bapd-range" min="' + f.min + '" max="' + f.max + '" step="' + (f.step || 1) + '" value="' + value + '">'
                );
                if (f.unitKey) {
                    $f.on('click', '[data-dev-reset]', function () {
                        pushHistory();
                        lastPush = { key: null, t: 0 };
                        set(state.design, f.key, -1);
                        afterChange();
                        $f.replaceWith(field(src));
                        refreshConditions();
                    });
                    $f.on('click', '[data-unit]', function () {
                        var u = $(this).data('unit');
                        if (u === cur) return;
                        // Switching unit: start from a sensible value for the new unit.
                        pushHistory();
                        lastPush = { key: null, t: 0 };
                        set(state.design, f.unitKey, u);
                        set(state.design, f.key, src.units[u].def);
                        afterChange();
                        $f.replaceWith(field(src));
                        refreshConditions();
                    });
                }
                var $r = $f.find('.bapd-range'), $n = $f.find('input[type=number]');
                var paint = function (v) { $r.css('--p', ((v - f.min) / (f.max - f.min) * 100) + '%'); };
                paint(value);
                $r.on('input', function () { var v = parseInt(this.value, 10); $n.val(v); paint(v); setValue(v); });
                $n.on('change', function () {
                    var v = Math.max(f.min, Math.min(f.max, parseInt(this.value, 10) || 0));
                    this.value = v; $r.val(v); paint(v); setValue(v);
                });
                break;
            }
            case 'color': {
                var isT = value === 'transparent';
                var swatch = isT ? '#ffffff' : (value || (f.fallback ? get(state.design, f.fallback) : '') || '#000000');
                if (swatch === 'transparent') swatch = '#ffffff';
                $f.html(
                    '<div class="bapd-row">' + label +
                    '<span class="bapd-color' + (isT ? ' is-transparent' : '') + '">' +
                        '<input type="color" value="' + esc(swatch) + '" aria-label="' + esc(f.label || '') + '">' +
                        '<input type="text" class="bapd-hex" value="' + esc(value) + '" maxlength="11" spellcheck="false"' + (f.fallback ? ' placeholder="Auto"' : '') + '>' +
                        (f.transparent ? '<button type="button" class="bapd-transparent" title="Transparent">∅</button>' : '') +
                    '</span></div>'
                );
                var $c = $f.find('input[type=color]'), $h = $f.find('.bapd-hex'), $wrap = $f.find('.bapd-color');
                $c.on('input', function () { $h.val(this.value); $wrap.removeClass('is-transparent'); change(f.key, this.value); });
                $h.on('change', function () {
                    var v = $.trim(this.value).toLowerCase();
                    if (v === 'transparent' && f.transparent) { $wrap.addClass('is-transparent'); change(f.key, v); return; }
                    if (v === '' && f.fallback) { $c.val(get(state.design, f.fallback) || '#000000'); $wrap.removeClass('is-transparent'); change(f.key, ''); return; }
                    if (/^[0-9a-f]{3}([0-9a-f]{3})?$/.test(v)) v = '#' + v;
                    if (/^#[0-9a-f]{3}([0-9a-f]{3})?$/.test(v)) {
                        if (v.length === 4) v = '#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3];
                        $c.val(v); this.value = v; $wrap.removeClass('is-transparent'); change(f.key, v);
                    } else {
                        this.value = get(state.design, f.key);
                    }
                });
                $f.find('.bapd-transparent').on('click', function () { $h.val('transparent'); $wrap.addClass('is-transparent'); change(f.key, 'transparent'); });
                break;
            }
            case 'select': {
                var opts = typeof f.options === 'function' ? f.options() : f.options;
                var html = '<select class="bapd-select">';
                opts.forEach(function (o) { html += '<option value="' + esc(o[0]) + '"' + (String(o[0]) === String(value) ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; });
                $f.html(label + html + '</select>');
                $f.find('select').on('change', function () {
                    change(f.key, this.value);
                    if (f.key.indexOf('font') !== -1) UI.loadFonts(state.design);
                    if (f.key === 'layout.animation') replay();
                });
                break;
            }
            case 'segmented': {
                // Per-device choice (alignments): edit the "_t" / "_m" variant for the device shown in the preview.
                // '' = same as the larger screen; until set, the inherited choice is shown.
                if (f.deviceChoice) {
                    var srcSeg = f;
                    var csfx = { desktop: '', tablet: '_t', mobile: '_m' }[state.device] || '';
                    var choice = R.deviceChoice(state.design, f.key, state.device);
                    f = $.extend({}, f, { key: f.key + csfx });
                    value = choice.value;
                    label = '<span class="bapd-dev-label"><label class="bapd-label">' + esc(srcSeg.label) +
                        ' <span class="bapd-dev-tag" title="Réglage pour cet appareil">' + esc(DEVICES[state.device].label) + '</span></label>' +
                        (csfx && choice.set ? '<button type="button" class="bapd-dev-reset" data-choice-reset title="Revenir au choix de l’écran plus grand">↺</button>' : '') +
                        '</span>';
                    $f.on('click', '[data-choice-reset]', function () {
                        pushHistory();
                        lastPush = { key: null, t: 0 };
                        set(state.design, f.key, '');
                        afterChange();
                        $f.replaceWith(field(srcSeg));
                        refreshConditions();
                    });
                }
                var seg = '<div class="bapd-seg' + (f.wrap ? ' bapd-seg--wrap' : '') + '" role="radiogroup">';
                f.options.forEach(function (o) {
                    seg += '<button type="button" role="radio" data-v="' + esc(o[0]) + '" aria-checked="' + (o[0] === value) + '" class="' + (o[0] === value ? 'is-active' : '') + '">' + o[1] + '</button>';
                });
                $f.html(label + seg + '</div>');
                $f.on('click', '.bapd-seg button', function () {
                    $f.find('.bapd-seg button').removeClass('is-active').attr('aria-checked', 'false');
                    $(this).addClass('is-active').attr('aria-checked', 'true');
                    var segV = $(this).data('v');
                    // Yes / no stored as a boolean on desktop, as 'yes' / 'no' on tablet / mobile.
                    if (f.boolDesktop && !/_[tm]$/.test(f.key)) segV = segV === 'yes';
                    change(f.key, segV);
                });
                break;
            }
            case 'order': {
                // Reorderable list stored as "a,b,c". Items missing from the value keep their default place at the end.
                // f.deviceChoice: edit the "_t" / "_m" variant for the device shown in the preview ('' = same as the larger screen).
                var srcOrd = f;
                if (f.deviceChoice) {
                    var ordSfx = { desktop: '', tablet: '_t', mobile: '_m' }[state.device] || '';
                    var ordChoice = R.deviceChoice(state.design, f.key, state.device);
                    f = $.extend({}, f, { key: f.key + ordSfx });
                    value = ordChoice.value;
                    label = '<span class="bapd-dev-label"><label class="bapd-label">' + esc(srcOrd.label) +
                        ' <span class="bapd-dev-tag" title="Réglage pour cet appareil">' + esc(DEVICES[state.device].label) + '</span></label>' +
                        (ordSfx && ordChoice.set ? '<button type="button" class="bapd-dev-reset" data-order-reset title="Revenir à l’ordre de l’écran plus grand">↺</button>' : '') +
                        '</span>';
                    $f.on('click', '[data-order-reset]', function () {
                        pushHistory();
                        lastPush = { key: null, t: 0 };
                        set(state.design, f.key, '');
                        afterChange();
                        $f.replaceWith(field(srcOrd));
                        refreshConditions();
                    });
                }
                var names = f.items.map(function (it) { return it[0]; });
                var list = String(value || '').split(',').filter(function (n, i, all) {
                    return names.indexOf(n) !== -1 && all.indexOf(n) === i;
                });
                names.forEach(function (n) { if (list.indexOf(n) === -1) list.push(n); });
                var dd = previewDesign();
                var rows = '<ol class="bapd-order">';
                list.forEach(function (n, i) {
                    var it = f.items[names.indexOf(n)];
                    var off = it[2] && !it[2](dd);
                    rows += '<li class="' + (off ? 'is-off' : '') + '"><span class="bapd-order__label">' + esc(it[1]) +
                        (off ? ' <small>(masqué)</small>' : '') + '</span>' +
                        '<button type="button" class="bapd-icon" data-move="-1" data-i="' + i + '" title="Monter"' + (i === 0 ? ' disabled' : '') + '><span class="dashicons dashicons-arrow-up-alt2"></span></button>' +
                        '<button type="button" class="bapd-icon" data-move="1" data-i="' + i + '" title="Descendre"' + (i === list.length - 1 ? ' disabled' : '') + '><span class="dashicons dashicons-arrow-down-alt2"></span></button></li>';
                });
                $f.html(label + rows + '</ol>');
                $f.on('click', '[data-move]', function () {
                    var i = parseInt($(this).data('i'), 10), j = i + parseInt($(this).data('move'), 10);
                    if (j < 0 || j >= list.length) return;
                    var next = list.slice();
                    next[i] = list[j]; next[j] = list[i];
                    lastPush = { key: null, t: 0 }; // each move is its own undo step
                    change(f.key, next.join(','));
                    var $new = field(srcOrd);
                    $f.replaceWith($new);
                    $new.find('[data-i="' + j + '"][data-move="' + $(this).data('move') + '"]').trigger('focus');
                });
                break;
            }
            case 'tabs': {
                // UI-only switch (e.g. Normal / Survol): shows the fields whose `tab` is "<id>:<value>".
                var curTab = state.tabs[f.id] || f.options[0][0];
                var tabs = '<div class="bapd-seg bapd-tabs' + (f.wrap ? ' bapd-seg--wrap' : '') + '" role="tablist">';
                f.options.forEach(function (o) {
                    tabs += '<button type="button" role="tab" data-v="' + esc(o[0]) + '" aria-selected="' + (o[0] === curTab) + '" class="' + (o[0] === curTab ? 'is-active' : '') + '">' + esc(o[1]) + '</button>';
                });
                $f.html(tabs + '</div>');
                $f.on('click', 'button', function () {
                    $f.find('button').removeClass('is-active').attr('aria-selected', 'false');
                    $(this).addClass('is-active').attr('aria-selected', 'true');
                    state.tabs[f.id] = String($(this).data('v'));
                    refreshConditions();
                });
                break;
            }
            case 'cards': {
                var cards = '<div class="bapd-cards" style="--cols:' + (f.cols || 3) + '">';
                f.options.forEach(function (o) {
                    cards += '<button type="button" data-v="' + esc(o[0]) + '" class="' + (o[0] === value ? 'is-active' : '') + '">' + o[2] + '<span>' + esc(o[1]) + '</span></button>';
                });
                $f.html(label + cards + '</div>');
                $f.on('click', 'button', function () {
                    $f.find('button').removeClass('is-active');
                    $(this).addClass('is-active');
                    var v = $(this).data('v');
                    change(f.key, v);
                    if (f.key === 'layout.mode') onModeChange(v);
                });
                break;
            }
            case 'position': {
                var cells = ['top-left', 'top', 'top-right', '', 'center', '', 'bottom-left', 'bottom', 'bottom-right'];
                var grid = '<div class="bapd-pos">';
                cells.forEach(function (c) {
                    grid += c ? '<button type="button" data-v="' + c + '" class="' + (c === value ? 'is-active' : '') + '" title="' + c + '"><i></i></button>' : '<span></span>';
                });
                $f.html(label + grid + '</div><p class="bapd-help bapd-pos-help"></p>');
                var help = function () {
                    var m = state.design.layout.mode;
                    $f.find('.bapd-pos-help').text(m === 'bar' ? 'Barre : seule la ligne du haut ou du bas compte.' : (m === 'slidein' && state.design.layout.position === 'center' ? 'Un slide-in centré est placé en bas à droite.' : ''));
                };
                help();
                $f.on('click', 'button', function () {
                    $f.find('button').removeClass('is-active');
                    $(this).addClass('is-active');
                    change(f.key, $(this).data('v'));
                    help();
                });
                break;
            }
            case 'toggle': {
                $f.html(
                    '<label class="bapd-toggle-row"><span><span class="bapd-label">' + esc(f.label) + '</span>' + (f.help ? '<small>' + esc(f.help) + '</small>' : '') + '</span>' +
                    '<span class="bap-toggle"><input type="checkbox"' + (value ? ' checked' : '') + '><span></span></span></label>'
                );
                $f.find('input').on('change', function () { change(f.key, this.checked); });
                break;
            }
            case 'text': {
                $f.html(label + '<input type="text" class="bapd-input" placeholder="' + esc(f.placeholder || '') + '">');
                $f.find('input').val(value).on('input', function () { change(f.key, this.value); });
                break;
            }
            case 'richtext': {
                $f.html(
                    label +
                    '<div class="bapd-rte">' +
                        '<div class="bapd-rte__bar">' +
                            '<button type="button" data-wrap="strong" title="Gras"><b>B</b></button>' +
                            '<button type="button" data-wrap="em" title="Italique"><i>I</i></button>' +
                            '<button type="button" data-wrap="u" title="Souligné"><u>U</u></button>' +
                            '<button type="button" data-link title="Lien"><span class="dashicons dashicons-admin-links"></span></button>' +
                            '<button type="button" data-br title="Nouveau paragraphe">¶</button>' +
                        '</div>' +
                        '<textarea class="bapd-input" rows="4"></textarea>' +
                    '</div>' +
                    '<p class="bapd-help">HTML simple autorisé (gras, italique, liens…).</p>'
                );
                var $t = $f.find('textarea').val(value);
                $t.on('input', function () { change(f.key, this.value); });
                var wrapSel = function (before, after) {
                    var el = $t[0], s = el.selectionStart, e = el.selectionEnd, v = el.value;
                    el.value = v.slice(0, s) + before + v.slice(s, e) + after + v.slice(e);
                    el.focus();
                    el.selectionStart = s + before.length;
                    el.selectionEnd = e + before.length;
                    change(f.key, el.value);
                };
                $f.on('click', '[data-wrap]', function () { var tag = $(this).data('wrap'); wrapSel('<' + tag + '>', '</' + tag + '>'); });
                $f.on('click', '[data-br]', function () { wrapSel('<p>', '</p>'); });
                $f.on('click', '[data-link]', function () {
                    UI.prompt('Insérer un lien', 'Adresse du lien', 'https://', 'Insérer').done(function (url) {
                        wrapSel('<a href="' + url.replace(/"/g, '%22') + '">', '</a>');
                    });
                });
                break;
            }
            case 'image': {
                $f.html(
                    label +
                    '<div class="bapd-media' + (value ? ' has-image' : '') + '">' +
                        '<div class="bapd-media__preview">' + (value ? '<img src="' + esc(value) + '" alt="">' : '<span class="dashicons dashicons-format-image"></span><span>Aucune image</span>') + '</div>' +
                        '<div class="bapd-media__actions">' +
                            '<button type="button" class="bap-btn-ui bap-btn-ui--ghost bap-btn-ui--sm" data-pick><span class="dashicons dashicons-upload"></span>' + (value ? 'Remplacer' : 'Choisir une image') + '</button>' +
                            (value ? '<button type="button" class="bap-icon-btn bap-icon-btn--danger" data-remove title="Retirer"><span class="dashicons dashicons-trash"></span></button>' : '') +
                        '</div>' +
                        '<input type="url" class="bapd-input bapd-input--sm" placeholder="…ou collez l’URL d’une image" value="' + esc(value) + '">' +
                    '</div>'
                );
                var setImage = function (url, alt) {
                    change(f.key, url);
                    if (alt !== undefined && f.altKey) set(state.design, f.altKey, alt);
                    if (url && f.key === 'image.url' && state.design.image.position === 'none') {
                        set(state.design, 'image.position', state.design.layout.mode === 'slidein' ? 'inline' : 'top');
                    }
                    renderPanel();
                    schedulePreview();
                };
                $f.on('click', '[data-pick]', function () {
                    if (!window.wp || !wp.media) { UI.toast('La médiathèque n’est pas disponible.', 'error'); return; }
                    var frame = wp.media({ title: 'Choisir une image', library: { type: 'image' }, multiple: false, button: { text: 'Utiliser cette image' } });
                    frame.on('select', function () {
                        var att = frame.state().get('selection').first().toJSON();
                        var url = (att.sizes && att.sizes.large ? att.sizes.large.url : att.url);
                        setImage(url, att.alt || '');
                    });
                    frame.open();
                });
                $f.on('click', '[data-remove]', function () { setImage(''); });
                $f.find('input[type=url]').on('change', function () { setImage($.trim(this.value)); });
                break;
            }
            case 'note': {
                $f.addClass('bapd-note').html('<span class="dashicons dashicons-info-outline"></span><div>' + (typeof f.html === 'function' ? f.html() : f.html) + '</div>');
                break;
            }
            case 'action': {
                $f.html('<button type="button" class="bap-btn-ui bap-btn-ui--ghost bap-btn-ui--sm"><span class="dashicons ' + (f.icon || '') + '"></span>' + esc(typeof f.label === 'function' ? f.label() : f.label) + '</button>');
                $f.find('button').on('click', f.run);
                break;
            }
        }

        if (f.help && f.type !== 'toggle') $f.append('<p class="bapd-help">' + esc(f.help) + '</p>');
        return $f;
    }

    /** Sensible defaults when switching layout mode. */
    function onModeChange(mode) {
        var d = state.design;
        if (mode === 'bar') {
            if (d.layout.position.indexOf('top') !== 0) d.layout.position = 'bottom';
            if (d.layout.animation === 'zoom' || d.layout.animation === 'flip') d.layout.animation = 'slide-up';
            d.overlay.show = false;
            if (d.frame.padding > 24) d.frame.padding = 16;
        } else if (mode === 'slidein') {
            if (['top-left', 'top-right', 'bottom-left', 'bottom-right'].indexOf(d.layout.position) === -1) d.layout.position = 'bottom-right';
            d.overlay.show = false;
            if (d.frame.width > 480) d.frame.width = 380;
        } else if (mode === 'modal' || mode === 'fullscreen') {
            d.overlay.show = true;
            if (mode === 'modal') d.layout.position = d.layout.position === 'top' || d.layout.position === 'bottom' ? d.layout.position : 'center';
        }
        renderPanel();
        schedulePreview();
        replay();
    }

    /* Templates panel ---------------------------------------------------- */

    function renderTemplatesPanel() {
        var $wrap = $('<div class="bapd-templates"></div>').appendTo($panelBody);

        $wrap.append(
            '<label class="bapd-toggle-row bapd-keep"><span><span class="bapd-label">Conserver mon contenu</span><small>Garde vos textes, boutons et liens en changeant de modèle.</small></span>' +
            '<span class="bap-toggle"><input type="checkbox" data-keep' + (state.keepContent ? ' checked' : '') + '><span></span></span></label>'
        );
        $wrap.find('[data-keep]').on('change', function () { state.keepContent = this.checked; });

        // Saved designs
        var $saved = $('<section class="bapd-saved"><div class="bapd-subhead"><h3>Mes designs</h3><button type="button" class="bap-btn-ui bap-btn-ui--ghost bap-btn-ui--sm" data-save-preset><span class="dashicons dashicons-plus-alt2"></span>Enregistrer l’actuel</button></div><div class="bapd-tpl-grid" data-presets></div></section>');
        $wrap.append($saved);
        renderPresets($saved.find('[data-presets]'));

        // Library
        var $lib = $('<section><div class="bapd-subhead"><h3>Bibliothèque</h3></div><div class="bapd-tpl-grid"></div></section>').appendTo($wrap);
        var $grid = $lib.find('.bapd-tpl-grid');
        UI.templates().forEach(function (tpl) {
            var $c = UI.templateCard(tpl, 'Appliquer').appendTo($grid);
            UI.thumb($c.find('.bap-thumb')[0], tpl.design);
            $c.on('click keydown', function (e) {
                if (e.type === 'keydown' && e.key !== 'Enter') return;
                applyTemplate(tpl);
            });
        });
    }

    function renderPresets($grid) {
        $grid.empty();
        if (!state.presets.length) {
            $grid.append('<p class="bapd-empty">Enregistrez vos créations pour les réutiliser sur d’autres popups ou les exporter vers un autre site.</p>');
            return;
        }
        state.presets.forEach(function (p) {
            var $c = UI.templateCard({ id: p.id, name: p.name, description: p.created ? 'Créé le ' + new Date(p.created * 1000).toLocaleDateString() : '' }, 'Appliquer');
            $c.append('<button type="button" class="bapd-tpl-del" title="Supprimer"><span class="dashicons dashicons-trash"></span></button>');
            $grid.append($c);
            UI.thumb($c.find('.bap-thumb')[0], p.design);
            $c.on('click', function (e) {
                if ($(e.target).closest('.bapd-tpl-del').length) return;
                applyTemplate({ name: p.name, design: p.design });
            });
            $c.find('.bapd-tpl-del').on('click', function () {
                if (!window.confirm('Supprimer le design « ' + p.name + ' » ?')) return;
                UI.ajax('bapopup_delete_preset', { id: p.id }).done(function (data) {
                    state.presets = data.presets;
                    A.presets = data.presets;
                    renderPresets($grid);
                }).fail(function (msg) { UI.toast(msg, 'error'); });
            });
        });
    }

    var CONTENT_KEYS = ['content.source', 'content.badge', 'content.title', 'content.text', 'content.footnote',
        'content.badge_show', 'content.title_show', 'content.text_show', 'content.footnote_show',
        'buttons.primary_show', 'buttons.primary_text', 'buttons.primary_action', 'buttons.primary_url', 'buttons.primary_new_tab',
        'buttons.secondary_show', 'buttons.secondary_text', 'buttons.secondary_action', 'buttons.secondary_url', 'buttons.secondary_new_tab'];

    function applyTemplate(tpl) {
        // Image-only templates: ask for the image, unless the popup's own image is kept.
        var keepsImage = state.keepContent && !isLocked() && !!state.design.image.url;
        if (tpl.pickImage && !keepsImage) {
            UI.pickImage('Importez l’image de votre popup').done(function (image) {
                applyTemplateDesign(tpl, UI.withImage(UI.merge(clone(tpl.design)), image));
            });
            return;
        }
        applyTemplateDesign(tpl, UI.merge(clone(tpl.design)));
    }

    function applyTemplateDesign(tpl, next) {
        if (state.keepContent && !isLocked()) {
            CONTENT_KEYS.forEach(function (k) { set(next, k, get(state.design, k)); });
            if (state.design.image.url && (!next.image.url || tpl.pickImage)) {
                next.image.url = state.design.image.url;
                next.image.alt = state.design.image.alt;
            }
            if (state.design.image.link_url && !next.image.link_url) {
                next.image.link_url = state.design.image.link_url;
                next.image.link_new_tab = state.design.image.link_new_tab;
            }
        } else if (state.target === 'popup' && state.design.content.source === 'editor') {
            next.content.source = 'editor';
        }
        UI.loadFonts(next);
        applyDesign(next, 'Modèle « ' + tpl.name + ' » appliqué');
    }

    function savePreset() {
        UI.prompt('Enregistrer dans « Mes designs »', 'Nom du design', '', 'Enregistrer').done(function (name) {
            UI.ajax('bapopup_save_preset', { name: name, design: JSON.stringify(previewDesign()) }).done(function (data) {
                state.presets = data.presets;
                A.presets = data.presets;
                UI.toast('Design « ' + name + ' » enregistré');
                if (state.panel === 'templates') renderPanel();
            }).fail(function (msg) { UI.toast(msg, 'error'); });
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Preview                                                            */
    /* ------------------------------------------------------------------ */

    var previewQueued = false;
    function schedulePreview() {
        if (previewQueued) return;
        previewQueued = true;
        window.requestAnimationFrame(function () { previewQueued = false; renderPreview(); });
    }

    function contentHtml(d) {
        if (d.content.source !== 'editor') return '';
        return D.editorContent && $.trim(D.editorContent) ? D.editorContent : UI.placeholderContent();
    }

    function renderPreview() {
        var d = previewDesign();
        UI.loadFonts(d);
        var html = '<div class="bap-fake-site bap-fake-site--full">' +
            '<div class="bap-fake-site__nav"><i></i><span></span><span></span><span></span></div>' +
            '<div class="bap-fake-site__hero"><span></span><span></span><span></span></div>' +
            '<div class="bap-fake-site__cards"><span></span><span></span><span></span></div></div>';
        if (isLocked() && !state.siteDesign) {
            html += '<div class="bapd-classic"><span class="dashicons dashicons-format-aside"></span><strong>Affichage classique</strong>' +
                '<span>Aucun design de site n’est défini. Personnalisez ce popup ou configurez le design du site.</span></div>';
        } else {
            html += R.build(d, { preview: true, open: true, contentHtml: contentHtml(d) });
        }
        $stageInner.html(html);
        $stage.toggleClass('is-locked', isLocked());
        previewHoverState();
    }

    function replay() {
        var $root = $stageInner.find('.bap-root');
        if (!$root.length) return;
        $root.removeClass('is-open');
        $root[0].offsetWidth; // eslint-disable-line no-unused-expressions
        setTimeout(function () { $root.addClass('is-open'); }, 60);
    }

    function setDevice(device) {
        var changed = state.device !== device;
        state.device = device;
        // Frame and image sizes are set per device: show the values of the new device (keep the scroll position).
        if (changed && ['image', 'frame', 'elements', 'buttons'].indexOf(state.panel) !== -1) {
            var top = $panelBody.scrollTop();
            renderPanel();
            $panelBody.scrollTop(top);
        }
        var dev = DEVICES[device];
        $app.find('[data-device]').removeClass('is-active').filter('[data-device="' + device + '"]').addClass('is-active');
        $stage.attr('data-device', device);
        $stageInner.css({ width: dev.w, height: dev.h });
        fitStage();
    }

    function fitStage() {
        var dev = DEVICES[state.device];
        var $wrap = $app.find('.bapd-stage-wrap');
        var availW = $wrap.innerWidth() - 64;
        var availH = $wrap.innerHeight() - 90;
        var scale = Math.min(1, availW / dev.w, availH / dev.h);
        $stage.css({ width: dev.w * scale, height: dev.h * scale });
        $stageInner.css('transform', 'scale(' + scale + ')');
    }

    /* ------------------------------------------------------------------ */
    /*  Events                                                             */
    /* ------------------------------------------------------------------ */

    function bindTop() {
        $app.on('click', '[data-panel]', function () {
            state.panel = $(this).data('panel');
            renderPanel();
        });

        $app.on('click', '.bapd-group__head', function () {
            var $g = $(this).closest('.bapd-group');
            collapse($g, !$g.hasClass('is-collapsed'));
        });

        $app.on('click', '[data-device]', function () { setDevice($(this).data('device')); });
        $app.on('click', '[data-undo]', undo);
        $app.on('click', '[data-redo]', redo);
        $app.on('click', '[data-replay]', replay);
        $app.on('click', '[data-save]', save);

        $app.on('click', '[data-mode]', function () {
            var mode = $(this).data('mode');
            if (mode === state.mode) return;
            pushHistory();
            state.mode = mode;
            if (isLocked() && !panelById(state.panel).content && state.panel !== 'templates') {
                state.panel = 'content';
            }
            afterChange();
            renderTop();
            renderPanel();
        });

        $app.on('input', '[data-title]', function () {
            state.title = this.value;
            setDirty(true);
        });

        // "More" menu
        $app.on('click', '[data-menu]', function (e) {
            e.stopPropagation();
            var $list = $(this).siblings('.bapd-menu__list');
            $list.prop('hidden', !$list.prop('hidden'));
        });
        $(document).on('click', function (e) {
            if (!$(e.target).closest('.bapd-menu__list').length) $app.find('.bapd-menu__list').prop('hidden', true);
        });
        $app.on('click', '.bapd-menu__list button, .bapd-menu__list label', function () {
            $app.find('.bapd-menu__list').prop('hidden', true);
        });

        $app.on('click', '[data-save-preset]', savePreset);

        // "Réglages d’affichage du popup": same modal as the dashboard (trigger, locations, schedule, frequency, age).
        $app.on('click', '[data-popup-settings]', function () {
            var data = $.extend(true, {}, D.settings, { title: state.title }); // shows the name typed in the top bar
            UI.openSettingsModal(data, D.popupId, function (res) {
                D.settings = res.payload;
                D.status = res.statusLabel;
                state.title = res.title;
                $app.find('[data-title]').val(res.title);
                $app.find('.bapd-title__eyebrow').text('Popup' + (D.status ? ' · ' + D.status : ''));
            });
        });

        $app.on('click', '[data-export]', function () {
            var blob = new Blob([JSON.stringify(previewDesign(), null, 2)], { type: 'application/json' });
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'popnova-design-' + (state.title || 'site').toLowerCase().replace(/[^a-z0-9]+/g, '-') + '.json';
            document.body.appendChild(a);
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 100);
        });

        $app.on('change', '[data-import]', function () {
            var file = this.files && this.files[0];
            var input = this;
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function () {
                try {
                    var data = JSON.parse(String(reader.result));
                    var design = data.frame ? data : (data.site_design || (data.presets && data.presets[0] && data.presets[0].design));
                    if (!design || !design.frame) throw new Error('invalid');
                    applyDesign(design, 'Design importé — pensez à enregistrer');
                } catch (err) {
                    UI.toast('Ce fichier ne contient pas de design Popnova valide.', 'error');
                }
                input.value = '';
            };
            reader.readAsText(file);
        });

        $app.on('click', '[data-reset]', function () {
            if (!window.confirm('Revenir au design par défaut ? (vous pourrez annuler avec Ctrl+Z)')) return;
            applyDesign(UI.merge({}), 'Design réinitialisé');
        });

        $(document).on('keydown', function (e) {
            var mod = e.ctrlKey || e.metaKey;
            if (!mod) return;
            var k = e.key.toLowerCase();
            if (k === 's') { e.preventDefault(); save(); }
            var inField = $(e.target).is('input[type=text], input[type=url], input[type=number], textarea');
            if (inField) return;
            if (k === 'z' && !e.shiftKey) { e.preventDefault(); undo(); }
            if ((k === 'z' && e.shiftKey) || k === 'y') { e.preventDefault(); redo(); }
        });

        $(window).on('beforeunload', function () {
            if (state.dirty) return 'Des modifications ne sont pas enregistrées.';
        });

        $(window).on('resize', fitStage);
    }

    /** Click an element of the preview to open the matching panel. */
    function bindStage() {
        $stage.on('click', function (e) {
            var $t = $(e.target);
            e.preventDefault();
            if (isLocked() && !state.siteDesign) return;

            var map = [
                ['.bap-close', 'close'],
                ['.bap-btn, .bap-actions', 'buttons'],
                ['.bap-media, .bap-logo', 'image'],
                ['.bap-title, .bap-text, .bap-badge, .bap-footnote, .bap-editor', 'content'],
                ['.bap-frame', 'frame'],
                ['.bap-overlay, .bap-root, .bap-fake-site', 'layout']
            ];
            for (var i = 0; i < map.length; i++) {
                if ($t.closest(map[i][0]).length) {
                    if (isLocked() && !panelById(map[i][1]).content) break;
                    if (state.panel !== map[i][1]) {
                        state.panel = map[i][1];
                        renderPanel();
                    }
                    break;
                }
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Save                                                               */
    /* ------------------------------------------------------------------ */

    function save() {
        if (state.saving) return;
        state.saving = true;
        $app.find('[data-save]').addClass('is-saving');
        setDirty(state.dirty);

        var payload = {
            target: state.target,
            design: JSON.stringify(state.design)
        };
        if (state.target === 'popup') {
            payload.popup_id = D.popupId;
            payload.mode = state.mode;
            payload.title = state.title;
        }

        UI.ajax('bapopup_save_design', payload)
            .done(function (data) {
                state.saving = false;
                state.design = UI.merge(data.design);
                if (state.target === 'site') {
                    A.siteDesign = data.design;
                    D.isNew = false;
                }
                D.design = data.design;
                setDirty(false);
                schedulePreview();
                UI.toast(data.message || 'Enregistré');
            })
            .fail(function (msg) {
                state.saving = false;
                setDirty(true);
                UI.toast(msg, 'error');
            })
            .always(function () {
                $app.find('[data-save]').removeClass('is-saving');
            });
    }

    /**
     * Panels and elements added by extensions, declared before the page is ready:
     * window.BApopupDesignerExtensions = { panels: [panel + optional `before: '<panel id>'`], elementLabels: [[name, label, isShown]] }
     */
    function applyExtensions() {
        var ext = window.BApopupDesignerExtensions || {};
        (ext.elementLabels || []).forEach(function (item) {
            var known = ELEMENT_LABELS.some(function (it) { return it[0] === item[0]; });
            if (known || !Array.isArray(item)) return;
            var at = ELEMENT_LABELS.map(function (it) { return it[0]; }).indexOf('footnote');
            ELEMENT_LABELS.splice(at === -1 ? ELEMENT_LABELS.length : at, 0, item);
        });
        (ext.panels || []).forEach(function (panel) {
            if (!panel || !panel.id || PANELS.some(function (p) { return p.id === panel.id; })) return;
            var at = PANELS.map(function (p) { return p.id; }).indexOf(panel.before || 'elements');
            PANELS.splice(at === -1 ? PANELS.length : at, 0, panel);
        });
    }

    $(function () {
        if (!$('#bap-designer').length || !R || !UI) return;
        applyExtensions();
        build();
    });
})(jQuery);
