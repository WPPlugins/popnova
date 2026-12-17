<?php
namespace BApopUp\Modules;

if (!defined('ABSPATH')) exit;

/**
 * "Créer avec l'IA" with the customer's own API key (Popnova › Créer avec l'IA › Votre clé API):
 * Claude (Anthropic), OpenAI or Gemini (Google). The request goes straight from this WordPress site to that
 * provider, billed to the customer's account, with no monthly limit.
 *
 * Same instructions and answer format as the Popnova server (src/lib/ai.ts on the Popnova site): keep them
 * in step. The model is chosen from the list the provider gives for the key (free call), so new models
 * appear without an update. Plain HTTP through wp_remote_post(): a WordPress plugin does not ship the
 * providers' Composer-based SDKs.
 */
class Ai_Own {
    const OPTION     = 'bapopup_ai_own';
    /** Older versions stored a Claude key alone here. */
    const OLD_OPTION = 'bapopup_ai_api_key';

    const SYSTEM = <<<'EOT'
You are the popup designer built into Popnova, a WordPress popup plugin. A site owner describes the popup they want in a sentence or two; you create it: its design (colors, fonts, layout, texts, buttons, close button, animation) and its display settings (trigger, frequency, schedule, pages).

How to answer
- "title": a short internal name for the popup (max 60 characters), in the language of the request.
- "summary": one or two sentences, in the language of the request, telling the owner what you made and any choice they may want to change (for example "add your link to the button").
- "design_json": a JSON object encoded as a string: { "section": { "key": value } }. Use only the sections and keys of the design schema given below, with values that respect their type, options and ranges. Set only the keys you need: every key you leave out keeps its current value (the schema defaults for a new popup, or the current design when the owner is refining one). For a new popup, still set enough keys to give it a complete, coherent look: palette, fonts, sizes, frame, buttons and close button.
- "settings" and "locations": how and where the popup is shown (see below).

Design rules
- Make it look professional and on-brand for what is described: a coherent palette of 2 or 3 colors, strong contrast between text and background (WCAG AA at least), a clear hierarchy (badge, title, text, buttons), and one obvious main button.
- Write the popup's texts (badge, title, text, buttons, footnote) in the language of the request, short and persuasive. Never invent prices, discounts, dates or promo codes that the owner did not give; use a neutral wording instead.
- content.text accepts simple HTML only: <strong>, <em>, <br>, <a href="...">. Keep content.source = "builder".
- Colors are hex codes ("#1e293b") or "transparent". Empty color values mean "inherit" where the schema default is empty.
- Keys ending in _t (tablet) and _m (mobile) override the desktop value on smaller screens: -1 or "" means "same as the larger screen". Leave them alone unless the request asks for something specific on mobile or tablet.
- Images: you cannot create images. Use image.url or frame.bg_image only with a URL the owner gave; otherwise keep image.position = "none" and frame.bg_type "color" or "gradient".
- Buttons: an action "link" needs a URL. If the owner gave no URL, use the action "close" for the main button and say in the summary that they can add their link. For an age verification popup, the main button uses the action "age_confirm".
- Layouts: layout.mode "modal" (centered box), "fullscreen", "bar" (thin strip at the top or bottom: few words, inline buttons), "slidein" (small box in a corner: use a corner position).
- If the schema has a "form" section (signup form), enable it only when the owner wants to collect emails or sign-ups.

Settings
- trigger_type: "immediate", "delay" (then "delay" in seconds, typically 5 to 15), "scroll" (at 20% of the page) or "exit_intent" (when the mouse leaves the page, desktop). Choose what fits the goal when the owner does not say: exit intent for last-chance offers, a delay for newsletters, immediate for announcements and age checks.
- frequency: how many days before the same visitor sees it again: "0" = every visit, "0.021" = 30 minutes, "0.042" = 1 hour, "0.167" = 4 hours, "1" = 1 day, "7" = 1 week, "30" = 1 month, "365" = 1 year, "global" = the site's default setting. Use "global" unless the owner says otherwise or the goal clearly needs another value.
- Schedule: always_show = true shows it without end. To run it between dates, set always_show = false and start_date / end_date as YYYY-MM-DD (today's date is given in the request). Otherwise keep the dates empty.
- is_age_verification = true only for an age check (then minimum_age, 18 by default); such a popup shows until the visitor confirms.
- locations: ["everywhere"], or any of "home", "posts" (all blog posts), "pages" (all pages), and "page_<id>" for one page of the list given in the request. Default: ["everywhere"].

When refining an existing popup, change only what the new request asks and keep the rest as it is.
EOT;

    public static function providers() {
        return [
            'claude' => ['label' => 'Claude (Anthropic)', 'console' => 'console.anthropic.com › API Keys', 'prefix' => 'sk-ant-'],
            'openai' => ['label' => 'OpenAI (ChatGPT)', 'console' => 'platform.openai.com › API keys', 'prefix' => 'sk-'],
            'gemini' => ['label' => 'Gemini (Google)', 'console' => 'aistudio.google.com › Get API key', 'prefix' => ''],
        ];
    }

    /** Addresses of the providers (filterable, for tests). */
    private static function base($provider) {
        $bases = [
            'claude' => 'https://api.anthropic.com/v1',
            'openai' => 'https://api.openai.com/v1',
            'gemini' => 'https://generativelanguage.googleapis.com/v1beta',
        ];
        return untrailingslashit((string) apply_filters('bapopup_ai_api_base', $bases[$provider], $provider));
    }

    /** @return array{provider:string,key:string,model:string,models:string[]} */
    public static function settings() {
        $s = get_option(self::OPTION, null);
        if (!is_array($s)) {
            $old = (string) get_option(self::OLD_OPTION, '');
            $s   = $old !== '' ? ['provider' => 'claude', 'key' => $old, 'model' => 'claude-opus-5-5', 'models' => ['claude-opus-5-5']] : [];
        }
        return array_merge(['provider' => 'claude', 'key' => '', 'model' => '', 'models' => []], $s);
    }

    public static function has_key() {
        return self::settings()['key'] !== '';
    }

    /** "sk-ant-…a1b2": enough to recognize the key, never the key itself. */
    public static function hint() {
        $k = self::settings()['key'];
        return $k === '' ? '' : substr($k, 0, 7) . '…' . substr($k, -4);
    }

    /** What the screen may know: never the key. */
    public static function public_state() {
        $s = self::settings();
        return ['on' => $s['key'] !== '', 'provider' => $s['provider'], 'hint' => self::hint(), 'model' => $s['model'], 'models' => array_values($s['models'])];
    }

    public static function valid_format($provider, $key) {
        $patterns = [
            'claude' => '/^sk-ant-[A-Za-z0-9_\-]{20,200}$/',
            'openai' => '/^sk-[A-Za-z0-9_\-]{20,300}$/',
            // Classic keys (AIza…) and the newer format with dots (AQ.…).
            'gemini' => '/^[A-Za-z0-9_\-.]{30,200}$/',
        ];
        return isset($patterns[$provider]) && (bool) preg_match($patterns[$provider], $key);
    }

    public static function remove() {
        delete_option(self::OPTION);
        delete_option(self::OLD_OPTION);
    }

    /**
     * Checks the key with the provider's list of models (free), picks a good default model, then saves.
     *
     * @return array|\WP_Error public state
     */
    public static function save($provider, $key) {
        $models = self::list_models($provider, $key);
        if (is_wp_error($models)) return $models;
        if (!$models) {
            return new \WP_Error('bapopup_ai_models', __('Cette clé fonctionne, mais aucun modèle de texte n’est disponible sur ce compte.', 'popnova'));
        }
        update_option(self::OPTION, ['provider' => $provider, 'key' => $key, 'model' => self::default_model($provider, $models), 'models' => $models], false);
        delete_option(self::OLD_OPTION);
        return self::public_state();
    }

    /** @return array|\WP_Error public state */
    public static function set_model($model) {
        $s = self::settings();
        if ($s['key'] === '' || !in_array($model, $s['models'], true)) {
            return new \WP_Error('bapopup_ai_model', __('Ce modèle n’est pas disponible avec votre clé.', 'popnova'));
        }
        $s['model'] = $model;
        update_option(self::OPTION, $s, false);
        return self::public_state();
    }

    /* ------------------------------------------------------------------ */
    /*  Providers                                                          */
    /* ------------------------------------------------------------------ */

    private static function headers($provider, $key, $extra = []) {
        if ($provider === 'claude') {
            $h = ['x-api-key' => $key, 'anthropic-version' => '2026-10-21'];
        } elseif ($provider === 'openai') {
            $h = ['Authorization' => 'Bearer ' . $key];
        } else {
            $h = ['x-goog-api-key' => $key];
        }
        return $h + ['content-type' => 'application/json'] + $extra;
    }

    /** The provider's error message, or a short one when there is none. */
    private static function api_error($provider, $response) {
        $name = self::providers()[$provider]['label'];
        if (is_wp_error($response)) {
            /* translators: %s: AI provider (Claude, OpenAI, Gemini) */
            return new \WP_Error('bapopup_ai_network', sprintf(__('%s ne répond pas. Vérifiez la connexion de votre site et réessayez.', 'popnova'), $name));
        }
        $status = (int) wp_remote_retrieve_response_code($response);
        $body   = json_decode((string) wp_remote_retrieve_body($response), true);
        $msg    = is_array($body) && isset($body['error']['message']) ? (string) $body['error']['message'] : '';
        $data   = ['status' => $status, 'message' => $msg];
        if ($status === 401 || ($provider === 'gemini' && $status === 400 && stripos($msg, 'API key') !== false)) {
            /* translators: %s: AI provider (Claude, OpenAI, Gemini) */
            return new \WP_Error('bapopup_ai_key', sprintf(__('Cette clé API %s n’est pas valable : vérifiez-la et collez-la de nouveau.', 'popnova'), $name), $data);
        }
        if ($status === 429 || $status === 529 || $status >= 500) {
            $limit = $msg !== '' ? ' (' . $msg . ')' : '';
            /* translators: 1: AI provider (Claude, OpenAI, Gemini), 2: details from the provider, may be empty */
            return new \WP_Error('bapopup_ai_busy', sprintf(__('%1$s est très demandé ou votre limite est atteinte. Réessayez dans une minute%2$s.', 'popnova'), $name, $limit), $data);
        }
        /* translators: 1: AI provider (Claude, OpenAI, Gemini), 2: error message from the provider (in English) */
        return new \WP_Error('bapopup_ai_api', sprintf(__('%1$s a refusé la demande : %2$s', 'popnova'), $name, $msg !== '' ? $msg : 'HTTP ' . $status), $data);
    }

    /** Text models the key can use, best first. @return string[]|\WP_Error */
    public static function list_models($provider, $key) {
        $url = [
            'claude' => '/models?limit=100',
            'openai' => '/models',
            'gemini' => '/models?pageSize=1000',
        ][$provider];
        $r = wp_remote_get(self::base($provider) . $url, ['timeout' => 20, 'headers' => self::headers($provider, $key)]);
        if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) return self::api_error($provider, $r);
        $body = json_decode((string) wp_remote_retrieve_body($r), true);
        $ids  = [];
        if ($provider === 'gemini') {
            foreach ((array) ($body['models'] ?? []) as $m) {
                $id = preg_replace('#^models/#', '', (string) ($m['name'] ?? ''));
                if (strpos($id, 'gemini') === 0 && in_array('generateContent', (array) ($m['supportedGenerationMethods'] ?? []), true)
                    && !preg_match('/embedding|tts|image|audio|live|aqa|robotics|computer/i', $id)) {
                    $ids[] = $id;
                }
            }
        } else {
            foreach ((array) ($body['data'] ?? []) as $m) {
                $id = (string) ($m['id'] ?? '');
                if ($provider === 'claude' && strpos($id, 'claude') === 0) $ids[] = $id;
                if ($provider === 'openai' && preg_match('/^(gpt-\d|o\d)/', $id) && !preg_match('/audio|realtime|tts|transcribe|image|embedding|search|moderation|instruct|codex|vision|\d{4}-\d{2}-\d{2}/i', $id)) {
                    $ids[] = $id;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        usort($ids, function ($a, $b) use ($provider) { return self::rank($provider, $b) <=> self::rank($provider, $a) ?: strcmp($a, $b); });
        return array_slice($ids, 0, 40);
    }

    /** Version number in a model name: "gpt-5.6" → 5.6, "gemini-3.8-flash" → 3.8, "claude-opus-5-5" → 5.5. */
    private static function version($id) {
        return preg_match('/(\d+)(?:[.\-](\d{1,2}))?(?!\d)/', $id, $m) ? (float) ($m[1] . '.' . ($m[2] ?? '0')) : 0.0;
    }

    /**
     * Higher = better default. A strong general model fits popup design: Claude Opus, the main GPT model,
     * Gemini Flash (good and cheap). Previews, small and old variants come after.
     */
    private static function rank($provider, $id) {
        $v = self::version($id);
        $score = $v * 10;
        if (preg_match('/preview|exp|latest|beta/i', $id)) $score -= 5;
        if ($provider === 'claude') {
            if (strpos($id, 'opus') !== false) $score += 3;
            if (strpos($id, 'sonnet') !== false) $score += 2;
            if (strpos($id, 'mythos') !== false) $score -= 100; // Verified organizations only.
        } elseif ($provider === 'openai') {
            if (preg_match('/^gpt-\d+(\.\d+)?$/', $id)) $score += 4;      // The main model.
            if (preg_match('/mini|nano|pro|chat/i', $id)) $score -= 3;
            if (preg_match('/^o\d/', $id)) $score -= 20;                    // Older reasoning line.
        } else {
            if (preg_match('/flash(?!-lite)/', $id)) $score += 4;
            if (!preg_match('/flash|pro|lite/', $id)) $score -= 15; // Code names (gemini-4-argon…): often limited to some accounts.
            if (strpos($id, 'pro') !== false) $score += 2;
            if (strpos($id, 'lite') !== false) $score -= 2;
        }
        return $score;
    }

    private static function default_model($provider, array $models) {
        return $models[0];
    }

    /** JSON schema of the answer (shared by every provider). */
    private static function output_schema() {
        return [
            'type'                 => 'object',
            'additionalProperties' => false,
            'required'             => ['title', 'summary', 'design_json', 'settings', 'locations'],
            'properties'           => [
                'title'       => ['type' => 'string'],
                'summary'     => ['type' => 'string'],
                'design_json' => ['type' => 'string', 'description' => 'JSON object { section: { key: value } } with only the keys set.'],
                'settings'    => [
                    'type'                 => 'object',
                    'additionalProperties' => false,
                    'required'             => ['trigger_type', 'delay', 'frequency', 'always_show', 'start_date', 'end_date', 'is_age_verification', 'minimum_age'],
                    'properties'           => [
                        'trigger_type'        => ['type' => 'string', 'enum' => ['immediate', 'delay', 'scroll', 'exit_intent']],
                        'delay'               => ['type' => 'integer'],
                        'frequency'           => ['type' => 'string', 'enum' => ['global', '0', '0.021', '0.042', '0.167', '1', '7', '30', '365']],
                        'always_show'         => ['type' => 'boolean'],
                        'start_date'          => ['type' => 'string', 'description' => 'YYYY-MM-DD or empty'],
                        'end_date'            => ['type' => 'string', 'description' => 'YYYY-MM-DD or empty'],
                        'is_age_verification' => ['type' => 'boolean'],
                        'minimum_age'         => ['type' => 'integer'],
                    ],
                ],
                'locations'   => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
        ];
    }

    /** Gemini's response schema: upper-case types, no additionalProperties. */
    private static function gemini_schema(array $s) {
        $out = [];
        foreach ($s as $k => $v) {
            if ($k === 'additionalProperties') continue;
            if ($k === 'type') $out[$k] = strtoupper((string) $v);
            elseif ($k === 'properties') $out[$k] = array_map([self::class, 'gemini_schema'], $v);
            elseif ($k === 'items') $out[$k] = self::gemini_schema($v);
            else $out[$k] = $v;
        }
        return $out;
    }

    private static function post($provider, $path, $key, array $body, $extra_headers = []) {
        return wp_remote_post(self::base($provider) . $path, ['timeout' => 120, 'headers' => self::headers($provider, $key, $extra_headers), 'body' => wp_json_encode($body)]);
    }

    /**
     * Same answer as the Popnova server: ['title', 'summary', 'design' (keys set), 'settings', 'locations'].
     *
     * @param array $payload prompt, schema, pages, lang, current (optional)
     * @return array|\WP_Error
     */
    public static function generate(array $payload) {
        $s        = self::settings();
        $provider = $s['provider'];
        $key      = $s['key'];

        $context = ['today' => current_time('Y-m-d'), 'admin_language' => $payload['lang'], 'pages' => $payload['pages']];
        if (!empty($payload['current'])) $context['current_popup'] = $payload['current'];
        $schema_text = "Design schema (section.key: type, default, options or range):\n" . $payload['schema'];
        $user = "Context:\n" . wp_json_encode($context) . "\n\n" . (!empty($payload['current']) ? 'Change the current popup as follows' : 'Create this popup') . ":\n" . $payload['prompt'];

        // The chosen model first, then the next ones of the list (some listed models are closed to new accounts).
        $candidates = array_values(array_unique(array_merge([$s['model']], $s['models'])));
        $first_error = null;
        foreach (array_slice($candidates, 0, 4) as $model) {
            $result = self::request($provider, $key, $model, $schema_text, $user);
            if (!is_wp_error($result)) {
                if ($model !== $s['model']) {
                    // Keep the model that works for the next popups.
                    $s['model'] = $model;
                    update_option(self::OPTION, $s, false);
                    $result['model_changed'] = $model;
                }
                return $result;
            }
            $first_error = $first_error ?: $result;
            if (!self::model_unavailable($result)) return $result;
        }
        return $first_error;
    }

    /** "This model is no longer available / not found / not supported": worth trying another model of the list. */
    private static function model_unavailable(\WP_Error $e) {
        $d = (array) $e->get_error_data();
        $status = (int) ($d['status'] ?? 0);
        if ($status === 404) return true;
        return in_array($status, [400, 403], true)
            && (bool) preg_match('/no longer available|not found|not supported|does not exist|deprecated|not available|retired|decommissioned|do(?:es)? not have access/i', (string) ($d['message'] ?? ''));
    }

    /** One request to one model. @return array|\WP_Error */
    private static function request($provider, $key, $model, $schema_text, $user) {
        $json_rule = "\n\nAnswer with the JSON object only.";

        if ($provider === 'claude') {
            $body = [
                'model'         => $model,
                'max_tokens'    => 16000,
                'thinking'      => ['type' => 'adaptive'],
                'output_config' => ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => self::output_schema()]],
                'system'        => [
                    ['type' => 'text', 'text' => self::SYSTEM],
                    ['type' => 'text', 'text' => $schema_text, 'cache_control' => ['type' => 'ephemeral']],
                ],
                'messages'      => [['role' => 'user', 'content' => $user]],
            ];
            // If Claude declines (safety classifiers), the API retries on another model in the same call.
            $r = self::post('claude', '/messages', $key, $body + ['fallbacks' => 'default'], ['anthropic-beta' => 'server-side-fallback-2026-07-01']);
            if (!is_wp_error($r) && (int) wp_remote_retrieve_response_code($r) === 400) {
                // An older model may not take every option: the plain request.
                unset($body['output_config']['effort']);
                $r = self::post('claude', '/messages', $key, $body);
            }
            if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) return self::api_error('claude', $r);
            $m = json_decode((string) wp_remote_retrieve_body($r), true);
            if (($m['stop_reason'] ?? '') === 'refusal') return self::refused();
            $text = '';
            foreach ((array) ($m['content'] ?? []) as $block) {
                if (is_array($block) && ($block['type'] ?? '') === 'text') $text .= (string) $block['text'];
            }
            $cut = ($m['stop_reason'] ?? '') === 'max_tokens';
        } elseif ($provider === 'openai') {
            $body = [
                'model'                 => $model,
                'max_completion_tokens' => 16000,
                'messages'              => [
                    ['role' => 'system', 'content' => self::SYSTEM . "\n\n" . $schema_text],
                    ['role' => 'user', 'content' => $user],
                ],
                'response_format'       => ['type' => 'json_schema', 'json_schema' => ['name' => 'popup', 'strict' => true, 'schema' => self::output_schema()]],
            ];
            $r = self::post('openai', '/chat/completions', $key, $body);
            if (!is_wp_error($r) && (int) wp_remote_retrieve_response_code($r) === 400) {
                // A model without structured outputs: plain JSON mode.
                $body['response_format'] = ['type' => 'json_object'];
                $body['messages'][1]['content'] .= $json_rule;
                $r = self::post('openai', '/chat/completions', $key, $body);
            }
            if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) return self::api_error('openai', $r);
            $m      = json_decode((string) wp_remote_retrieve_body($r), true);
            $choice = $m['choices'][0] ?? [];
            if (!empty($choice['message']['refusal'])) return self::refused();
            $text = (string) ($choice['message']['content'] ?? '');
            $cut  = ($choice['finish_reason'] ?? '') === 'length';
        } else {
            $body = [
                'systemInstruction' => ['parts' => [['text' => self::SYSTEM . "\n\n" . $schema_text]]],
                'contents'          => [['role' => 'user', 'parts' => [['text' => $user]]]],
                'generationConfig'  => ['responseMimeType' => 'application/json', 'responseSchema' => self::gemini_schema(self::output_schema()), 'maxOutputTokens' => 16000],
            ];
            $path = '/models/' . rawurlencode($model) . ':generateContent';
            $r    = self::post('gemini', $path, $key, $body);
            if (!is_wp_error($r) && (int) wp_remote_retrieve_response_code($r) === 400 && stripos((string) wp_remote_retrieve_body($r), 'API key') === false) {
                // A model without response schemas: plain JSON.
                unset($body['generationConfig']['responseSchema']);
                $body['contents'][0]['parts'][0]['text'] .= $json_rule;
                $r = self::post('gemini', $path, $key, $body);
            }
            if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) return self::api_error('gemini', $r);
            $m    = json_decode((string) wp_remote_retrieve_body($r), true);
            $cand = $m['candidates'][0] ?? [];
            if (in_array($cand['finishReason'] ?? '', ['SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST', 'SPII'], true) || !empty($m['promptFeedback']['blockReason'])) return self::refused();
            $text = '';
            foreach ((array) ($cand['content']['parts'] ?? []) as $part) {
                if (isset($part['text']) && empty($part['thought'])) $text .= (string) $part['text'];
            }
            $cut = ($cand['finishReason'] ?? '') === 'MAX_TOKENS';
        }

        return self::parse($text, $cut);
    }

    private static function refused() {
        return new \WP_Error('bapopup_ai_refused', __('L’IA n’a pas pu créer ce popup. Reformulez votre demande.', 'popnova'));
    }

    /** The JSON answer (a code fence around it is tolerated, for the plain JSON modes). */
    private static function parse($text, $cut) {
        $text = trim((string) $text);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $text, $m)) $text = $m[1];
        $answer = json_decode($text, true);
        if ($cut || !is_array($answer)) {
            return new \WP_Error('bapopup_ai_answer', __('Le popup n’a pas pu être créé. Réessayez.', 'popnova'));
        }
        $design = $answer['design_json'] ?? ($answer['design'] ?? '');
        $design = is_array($design) ? $design : json_decode((string) $design, true);
        $clean  = [];
        foreach (is_array($design) ? $design : [] as $section => $values) {
            if (is_string($section) && preg_match('/^[a-z_]{1,40}$/', $section) && is_array($values)) $clean[$section] = $values;
        }
        return [
            'title'     => (string) ($answer['title'] ?? ''),
            'summary'   => (string) ($answer['summary'] ?? ''),
            'design'    => $clean,
            'settings'  => is_array($answer['settings'] ?? null) ? $answer['settings'] : [],
            'locations' => is_array($answer['locations'] ?? null) ? $answer['locations'] : [],
        ];
    }
}
