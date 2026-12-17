<?php
/**
 * KaajBondhu - Lightweight i18n core (phase 8).
 * Static PHP array dictionaries only — no framework i18n libs, no external services.
 *
 * Locale resolution: valid ?set_lang= GET (sets cookie+session, redirects) →
 * cookie kb_locale → session kb_locale → default 'en'.
 *
 * __(key, replacements): translate; missing key renders English (then the key)
 * and logs "[i18n] missing ..." so the completeness check sees it in the test log.
 * Placeholders use {name} tokens: __('search.show_n', ['n' => 12]).
 *
 * bn/hi dictionaries are MACHINE DRAFTS pending human review (phase 8 §8.2) —
 * sign-off is recorded in docs/phases/08-inclusive-ux.md before any launch claim.
 */
declare(strict_types=1);

const KB_LOCALES = ['en', 'bn', 'hi'];
const KB_DEFAULT_LOCALE = 'en';
const KB_LOCALE_COOKIE = 'kb_locale';

/**
 * Keys client-side JS reads from the #kb-i18n JSON blob (single source of truth).
 * Keep in sync with assets/js string usage — checked by tools/preview/i18ncheck.mjs.
 */
const KB_I18N_JS_KEYS = [
    // ai-assistant.js
    'ai.greeting', 'ai.invalid_image', 'ai.too_large', 'ai.not_configured',
    'ai.safety_label', 'ai.need_pro_help', 'ai.browse_workers', 'ai.find_workers',
    'ai.thinking', 'ai.uploaded_image', 'ai.uploaded_photo', 'ai.unable_process',
    'ai.search_workers', 'ai.network_error', 'ai.go_find_workers',
    // worker-search.js
    'search.counting', 'search.no_match', 'search.show_one', 'search.show_many',
    'search.apply_filters', 'search.updating', 'search.searching', 'search.unavailable',
    'search.load_fail', 'search.check_conn', 'search.please_retry', 'search.net_error',
    'search.found_one', 'search.found_many', 'search.sorted_by', 'search.pagination',
    'search.zero_title', 'search.zero_body',
    'search.geo_unsupported', 'search.geo_denied', 'search.geo_timeout',
    'search.worker_one', 'search.worker_many',
    'find.keyword', 'find.remove', 'find.remove_filter', 'find.zero_hint', 'find.clear_all_filters',
    'fchip.category', 'fchip.status', 'fchip.available_today', 'fchip.area', 'fchip.date',
    'fchip.time', 'fchip.min_wage', 'fchip.max_wage', 'fchip.min_exp', 'fchip.yrs',
    'fchip.village', 'fchip.town', 'fchip.district',
    'sort.relevance', 'sort.wage_asc', 'sort.wage_desc', 'sort.experience_desc', 'sort.availability_soon',
    'card.avail_none', 'card.avail_yes', 'card.avail_partial', 'card.avail_no',
    'card.demo', 'card.verified', 'card.pending', 'card.photo_alt', 'card.per_day',
    'card.yr_exp', 'card.yrs_exp', 'card.demo_note', 'card.updated',
    'card.view_profile', 'card.contact', 'card.wage_aria',
    'reason.exact', 'reason.date', 'reason.pin', 'reason.wage', 'reason.verified',
    // availability.js
    'avail.end_after_start',
    // special: array value (locale short month names)
    'months.short',
];

function kb_load_lang(string $locale): array
{
    static $cache = [];
    if (isset($cache[$locale])) {
        return $cache[$locale];
    }
    $file = __DIR__ . '/../lang/' . $locale . '.php';
    $dict = [];
    if (is_file($file)) {
        $loaded = require $file;
        if (is_array($loaded)) {
            $dict = $loaded;
        }
    }
    return $cache[$locale] = $dict;
}

/** Validate a locale tag; null when not supported. */
function kb_normalize_locale(?string $tag): ?string
{
    if ($tag === null) return null;
    $tag = strtolower(str_replace('_', '-', trim($tag)));
    if (in_array($tag, KB_LOCALES, true)) return $tag;
    $base = explode('-', $tag)[0];
    return in_array($base, KB_LOCALES, true) ? $base : null;
}

/** Resolve the active locale (cookie → session → default). Runs before any output. */
function kb_locale(): string
{
    static $resolved = null;
    if ($resolved !== null) return $resolved;

    // Handle an explicit switch request (plain link, no JS required).
    if (isset($_GET['set_lang'])) {
        $want = kb_normalize_locale((string)$_GET['set_lang']);
        if ($want !== null) {
            if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                @session_start();
            }
            $_SESSION[KB_LOCALE_COOKIE] = $want;
            if (!headers_sent()) {
                setcookie(KB_LOCALE_COOKIE, $want, [
                    'expires' => time() + 31536000,
                    'path' => '/',
                    'samesite' => 'Lax',
                    'httponly' => true,
                ]);
            }
            // Redirect to the same path without the switch param (local only — never open redirect).
            $isApi = str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api/');
            if (!$isApi && $_SERVER['REQUEST_METHOD'] === 'GET' && !headers_sent()) {
                $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
                $parts = explode('?', $uri, 2);
                $qs = [];
                if (!empty($parts[1])) {
                    parse_str($parts[1], $qs);
                }
                unset($qs['set_lang']);
                $target = $parts[0] . (!empty($qs) ? '?' . http_build_query($qs) : '');
                if (preg_match('#^/[A-Za-z0-9._~/-]*$#', $target)) {
                    header('Location: ' . $target, true, 302);
                    exit;
                }
            }
        }
    }

    $fromCookie = kb_normalize_locale($_COOKIE[KB_LOCALE_COOKIE] ?? null);
    if ($fromCookie !== null) {
        return $resolved = $fromCookie;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        $fromSession = kb_normalize_locale($_SESSION[KB_LOCALE_COOKIE] ?? null);
        if ($fromSession !== null) {
            return $resolved = $fromSession;
        }
    }
    return $resolved = KB_DEFAULT_LOCALE;
}

/** Active locale for <html lang>. */
function kb_lang_attr(): string
{
    return kb_locale();
}

/**
 * Translate a key. Falls back to English, then to the key itself (logged).
 * @param array<string,string|int|float> $replace {token} => value
 */
function __(string $key, array $replace = []): string
{
    $locale = kb_locale();
    $dict = kb_load_lang($locale);
    $text = $dict[$key] ?? null;
    if ($text === null && $locale !== KB_DEFAULT_LOCALE) {
        $en = kb_load_lang(KB_DEFAULT_LOCALE);
        $text = $en[$key] ?? null;
        if ($text !== null) {
            error_log('[i18n] missing in ' . $locale . ': ' . $key);
        }
    }
    if ($text === null) {
        error_log('[i18n] missing in all locales: ' . $key);
        $text = $key;
    }
    if ($replace) {
        $search = [];
        $values = [];
        foreach ($replace as $k => $v) {
            $search[] = '{' . $k . '}';
            $values[] = (string)$v;
        }
        $text = str_replace($search, $values, $text);
    }
    return $text;
}

/** Full dictionary for the active locale (JS consumes the emitted JSON blob). */
function kb_lang_dict(): array
{
    return kb_load_lang(kb_locale());
}

/**
 * JSON blob of the keys client-side JS needs — single source of truth (no second dictionary).
 * Emitted by header.php as <script type="application/json" id="kb-i18n">.
 * @param string[] $keys
 */
function kb_i18n_json(array $keys): string
{
    $out = [];
    foreach ($keys as $k) {
        if ($k === 'months.short') { // array value, not a dict string
            $out[$k] = kb_month_names_short(kb_locale());
            continue;
        }
        $out[$k] = __($k);
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Replace English month abbreviations in a formatted date with locale short names. */
function kb_localize_date_string(string $s): string
{
    $locale = kb_locale();
    if ($locale === 'en' || $s === '') {
        return $s;
    }
    $months = kb_month_names_short($locale);
    $en = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $map = array_combine($en, $months);
    return strtr($s, $map);
}

/** Locale-aware short month names (Western digits kept — wage/date clarity decision, phase 8). */
function kb_month_names_short(string $locale): array
{
    return match ($locale) {
        'bn' => ['জানু', 'ফেব্রু', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্ট', 'অক্টো', 'নভে', 'ডিসে'],
        'hi' => ['जन॰', 'फ़र॰', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुल॰', 'अग॰', 'सित॰', 'अक्ट॰', 'नव॰', 'दिस॰'],
        default => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    };
}

/** Plural-aware worker labels (EN singular/plural; bn/hi single form works for any count). */
function kb_n_workers(int $n): string
{
    return $n === 1 ? __('search.worker_one', ['n' => $n]) : __('search.worker_many', ['n' => $n]);
}

function kb_show_workers(int $n): string
{
    return __($n === 1 ? 'search.show_one' : 'search.show_many', ['n' => $n]);
}

function kb_found_workers(int $n): string
{
    return __($n === 1 ? 'search.found_one' : 'search.found_many', ['n' => $n]);
}

/**
 * Display-only category label/description overlay: translated when a cat.* key exists,
 * otherwise the DB text (DB rows stay the source of truth; overlay is display-only).
 */
function kb_cat_label(string $slug, string $fallback): string
{
    $locale = kb_locale();
    // EN keeps the database's own English text exactly (phase 8 decision);
    // bn/hi use the display overlay, falling back to the DB text.
    if ($locale === 'en' && $fallback !== '') return $fallback;
    $key = 'cat.' . $slug;
    $dict = kb_load_lang($locale);
    if (isset($dict[$key])) return $dict[$key];
    $en = kb_load_lang(KB_DEFAULT_LOCALE);
    return $fallback !== '' ? $fallback : ($en[$key] ?? $slug);
}

function kb_cat_desc(string $slug, string $fallback): string
{
    $locale = kb_locale();
    if ($locale === 'en' && $fallback !== '') return $fallback;
    $key = 'catdesc.' . $slug;
    $dict = kb_load_lang($locale);
    if (isset($dict[$key])) return $dict[$key];
    $en = kb_load_lang(KB_DEFAULT_LOCALE);
    return $fallback !== '' ? $fallback : ($en[$key] ?? '');
}

/** Convert a server-side flash/status message to the active locale when it is a known key. */
function kb_maybe_translate_message(string $message): string
{
    // Flash messages may carry a "i18n:key" prefix set by producers; plain text passes through.
    if (str_starts_with($message, 'i18n:')) {
        return __(substr($message, 5));
    }
    return $message;
}
