<?php
/**
 * Plugin Name: Moonstone's Around the World with Muse
 * Description: Your own Muse, Meta's personal AI agent, translates posts, comments, and the site title and description into nine languages. No external machine translation service is used.
 * Version: 2.0.6
 * Author: moonstonejp
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Text Domain: moonstones-around-the-world-with-muse
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * Moonstone's Around the World with Muse is free software. The MIT license is compatible
 * with the GNU General Public License.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Moonstone's Around the World with Muse.
 *
 * Muse is Meta's personal AI agent. The site owner's own Muse
 * translates posts, comments, and the site title
 * and description into nine languages and registers the translations
 * through the authenticated endpoints of this plugin. Each language
 * has its own address, including the original language.
 *
 * Publishing or updating a post, or approving a comment, stores a notice inside
 * this plugin. A Wake Up Muse space owned by the site owner polls
 * the notices endpoint once a minute with the same key, wakes the
 * owner's Muse, and the standing notices are translated together.
 * This plugin itself sends nothing to any external service.
 */
final class Moonstones_Around_The_World_With_Muse
{
    const VERSION = '2.0.6';

    // Translation records. These names and shapes are unchanged from
    // earlier versions, so existing translations keep showing.
    const META_KEY = '_muse_translates'; // Kept from earlier versions so existing translations keep showing.
    const COMMENT_META_KEY = '_muse_translates_comment';
    const OPTION_SITE = 'muse_translates_site';
    const OPTION_SECRET = 'muse_translates_secret';
    const OPTION_SETTINGS = 'muse_translates_settings';
    const OPTION_WAKE_QUEUE = 'muse_translates_wake_queue';
    const OPTION_VERSION = 'muse_translates_version';
    const COOKIE = 'muse_translates_lang'; // Kept so a reader's remembered language survives the rename.

    /** Language decided by the address prefix, if any. */
    private static $url_lang = '';

    /** Request path below the site home, with any prefix removed. */
    private static $request_rest = null;

    /**
     * The nine languages. Names are written in each language itself.
     *
     * @return array<string, array{name:string, html:string}>
     */
    public static function languages()
    {
        return [
            'ja'    => ['name' => '日本語',   'html' => 'ja'],
            'en'    => ['name' => 'English',  'html' => 'en'],
            'fr'    => ['name' => 'Français', 'html' => 'fr'],
            'zh-cn' => ['name' => '简体',     'html' => 'zh-CN'],
            'zh-tw' => ['name' => '繁體',     'html' => 'zh-TW'],
            'ko'    => ['name' => '한국어',    'html' => 'ko'],
            'es'    => ['name' => 'Español',  'html' => 'es'],
            'it'    => ['name' => 'Italiano', 'html' => 'it'],
            'de'    => ['name' => 'Deutsch',  'html' => 'de'],
        ];
    }

    /** Japanese names of the nine languages, for notices. */
    private static function language_names_ja()
    {
        return [
            'ja' => '日本語', 'en' => '英語', 'fr' => 'フランス語',
            'zh-cn' => '簡体字', 'zh-tw' => '繁体字', 'ko' => '韓国語',
            'es' => 'スペイン語', 'it' => 'イタリア語', 'de' => 'ドイツ語',
        ];
    }

    /**
     * The original language of the site, from the site language
     * setting of WordPress itself. There is no separate setting in
     * this plugin. A site language outside the nine falls back to
     * English.
     */
    public static function original_lang()
    {
        $locale = strtolower(str_replace('-', '_', (string) get_locale()));
        if (strpos($locale, 'zh_tw') === 0 || strpos($locale, 'zh_hk') === 0
            || strpos($locale, 'zh_mo') === 0 || strpos($locale, 'zh_hant') === 0) {
            return 'zh-tw';
        }
        if (strpos($locale, 'zh') === 0) {
            return 'zh-cn';
        }
        $primary = explode('_', $locale)[0];
        return isset(self::languages()[$primary]) ? $primary : 'en';
    }

    /** Languages to translate into: the nine minus the original. */
    public static function target_langs()
    {
        $langs = array_keys(self::languages());
        return array_values(array_diff($langs, [self::original_lang()]));
    }

    /**
     * The only setting: whether the language switcher is shown at
     * the top of the page. Everything else is decided by the shape
     * of the plugin and has no setting.
     */
    public static function settings()
    {
        $saved = get_option(self::OPTION_SETTINGS, []);
        $saved = is_array($saved) ? $saved : [];
        return [
            'auto_switcher' => isset($saved['auto_switcher']) ? (int) $saved['auto_switcher'] : 1,
        ];
    }

    /**
     * The language the browser asks for, matched against the nine.
     * Simplified and Traditional Chinese are told apart by script
     * and region. Returns an empty string when nothing matches;
     * callers fall back to English.
     */
    public static function browser_lang()
    {
        if (empty($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            return '';
        }
        $header = sanitize_text_field(wp_unslash($_SERVER['HTTP_ACCEPT_LANGUAGE']));
        $wishes = [];
        foreach (explode(',', $header) as $index => $part) {
            $pieces = array_map('trim', explode(';', trim($part)));
            $tag = strtolower($pieces[0] ?? '');
            if ($tag === '' || $tag === '*') {
                continue;
            }
            $quality = 1.0;
            foreach (array_slice($pieces, 1) as $piece) {
                if (strpos($piece, 'q=') === 0) {
                    $quality = (float) substr($piece, 2);
                }
            }
            if ($quality <= 0) {
                continue;
            }
            $wishes[] = ['tag' => $tag, 'quality' => $quality, 'index' => $index];
        }
        usort($wishes, function ($a, $b) {
            if ($a['quality'] === $b['quality']) {
                return $a['index'] <=> $b['index'];
            }
            return $a['quality'] < $b['quality'] ? 1 : -1;
        });
        foreach ($wishes as $wish) {
            $tag = $wish['tag'];
            if (strpos($tag, 'zh') === 0) {
                if (preg_match('/(^|-)hant(-|$)/', $tag)
                    || preg_match('/-(tw|hk|mo)(-|$)/', $tag)) {
                    return 'zh-tw';
                }
                return 'zh-cn';
            }
            $primary = explode('-', $tag)[0];
            if (isset(self::languages()[$primary])) {
                return $primary;
            }
        }
        return '';
    }

    /** Language remembered from an earlier choice, if valid. */
    private static function cookie_lang()
    {
        if (isset($_COOKIE[self::COOKIE])) {
            $lang = sanitize_key(wp_unslash($_COOKIE[self::COOKIE]));
            if (isset(self::languages()[$lang])) {
                return $lang;
            }
        }
        return '';
    }

    /**
     * The language being read. The address prefix decides. Without
     * a prefix the request is redirected before rendering (see
     * redirect_to_lang_url), so the fallbacks here only cover
     * rendering paths that run before that redirect.
     */
    public static function current_lang()
    {
        if (self::$url_lang !== '' && isset(self::languages()[self::$url_lang])) {
            return self::$url_lang;
        }
        if (isset($_GET['lang'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading a language choice from the address.
            $lang = sanitize_key(wp_unslash($_GET['lang'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (isset(self::languages()[$lang])) {
                return $lang;
            }
        }
        $cookie = self::cookie_lang();
        if ($cookie !== '') {
            return $cookie;
        }
        $browser = self::browser_lang();
        return $browser !== '' ? $browser : 'en';
    }

    /* -----------------------------------------------------------------
     * Language addresses
     * ----------------------------------------------------------------- */

    /**
     * Whether the site uses plain permalinks. Without rewrite
     * rules a language prefix in the path cannot be resolved by
     * the server, so language editions use the ?lang= form
     * instead of a prefixed path.
     */
    private static function uses_plain_permalinks()
    {
        return (string) get_option('permalink_structure', '') === '';
    }

    /** Path of the site home (for example /journal), or empty. */
    private static function home_path()
    {
        $path = (string) wp_parse_url((string) get_option('home', ''), PHP_URL_PATH);
        return rtrim($path, '/');
    }

    /**
     * Read the language prefix of the address before WordPress
     * interprets it. The address itself is not rewritten; prefixed
     * requests are interpreted through duplicated rewrite rules.
     *
     * @param bool $do_parse Whether WordPress should parse the request.
     * @return bool
     */
    public static function parse_lang_prefix($do_parse)
    {
        self::$url_lang = '';
        self::$request_rest = null;
        if (empty($_SERVER['REQUEST_URI'])) {
            return $do_parse;
        }
        $path = self::request_path();
        $home = self::home_path();
        if ($home !== '' && $path !== $home && strpos($path, $home . '/') !== 0) {
            return $do_parse;
        }
        $rest = $home === '' ? $path : substr($path, strlen($home));
        if ($rest === '' || $rest === false) {
            $rest = '/';
        }
        $segments = explode('/', trim($rest, '/'));
        $first = $segments[0] ?? '';
        if (!self::uses_plain_permalinks()
            && $first !== '' && isset(self::languages()[$first])) {
            self::$url_lang = $first;
            $stripped = '/' . implode('/', array_slice($segments, 1));
            if (substr($rest, -1) === '/' && substr($stripped, -1) !== '/') {
                $stripped .= '/';
            }
            self::$request_rest = $stripped;
        } else {
            self::$request_rest = $rest;
        }
        return $do_parse;
    }

    /**
     * Path of the address being read, with percent-encoded parts
     * kept as they are. sanitize_text_field() removes
     * percent-encoded parts, which would erase a Japanese post
     * name from the address and leave only the language prefix,
     * so the address is read without it; only control characters
     * and spaces, which never belong in an address, are removed.
     * The path is only matched against known shapes here and is
     * escaped again wherever it is printed or redirected to.
     */
    private static function request_path()
    {
        $uri = isset($_SERVER['REQUEST_URI'])
            ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/';
        $uri = (string) preg_replace('/[\x00-\x20\x7f]/', '', $uri);
        return (string) wp_parse_url($uri, PHP_URL_PATH);
    }

    /** Language codes as a rewrite-rule pattern. */
    private static function lang_pattern()
    {
        return '(' . implode('|', array_map(function ($code) {
            return preg_quote($code, '/');
        }, array_keys(self::languages()))) . ')';
    }

    /**
     * Duplicate the rewrite rules of WordPress with a language
     * prefix, so /en/article/ is interpreted as the article with
     * the language attached. Rules that must stay unprefixed (the
     * REST endpoints, the sitemap, feeds, the admin) are not
     * duplicated, and the unprefixed endpoints are stated first so
     * the editor can always save.
     *
     * @param array $rules Rewrite rules.
     * @return array
     */
    public static function rewrite_rules($rules)
    {
        if (!is_array($rules) || !$rules || self::uses_plain_permalinks()) {
            return $rules;
        }
        $pattern = self::lang_pattern();
        $prefixed = [
            '^wp-json/?$' => 'index.php?rest_route=/',
            '^wp-json/(.*)?' => 'index.php?rest_route=/$matches[1]',
            '^sitemap\.xml$' => 'index.php?sitemap=index',
        ] + self::sitemap_rules()
            + ['^' . $pattern . '/?$' => 'index.php?moonstones_around_the_world_with_muse_lang=$matches[1]'];
        foreach ($rules as $regex => $query) {
            if (preg_match('#^\^?(wp-json|wp-sitemap|robots\.txt|feed|comments/feed|wp-admin|wp-login|xmlrpc)#', $regex)) {
                continue;
            }
            $rest = ltrim((string) $regex, '^');
            if ($rest === '' || $rest === '$') {
                continue;
            }
            $shifted = preg_replace_callback('/\$matches\[(\d+)\]/', function ($m) {
                return '$matches[' . ((int) $m[1] + 1) . ']';
            }, (string) $query);
            $separator = (strpos($shifted, '?') === false) ? '?' : '&';
            $prefixed['^' . $pattern . '/' . $rest] = $shifted . $separator
                . 'moonstones_around_the_world_with_muse_lang=$matches[1]';
        }
        return $prefixed + $rules;
    }

    /**
     * @param array $vars Query variables.
     * @return array
     */
    public static function query_vars($vars)
    {
        $vars[] = 'moonstones_around_the_world_with_muse_lang';
        if (!in_array('rest_route', $vars, true)) {
            $vars[] = 'rest_route';
        }
        return $vars;
    }

    /**
     * Take the language decided by the rewrite rules. The
     * unprefixed REST endpoints are passed through from the address
     * itself, whatever the stored rules say, so saving in the
     * editor never depends on stale rules.
     *
     * @param array $query_vars Query variables.
     * @return array
     */
    public static function filter_request($query_vars)
    {
        $rest = self::$request_rest;
        if (is_string($rest) && ($rest === '/wp-json' || $rest === '/wp-json/'
            || strpos($rest, '/wp-json/') === 0)) {
            $route = substr($rest, strlen('/wp-json'));
            return ['rest_route' => ($route === '' || $route === false) ? '/' : $route];
        }
        if (!empty($query_vars['moonstones_around_the_world_with_muse_lang'])
            && isset(self::languages()[$query_vars['moonstones_around_the_world_with_muse_lang']])) {
            self::$url_lang = $query_vars['moonstones_around_the_world_with_muse_lang'];
        }
        return $query_vars;
    }

    /**
     * Rebuild the rewrite rules when the version changes. Replacing
     * the plugin files does not run the activation hook.
     */
    public static function maybe_flush_rules()
    {
        if (get_option(self::OPTION_VERSION) !== self::VERSION) {
            flush_rewrite_rules(false);
            update_option(self::OPTION_VERSION, self::VERSION, false);
            // Settings of earlier shapes that no longer exist.
            delete_option('muse_translates_wake');
            delete_option('muse_translates_wake_last');
        }
    }

    /** Whether a path must never receive a language prefix. */
    private static function is_excluded_rest($rest)
    {
        $rest = '/' . ltrim((string) $rest, '/');
        foreach (['/wp-admin', '/wp-login.php', '/wp-json', '/wp-content', '/wp-includes',
                  '/feed', '/comments/feed', '/wp-sitemap', '/robots.txt', '/xmlrpc.php'] as $prefix) {
            if ($rest === $prefix || strpos($rest, $prefix . '/') === 0
                || strpos($rest, $prefix . '.') === 0) {
                return true;
            }
        }
        return (bool) preg_match('/\.(xml|xsl)$/', $rest);
    }

    /**
     * The address of a site URL in the given language. An existing
     * prefix is replaced. External, admin, endpoint, and asset
     * addresses are returned unchanged.
     *
     * @param string      $url  URL to localize.
     * @param string|null $lang Language code; current when omitted.
     * @return string
     */
    public static function localize_url($url, $lang = null)
    {
        if (!is_string($url) || $url === '' || $url[0] === '#') {
            return $url;
        }
        $lang = $lang ?: self::current_lang();
        if (!isset(self::languages()[$lang])) {
            return $url;
        }
        $home = (string) get_option('home', '');
        $home_host = (string) wp_parse_url($home, PHP_URL_HOST);
        $parts = wp_parse_url($url);
        if ($parts === false || empty($parts['path'])) {
            return $url;
        }
        if (!empty($parts['host']) && $home_host !== ''
            && strcasecmp($parts['host'], $home_host) !== 0) {
            return $url;
        }
        $home_path = self::home_path();
        $path = $parts['path'];
        if ($home_path !== '' && $path !== $home_path
            && strpos($path, $home_path . '/') !== 0) {
            return $url;
        }
        $rest = $home_path === '' ? $path : substr($path, strlen($home_path));
        if ($rest === '' || $rest === false) {
            $rest = '/';
        }
        $segments = explode('/', trim($rest, '/'));
        if (($segments[0] ?? '') !== '' && isset(self::languages()[$segments[0]])) {
            $segments = array_slice($segments, 1);
            $rest = '/' . implode('/', $segments);
            if (substr($path, -1) === '/' && substr($rest, -1) !== '/') {
                $rest .= '/';
            }
        }
        if (self::is_excluded_rest($rest)) {
            return $url;
        }
        if (self::uses_plain_permalinks()) {
            $query = [];
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $query);
            }
            $query['lang'] = $lang;
            $out = '';
            if (!empty($parts['scheme'])) {
                $out .= $parts['scheme'] . '://';
            } elseif (!empty($parts['host'])) {
                $out .= '//';
            }
            if (!empty($parts['host'])) {
                $out .= $parts['host'];
                if (!empty($parts['port'])) {
                    $out .= ':' . $parts['port'];
                }
            }
            $out .= $home_path . ($rest === '/' ? '/' : $rest)
                . '?' . http_build_query($query);
            if (!empty($parts['fragment'])) {
                $out .= '#' . $parts['fragment'];
            }
            return $out;
        }
        $new_path = $home_path . '/' . $lang . ($rest === '/' ? '/' : $rest);
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
            unset($query['lang']);
        }
        $out = '';
        if (!empty($parts['scheme'])) {
            $out .= $parts['scheme'] . '://';
        } elseif (!empty($parts['host'])) {
            $out .= '//';
        }
        if (!empty($parts['host'])) {
            $out .= $parts['host'];
            if (!empty($parts['port'])) {
                $out .= ':' . $parts['port'];
            }
        }
        $out .= $new_path;
        if ($query) {
            $out .= '?' . http_build_query($query);
        }
        if (!empty($parts['fragment'])) {
            $out .= '#' . $parts['fragment'];
        }
        return $out;
    }

    /** Address of the current page in the given language. */
    public static function current_url_for($lang)
    {
        $rest = self::$request_rest;
        if ($rest === null) {
            $path = self::request_path();
            $home = self::home_path();
            $rest = $home !== '' && strpos($path, $home) === 0
                ? substr($path, strlen($home)) : $path;
            if ($rest === '' || $rest === false) {
                $rest = '/';
            }
            $segments = explode('/', trim($rest, '/'));
            if (($segments[0] ?? '') !== '' && isset(self::languages()[$segments[0]])) {
                $rest = '/' . implode('/', array_slice($segments, 1));
                if (substr($path, -1) === '/' && substr($rest, -1) !== '/') {
                    $rest .= '/';
                }
            }
        }
        $query = [];
        if (!empty($_SERVER['QUERY_STRING'])) {
            // Percent-encoded values are kept as they are;
            // sanitize_text_field() would remove them.
            parse_str(
                (string) preg_replace(
                    '/[\x00-\x20\x7f]/',
                    '',
                    (string) wp_unslash($_SERVER['QUERY_STRING'])
                ),
                $query
            );
            unset($query['lang']);
        }
        if (self::uses_plain_permalinks()) {
            $query['lang'] = $lang;
            return rtrim((string) get_option('home', ''), '/') . '/'
                . '?' . http_build_query($query);
        }
        $url = rtrim((string) get_option('home', ''), '/') . '/' . $lang
            . ($rest === '/' ? '/' : $rest);
        if ($query) {
            $url .= '?' . http_build_query($query);
        }
        return $url;
    }

    /**
     * Send an address without a language prefix to a language
     * edition: the remembered choice first, then the language the
     * browser asks for, then English. The old ?lang= form is
     * remembered and redirected the same way. An address that
     * already carries a prefix is read as it is.
     */
    public static function redirect_to_lang_url()
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)
            || is_feed() || is_robots() || is_trackback()
            || get_query_var('sitemap') || get_query_var('sitemap-stylesheet')
            || isset($_GET['sitemap']) || isset($_GET['sitemap-stylesheet'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the address only.
            return;
        }
        $method = strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? 'GET')));
        if ($method !== 'GET' && $method !== 'HEAD') {
            return;
        }
        if (self::is_excluded_rest(self::$request_rest ?? '/')
            || self::sitemap_request(self::$request_rest ?? '/') !== null) {
            return;
        }
        if (isset($_GET['lang'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $lang = sanitize_key(wp_unslash($_GET['lang'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (isset(self::languages()[$lang])) {
                self::remember_lang_cookie($lang);
                if (self::uses_plain_permalinks()) {
                    // The ?lang= form is the edition address itself
                    // under plain permalinks; nothing to redirect to.
                    return;
                }
                wp_safe_redirect(self::current_url_for($lang), 301);
                exit;
            }
        }
        if (self::$url_lang === '') {
            $lang = self::cookie_lang();
            if ($lang === '') {
                $lang = self::browser_lang();
            }
            if ($lang === '') {
                $lang = 'en';
            }
            wp_safe_redirect(self::current_url_for($lang), 302);
            exit;
        }
    }

    /**
     * Keep the prefix in the canonical redirect of WordPress.
     *
     * @param string $redirect_url  Redirect target.
     * @param string $requested_url Requested address.
     * @return string|false
     */
    public static function filter_redirect_canonical($redirect_url, $requested_url)
    {
        if (self::$url_lang === '' || !$redirect_url) {
            return $redirect_url;
        }
        $localized = self::localize_url($redirect_url, self::$url_lang);
        return $localized === $requested_url ? false : $localized;
    }

    /**
     * Point generated site links at the current language edition.
     *
     * @param string $url Generated URL.
     * @return string
     */
    public static function filter_link($url)
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)
            || (function_exists('wp_doing_cron') && wp_doing_cron())) {
            return $url;
        }
        return self::localize_url($url);
    }

    /** Point site links written inside post content the same way. */
    public static function localize_content_links($content)
    {
        if (!is_string($content) || strpos($content, 'href=') === false) {
            return $content;
        }
        return preg_replace_callback('/href=(["\'])([^"\']+)\1/', function ($m) {
            return 'href=' . $m[1]
                . esc_url(self::localize_url(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8')))
                . $m[1];
        }, $content);
    }

    /**
     * Point menu links at the current language edition. Menu text
     * itself is not translated.
     *
     * @param array $items Menu items.
     * @return array
     */
    public static function filter_menu_objects($items)
    {
        if (is_admin()) {
            return $items;
        }
        foreach ($items as $item) {
            if (!empty($item->url)) {
                $item->url = self::localize_url($item->url);
            }
        }
        return $items;
    }

    /**
     * Search-engine marks: each edition is its own canonical
     * address, the nine editions point at each other, and the
     * fallback edition is English.
     */
    public static function head_links()
    {
        if (is_admin() || is_feed() || is_robots() || is_404()) {
            return;
        }
        $current = self::current_lang();
        echo '<link rel="canonical" href="'
            . esc_url(self::current_url_for($current)) . '" />' . "\n";
        foreach (self::languages() as $code => $info) {
            echo '<link rel="alternate" hreflang="' . esc_attr($info['html'])
                . '" href="' . esc_url(self::current_url_for($code)) . '" />' . "\n";
        }
        echo '<link rel="alternate" hreflang="x-default" href="'
            . esc_url(self::current_url_for('en')) . '" />' . "\n";
        echo '<link rel="sitemap" type="application/xml" href="'
            . esc_url(rtrim((string) get_option('home', ''), '/') . '/wp-sitemap.xml')
            . '" />' . "\n";
    }

    /* -----------------------------------------------------------------
     * Sitemap
     * ----------------------------------------------------------------- */

    /**
     * Expand sitemap entries to every language edition.
     *
     * @param array $url_list Sitemap entries.
     * @return array
     */
    public static function expand_sitemap_urls($url_list)
    {
        $out = [];
        foreach ($url_list as $entry) {
            if (empty($entry['loc'])) {
                $out[] = $entry;
                continue;
            }
            foreach (array_keys(self::languages()) as $code) {
                $copy = $entry;
                $copy['loc'] = self::localize_url($entry['loc'], $code);
                $out[] = $copy;
            }
        }
        return $out;
    }

    /** Sitemap rewrite rules, in the same shape as WordPress core. */
    private static function sitemap_rules()
    {
        return [
            '^wp-sitemap\.xml$' => 'index.php?sitemap=index',
            '^wp-sitemap\.xsl$' => 'index.php?sitemap-stylesheet=sitemap',
            '^wp-sitemap-index\.xsl$' => 'index.php?sitemap-stylesheet=index',
            '^wp-sitemap-([a-z]+?)-([a-z\d_-]+?)-(\d+?)\.xml$'
                => 'index.php?sitemap=$matches[1]&sitemap-subtype=$matches[2]&paged=$matches[3]',
            '^wp-sitemap-([a-z]+?)-(\d+?)\.xml$'
                => 'index.php?sitemap=$matches[1]&paged=$matches[2]',
            // An entrance without an extension, for hosts that stop
            // addresses ending in an extension before WordPress.
            '^sitemap/?$' => 'index.php?sitemap=index',
        ];
    }

    /** Register the sitemap and endpoint rules explicitly. */
    public static function register_sitemap_rewrites()
    {
        foreach (['sitemap', 'sitemap-subtype', 'sitemap-stylesheet'] as $tag) {
            add_rewrite_tag('%' . $tag . '%', '([^?]+)');
        }
        foreach (self::sitemap_rules() as $regex => $query) {
            add_rewrite_rule($regex, $query, 'top');
        }
        add_rewrite_rule('^wp-json/?$', 'index.php?rest_route=/', 'top');
        add_rewrite_rule('^wp-json/(.*)?', 'index.php?rest_route=/$matches[1]', 'top');
        add_rewrite_rule('^sitemap\.xml$', 'index.php?sitemap=index', 'top');
    }

    /** Read a sitemap request from the address itself. */
    private static function sitemap_request($rest)
    {
        $rest = '/' . trim((string) $rest, '/');
        if ($rest === '/wp-sitemap.xml' || $rest === '/sitemap.xml' || $rest === '/sitemap') {
            return ['sitemap' => 'index'];
        }
        if ($rest === '/wp-sitemap.xsl') {
            return ['sitemap-stylesheet' => 'sitemap'];
        }
        if ($rest === '/wp-sitemap-index.xsl') {
            return ['sitemap-stylesheet' => 'index'];
        }
        if (preg_match('#^/wp-sitemap-([a-z]+?)-([a-z\d_-]+?)-(\d+?)\.xml$#', $rest, $m)) {
            return ['sitemap' => $m[1], 'sitemap-subtype' => $m[2], 'paged' => (int) $m[3]];
        }
        if (preg_match('#^/wp-sitemap-([a-z]+?)-(\d+?)\.xml$#', $rest, $m)) {
            return ['sitemap' => $m[1], 'paged' => (int) $m[2]];
        }
        return null;
    }

    /**
     * Serve the sitemap from this plugin, listing the home page and
     * every published post and page in all nine languages, so the
     * sitemap address never answers 404 on hosts where the core
     * generation does not run.
     */
    public static function serve_sitemap()
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }
        $rest = self::$request_rest;
        if ($rest === null) {
            $path = self::request_path();
            $home_path = self::home_path();
            $rest = $home_path !== '' && strpos($path, $home_path) === 0
                ? substr($path, strlen($home_path)) : $path;
        }
        if (self::sitemap_request($rest ?: '/') === null) {
            return;
        }
        $urls = [];
        $home = rtrim((string) get_option('home', ''), '/') . '/';
        foreach (array_keys(self::languages()) as $code) {
            $urls[] = self::localize_url($home, $code);
        }
        $posts = get_posts([
            'post_type' => ['post', 'page'],
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'modified',
            'order' => 'DESC',
        ]);
        foreach ($posts as $post) {
            $link = get_permalink($post);
            if (!$link) {
                continue;
            }
            foreach (array_keys(self::languages()) as $code) {
                $urls[] = self::localize_url($link, $code);
            }
        }
        status_header(200);
        header('Content-Type: application/xml; charset=UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (array_unique($urls) as $url) {
            echo '<url><loc>' . esc_url($url) . '</loc></url>' . "\n";
        }
        echo '</urlset>' . "\n";
        exit;
    }

    /**
     * Tell robots.txt where the sitemap is.
     *
     * @param string $output Robots output.
     * @param bool   $public Whether the site is public.
     * @return string
     */
    public static function robots_txt($output, $public)
    {
        if (!$public) {
            return $output;
        }
        $home = rtrim((string) get_option('home', ''), '/');
        $line = 'Sitemap: ' . $home . '/wp-sitemap.xml';
        if (strpos((string) $output, $line) === false) {
            $output = rtrim((string) $output) . "\n" . $line . "\n";
        }
        return $output;
    }

    /* -----------------------------------------------------------------
     * Translation records
     * ----------------------------------------------------------------- */

    /** All translations of a post, by language. */
    public static function translations($post_id)
    {
        $data = get_post_meta($post_id, self::META_KEY, true);
        return is_array($data) ? $data : [];
    }

    /** Translation of a post in one language, or null. */
    public static function translation($post_id, $lang)
    {
        $all = self::translations($post_id);
        if (!isset($all[$lang]) || !is_array($all[$lang])) {
            return null;
        }
        $t = $all[$lang];
        if (empty($t['title']) && empty($t['content'])) {
            return null;
        }
        return $t;
    }

    /** Save a post translation. The original is never rewritten. */
    public static function save_translation($post_id, $lang, $title, $content, $excerpt = '')
    {
        $all = self::translations($post_id);
        $all[$lang] = [
            'title'   => sanitize_text_field((string) $title),
            'content' => wp_kses_post((string) $content),
            'excerpt' => sanitize_text_field((string) $excerpt),
            'updated' => current_time('mysql'),
        ];
        update_post_meta($post_id, self::META_KEY, $all);
        return $all[$lang];
    }

    /** All translations of a comment, by language. */
    public static function comment_translations($comment_id)
    {
        $data = get_comment_meta($comment_id, self::COMMENT_META_KEY, true);
        return is_array($data) ? $data : [];
    }

    /** Translation of a comment in one language, or null. */
    public static function comment_translation($comment_id, $lang)
    {
        $all = self::comment_translations($comment_id);
        if (!isset($all[$lang]) || !is_array($all[$lang]) || empty($all[$lang]['content'])) {
            return null;
        }
        return $all[$lang];
    }

    /** Save a comment translation. The original is never rewritten. */
    public static function save_comment_translation($comment_id, $lang, $content)
    {
        $all = self::comment_translations($comment_id);
        $all[$lang] = [
            'content' => wp_kses_post((string) $content),
            'updated' => current_time('mysql'),
        ];
        update_comment_meta($comment_id, self::COMMENT_META_KEY, $all);
        return $all[$lang];
    }

    /** Translations of the site title and description, by language. */
    public static function site_translations()
    {
        $data = get_option(self::OPTION_SITE, []);
        return is_array($data) ? $data : [];
    }

    /** Save a site title and description translation. */
    public static function save_site_translation($lang, $name, $description)
    {
        $all = self::site_translations();
        $all[$lang] = [
            'name'        => sanitize_text_field((string) $name),
            'description' => sanitize_text_field((string) $description),
            'updated'     => current_time('mysql'),
        ];
        update_option(self::OPTION_SITE, $all, false);
        return $all[$lang];
    }

    /**
     * The key the owner's Muse uses at the endpoints. Created on
     * first use and shown on the settings screen to the owner only.
     */
    public static function secret()
    {
        $secret = get_option(self::OPTION_SECRET, '');
        if (!$secret) {
            $secret = wp_generate_password(48, false);
            update_option(self::OPTION_SECRET, $secret, false);
        }
        return $secret;
    }

    /* -----------------------------------------------------------------
     * Reading side
     * ----------------------------------------------------------------- */

    /** Remember a chosen language for a year. */
    public static function remember_lang_cookie($lang)
    {
        if (isset(self::languages()[$lang]) && !headers_sent()) {
            setcookie(self::COOKIE, $lang, [
                'expires'  => time() + YEAR_IN_SECONDS,
                'path'     => COOKIEPATH ?: '/',
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /**
     * Match the language attribute of the page to the edition.
     *
     * @param string $output Language attributes.
     * @return string
     */
    public static function html_lang($output)
    {
        $lang = self::current_lang();
        $html = self::languages()[$lang]['html'];
        return preg_replace('/lang="[^"]*"/', 'lang="' . esc_attr($html) . '"', $output, 1);
    }

    /** Small words shown to readers, in each of the nine languages. */
    private static function ui_strings($lang)
    {
        $all = [
            'ja'    => ['not_yet' => 'この記事の翻訳はまだ届いていません。原文のまま表示しています。', 'choose' => '言葉を選ぶ'],
            'en'    => ['not_yet' => 'The translation of this article has not arrived yet. Showing the original text.', 'choose' => 'Choose a language'],
            'fr'    => ['not_yet' => "La traduction de cet article n'est pas encore arrivée. Le texte original est affiché.", 'choose' => 'Choisir une langue'],
            'zh-cn' => ['not_yet' => '这篇文章的翻译还没有送到。下面显示的是原文。', 'choose' => '选择语言'],
            'zh-tw' => ['not_yet' => '這篇文章的翻譯還沒有送到。下面顯示的是原文。', 'choose' => '選擇語言'],
            'ko'    => ['not_yet' => '이 글의 번역이 아직 도착하지 않았습니다. 원문을 표시합니다.', 'choose' => '언어 선택'],
            'es'    => ['not_yet' => 'La traducción de este artículo aún no ha llegado. Se muestra el texto original.', 'choose' => 'Elegir idioma'],
            'it'    => ['not_yet' => 'La traduzione di questo articolo non è ancora arrivata. Viene mostrato il testo originale.', 'choose' => 'Scegli la lingua'],
            'de'    => ['not_yet' => 'Die Übersetzung dieses Artikels ist noch nicht angekommen. Der Originaltext wird gezeigt.', 'choose' => 'Sprache wählen'],
        ];
        return $all[$lang] ?? $all['en'];
    }

    /** Language switcher markup. */
    public static function switcher_html()
    {
        $current = self::current_lang();
        $ui = self::ui_strings($current);
        $out = '<nav class="moonstones-around-the-world-with-muse-switcher" aria-label="' . esc_attr($ui['choose']) . '">';
        foreach (self::languages() as $code => $info) {
            $active = ($code === $current) ? ' aria-current="true" class="is-current"' : '';
            $out .= '<a href="' . esc_url(self::current_url_for($code)) . '" hreflang="'
                . esc_attr($info['html']) . '" data-moonstones-around-the-world-with-muse-lang="' . esc_attr($code) . '"'
                . $active . '>' . esc_html($info['name']) . '</a>';
        }
        $out .= '</nav>';
        return $out;
    }

    /** Show the switcher at the top of the page, when enabled. */
    public static function inject_switcher()
    {
        if (is_admin() || !self::settings()['auto_switcher']) {
            return;
        }
        echo self::switcher_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built and escaped above.
    }

    /** Remember a language chosen in the switcher. */
    public static function enqueue_script()
    {
        if (is_admin()) {
            return;
        }
        $path = COOKIEPATH ?: '/';
        $js = '(function(){document.addEventListener("click",function(e){'
            . 'var a=e.target.closest("[data-moonstones-around-the-world-with-muse-lang]");if(!a)return;'
            . 'document.cookie=' . wp_json_encode(self::COOKIE . '=')
            . '+encodeURIComponent(a.getAttribute("data-moonstones-around-the-world-with-muse-lang"))'
            . '+' . wp_json_encode('; max-age=' . (int) YEAR_IN_SECONDS . '; path=' . $path . '; SameSite=Lax')
            . '+(location.protocol==="https:"?"; Secure":"");});})();';
        wp_register_script('moonstones-around-the-world-with-muse', false, [], self::VERSION, true);
        wp_enqueue_script('moonstones-around-the-world-with-muse');
        wp_add_inline_script('moonstones-around-the-world-with-muse', $js);
    }

    /** Styles for the switcher and the not-yet note. */
    public static function styles()
    {
        $css = '.moonstones-around-the-world-with-muse-switcher{display:flex;flex-wrap:wrap;gap:4px 14px;'
            . 'justify-content:center;padding:10px 16px;font-size:.92rem;line-height:1.6}'
            . '.moonstones-around-the-world-with-muse-switcher a{text-decoration:none;opacity:.75}'
            . '.moonstones-around-the-world-with-muse-switcher a:hover{opacity:1;text-decoration:underline}'
            . '.moonstones-around-the-world-with-muse-switcher a.is-current{opacity:1;font-weight:700;text-decoration:underline}'
            . '.moonstones-around-the-world-with-muse-not-yet{border:1px solid #e3d5c2;background:#fffdf8;'
            . 'border-radius:10px;padding:12px 16px;margin:0 0 1.2em;font-size:.95rem}';
        wp_register_style('moonstones-around-the-world-with-muse', false);
        wp_enqueue_style('moonstones-around-the-world-with-muse');
        wp_add_inline_style('moonstones-around-the-world-with-muse', $css);
    }

    /** Post number from an object, a number, or the current post. */
    private static function post_id_of($post)
    {
        if (is_object($post) && isset($post->ID)) {
            return (int) $post->ID;
        }
        if (is_numeric($post) && (int) $post > 0) {
            return (int) $post;
        }
        $current = get_post();
        return $current ? (int) $current->ID : 0;
    }

    /**
     * Post title in the current language.
     *
     * @param string $title   Original title.
     * @param mixed  $post_id Post object or number.
     * @return string
     */
    public static function filter_title($title, $post_id = 0)
    {
        if (is_admin()) {
            return $title;
        }
        $lang = self::current_lang();
        if ($lang === self::original_lang()) {
            return $title;
        }
        $id = self::post_id_of($post_id);
        if (!$id && is_singular()) {
            $id = (int) get_queried_object_id();
        }
        if (!$id) {
            return $title;
        }
        $t = self::translation($id, $lang);
        return ($t && !empty($t['title'])) ? esc_html($t['title']) : $title;
    }

    /**
     * Post content in the current language. When the translation
     * has not arrived, the original is shown with a small note on
     * single posts. Nothing is filled in by machine translation.
     *
     * @param string $content Original content.
     * @return string
     */
    public static function filter_content($content)
    {
        if (is_admin()) {
            return $content;
        }
        $lang = self::current_lang();
        if ($lang === self::original_lang()) {
            return self::localize_content_links($content);
        }
        // In block themes the loop flag is false while content is
        // rendered, so it cannot decide which post this is. The
        // current post covers listings; the queried object covers
        // single posts.
        $id = self::post_id_of(0);
        if (!$id || !get_post($id)) {
            $id = (int) get_queried_object_id();
        }
        if (!$id) {
            return $content;
        }
        $t = self::translation($id, $lang);
        if ($t && !empty($t['content'])) {
            return self::localize_content_links(wp_kses_post(
                apply_filters('moonstones_moonstones_around_the_world_with_muse_content', wpautop(wp_kses_post($t['content'])), $id, $lang)
            ));
        }
        if (is_singular()) {
            $ui = self::ui_strings($lang);
            return '<p class="moonstones-around-the-world-with-muse-not-yet">' . esc_html($ui['not_yet']) . '</p>'
                . self::localize_content_links($content);
        }
        return $content;
    }

    /**
     * Post title, content, and excerpt blocks in the current
     * language, for block themes.
     *
     * @param string $block_content Rendered block.
     * @param array  $block         Block data.
     * @param mixed  $instance      Block instance.
     * @return string
     */
    public static function render_block($block_content, $block, $instance = null)
    {
        if (is_admin()) {
            return $block_content;
        }
        $name = $block['blockName'] ?? '';
        if ($name === 'core/post-title') {
            return self::filter_post_title_block($block_content, $instance);
        }
        if ($name !== 'core/post-content' && $name !== 'core/post-excerpt') {
            return $block_content;
        }
        $lang = self::current_lang();
        if ($lang === self::original_lang()) {
            return $block_content;
        }
        $id = 0;
        if ($instance && isset($instance->context['postId'])) {
            $id = (int) $instance->context['postId'];
        }
        if (!$id) {
            $id = self::post_id_of(0);
        }
        if (!$id) {
            return $block_content;
        }
        $t = self::translation($id, $lang);
        if (!$t) {
            return $block_content;
        }
        if ($name === 'core/post-content') {
            if (empty($t['content'])) {
                return $block_content;
            }
            $inner = self::localize_content_links(wp_kses_post(
                apply_filters('moonstones_moonstones_around_the_world_with_muse_content', wpautop(wp_kses_post($t['content'])), $id, $lang)
            ));
        } else {
            $inner = !empty($t['excerpt'])
                ? esc_html($t['excerpt'])
                : (!empty($t['content'])
                    ? esc_html(wp_trim_words(wp_strip_all_tags($t['content']), 55, '…')) : '');
            if ($inner === '') {
                return $block_content;
            }
        }
        $pos = strpos($block_content, '>');
        $end = strrpos($block_content, '</');
        if ($pos === false || $end === false || $end <= $pos) {
            return $inner;
        }
        return substr($block_content, 0, $pos + 1) . $inner . substr($block_content, $end);
    }

    /**
     * Title block in the current language. The title filter alone
     * does not reach the title block of a single post in block
     * themes. Only the text inside the heading is replaced; the
     * link shape is kept.
     *
     * @param string $block_content Rendered block.
     * @param mixed  $instance      Block instance.
     * @return string
     */
    public static function filter_post_title_block($block_content, $instance = null)
    {
        $lang = self::current_lang();
        if ($lang === self::original_lang()) {
            return $block_content;
        }
        $id = 0;
        if ($instance && isset($instance->context['postId'])) {
            $id = (int) $instance->context['postId'];
        }
        if (!$id) {
            $id = self::post_id_of(0);
        }
        if (!$id && is_singular()) {
            $id = (int) get_queried_object_id();
        }
        if (!$id) {
            return $block_content;
        }
        $t = self::translation($id, $lang);
        if (!$t || empty($t['title'])) {
            return $block_content;
        }
        $translated = esc_html($t['title']);
        $post = get_post($id);
        $original = $post ? (string) $post->post_title : '';
        if ($original !== '') {
            foreach (array_unique([$original, esc_html($original)]) as $needle) {
                if (strpos($block_content, $needle) !== false) {
                    return str_replace($needle, $translated, $block_content);
                }
            }
        }
        if (preg_match('#^(<[^>]+>)(.*)(</[^>]+>)$#s', trim($block_content), $m)) {
            $inner = $m[2];
            if (preg_match('#^(<a\b[^>]*>)(.*)(</a>)$#s', trim($inner), $a)) {
                $inner = $a[1] . $translated . $a[3];
            } else {
                $inner = $translated;
            }
            return $m[1] . $inner . $m[3];
        }
        return $block_content;
    }

    /**
     * Excerpt in the current language.
     *
     * @param string $excerpt Original excerpt.
     * @param mixed  $post    Post object or number.
     * @return string
     */
    public static function filter_excerpt($excerpt, $post = null)
    {
        if (is_admin()) {
            return $excerpt;
        }
        $lang = self::current_lang();
        if ($lang === self::original_lang()) {
            return $excerpt;
        }
        $id = self::post_id_of($post);
        if (!$id) {
            return $excerpt;
        }
        $t = self::translation($id, $lang);
        if (!$t) {
            return $excerpt;
        }
        if (!empty($t['excerpt'])) {
            return esc_html($t['excerpt']);
        }
        if (!empty($t['content'])) {
            return esc_html(wp_trim_words(wp_strip_all_tags($t['content']), 55, '…'));
        }
        return $excerpt;
    }

    /**
     * Comment text in the current language. Without a translation
     * the original is shown. The admin and the endpoints always
     * read the original.
     *
     * @param string $comment_text Original comment text.
     * @param mixed  $comment      Comment object or number.
     * @return string
     */
    public static function filter_comment_text($comment_text, $comment = null)
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return $comment_text;
        }
        $comment_id = 0;
        if (is_object($comment) && isset($comment->comment_ID)) {
            $comment_id = (int) $comment->comment_ID;
        } elseif (is_numeric($comment) && (int) $comment > 0) {
            $comment_id = (int) $comment;
        }
        if (!$comment_id) {
            return $comment_text;
        }
        $t = self::comment_translation($comment_id, self::current_lang());
        return ($t && !empty($t['content'])) ? wp_kses_post($t['content']) : $comment_text;
    }

    /**
     * Site title or description in the current language. The admin,
     * the endpoints, and scheduled work always read the original,
     * so saving settings and reading sources are never disturbed.
     */
    private static function translated_site_value($key, $original)
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)
            || (function_exists('wp_doing_cron') && wp_doing_cron())) {
            return $original;
        }
        $lang = self::current_lang();
        if ($lang === self::original_lang()) {
            return $original;
        }
        $all = self::site_translations();
        return !empty($all[$lang][$key]) ? wp_strip_all_tags((string) $all[$lang][$key]) : $original;
    }

    /**
     * @param string $output Site information.
     * @param string $show   Which information.
     * @return string
     */
    public static function filter_bloginfo($output, $show)
    {
        if ($show !== 'name' && $show !== 'description') {
            return $output;
        }
        return self::translated_site_value($show, $output);
    }

    /**
     * Theme title and description blocks read the stored value
     * directly, bypassing the bloginfo filter, so the translation
     * is applied at the reading of the stored value itself. The
     * stored original is never rewritten.
     *
     * @param string $value Stored site title.
     * @return string
     */
    public static function filter_option_blogname($value)
    {
        return self::translated_site_value('name', $value);
    }

    /**
     * @param string $value Stored site description.
     * @return string
     */
    public static function filter_option_blogdescription($value)
    {
        return self::translated_site_value('description', $value);
    }

    /**
     * Browser tab title in the current language.
     *
     * @param array $parts Title parts.
     * @return array
     */
    public static function filter_document_title_parts($parts)
    {
        if (is_admin()) {
            return $parts;
        }
        $lang = self::current_lang();
        if ($lang === self::original_lang()) {
            return $parts;
        }
        if (!empty($parts['title']) && is_singular()) {
            $id = (int) get_queried_object_id();
            $t = $id ? self::translation($id, $lang) : null;
            if ($t && !empty($t['title'])) {
                $parts['title'] = wp_strip_all_tags((string) $t['title']);
            }
        }
        if (!empty($parts['site'])) {
            $all = self::site_translations();
            if (!empty($all[$lang]['name'])) {
                $parts['site'] = wp_strip_all_tags((string) $all[$lang]['name']);
            }
        }
        return $parts;
    }

    /**
     * Single post title in the current language. The tab title is
     * built from this, not from the title filter.
     *
     * @param string $title Original title.
     * @param mixed  $post  Post object or number.
     * @return string
     */
    public static function filter_single_post_title($title, $post = null)
    {
        if (is_admin()) {
            return $title;
        }
        $lang = self::current_lang();
        if ($lang === self::original_lang()) {
            return $title;
        }
        $id = self::post_id_of($post);
        if (!$id) {
            $id = (int) get_queried_object_id();
        }
        $t = $id ? self::translation($id, $lang) : null;
        return ($t && !empty($t['title'])) ? esc_html($t['title']) : $title;
    }

    /* -----------------------------------------------------------------
     * Endpoints for the owner's Muse
     * ----------------------------------------------------------------- */

    /**
     * Every endpoint requires the key in a header. The key is never
     * accepted in the address, where it would be written to logs.
     *
     * @param WP_REST_Request $request Request.
     * @return bool
     */
    public static function check_secret($request)
    {
        $given = $request->get_header('x-moonstones-around-the-world-with-muse-key');
        if (!$given) {
            // Header names from before the renames, so an already
            // connected Muse keeps working.
            $given = $request->get_header('x-around-the-world-with-muse-key');
        }
        if (!$given) {
            $given = $request->get_header('x-muse-translates-key');
        }
        return $given && hash_equals(self::secret(), (string) $given);
    }

    /** Register the endpoints. */
    public static function register_routes()
    {
        $routes = [
            ['/posts/(?P<id>\d+)/source', 'GET', 'rest_post_source'],
            ['/posts/(?P<id>\d+)/translations', 'GET', 'rest_post_status'],
            ['/posts/(?P<id>\d+)/translations/(?P<lang>[a-z-]+)', 'POST', 'rest_post_save'],
            ['/comments/(?P<id>\d+)/source', 'GET', 'rest_comment_source'],
            ['/comments/(?P<id>\d+)/translations', 'GET', 'rest_comment_status'],
            ['/comments/(?P<id>\d+)/translations/(?P<lang>[a-z-]+)', 'POST', 'rest_comment_save'],
            ['/site/source', 'GET', 'rest_site_source'],
            ['/site/translations', 'GET', 'rest_site_status'],
            ['/site/translations/(?P<lang>[a-z-]+)', 'POST', 'rest_site_save'],
            ['/wake/notices', 'GET', 'rest_wake_notices'],
            ['/wake/notices/ack', 'POST', 'rest_wake_ack'],
        ];
        foreach ($routes as $route) {
            // The later namespaces are the names from before the
            // renames, kept so an already connected Muse keeps
            // working. New setups use the first one.
            foreach (['moonstones-around-the-world-with-muse/v1', 'around-the-world-with-muse/v1', 'muse-translates/v1'] as $namespace) {
            register_rest_route($namespace, $route[0], [
                'methods'             => $route[1],
                'callback'            => [__CLASS__, $route[2]],
                'permission_callback' => [__CLASS__, 'check_secret'],
            ]);
            }
        }
    }

    /** Whether a language may receive a translation. */
    private static function is_target_lang($lang)
    {
        return isset(self::languages()[$lang]) && $lang !== self::original_lang();
    }

    /** Translation state of one record, by language. */
    private static function status_by_lang($found)
    {
        $status = [];
        foreach (array_keys(self::languages()) as $code) {
            if ($code === self::original_lang()) {
                $status[$code] = ['original' => true];
                continue;
            }
            $t = $found($code);
            $status[$code] = $t
                ? ['translated' => true, 'updated' => $t['updated'] ?? '']
                : ['translated' => false];
        }
        return $status;
    }

    /**
     * @param WP_REST_Request $request Request.
     * @return array|WP_Error
     */
    public static function rest_post_source($request)
    {
        $post = get_post((int) $request['id']);
        if (!$post) {
            return new WP_Error('moonstones_around_the_world_with_muse_not_found', __('Post not found.', 'moonstones-around-the-world-with-muse'), ['status' => 404]);
        }
        return [
            'post_id'       => $post->ID,
            'original_lang' => self::original_lang(),
            'title'         => $post->post_title,
            'content'       => $post->post_content,
            'excerpt'       => $post->post_excerpt,
            'status'        => $post->post_status,
            'link'          => get_permalink($post),
        ];
    }

    /**
     * @param WP_REST_Request $request Request.
     * @return array|WP_Error
     */
    public static function rest_post_status($request)
    {
        $id = (int) $request['id'];
        if (!get_post($id)) {
            return new WP_Error('moonstones_around_the_world_with_muse_not_found', __('Post not found.', 'moonstones-around-the-world-with-muse'), ['status' => 404]);
        }
        return [
            'post_id'   => $id,
            'languages' => self::status_by_lang(function ($code) use ($id) {
                return self::translation($id, $code);
            }),
        ];
    }

    /**
     * @param WP_REST_Request $request Request.
     * @return array|WP_Error
     */
    public static function rest_post_save($request)
    {
        $id = (int) $request['id'];
        $lang = sanitize_key($request['lang']);
        if (!self::is_target_lang($lang)) {
            return new WP_Error('moonstones_around_the_world_with_muse_bad_lang', __('That language cannot receive a translation.', 'moonstones-around-the-world-with-muse'), ['status' => 400]);
        }
        if (!get_post($id)) {
            return new WP_Error('moonstones_around_the_world_with_muse_not_found', __('Post not found.', 'moonstones-around-the-world-with-muse'), ['status' => 404]);
        }
        $title = (string) $request->get_param('title');
        $content = (string) $request->get_param('content');
        $excerpt = (string) $request->get_param('excerpt');
        if ($title === '' && $content === '') {
            return new WP_Error('moonstones_around_the_world_with_muse_empty', __('A title or content is required.', 'moonstones-around-the-world-with-muse'), ['status' => 400]);
        }
        $saved = self::save_translation(
            $id,
            $lang,
            sanitize_text_field($title),
            wp_kses_post($content),
            sanitize_textarea_field($excerpt)
        );
        return ['post_id' => $id, 'lang' => $lang, 'updated' => $saved['updated']];
    }

    /** Comment state as a word. */
    private static function comment_status_word($comment)
    {
        $approved = (string) $comment->comment_approved;
        if ($approved === '1') {
            return 'approved';
        }
        if ($approved === '0') {
            return 'pending';
        }
        return $approved;
    }

    /**
     * @param WP_REST_Request $request Request.
     * @return array|WP_Error
     */
    public static function rest_comment_source($request)
    {
        $comment = get_comment((int) $request['id']);
        if (!$comment) {
            return new WP_Error('moonstones_around_the_world_with_muse_not_found', __('Comment not found.', 'moonstones-around-the-world-with-muse'), ['status' => 404]);
        }
        $post = get_post((int) $comment->comment_post_ID);
        return [
            'comment_id'    => (int) $comment->comment_ID,
            'post_id'       => (int) $comment->comment_post_ID,
            'post_title'    => $post ? $post->post_title : '',
            'author_name'   => $comment->comment_author,
            'original_lang' => self::original_lang(),
            'content'       => $comment->comment_content,
            'status'        => self::comment_status_word($comment),
        ];
    }

    /**
     * @param WP_REST_Request $request Request.
     * @return array|WP_Error
     */
    public static function rest_comment_status($request)
    {
        $comment = get_comment((int) $request['id']);
        if (!$comment) {
            return new WP_Error('moonstones_around_the_world_with_muse_not_found', __('Comment not found.', 'moonstones-around-the-world-with-muse'), ['status' => 404]);
        }
        $id = (int) $comment->comment_ID;
        return [
            'comment_id' => $id,
            'post_id'    => (int) $comment->comment_post_ID,
            'languages'  => self::status_by_lang(function ($code) use ($id) {
                return self::comment_translation($id, $code);
            }),
        ];
    }

    /**
     * @param WP_REST_Request $request Request.
     * @return array|WP_Error
     */
    public static function rest_comment_save($request)
    {
        $id = (int) $request['id'];
        $lang = sanitize_key($request['lang']);
        if (!self::is_target_lang($lang)) {
            return new WP_Error('moonstones_around_the_world_with_muse_bad_lang', __('That language cannot receive a translation.', 'moonstones-around-the-world-with-muse'), ['status' => 400]);
        }
        if (!get_comment($id)) {
            return new WP_Error('moonstones_around_the_world_with_muse_not_found', __('Comment not found.', 'moonstones-around-the-world-with-muse'), ['status' => 404]);
        }
        $content = (string) $request->get_param('content');
        if (trim($content) === '') {
            return new WP_Error('moonstones_around_the_world_with_muse_empty', __('Translated comment content is required.', 'moonstones-around-the-world-with-muse'), ['status' => 400]);
        }
        $saved = self::save_comment_translation($id, $lang, wp_kses_post($content));
        return ['comment_id' => $id, 'lang' => $lang, 'updated' => $saved['updated']];
    }

    /**
     * @param WP_REST_Request $request Request.
     * @return array
     */
    public static function rest_site_source($request)
    {
        return [
            'original_lang' => self::original_lang(),
            'name'          => get_option('blogname', ''),
            'description'   => get_option('blogdescription', ''),
        ];
    }

    /**
     * @param WP_REST_Request $request Request.
     * @return array
     */
    public static function rest_site_status($request)
    {
        $all = self::site_translations();
        return [
            'languages' => self::status_by_lang(function ($code) use ($all) {
                return !empty($all[$code]) ? $all[$code] : null;
            }),
        ];
    }

    /**
     * @param WP_REST_Request $request Request.
     * @return array|WP_Error
     */
    public static function rest_site_save($request)
    {
        $lang = sanitize_key($request['lang']);
        if (!self::is_target_lang($lang)) {
            return new WP_Error('moonstones_around_the_world_with_muse_bad_lang', __('That language cannot receive a translation.', 'moonstones-around-the-world-with-muse'), ['status' => 400]);
        }
        $name = sanitize_text_field((string) $request->get_param('name'));
        $description = sanitize_text_field((string) $request->get_param('description'));
        if ($name === '' && $description === '') {
            return new WP_Error('moonstones_around_the_world_with_muse_empty', __('A title or a description is required.', 'moonstones-around-the-world-with-muse'), ['status' => 400]);
        }
        $saved = self::save_site_translation($lang, $name, $description);
        return ['lang' => $lang, 'updated' => $saved['updated']];
    }

    /* -----------------------------------------------------------------
     * Notices that wake the owner's Muse
     * ----------------------------------------------------------------- */

    /** Standing notices, keyed by their notice key. */
    public static function wake_queue()
    {
        $saved = get_option(self::OPTION_WAKE_QUEUE, []);
        return is_array($saved) ? $saved : [];
    }

    /**
     * A key that tells the same event apart from others. The same
     * event always makes the same key, so a notice never stands
     * twice. A post uses its modified time, so publishing again
     * after returning to draft is a new event. A comment uses its
     * posted time, so approving again is the same event and the
     * same translation work.
     */
    public static function wake_notice_key($kind, $target_id, $stamp)
    {
        $site = rtrim((string) get_option('home', ''), '/');
        return hash('sha256', implode('|', [$site, (string) $kind, (string) (int) $target_id, (string) $stamp]));
    }

    /** Names and codes of the languages to translate into. */
    private static function wake_language_list_text()
    {
        $names = self::language_names_ja();
        $pieces = [];
        foreach (self::target_langs() as $code) {
            $pieces[] = $names[$code] . '（' . $code . '）';
        }
        return implode('、', $pieces);
    }

    /** Opening words of a text, without markup, cut when long. */
    private static function wake_excerpt_text($text, $length = 200)
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $text)));
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($text, 'UTF-8') > $length) {
                $text = mb_substr($text, 0, $length, 'UTF-8') . '…';
            }
            return $text;
        }
        return strlen($text) > $length ? substr($text, 0, $length) . '…' : $text;
    }

    private static function wake_site_line()
    {
        return 'サイト：' . rtrim((string) get_option('home', ''), '/') . '/';
    }

    /**
     * Body of a post notice: the least the woken Muse needs to
     * start work. The key itself is never included.
     */
    private static function wake_post_body($post, $event = 'published')
    {
        $is_update = $event === 'updated';
        $excerpt = trim((string) $post->post_excerpt) !== ''
            ? self::wake_excerpt_text($post->post_excerpt)
            : self::wake_excerpt_text($post->post_content);
        $lines = [
            $is_update ? '種類：投稿（更新）' : '種類：投稿（公開）',
            self::wake_site_line(),
            '記事番号：' . (int) $post->ID,
            '記事の題名：' . $post->post_title,
            '抜粋：' . $excerpt,
            '原文を読む受け口：' . rest_url('moonstones-around-the-world-with-muse/v1/posts/' . (int) $post->ID . '/source'),
            '翻訳を登録する受け口：' . rest_url('moonstones-around-the-world-with-muse/v1/posts/' . (int) $post->ID . '/translations/')
                . '<言葉>',
            '言葉：' . self::wake_language_list_text(),
            $is_update
                ? 'お願い：これは公開済み記事の更新です。合鍵を使って新しい原文を読み、既にある翻訳も含め、言葉の一覧の言葉すべてへ訳し直して、言葉ごとに登録してください。既に翻訳済みであることを理由に飛ばさないでください。'
                    . '合鍵はこの知らせに含まれていません。連携済みの合鍵を使ってください。'
                : 'お願い：合鍵を使って原文を読み、言葉の一覧の言葉へ翻訳して、言葉ごとに登録してください。'
                    . '合鍵はこの知らせに含まれていません。連携済みの合鍵を使ってください。',
        ];
        return implode("\n", $lines);
    }

    /** Body of a comment notice. The key itself is never included. */
    private static function wake_comment_body($comment)
    {
        $post = get_post((int) $comment->comment_post_ID);
        $lines = [
            '種類：コメント',
            self::wake_site_line(),
            'コメント番号：' . (int) $comment->comment_ID,
            '記事番号：' . (int) $comment->comment_post_ID,
            '記事の題名：' . ($post ? $post->post_title : ''),
            'コメントの投稿者：' . $comment->comment_author,
            'コメント本文の冒頭：' . self::wake_excerpt_text($comment->comment_content),
            '原文を読む受け口：' . rest_url('moonstones-around-the-world-with-muse/v1/comments/' . (int) $comment->comment_ID . '/source'),
            '翻訳を登録する受け口：' . rest_url('moonstones-around-the-world-with-muse/v1/comments/' . (int) $comment->comment_ID . '/translations/')
                . '<言葉>',
            '言葉：' . self::wake_language_list_text(),
            'お願い：合鍵を使って原文を読み、言葉の一覧の言葉へ翻訳して、言葉ごとに登録してください。'
                . '合鍵はこの知らせに含まれていません。連携済みの合鍵を使ってください。',
        ];
        return implode("\n", $lines);
    }

    /**
     * The post number a standing post notice belongs to. Notices
     * stored by earlier versions carry it only in the body.
     */
    private static function wake_notice_post_id($notice)
    {
        if (!empty($notice['target_id'])) {
            return (int) $notice['target_id'];
        }
        if (!empty($notice['body'])
            && preg_match('/^記事番号：([0-9]+)$/mu', (string) $notice['body'], $matches)) {
            return (int) $matches[1];
        }
        return 0;
    }

    /**
     * Store a post notice, replacing any standing notice for the
     * same post. Consecutive edits therefore leave only the newest
     * notice, and an acknowledgement for an older notice that was
     * already collected cannot remove the newer one.
     */
    private static function wake_enqueue_post($post, $event)
    {
        $stamp = !empty($post->post_modified_gmt) ? $post->post_modified_gmt : $post->post_date_gmt;
        return self::wake_enqueue(
            'post',
            $event === 'updated' ? '投稿更新の知らせ' : '投稿の知らせ',
            self::wake_post_body($post, $event),
            self::wake_notice_key('post', (int) $post->ID, $stamp),
            [
                'target_id' => (int) $post->ID,
                'event'     => (string) $event,
            ],
            (int) $post->ID
        );
    }

    /**
     * Store a notice inside this plugin. The space polls once a
     * minute with the key, takes the standing notices, and wakes
     * the owner's Muse once for all of them. A notice with the
     * same key never stands twice. At most one hundred notices
     * are kept, oldest first out. Storing never breaks the post
     * or comment itself.
     */
    public static function wake_enqueue($kind, $title, $body, $notice_key, $extra = [], $replace_post_id = 0)
    {
        $queue = self::wake_queue();
        if ((int) $replace_post_id > 0) {
            foreach ($queue as $standing_key => $standing) {
                if (is_array($standing)
                    && ($standing['kind'] ?? '') === 'post'
                    && self::wake_notice_post_id($standing) === (int) $replace_post_id) {
                    unset($queue[$standing_key]);
                }
            }
        }
        if (isset($queue[$notice_key])) {
            return false;
        }
        $queue[$notice_key] = array_merge([
            'notice_key' => (string) $notice_key,
            'kind'       => (string) $kind,
            'title'      => (string) $title,
            'body'       => (string) $body,
            'created'    => current_time('mysql'),
        ], is_array($extra) ? $extra : []);
        if (count($queue) > 100) {
            $queue = array_slice($queue, -100, null, true);
        }
        update_option(self::OPTION_WAKE_QUEUE, $queue, false);
        return true;
    }

    /**
     * Hand the standing notices to the space that came with the
     * key. Taking them does not remove them; the acknowledgement
     * does.
     *
     * @param WP_REST_Request $request Request.
     * @return array
     */
    public static function rest_wake_notices($request)
    {
        return ['notices' => array_values(self::wake_queue())];
    }

    /**
     * Acknowledgement: the space recorded the notices and woke the
     * owner's Muse, so they leave the queue.
     *
     * @param WP_REST_Request $request Request.
     * @return array|WP_Error
     */
    public static function rest_wake_ack($request)
    {
        $keys = $request->get_param('notice_keys');
        if (!is_array($keys)) {
            $keys = $request->get_param('noticeKeys');
        }
        if (!is_array($keys)) {
            return new WP_Error('moonstones_around_the_world_with_muse_bad_keys', __('A list of notice keys is required.', 'moonstones-around-the-world-with-muse'), ['status' => 400]);
        }
        $queue = self::wake_queue();
        $removed = 0;
        foreach ($keys as $key) {
            $key = sanitize_text_field((string) $key);
            if (isset($queue[$key])) {
                unset($queue[$key]);
                $removed++;
            }
        }
        update_option(self::OPTION_WAKE_QUEUE, $queue, false);
        return ['removed' => $removed, 'waiting' => count($queue)];
    }

    /**
     * A post becoming published stores a notice. Posts and pages
     * only. An already published post is handled by the update
     * handler below, so one save never stores both notices.
     *
     * @param string  $new_status New status.
     * @param string  $old_status Old status.
     * @param WP_Post $post       Post.
     */
    public static function wake_on_post_status($new_status, $old_status, $post)
    {
        if ($new_status !== 'publish' || $old_status === 'publish' || !$post) {
            return;
        }
        if (!in_array($post->post_type, ['post', 'page'], true)) {
            return;
        }
        if (function_exists('wp_is_post_revision') && wp_is_post_revision($post)) {
            return;
        }
        if (function_exists('wp_is_post_autosave') && wp_is_post_autosave($post)) {
            return;
        }
        self::wake_enqueue_post($post, 'published');
    }

    /**
     * Updating an already published post stores a notice when the
     * title, body, or excerpt actually changed. Drafts, private
     * posts, autosaves, revisions, and saves that change none of
     * those three fields store nothing.
     *
     * @param int     $post_id     Post number.
     * @param WP_Post $post_after  Post after the update.
     * @param WP_Post $post_before Post before the update.
     */
    public static function wake_on_post_updated($post_id, $post_after, $post_before)
    {
        if (!$post_after || !$post_before) {
            return;
        }
        if ($post_after->post_status !== 'publish' || $post_before->post_status !== 'publish') {
            return;
        }
        if (!in_array($post_after->post_type, ['post', 'page'], true)) {
            return;
        }
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            || (function_exists('wp_is_post_revision') && wp_is_post_revision($post_after))
            || (function_exists('wp_is_post_autosave') && wp_is_post_autosave($post_after))) {
            return;
        }
        if ((string) $post_after->post_title === (string) $post_before->post_title
            && (string) $post_after->post_content === (string) $post_before->post_content
            && (string) $post_after->post_excerpt === (string) $post_before->post_excerpt) {
            return;
        }
        self::wake_enqueue_post($post_after, 'updated');
    }

    /** Store a notice for an approved comment. */
    private static function wake_send_comment_notice($comment)
    {
        if (!$comment || (string) $comment->comment_approved !== '1') {
            return;
        }
        $type = (string) ($comment->comment_type ?? '');
        if ($type !== '' && $type !== 'comment') {
            return;
        }
        $stamp = !empty($comment->comment_date_gmt) ? $comment->comment_date_gmt : $comment->comment_date;
        self::wake_enqueue(
            'comment',
            'コメントの知らせ',
            self::wake_comment_body($comment),
            self::wake_notice_key('comment', (int) $comment->comment_ID, $stamp),
            [
                'target_id' => (int) $comment->comment_ID,
                'event'     => 'approved',
            ]
        );
    }

    /**
     * A comment posted already approved stores a notice.
     *
     * @param int        $comment_id       Comment number.
     * @param int|string $comment_approved Approval state.
     */
    public static function wake_on_comment_post($comment_id, $comment_approved)
    {
        if ((string) $comment_approved !== '1') {
            return;
        }
        self::wake_send_comment_notice(get_comment((int) $comment_id));
    }

    /**
     * A comment becoming approved stores a notice.
     *
     * @param string     $new_status New status.
     * @param string     $old_status Old status.
     * @param WP_Comment $comment    Comment.
     */
    public static function wake_on_comment_status($new_status, $old_status, $comment)
    {
        if ($new_status !== 'approved' || $old_status === 'approved') {
            return;
        }
        self::wake_send_comment_notice($comment);
    }

    /* -----------------------------------------------------------------
     * Settings screen
     *
     * The whole screen: the key, the button that remakes it, the
     * switcher choice, and the save button. Nothing else.
     * ----------------------------------------------------------------- */

    /** Add the settings screen under Settings. */
    public static function admin_menu()
    {
        add_options_page(
            "Moonstone's Around the World with Muse",
            "Moonstone's Around the World with Muse",
            'manage_options',
            'moonstones-around-the-world-with-muse',
            [__CLASS__, 'settings_page']
        );
    }

    /** Settings screen. Capability and nonce checked on every post. */
    public static function settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        if (isset($_POST['moonstones_around_the_world_with_muse_regenerate'])
            && check_admin_referer('moonstones_around_the_world_with_muse_settings')) {
            update_option(self::OPTION_SECRET, wp_generate_password(48, false), false);
            echo '<div class="notice notice-success"><p>'
                . esc_html__('The key was remade. Give the new key to your Muse as well.', 'moonstones-around-the-world-with-muse')
                . '</p></div>';
        } elseif (isset($_POST['moonstones_around_the_world_with_muse_save'])
            && check_admin_referer('moonstones_around_the_world_with_muse_settings')) {
            update_option(self::OPTION_SETTINGS, [
                'auto_switcher' => isset($_POST['auto_switcher']) ? 1 : 0,
            ]);
            echo '<div class="notice notice-success"><p>'
                . esc_html__('Saved.', 'moonstones-around-the-world-with-muse') . '</p></div>';
        }
        $settings = self::settings();
        ?>
        <div class="wrap">
            <h1>Moonstone's Around the World with Muse</h1>
            <p><?php
                echo esc_html(sprintf(
                    /* translators: %s: plugin version. */
                    __('Your Muse translates posts, comments, and the site title and description into nine languages. Version %s.', 'moonstones-around-the-world-with-muse'),
                    self::VERSION
                ));
            ?></p>
            <form method="post">
                <?php wp_nonce_field('moonstones_around_the_world_with_muse_settings'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php echo esc_html__('Key for your Muse (API key)', 'moonstones-around-the-world-with-muse'); ?></th>
                        <td>
                            <code><?php echo esc_html(self::secret()); ?></code>
                            <p class="description"><?php
                                echo esc_html(sprintf(
                                    /* translators: %s: endpoint address. */
                                    __('Give this key only to your Muse, through the secure entry screen. That screen asks for an API key; it is this same key. Do not publish it. The endpoints are at %s.', 'moonstones-around-the-world-with-muse'),
                                    rest_url('moonstones-around-the-world-with-muse/v1/')
                                ));
                            ?></p>
                            <button class="button" name="moonstones_around_the_world_with_muse_regenerate" value="1"><?php
                                echo esc_html__('Remake the key', 'moonstones-around-the-world-with-muse');
                            ?></button>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__('Language switcher', 'moonstones-around-the-world-with-muse'); ?></th>
                        <td>
                            <label><input type="checkbox" name="auto_switcher" value="1" <?php checked($settings['auto_switcher'], 1); ?>>
                            <?php echo esc_html__('Show it at the top of the page', 'moonstones-around-the-world-with-muse'); ?></label>
                            <p class="description"><?php
                                echo esc_html__('When it is not shown, readers are still taken to the edition in the language their browser asks for.', 'moonstones-around-the-world-with-muse');
                            ?></p>
                        </td>
                    </tr>
                </table>
                <p><button class="button button-primary" name="moonstones_around_the_world_with_muse_save" value="1"><?php
                    echo esc_html__('Save', 'moonstones-around-the-world-with-muse');
                ?></button></p>
            </form>
        </div>
        <?php
    }
}

register_activation_hook(__FILE__, function () {
    Moonstones_Around_The_World_With_Muse::secret();
    flush_rewrite_rules(false);
    update_option(Moonstones_Around_The_World_With_Muse::OPTION_VERSION, Moonstones_Around_The_World_With_Muse::VERSION, false);
    if (!get_option(Moonstones_Around_The_World_With_Muse::OPTION_SETTINGS)) {
        add_option(Moonstones_Around_The_World_With_Muse::OPTION_SETTINGS, ['auto_switcher' => 1]);
    }
});

add_filter('do_parse_request', ['Moonstones_Around_The_World_With_Muse', 'parse_lang_prefix'], 1, 1);
add_filter('rewrite_rules_array', ['Moonstones_Around_The_World_With_Muse', 'rewrite_rules']);
add_filter('query_vars', ['Moonstones_Around_The_World_With_Muse', 'query_vars']);
add_filter('request', ['Moonstones_Around_The_World_With_Muse', 'filter_request']);
add_action('init', ['Moonstones_Around_The_World_With_Muse', 'register_sitemap_rewrites'], 5);
add_action('init', ['Moonstones_Around_The_World_With_Muse', 'maybe_flush_rules'], 99);
add_action('template_redirect', ['Moonstones_Around_The_World_With_Muse', 'serve_sitemap'], 0);
add_action('template_redirect', ['Moonstones_Around_The_World_With_Muse', 'redirect_to_lang_url'], 1);
add_filter('redirect_canonical', ['Moonstones_Around_The_World_With_Muse', 'filter_redirect_canonical'], 10, 2);
add_action('init', function () {
    remove_action('wp_head', 'rel_canonical');
});
add_action('wp_head', ['Moonstones_Around_The_World_With_Muse', 'head_links'], 1);
foreach (['home_url', 'post_link', 'page_link', 'post_type_link', 'term_link',
          'author_link', 'day_link', 'month_link', 'year_link', 'get_pagenum_link'] as $moonstones_around_the_world_with_muse_link_filter) {
    add_filter($moonstones_around_the_world_with_muse_link_filter, ['Moonstones_Around_The_World_With_Muse', 'filter_link']);
}
add_filter('wp_nav_menu_objects', ['Moonstones_Around_The_World_With_Muse', 'filter_menu_objects']);
add_filter('wp_sitemaps_posts_url_list', ['Moonstones_Around_The_World_With_Muse', 'expand_sitemap_urls']);
add_filter('wp_sitemaps_taxonomies_url_list', ['Moonstones_Around_The_World_With_Muse', 'expand_sitemap_urls']);
add_filter('wp_sitemaps_users_url_list', ['Moonstones_Around_The_World_With_Muse', 'expand_sitemap_urls']);
add_filter('robots_txt', ['Moonstones_Around_The_World_With_Muse', 'robots_txt'], 20, 2);
add_action('wp_enqueue_scripts', ['Moonstones_Around_The_World_With_Muse', 'styles']);
add_action('wp_enqueue_scripts', ['Moonstones_Around_The_World_With_Muse', 'enqueue_script']);
add_action('wp_body_open', ['Moonstones_Around_The_World_With_Muse', 'inject_switcher']);
add_action('rest_api_init', ['Moonstones_Around_The_World_With_Muse', 'register_routes']);
add_action('admin_menu', ['Moonstones_Around_The_World_With_Muse', 'admin_menu']);
add_filter('language_attributes', ['Moonstones_Around_The_World_With_Muse', 'html_lang']);
add_filter('the_title', ['Moonstones_Around_The_World_With_Muse', 'filter_title'], 10, 2);
add_filter('the_content', ['Moonstones_Around_The_World_With_Muse', 'filter_content']);
add_filter('get_the_excerpt', ['Moonstones_Around_The_World_With_Muse', 'filter_excerpt'], 10, 2);
add_filter('render_block', ['Moonstones_Around_The_World_With_Muse', 'render_block'], 10, 3);
add_filter('bloginfo', ['Moonstones_Around_The_World_With_Muse', 'filter_bloginfo'], 10, 2);
add_filter('option_blogname', ['Moonstones_Around_The_World_With_Muse', 'filter_option_blogname']);
add_filter('option_blogdescription', ['Moonstones_Around_The_World_With_Muse', 'filter_option_blogdescription']);
add_filter('document_title_parts', ['Moonstones_Around_The_World_With_Muse', 'filter_document_title_parts']);
add_filter('single_post_title', ['Moonstones_Around_The_World_With_Muse', 'filter_single_post_title'], 10, 2);
add_filter('comment_text', ['Moonstones_Around_The_World_With_Muse', 'filter_comment_text'], 10, 2);
add_action('transition_post_status', ['Moonstones_Around_The_World_With_Muse', 'wake_on_post_status'], 10, 3);
add_action('post_updated', ['Moonstones_Around_The_World_With_Muse', 'wake_on_post_updated'], 10, 3);
add_action('comment_post', ['Moonstones_Around_The_World_With_Muse', 'wake_on_comment_post'], 10, 2);
add_action('transition_comment_status', ['Moonstones_Around_The_World_With_Muse', 'wake_on_comment_status'], 10, 3);
