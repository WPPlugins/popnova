<?php
namespace BApopUp;

if (!defined('ABSPATH')) exit;

/**
 * Popup design model: schema, defaults, sanitization and resolution.
 *
 * A design is a nested array (section => key => value). The schema below is the
 * single source of truth: the JS designer receives the defaults from here and every
 * value coming back from the browser is validated against it.
 *
 * Storage:
 *  - Site design (default for this website):  option  `bapopup_site_design`
 *  - Per popup:                               meta    `_bapopup_design` = ['mode' => 'site'|'custom', 'design' => [...]]
 *  - Saved designs (personal library):        option  `bapopup_saved_designs`
 *
 * On a multisite network options are stored per site, so every website keeps its own style.
 */
class Design {
    const SITE_OPTION    = 'bapopup_site_design';
    const PRESETS_OPTION = 'bapopup_saved_designs';
    const META_KEY       = '_bapopup_design';

    public static function fonts() {
        return [
            'inherit'       => ['label' => __('Police du thème', 'popnova'), 'stack' => 'inherit', 'google' => ''],
            'system'        => ['label' => 'System UI', 'stack' => "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif", 'google' => ''],
            'georgia'       => ['label' => 'Georgia (serif)', 'stack' => "Georgia, 'Times New Roman', serif", 'google' => ''],
            'inter'         => ['label' => 'Inter', 'stack' => "'Inter', sans-serif", 'google' => 'Inter:wght@400;500;600;700;800'],
            'poppins'       => ['label' => 'Poppins', 'stack' => "'Poppins', sans-serif", 'google' => 'Poppins:wght@400;500;600;700;800'],
            'montserrat'    => ['label' => 'Montserrat', 'stack' => "'Montserrat', sans-serif", 'google' => 'Montserrat:wght@400;500;600;700;800;900'],
            'dm-sans'       => ['label' => 'DM Sans', 'stack' => "'DM Sans', sans-serif", 'google' => 'DM+Sans:wght@400;500;700'],
            'space-grotesk' => ['label' => 'Space Grotesk', 'stack' => "'Space Grotesk', sans-serif", 'google' => 'Space+Grotesk:wght@400;500;600;700'],
            'lato'          => ['label' => 'Lato', 'stack' => "'Lato', sans-serif", 'google' => 'Lato:wght@400;700;900'],
            'playfair'      => ['label' => 'Playfair Display', 'stack' => "'Playfair Display', serif", 'google' => 'Playfair+Display:wght@400;600;700;800'],
            'bebas'         => ['label' => 'Bebas Neue', 'stack' => "'Bebas Neue', sans-serif", 'google' => 'Bebas+Neue'],
        ];
    }

    /**
     * [type, default, options]
     *  - enum:  options = allowed values
     *  - int:   options = [min, max]
     *  - color: hex color or "transparent"
     *  - text / html / url / bool
     */
    public static function schema() {
        static $schema = null;
        if ($schema === null) {
            /**
             * Filters the design schema: extensions add their own sections (e.g. a signup form)
             * or new element names to the elements.order options.
             */
            $schema = apply_filters('bapopup_design_schema', self::base_schema());
        }
        return $schema;
    }

    private static function base_schema() {
        $fonts   = array_keys(self::fonts());
        $weights = ['300', '400', '500', '600', '700', '800', '900'];

        return self::with_device_sizes([
            'layout' => [
                'mode'      => ['enum', 'modal', ['modal', 'fullscreen', 'bar', 'slidein']],
                'position'  => ['enum', 'center', ['center', 'top', 'bottom', 'top-left', 'top-right', 'bottom-left', 'bottom-right']],
                'animation' => ['enum', 'zoom', ['none', 'fade', 'zoom', 'slide-up', 'slide-down', 'slide-left', 'slide-right', 'flip']],
                'duration'  => ['int', 350, [0, 2000]],
                'align'     => ['enum', 'center', ['left', 'center', 'right']],
                'margin'    => ['int', 24, [0, 120]],
            ],
            'overlay' => [
                'show'           => ['bool', true],
                'color'          => ['color', '#0f172a'],
                'opacity'        => ['int', 60, [0, 100]],
                'blur'           => ['int', 0, [0, 20]],
                'close_on_click' => ['bool', true],
            ],
            'frame' => [
                // Sizes accept px or % (unit keys below). Ranges cover both units, the designer narrows them.
                'width'              => ['int', 520, [10, 1400]],
                'width_unit'         => ['enum', 'px', ['px', '%']],
                'height_mode'        => ['enum', 'auto', ['auto', 'fixed']],
                'height'             => ['int', 420, [10, 1200]],
                'height_unit'        => ['enum', 'px', ['px', '%']],
                'padding'            => ['int', 40, [0, 120]],
                'bg_type'            => ['enum', 'color', ['color', 'gradient', 'image']],
                'bg_color'           => ['color', '#ffffff'],
                'bg_opacity'         => ['int', 100, [0, 100]],
                'gradient_from'      => ['color', '#6366f1'],
                'gradient_to'        => ['color', '#ec4899'],
                'gradient_angle'     => ['int', 135, [0, 360]],
                'bg_image'           => ['url', ''],
                'bg_size'            => ['enum', 'cover', ['cover', 'contain', 'auto']],
                'bg_position'        => ['enum', 'center', ['center', 'top', 'bottom', 'left', 'right']],
                'bg_overlay_color'   => ['color', '#000000'],
                'bg_overlay_opacity' => ['int', 0, [0, 100]],
                'border_width'       => ['int', 0, [0, 20]],
                'border_style'       => ['enum', 'solid', ['solid', 'dashed', 'dotted', 'double']],
                'border_color'       => ['color', '#e2e8f0'],
                'radius'             => ['int', 16, [0, 80]],
                'shadow'             => ['enum', 'medium', ['none', 'soft', 'medium', 'strong', 'glow']],
                'text_color'         => ['color', '#475569'],
                'font'               => ['enum', 'inherit', $fonts],
            ],
            'content' => [
                'source'       => ['enum', 'builder', ['builder', 'editor']],
                'badge_show'    => ['bool', true],
                'title_show'    => ['bool', true],
                'text_show'     => ['bool', true],
                'footnote_show' => ['bool', true],
                'badge'        => ['text', ''],
                'badge_bg'     => ['color', '#eef2ff'],
                'badge_color'  => ['color', '#4f46e5'],
                'title'        => ['text', __('Bienvenue sur notre site', 'popnova')],
                'title_font'   => ['enum', 'inherit', $fonts],
                'title_size'   => ['int', 30, [12, 96]],
                'title_weight' => ['enum', '700', $weights],
                'title_color'  => ['color', '#0f172a'],
                'text'         => ['html', __('Inscrivez-vous et profitez de <strong>10 % de réduction</strong> sur votre première commande.', 'popnova')],
                'text_size'    => ['int', 16, [10, 40]],
                // Empty = inherits the frame text color.
                'text_color'   => ['color', ''],
                'gap'          => ['int', 16, [0, 60]],
                'footnote'     => ['text', ''],
                // Empty = frame text color, slightly faded.
                'footnote_color' => ['color', ''],
            ],
            // Placement of the elements inside the frame.
            'elements' => [
                'order'          => ['order', 'logo,badge,title,text,buttons,footnote', ['logo', 'badge', 'title', 'text', 'buttons', 'footnote']],
                'order_t'        => ['order', '', ['logo', 'badge', 'title', 'text', 'buttons', 'footnote']], // '' = same as the larger screen
                'order_m'        => ['order', '', ['logo', 'badge', 'title', 'text', 'buttons', 'footnote']],
                'valign'         => ['enum', 'center', ['top', 'center', 'bottom']],
                'valign_t'       => ['enum', '', ['', 'top', 'center', 'bottom']], // '' = same as the larger screen
                'valign_m'       => ['enum', '', ['', 'top', 'center', 'bottom']],
                'logo_align'     => ['enum', 'inherit', ['inherit', 'left', 'center', 'right']],
                'badge_align'    => ['enum', 'inherit', ['inherit', 'left', 'center', 'right']],
                'title_align'    => ['enum', 'inherit', ['inherit', 'left', 'center', 'right']],
                'text_align'     => ['enum', 'inherit', ['inherit', 'left', 'center', 'right']],
                'footnote_align' => ['enum', 'inherit', ['inherit', 'left', 'center', 'right']],
            ] + self::device_aligns(['logo', 'badge', 'title', 'text', 'footnote']),
            'image' => [
                'url'          => ['url', ''],
                'alt'          => ['text', ''],
                // Optional link opened when the image is clicked (handy for an image-only popup).
                'link_url'     => ['url', ''],
                'link_new_tab' => ['bool', false],
                'position'     => ['enum', 'none', ['none', 'top', 'left', 'right', 'inline', 'background']],
                // Width in % = share of the popup, height in % = share of the screen height.
                'side_width'        => ['int', 45, [10, 1400]],
                'side_width_unit'   => ['enum', '%', ['px', '%']],
                'side_height'       => ['int', 0, [0, 1200]], // 0 = follows the popup height
                'side_height_unit'  => ['enum', 'px', ['px', '%']],
                'top_width'         => ['int', 100, [10, 1400]],
                'top_width_unit'    => ['enum', '%', ['px', '%']],
                'top_height'        => ['int', 220, [0, 1200]], // 0 = automatic; also the minimum height in "background" mode
                'top_height_unit'   => ['enum', 'px', ['px', '%']],
                'bg_width'          => ['int', 100, [10, 1400]],
                'bg_width_unit'     => ['enum', '%', ['px', '%']],
                'fit'          => ['enum', 'cover', ['cover', 'contain']],
                'fit_frame'    => ['bool', false], // top / background: the image takes the frame's width and height
                'inline_width' => ['int', 120, [5, 600]],
                'inline_width_unit'  => ['enum', 'px', ['px', '%']],
                'inline_height'      => ['int', 0, [0, 600]], // 0 = automatic (keeps proportions)
                'inline_height_unit' => ['enum', 'px', ['px', '%']],
                'radius'       => ['int', 0, [0, 300]],
                'overlay_color'   => ['color', '#000000'],
                'overlay_opacity' => ['int', 40, [0, 100]],
                'hide_mobile'  => ['bool', false],
            ],
            'close' => [
                'show'         => ['bool', true],
                'icon'         => ['enum', 'x', ['x', 'x-thin', 'x-bold', 'text']],
                'label'        => ['text', __('Fermer', 'popnova')],
                'position'     => ['enum', 'inside-right', ['inside-right', 'inside-left', 'outside-right', 'outside-left', 'corner-right', 'corner-left']],
                'shape'        => ['enum', 'circle', ['circle', 'rounded', 'square', 'none']],
                'size'         => ['int', 36, [16, 80]],
                'icon_size'    => ['int', 16, [8, 48]],
                'color'        => ['color', '#475569'],
                'bg'           => ['color', '#f1f5f9'],
                'hover_color'  => ['color', '#0f172a'],
                'hover_bg'     => ['color', '#e2e8f0'],
                'border_width' => ['int', 0, [0, 6]],
                'border_color' => ['color', '#cbd5e1'],
                'offset'       => ['int', 14, [0, 60]],
                'delay'        => ['int', 0, [0, 60]],
                'esc'          => ['bool', true],
            ],
            'buttons' => [
                'primary_show'      => ['bool', true],
                'primary_text'      => ['text', __("J'en profite", 'popnova')],
                'primary_action'    => ['enum', 'link', ['link', 'close', 'age_confirm']],
                'primary_url'       => ['url', ''],
                'primary_new_tab'   => ['bool', false],
                'secondary_show'    => ['bool', false],
                'secondary_text'    => ['text', __('Non merci', 'popnova')],
                'secondary_action'  => ['enum', 'close', ['link', 'close', 'age_confirm']],
                'secondary_url'     => ['url', ''],
                'secondary_new_tab' => ['bool', false],
                'layout'            => ['enum', 'inline', ['inline', 'stacked']],
                'full_width'        => ['bool', false],
                // Tablet / mobile: '' = same as the larger screen.
                'layout_t'          => ['enum', '', ['', 'inline', 'stacked']],
                'layout_m'          => ['enum', '', ['', 'inline', 'stacked']],
                'full_width_t'      => ['enum', '', ['', 'yes', 'no']],
                'full_width_m'      => ['enum', '', ['', 'yes', 'no']],
            ],
            'button' => [
                'bg'              => ['color', '#4f46e5'],
                'color'           => ['color', '#ffffff'],
                'hover_bg'        => ['color', '#4338ca'],
                'hover_color'     => ['color', '#ffffff'],
                'font'            => ['enum', 'inherit', $fonts],
                'font_size'       => ['int', 16, [10, 32]],
                'font_weight'     => ['enum', '600', $weights],
                'transform'       => ['enum', 'none', ['none', 'uppercase', 'capitalize']],
                'letter_spacing'  => ['int', 0, [0, 10]],
                'padding_y'       => ['int', 14, [4, 40]],
                'padding_x'       => ['int', 28, [8, 80]],
                'radius'          => ['int', 10, [0, 60]],
                // Normal state
                'border_width'    => ['int', 0, [0, 6]],
                'border_style'    => ['enum', 'solid', ['solid', 'dashed', 'dotted', 'double']],
                'border_color'    => ['color', '#4f46e5'],
                'shadow'          => ['enum', 'none', ['none', 'soft', 'medium', 'strong']],
                'align'           => ['enum', 'inherit', ['inherit', 'left', 'center', 'right']],
                'align_t'         => ['enum', '', ['', 'inherit', 'left', 'center', 'right']], // '' = same as the larger screen
                'align_m'         => ['enum', '', ['', 'inherit', 'left', 'center', 'right']],
                'idle_effect'     => ['enum', 'none', ['none', 'pulse', 'glow', 'shake', 'bounce', 'wobble']],
                // Hover state
                'hover_border_color' => ['color', ''], // empty = same as the normal border color
                'hover_border_custom' => ['bool', false],
                'hover_border_width' => ['int', 2, [0, 6]],
                'hover_x'         => ['int', 0, [-20, 20]],
                'hover_y'         => ['int', 0, [-20, 20]],
                'duration'        => ['int', 200, [0, 1000]],
                // Hover effect ("pulse" is kept for designs saved before idle_effect existed).
                'effect'          => ['enum', 'lift', ['none', 'lift', 'grow', 'shrink', 'shadow', 'glow', 'shine', 'pulse']],
                // Secondary button: a preset based on the colors above, or "custom" = its own style (button2).
                'secondary_style' => ['enum', 'ghost', ['outline', 'soft', 'ghost', 'link', 'custom']],
            ],
            // Own style of the secondary button, used when button.secondary_style = "custom".
            'button2' => [
                'bg'              => ['color', '#ffffff'],
                'color'           => ['color', '#4f46e5'],
                'hover_bg'        => ['color', '#eef2ff'],
                'hover_color'     => ['color', '#4338ca'],
                'font'            => ['enum', 'inherit', $fonts],
                'font_size'       => ['int', 16, [10, 32]],
                'font_weight'     => ['enum', '600', $weights],
                'transform'       => ['enum', 'none', ['none', 'uppercase', 'capitalize']],
                'letter_spacing'  => ['int', 0, [0, 10]],
                'padding_y'       => ['int', 14, [4, 40]],
                'padding_x'       => ['int', 28, [8, 80]],
                'radius'          => ['int', 10, [0, 60]],
                'border_width'    => ['int', 2, [0, 6]],
                'border_style'    => ['enum', 'solid', ['solid', 'dashed', 'dotted', 'double']],
                'border_color'    => ['color', '#4f46e5'],
                'shadow'          => ['enum', 'none', ['none', 'soft', 'medium', 'strong']],
                'idle_effect'     => ['enum', 'none', ['none', 'pulse', 'glow', 'shake', 'bounce', 'wobble']],
                'hover_border_color' => ['color', ''],
                'hover_border_custom' => ['bool', false],
                'hover_border_width' => ['int', 2, [0, 6]],
                'hover_x'         => ['int', 0, [-20, 20]],
                'hover_y'         => ['int', 0, [-20, 20]],
                'duration'        => ['int', 200, [0, 1000]],
                'effect'          => ['enum', 'lift', ['none', 'lift', 'grow', 'shrink', 'shadow', 'glow', 'shine']],
            ],
        ]);
    }

    /** Tablet / mobile variants of the element alignments (name_align_t, name_align_m). '' = same as the larger screen. */
    private static function device_aligns(array $names) {
        $out = [];
        foreach ($names as $name) {
            foreach (['_t', '_m'] as $sfx) {
                $out[$name . '_align' . $sfx] = ['enum', '', ['', 'inherit', 'left', 'center', 'right']];
            }
        }
        return $out;
    }

    /** Sizes that can be set per device (tablet "_t", mobile "_m"), by section. */
    public static function device_size_keys() {
        return [
            'frame' => ['width', 'height'],
            'image' => ['side_width', 'side_height', 'top_width', 'top_height', 'bg_width', 'inline_width', 'inline_height'],
        ];
    }

    /**
     * Schema with the tablet / mobile variants of the device sizes added.
     * Value -1 = same as the larger screen.
     */
    private static function with_device_sizes(array $schema) {
        foreach (self::device_size_keys() as $section => $keys) {
            foreach ($keys as $key) {
                $value = $schema[$section][$key];
                $unit  = $schema[$section][$key . '_unit'];
                foreach (['_t', '_m'] as $sfx) {
                    $schema[$section][$key . $sfx]           = ['int', -1, [-1, $value[2][1]]];
                    $schema[$section][$key . $sfx . '_unit'] = $unit;
                }
            }
        }
        return $schema;
    }

    public static function defaults() {
        $out = [];
        foreach (self::schema() as $section => $fields) {
            foreach ($fields as $key => $def) {
                $out[$section][$key] = $def[1];
            }
        }
        return $out;
    }

    /**
     * Validate any (possibly partial) design against the schema and fill the gaps with defaults.
     */
    public static function sanitize($input) {
        if (is_string($input)) {
            $input = json_decode($input, true);
        }
        $input = is_array($input) ? $input : [];
        $out   = [];

        foreach (self::schema() as $section => $fields) {
            $values = isset($input[$section]) && is_array($input[$section]) ? $input[$section] : [];
            foreach ($fields as $key => $def) {
                $out[$section][$key] = array_key_exists($key, $values)
                    ? self::sanitize_value($values[$key], $def)
                    : $def[1];
            }
        }

        // "pulse" used to be a button effect: it is now a permanent (idle) effect.
        if ($out['button']['effect'] === 'pulse') {
            $out['button']['effect'] = 'none';
            if (empty($input['button']['idle_effect'])) {
                $out['button']['idle_effect'] = 'pulse';
            }
        }
        return $out;
    }

    private static function sanitize_value($value, $def) {
        list($type, $default) = $def;
        $opts = $def[2] ?? null;

        switch ($type) {
            case 'enum':
                $value = (string) $value;
                return in_array($value, $opts, true) ? $value : $default;
            case 'int':
                if (!is_numeric($value)) return $default;
                return max($opts[0], min($opts[1], (int) round((float) $value)));
            case 'bool':
                return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            case 'color':
                $value = trim((string) $value);
                if ($value === 'transparent') return $value;
                return sanitize_hex_color($value) ?: $default;
            case 'order':
                // Comma-separated list of the allowed items: unknown ones dropped, missing ones appended.
                // Tablet / mobile variants (default '') stay empty when not set: same order as the larger screen.
                if ($default === '' && (!is_string($value) || trim($value) === '')) return '';
                $items = is_string($value) ? array_map('trim', explode(',', $value)) : [];
                $items = array_values(array_unique(array_intersect($items, $opts)));
                return implode(',', array_merge($items, array_diff($opts, $items)));
            case 'url':
                return is_string($value) ? esc_url_raw($value) : $default;
            case 'html':
                return is_string($value) ? wp_kses_post($value) : $default;
            case 'text':
            default:
                return is_scalar($value) ? sanitize_text_field((string) $value) : $default;
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Storage helpers                                                    */
    /* ------------------------------------------------------------------ */

    public static function get_site_design() {
        $site = get_option(self::SITE_OPTION);
        return is_array($site) && $site ? self::sanitize($site) : null;
    }

    public static function get_popup_meta($popup_id) {
        $meta = get_post_meta($popup_id, self::META_KEY, true);
        $mode = is_array($meta) && ($meta['mode'] ?? '') === 'custom' ? 'custom' : 'site';
        $design = is_array($meta) && !empty($meta['design']) ? self::sanitize($meta['design']) : null;
        return ['mode' => $mode, 'design' => $design];
    }

    /**
     * Keys that belong to the popup itself (its content), even when its style
     * comes from the site design.
     */
    public static function content_keys() {
        /** Filters the keys that belong to each popup (its content) rather than to the site design. */
        return apply_filters('bapopup_design_content_keys', [
            'content' => ['source', 'badge', 'title', 'text', 'footnote', 'badge_show', 'title_show', 'text_show', 'footnote_show'],
            'image'   => ['url', 'alt', 'link_url', 'link_new_tab'],
            'buttons' => ['primary_show', 'primary_text', 'primary_action', 'primary_url', 'primary_new_tab',
                          'secondary_show', 'secondary_text', 'secondary_action', 'secondary_url', 'secondary_new_tab'],
        ]);
    }

    /** Site style + the popup's own content. */
    public static function with_content(array $style, array $content) {
        foreach (self::content_keys() as $section => $keys) {
            foreach ($keys as $key) {
                if (isset($content[$section]) && array_key_exists($key, $content[$section])) {
                    $style[$section][$key] = $content[$section][$key];
                }
            }
        }
        return $style;
    }

    /** Content used by popups created before the designer: their WordPress content, no image. */
    public static function legacy_content() {
        $c = self::defaults();
        $c['content']['source'] = 'editor';
        $c['image']['url'] = '';
        return $c;
    }

    /**
     * Design used on the front end for a popup, or null when the popup should keep
     * the classic (pre-designer) rendering.
     */
    public static function resolve($popup_id) {
        $meta = self::get_popup_meta($popup_id);
        if ($meta['mode'] === 'custom' && $meta['design']) {
            return $meta['design'];
        }
        $site = self::get_site_design();
        if (!$site) {
            return null;
        }
        return self::with_content($site, $meta['design'] ?: self::legacy_content());
    }

    /** Where the design of a popup comes from: custom | site | classic */
    public static function source_label($popup_id) {
        $meta = self::get_popup_meta($popup_id);
        if ($meta['mode'] === 'custom' && $meta['design']) return 'custom';
        return self::get_site_design() ? 'site' : 'classic';
    }

    public static function get_presets() {
        $presets = get_option(self::PRESETS_OPTION, []);
        if (!is_array($presets)) return [];
        $out = [];
        foreach ($presets as $id => $preset) {
            if (!is_array($preset) || empty($preset['design'])) continue;
            $out[] = [
                'id'      => sanitize_key($id),
                'name'    => sanitize_text_field($preset['name'] ?? ''),
                'created' => (int) ($preset['created'] ?? 0),
                'design'  => self::sanitize($preset['design']),
            ];
        }
        return $out;
    }

    /** Google Fonts stylesheet URL for the fonts a design uses (or '' if none). */
    public static function google_fonts_url(array $designs) {
        $fonts    = self::fonts();
        $families = [];
        foreach ($designs as $d) {
            foreach ([$d['frame']['font'] ?? '', $d['content']['title_font'] ?? '', $d['button']['font'] ?? ''] as $key) {
                if (!empty($fonts[$key]['google'])) {
                    $families[$fonts[$key]['google']] = true;
                }
            }
        }
        if (!$families) return '';
        return 'https://fonts.googleapis.com/css2?family=' . implode('&family=', array_keys($families)) . '&display=swap';
    }

    /** Rendered WordPress content of the popup (blocks, shortcodes), used when content.source = editor. */
    public static function editor_content($popup_id) {
        $popup = get_post($popup_id);
        if (!$popup) return '';
        return apply_filters('the_content', $popup->post_content); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
    }
}
