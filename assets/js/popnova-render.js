/**
 * BApopup – shared popup renderer.
 *
 * Turns a design object (see includes/class-design.php) into popup markup.
 * The very same function is used by the admin live preview and by the front end,
 * so what you see in the designer is exactly what visitors get.
 */
(function (root) {
    'use strict';

    var FONTS = {};

    var ICONS = {
        'x':      '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
        'x-thin': '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="1.25" stroke-linecap="round"/></svg>',
        'x-bold': '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 6.5l11 11M17.5 6.5l-11 11" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/></svg>'
    };

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function rgba(hex, alpha) {
        if (!hex || hex === 'transparent') return 'transparent';
        var h = String(hex).replace('#', '');
        if (h.length === 3) h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
        if (!/^[0-9a-f]{6}$/i.test(h)) return hex;
        var a = alpha == null ? 1 : Math.max(0, Math.min(1, alpha));
        if (a >= 1) return '#' + h;
        return 'rgba(' + parseInt(h.substr(0, 2), 16) + ',' + parseInt(h.substr(2, 2), 16) + ',' + parseInt(h.substr(4, 2), 16) + ',' + a + ')';
    }

    function cssUrl(url) {
        return String(url || '').replace(/["\\\n\r]/g, '');
    }

    function font(key) {
        return FONTS[key] || 'inherit';
    }

    function shadow(f, d) {
        switch (f.shadow) {
            case 'soft':   return '0 4px 24px rgba(15,23,42,.10)';
            case 'medium': return '0 24px 60px -16px rgba(15,23,42,.35)';
            case 'strong': return '0 40px 90px -20px rgba(0,0,0,.6)';
            case 'glow':   return '0 0 0 1px ' + rgba(d.button.bg, 0.35) + ', 0 24px 70px -10px ' + rgba(d.button.bg, 0.6);
            default:       return 'none';
        }
    }

    var ELEMENT_ORDER = ['logo', 'badge', 'title', 'text', 'buttons', 'footnote'];

    /**
     * Elements added by extensions (e.g. a signup form): name => function (design, attrs, opts) returning HTML.
     * attrs(name, cls, extraStyle) returns the class + style attributes that carry the element's
     * alignment and its place in the order, like the built-in elements.
     */
    var EXTRA_ELEMENTS = {};

    function registerElement(name, render) {
        if (typeof render !== 'function' || !/^[a-z][a-z0-9_]*$/.test(name)) return;
        EXTRA_ELEMENTS[name] = render;
        if (ELEMENT_ORDER.indexOf(name) === -1) {
            // Before the small print at the bottom by default.
            ELEMENT_ORDER.splice(ELEMENT_ORDER.indexOf('footnote'), 0, name);
        }
    }

    var BTN_SHADOWS = {
        soft:   '0 2px 8px rgba(15,23,42,.15)',
        medium: '0 8px 20px -6px rgba(15,23,42,.35)',
        strong: '0 16px 32px -8px rgba(0,0,0,.5)'
    };

    function background(f) {
        var a = f.bg_opacity / 100;
        if (f.bg_type === 'gradient') {
            return 'linear-gradient(' + f.gradient_angle + 'deg,' + rgba(f.gradient_from, a) + ',' + rgba(f.gradient_to, a) + ')';
        }
        if (f.bg_type === 'image' && f.bg_image) {
            var ov = rgba(f.bg_overlay_color, f.bg_overlay_opacity / 100);
            return 'linear-gradient(' + ov + ',' + ov + '),url("' + cssUrl(f.bg_image) + '") ' + f.bg_position + '/' + f.bg_size + ' no-repeat,' + rgba(f.bg_color, a);
        }
        return rgba(f.bg_color, a);
    }

    /** Position actually used, depending on the layout mode. */
    function effectivePosition(L) {
        var p = L.position;
        if (L.mode === 'fullscreen') return 'center';
        if (L.mode === 'bar') return p.indexOf('top') === 0 ? 'top' : 'bottom';
        if (L.mode === 'slidein' && p === 'center') return 'bottom-right';
        return p;
    }

    function effectiveClosePosition(d) {
        var p = d.close.position;
        if (d.layout.mode === 'fullscreen' || d.layout.mode === 'bar') {
            return p.indexOf('left') !== -1 ? 'inside-left' : 'inside-right';
        }
        return p;
    }

    /**
     * CSS length from a value + unit ("px" or "%").
     * pct: CSS unit used for "%" ("%" = share of the parent, "cqh" = share of the screen height).
     * zeroAuto: 0 means "auto".
     */
    function len(value, unit, pct, zeroAuto) {
        var v = parseFloat(value) || 0;
        if (zeroAuto && v <= 0) return 'auto';
        return v + (unit === '%' ? (pct || '%') : 'px');
    }

    /**
     * Sizes that can differ per device, by design section.
     * css: CSS variable, pct: CSS unit for "%" (widths = share of the parent, image heights = share of the screen),
     * auto: 0 means "automatic", unit/value: defaults for designs saved before these settings existed,
     * mobile: default on mobile when nothing is set for it (otherwise mobile follows the tablet).
     */
    var DEVICE_SIZES = {
        frame: {
            // Modal popups take the full width of a phone unless a mobile width is set.
            width:  { css: '--bap-w', pct: '%', unit: 'px', value: 520, mobile: function (d) { return d.layout.mode === 'slidein' ? null : { value: 100, unit: '%' }; } },
            height: { css: '--bap-h', pct: '%', unit: 'px', value: 420 }
        },
        image: {
            side_width:    { css: '--bap-img-side',     pct: '%',   unit: '%',  value: 45, mobile: { value: 100, unit: '%' } }, // stacked above the text
            side_height:   { css: '--bap-img-side-h',   pct: 'cqh', unit: 'px', value: 0, auto: true, mobile: { value: 180, unit: 'px' } },
            top_width:     { css: '--bap-img-top-w',    pct: '%',   unit: '%',  value: 100 },
            top_height:    { css: '--bap-img-top',      pct: 'cqh', unit: 'px', value: 220, auto: true },
            bg_width:      { css: '--bap-img-bg-w',     pct: '%',   unit: '%',  value: 100 },
            inline_width:  { css: '--bap-img-inline',   pct: '%',   unit: 'px', value: 120 },
            inline_height: { css: '--bap-img-inline-h', pct: 'cqh', unit: 'px', value: 0, auto: true }
        }
    };

    /**
     * Size of a setting ("frame.width", "image.top_height"…) on a device: { value, unit, set }.
     * Tablet falls back to desktop, mobile to its own default or to the tablet ("set" = explicitly defined for this device).
     */
    function deviceSize(d, path, device) {
        var p = path.split('.'), obj = d[p[0]] || {}, key = p[1];
        var def = DEVICE_SIZES[p[0]][key];
        var desktop = {
            value: obj[key] == null ? def.value : obj[key],
            unit: obj[key + '_unit'] || def.unit,
            set: true
        };
        if (device === 'desktop') return desktop;

        var own = function (sfx) {
            var v = obj[key + sfx];
            return v != null && v >= 0 ? { value: v, unit: obj[key + sfx + '_unit'] || desktop.unit, set: true } : null;
        };

        var tablet = own('_t') || { value: desktop.value, unit: desktop.unit, set: false };
        if (device === 'tablet') return tablet;

        var mobile = own('_m');
        if (mobile) return mobile;
        var m = typeof def.mobile === 'function' ? def.mobile(d) : def.mobile;
        if (m) return { value: m.value, unit: m.unit, set: false };
        return { value: tablet.value, unit: tablet.unit, set: false };
    }

    /**
     * Offset of an element for a device. path = "elements.title_x".
     * Tablet inherits the desktop value, mobile the tablet value, until they are set ('' = not set).
     * @return {{value: number, set: boolean}}  set = the value belongs to this device.
     */
    /**
     * Choice set per device (alignments). path = "elements.title_align" or "button.align".
     * Tablet inherits the desktop choice, mobile the tablet one, until they are set ('' = not set).
     * @return {{value: string, set: boolean}}
     */
    function deviceChoice(d, path, device) {
        var p = path.split('.'), obj = d[p[0]] || {}, key = p[1];
        var base = obj[key];
        // Yes / no choices are stored as a boolean on desktop (e.g. buttons.full_width) and 'yes' / 'no' on tablet / mobile.
        var value = typeof base === 'boolean' ? (base ? 'yes' : 'no') : (base || 'inherit');
        if (device === 'desktop') return { value: value, set: true };
        var t = obj[key + '_t'];
        if (t) value = t;
        if (device === 'tablet') return { value: value, set: !!t };
        var m = obj[key + '_m'];
        return { value: m || value, set: !!m };
    }

    /** Complete element order (array) from a stored "a,b,c" value: unknown names dropped, missing ones appended. */
    function normalizeOrder(value) {
        var list = String(value || '').split(',').filter(function (n, i, all) {
            return ELEMENT_ORDER.indexOf(n) !== -1 && all.indexOf(n) === i;
        });
        ELEMENT_ORDER.forEach(function (n) { if (list.indexOf(n) === -1) list.push(n); });
        return list;
    }

    var JUSTIFY = { left: 'flex-start', center: 'center', right: 'flex-end' };
    var DEVICE_SFX = [['desktop', ''], ['tablet', '--t'], ['mobile', '--m']];

    /**
     * Layout of the buttons for each device (side by side / stacked, full width), as CSS variables
     * read by .bap-actions in popnova.css: direction, align-items and the flex of each button.
     */
    function actionsLayout(d) {
        var style = '';
        [['desktop', '--d'], ['tablet', '--t'], ['mobile', '--m']].forEach(function (dev) {
            var stacked = deviceChoice(d, 'buttons.layout', dev[0]).value === 'stacked';
            var full = deviceChoice(d, 'buttons.full_width', dev[0]).value === 'yes';
            style += '--bap-act-dir' + dev[1] + ':' + (stacked ? 'column' : 'row') + ';' +
                '--bap-act-ai' + dev[1] + ':' + (stacked ? (full ? 'stretch' : 'var(--bap-btn-justify, var(--bap-justify))') : 'center') + ';' +
                '--bap-act-flex' + dev[1] + ':' + (full ? '1 1 0' : '0 1 auto') + ';';
        });
        return style;
    }

    function deviceSizeVars(d, v) {
        Object.keys(DEVICE_SIZES).forEach(function (section) {
            Object.keys(DEVICE_SIZES[section]).forEach(function (key) {
                var def = DEVICE_SIZES[section][key];
                ['desktop', 'tablet', 'mobile'].forEach(function (device) {
                    var s = deviceSize(d, section + '.' + key, device);
                    var name = def.css + (device === 'desktop' ? '' : device === 'tablet' ? '--t' : '--m');
                    v[name] = len(s.value, s.unit, def.pct, def.auto);
                });
            });
        });
        // The height only applies to a fixed-height frame.
        if (d.frame.height_mode !== 'fixed') {
            v['--bap-h'] = v['--bap-h--t'] = v['--bap-h--m'] = 'auto';
        }
    }

    /** The --bap-btn-* variables of one button style (button, or button2 for a custom secondary button). */
    function buttonVars(B) {
        return {
            '--bap-btn-bg': B.bg,
            '--bap-btn-color': B.color,
            '--bap-btn-hbg': B.hover_bg,
            '--bap-btn-hcolor': B.hover_color,
            '--bap-btn-font': B.font === 'inherit' ? 'inherit' : font(B.font),
            '--bap-btn-size': B.font_size + 'px',
            '--bap-btn-weight': B.font_weight,
            '--bap-btn-transform': B.transform,
            '--bap-btn-ls': (B.letter_spacing / 10) + 'px',
            '--bap-btn-py': B.padding_y + 'px',
            '--bap-btn-px': B.padding_x + 'px',
            '--bap-btn-radius': B.radius + 'px',
            '--bap-btn-border': B.border_width ? B.border_width + 'px ' + (B.border_style || 'solid') + ' ' + B.border_color : '0 none',
            '--bap-btn-shadow': BTN_SHADOWS[B.shadow] || 'none',
            '--bap-btn-dur': (B.duration == null ? 200 : B.duration) + 'ms',
            '--bap-btn-hborder-color': B.hover_border_color || B.border_color,
            '--bap-btn-hborder-width': (B.hover_border_custom ? B.hover_border_width : B.border_width) + 'px',
            '--bap-btn-hborder-style': B.border_style || 'solid',
            '--bap-btn-hx': (B.hover_x || 0) + 'px',
            '--bap-btn-hy': (B.hover_y || 0) + 'px'
        };
    }

    function cssVars(v) {
        var css = '';
        for (var k in v) {
            if (Object.prototype.hasOwnProperty.call(v, k)) css += k + ':' + v[k] + ';';
        }
        return css;
    }

    function styleVars(d) {
        var L = d.layout, O = d.overlay, F = d.frame, C = d.content, I = d.image, X = d.close, B = d.button;
        var justify = { left: 'flex-start', center: 'center', right: 'flex-end' }[L.align];

        var v = {
            '--bap-dur': L.duration + 'ms',
            '--bap-margin': L.margin + 'px',
            '--bap-ov': O.show ? rgba(O.color, O.opacity / 100) : 'transparent',
            '--bap-ov-blur': O.show ? O.blur + 'px' : '0px',

            '--bap-pad': F.padding + 'px',
            '--bap-bg': background(F),
            '--bap-border': F.border_width ? F.border_width + 'px ' + F.border_style + ' ' + F.border_color : '0 none',
            '--bap-radius': F.radius + 'px',
            '--bap-inner-radius': Math.max(0, F.radius - F.border_width) + 'px',
            '--bap-shadow': shadow(F, d),
            '--bap-text': F.text_color,
            '--bap-font': font(F.font),
            '--bap-align': L.align,
            '--bap-justify': justify,
            '--bap-gap': C.gap + 'px',
            // --bap-valign (--t / --m): set below, one value per device.

            '--bap-badge-bg': C.badge_bg,
            '--bap-badge-color': C.badge_color,
            '--bap-title-font': C.title_font === 'inherit' ? 'inherit' : font(C.title_font),
            '--bap-title-size': C.title_size + 'px',
            '--bap-title-weight': C.title_weight,
            '--bap-title-color': C.title_color,
            '--bap-text-size': C.text_size + 'px',
            '--bap-msg-color': C.text_color || F.text_color,
            '--bap-foot-color': C.footnote_color || F.text_color,
            '--bap-foot-opacity': C.footnote_color ? '1' : '.7',

            // Frame and image sizes: see deviceSizeVars() (one value per device).
            '--bap-img-fit': I.fit,
            '--bap-img-radius': I.radius + 'px',
            '--bap-img-ov': rgba(I.overlay_color || '#000000', (I.overlay_opacity == null ? 40 : I.overlay_opacity) / 100),

            '--bap-x-size': X.size + 'px',
            '--bap-x-icon': X.icon_size + 'px',
            '--bap-x-color': X.color,
            '--bap-x-bg': X.shape === 'none' ? 'transparent' : X.bg,
            '--bap-x-hcolor': X.hover_color,
            '--bap-x-hbg': X.shape === 'none' ? 'transparent' : X.hover_bg,
            '--bap-x-border': X.border_width ? X.border_width + 'px solid ' + X.border_color : '0 none',
            '--bap-x-offset': X.offset + 'px'
            // --bap-btn-justify (--t / --m): set below, one value per device.
        };
        var bv = buttonVars(B);
        for (var bk in bv) {
            if (Object.prototype.hasOwnProperty.call(bv, bk)) v[bk] = bv[bk];
        }

        deviceSizeVars(d, v);
        DEVICE_SFX.forEach(function (dev) {
            var va = deviceChoice(d, 'elements.valign', dev[0]).value;
            v['--bap-valign' + dev[1]] = { top: 'flex-start', center: 'center', bottom: 'flex-end' }[va] || 'center';
            var a = deviceChoice(d, 'button.align', dev[0]).value;
            v['--bap-btn-justify' + dev[1]] = JUSTIFY[a] || justify;
        });

        return cssVars(v);
    }

    function button(d, kind) {
        var b = d.buttons;
        if (!b[kind + '_show'] || !b[kind + '_text']) return '';

        var action = b[kind + '_action'];
        var url = b[kind + '_url'];
        var cls = 'bap-btn bap-btn-' + kind;
        // A custom secondary button has its own style (button2): its variables are set on the button itself.
        var own = kind === 'secondary' && d.button.secondary_style === 'custom' && d.button2 ? d.button2 : null;
        var style = own ? ' style="' + esc(cssVars(buttonVars(own))) + '"' : '';
        if (kind === 'secondary') cls += ' bap-btn-sec-' + d.button.secondary_style;
        var fx = own || d.button;
        cls += ' bap-fx-' + fx.effect + ' bap-idle-' + (fx.idle_effect || 'none');

        if (action === 'link' && url) {
            var target = b[kind + '_new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '';
            return '<a class="' + cls + '"' + style + ' href="' + esc(url) + '"' + target + '>' + esc(b[kind + '_text']) + '</a>';
        }
        var attr = action === 'age_confirm' ? ' data-bap-age-confirm' : (action === 'close' ? ' data-bap-close' : '');
        return '<button type="button" class="' + cls + '"' + style + attr + '>' + esc(b[kind + '_text']) + '</button>';
    }

    /**
     * @param {object} d     Complete design (defaults already merged).
     * @param {object} opts  { id, contentHtml, preview, open }
     * @return {string} HTML
     */
    function build(d, opts) {
        opts = opts || {};
        var L = d.layout, C = d.content, I = d.image, X = d.close;
        var pos = effectivePosition(L);
        var hasImage = !!I.url && I.position !== 'none' && L.mode !== 'bar';
        var imgPos = hasImage ? I.position : 'none';

        var rootCls = ['bap-root', 'bap-mode-' + L.mode, 'bap-pos-' + pos, 'bap-anim-' + L.animation, 'bap-align-' + L.align];
        if (!d.overlay.show) rootCls.push('bap-no-overlay');
        if (opts.preview) rootCls.push('bap-is-preview');
        if (opts.open) rootCls.push('is-open');

        var frameCls = ['bap-frame', 'bap-img-' + imgPos, 'bap-h-' + d.frame.height_mode];
        if (I.hide_mobile) frameCls.push('bap-img-hide-mobile');
        if (I.fit_frame && (imgPos === 'top' || imgPos === 'background')) frameCls.push('bap-img-fit-frame');

        var E = d.elements || {};
        // Order of the elements for each device; null when it is the same everywhere (or for WordPress / Elementor content).
        var ords = null;
        if (C.source !== 'editor') {
            var od = {};
            DEVICE_SFX.forEach(function (dev) { od[dev[0]] = normalizeOrder(deviceChoice(d, 'elements.order', dev[0]).value); });
            if (od.tablet.join() !== od.desktop.join() || od.mobile.join() !== od.desktop.join()) ords = od;
        }
        // class + style attributes of an element: its alignment and its place in the order, one value per device.
        var attrs = function (name, cls, extraStyle) {
            // Alignment, one value per device: align-self + text-align (Auto = follows the frame alignment).
            var style = '', aligned = false;
            DEVICE_SFX.forEach(function (dev) {
                var a = deviceChoice(d, 'elements.' + name + '_align', dev[0]).value;
                if (a !== 'inherit') aligned = true;
                style += '--bap-as' + dev[1] + ':' + (JUSTIFY[a] || 'auto') + ';--bap-ta' + dev[1] + ':' + (JUSTIFY[a] ? a : 'var(--bap-align)') + ';';
            });
            if (aligned) cls += ' bap-al'; else style = '';
            if (ords) {
                // Order per device: the HTML follows the desktop order, tablet / mobile use the CSS "order" property.
                cls += ' bap-ord';
                style += '--bap-o:' + ords.desktop.indexOf(name) + ';--bap-o--t:' + ords.tablet.indexOf(name) + ';--bap-o--m:' + ords.mobile.indexOf(name) + ';';
            }
            style += extraStyle || '';
            return ' class="' + cls + '"' + (style ? ' style="' + style + '"' : '');
        };
        var parts = {
            logo: hasImage && imgPos === 'inline' ? '<img' + attrs('logo', 'bap-logo') + ' src="' + esc(I.url) + '" alt="' + esc(I.alt) + '">' : ''
        };
        if (C.source !== 'editor') {
            parts.badge = C.badge_show !== false && C.badge ? '<span' + attrs('badge', 'bap-badge') + '>' + esc(C.badge) + '</span>' : '';
            parts.title = C.title_show !== false && C.title ? '<h2' + attrs('title', 'bap-title') + '>' + esc(C.title) + '</h2>' : '';
            parts.text = C.text_show !== false && C.text ? '<div' + attrs('text', 'bap-text') + '>' + C.text + '</div>' : '';
            var actions = button(d, 'primary') + button(d, 'secondary');
            // Buttons: their alignment is button.align (on the container), only the offset is set here.
            parts.buttons = actions ? '<div' + attrs('buttons', 'bap-actions bap-actions-' + d.buttons.layout + (d.buttons.full_width ? ' bap-actions-full' : ''), actionsLayout(d)) + '>' + actions + '</div>' : '';
            parts.footnote = C.footnote_show !== false && C.footnote ? '<p' + attrs('footnote', 'bap-footnote') + '>' + esc(C.footnote) + '</p>' : '';
            Object.keys(EXTRA_ELEMENTS).forEach(function (name) {
                try {
                    parts[name] = EXTRA_ELEMENTS[name](d, attrs, opts) || '';
                } catch (e) {
                    parts[name] = '';
                }
            });
        }

        // Elements in the order chosen in the designer (missing ones keep their default place at the end).
        var order = ords ? ords.desktop : normalizeOrder(E.order);
        var bodyHtml = '', done = {};
        order.forEach(function (name) {
            if (done[name] || !Object.prototype.hasOwnProperty.call(parts, name)) return;
            done[name] = true;
            bodyHtml += parts[name];
        });
        if (C.source === 'editor') {
            bodyHtml += '<div class="bap-editor">' + (opts.contentHtml || '') + '</div>';
        }
        if (!bodyHtml && hasImage) frameCls.push('bap-image-only');

        var html = '';
        html += '<div class="' + rootCls.join(' ') + '" style="' + esc(styleVars(d)) + '"' +
            (opts.id ? ' data-bap-id="' + esc(opts.id) + '"' : '') + '>';
        html += '<div class="bap-overlay"' + (d.overlay.show && d.overlay.close_on_click ? ' data-bap-close' : '') + '></div>';
        html += '<div class="' + frameCls.join(' ') + '" role="dialog" aria-modal="' + (d.overlay.show ? 'true' : 'false') + '"' +
            (C.source === 'builder' && C.title && C.title_show !== false ? ' aria-label="' + esc(C.title) + '"' : '') + '>';

        // Close button
        if (X.show) {
            var delayed = X.delay > 0 && !opts.preview;
            html += '<button type="button" class="bap-close bap-close-' + effectiveClosePosition(d) + ' bap-close-shape-' + X.shape +
                ' bap-close-icon-' + X.icon + (delayed ? ' bap-close-delayed' : '') + '"' +
                (delayed ? ' data-bap-delay="' + X.delay + '"' : '') +
                ' aria-label="' + esc(X.label || 'Fermer') + '" data-bap-close>' +
                (X.icon === 'text' ? '<span>' + esc(X.label || 'Fermer') + '</span>' : ICONS[X.icon] || ICONS.x) +
                '</button>';
        }

        html += '<div class="bap-inner">';

        if (hasImage && imgPos !== 'inline') {
            var img = '<img src="' + esc(I.url) + '" alt="' + esc(I.alt) + '" loading="lazy">';
            // Clickable image. Not in the admin preview, so clicking there never leaves the designer.
            if (I.link_url && !opts.preview) {
                img = '<a class="bap-media-link" href="' + esc(I.link_url) + '"' +
                    (I.link_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '') + '>' + img + '</a>';
            }
            html += '<div class="bap-media' + (imgPos === 'background' ? ' bap-media--bg' : '') + (I.link_url ? ' bap-media--link' : '') + '">' + img + '</div>';
        }

        // A popup made of an image only has no text block (no empty padded area under / next to the image).
        if (bodyHtml) html += '<div class="bap-body">' + bodyHtml + '</div>';

        html += '</div></div></div>';
        return html;
    }

    /** Deep-merge a (partial) design over the defaults. */
    function merge(defaults, design) {
        var out = {};
        design = design || {};
        for (var section in defaults) {
            if (!Object.prototype.hasOwnProperty.call(defaults, section)) continue;
            out[section] = {};
            var src = design[section] || {};
            for (var key in defaults[section]) {
                if (!Object.prototype.hasOwnProperty.call(defaults[section], key)) continue;
                out[section][key] = Object.prototype.hasOwnProperty.call(src, key) ? src[key] : defaults[section][key];
            }
        }
        // "pulse" used to be a button effect: it is now a permanent (idle) effect.
        if (out.button && out.button.effect === 'pulse') {
            out.button.effect = 'none';
            if (!design.button || !design.button.idle_effect) out.button.idle_effect = 'pulse';
        }
        return out;
    }

    root.BApopupRender = {
        build: build,
        merge: merge,
        elementOrder: ELEMENT_ORDER,
        deviceSize: deviceSize,
        deviceChoice: deviceChoice,
        normalizeOrder: normalizeOrder,
        registerElement: registerElement,
        rgba: rgba,
        esc: esc,
        setFonts: function (map) { FONTS = map || {}; }
    };
})(window);
