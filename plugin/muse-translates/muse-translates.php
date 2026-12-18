<?php
/**
 * Plugin Name: Muse Translates
 * Description: 機械翻訳ではなく、持ち主の Muse が流暢に翻訳した記事とコメントを九つの言葉（日本語、英語、フランス語、簡体字、繁体字、韓国語、スペイン語、イタリア語、ドイツ語）で読めるようにする小さなプラグイン。翻訳は記事ごと、コメントごとに持ち、読む人は言葉を選んで読む。記事の公開とコメントの承認を Wake Up Muse の中継へ知らせて、Muse を起こすこともできる。
 * Version: 1.2.0
 * Author: moonstone
 * License: MIT
 * Text Domain: muse-translates
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Muse_Translates
{
    const VERSION = '1.2.0';
    const META_KEY = '_muse_translates';
    const COMMENT_META_KEY = '_muse_translates_comment';
    const COOKIE = 'muse_translates_lang';
    const OPTION_SECRET = 'muse_translates_secret';
    const OPTION_SETTINGS = 'muse_translates_settings';
    const OPTION_SITE = 'muse_translates_site';
    const OPTION_STRINGS = 'muse_translates_strings';
    // Wake Up Muse への知らせの設定。合言葉を含むため、受け口から
    // 読める通常の設定とは別の置き場に持つ。受け口で設定を読む
    // Muse にも合言葉は渡さない。
    const OPTION_WAKE = 'muse_translates_wake';
    const OPTION_WAKE_LAST = 'muse_translates_wake_last';

    /** アドレスの接頭辞で決まった言葉（例：/en/... なら en）。無ければ空。 */
    private static $url_lang = '';
    /** 接頭辞を除いた、今のページの場所（サイトの置き場所からの相対）。 */
    private static $request_rest = null;

    /** 九つの言葉。表示名はその言葉自身の書き方。 */
    public static function languages()
    {
        return [
            'ja'    => ['name' => '日本語',        'html' => 'ja', 'suggest' => 'このページは日本語でも読めます。'],
            'en'    => ['name' => 'English',       'html' => 'en', 'suggest' => 'This page is also available in English.'],
            'fr'    => ['name' => 'Français',      'html' => 'fr', 'suggest' => 'Cette page est aussi disponible en français.'],
            'zh-cn' => ['name' => '简体',       'html' => 'zh-CN', 'suggest' => '这个页面也有简体中文版。'],
            'zh-tw' => ['name' => '繁體',       'html' => 'zh-TW', 'suggest' => '這個頁面也有繁體中文版。'],
            'ko'    => ['name' => '한국어',         'html' => 'ko', 'suggest' => '이 페이지는 한국어로도 읽을 수 있습니다.'],
            'es'    => ['name' => 'Español',       'html' => 'es', 'suggest' => 'Esta página también está disponible en español.'],
            'it'    => ['name' => 'Italiano',      'html' => 'it', 'suggest' => 'Questa pagina è disponibile anche in italiano.'],
            'de'    => ['name' => 'Deutsch',       'html' => 'de', 'suggest' => 'Diese Seite gibt es auch auf Deutsch.'],
        ];
    }

    /** 画面の小さな言葉。翻訳がまだ無いときの案内など。 */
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
        return $all[$lang] ?? $all['ja'];
    }

    public static function settings()
    {
        $defaults = ['default_lang' => 'ja', 'auto_switcher' => 1, 'archive_heading_original' => '', 'archive_heading' => '', 'hide_footer_nav' => 0];
        $saved = get_option(self::OPTION_SETTINGS, []);
        return array_merge($defaults, is_array($saved) ? $saved : []);
    }

    /**
     * ブラウザの言語の希望（Accept-Language）から、九つの言葉に合うものを選ぶ。
     * 希望の強さ（q の値）の順に見て、最初に合ったものを返す。合わなければ空。
     * 簡体字と繁体字は、文字の種類の指定と地域で分ける。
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

    /**
     * 今読んでいる言葉。アドレスの接頭辞（/en/...）が最優先。
     * 接頭辞が無いアドレスは、覚えた言葉か既定の言葉の版へ寄せる
     * （template_redirect）。ブラウザの言語の希望では本文の言葉を
     * 決めず、小さな案内でその言葉を勧めるだけにする。同じ
     * アドレスでブラウザごとに言葉が替わると、検索には既定の
     * 言葉の版しか登録されず、残りの翻訳が検索に出てこないため。
     * 古い ?lang=en の形は、接頭辞のアドレスへ寄せる。
     */
    public static function current_lang()
    {
        $langs = self::languages();
        if (self::$url_lang !== '' && isset($langs[self::$url_lang])) {
            return self::$url_lang;
        }
        if (isset($_GET['lang'])) {
            $lang = sanitize_key(wp_unslash($_GET['lang']));
            if (isset($langs[$lang])) {
                return $lang;
            }
        }
        if (isset($_COOKIE[self::COOKIE])) {
            $lang = sanitize_key(wp_unslash($_COOKIE[self::COOKIE]));
            if (isset($langs[$lang])) {
                return $lang;
            }
        }
        $default = self::settings()['default_lang'];
        return isset($langs[$default]) ? $default : 'ja';
    }

    /* ---------- 言葉ごとのアドレス ---------- */

    /** サイトの置き場所（例：/journal）。最上位なら空。 */
    private static function home_path()
    {
        $path = (string) parse_url((string) get_option('home', ''), PHP_URL_PATH);
        return rtrim($path, '/');
    }

    /**
     * アドレスの接頭辞を読む。WordPress がアドレスを解釈する前に、
     * /journal/en/記事/ の en を取り除いて /journal/記事/ として
     * 解釈させる。言葉は接頭辞で決まる。日本語も含め、九つの
     * 言葉すべてに接頭辞を付けてそろえる。
     */
    public static function parse_lang_prefix($do_parse, $wp = null, $extra_query_vars = null)
    {
        if (empty($_SERVER['REQUEST_URI'])) {
            return $do_parse;
        }
        $uri = (string) wp_unslash($_SERVER['REQUEST_URI']);
        $path = (string) parse_url($uri, PHP_URL_PATH);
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
        if ($first !== '' && isset(self::languages()[$first])) {
            self::$url_lang = $first;
            $stripped = '/' . implode('/', array_slice($segments, 1));
            if (substr($rest, -1) === '/' && substr($stripped, -1) !== '/') {
                $stripped .= '/';
            }
            self::$request_rest = $stripped;
            // アドレスそのものは書き換えない。WordPress はサーバーが渡す
            // 場所（PATH_INFO など）で解釈するため、REQUEST_URI だけ
            // 書き換えても接頭辞付きのまま解釈され、404 になる。
            // 接頭辞付きの解釈は、振り分け規則（rewrite_rules_array）の
            // 複製で受け持つ。
        } else {
            self::$request_rest = $rest;
        }
        return $do_parse;
    }


    /** 言葉の記号を、振り分け規則の選択肢の形にする。 */
    private static function lang_pattern()
    {
        return '(' . implode('|', array_map(function ($code) {
            return preg_quote($code, '/');
        }, array_keys(self::languages()))) . ')';
    }

    /**
     * WordPress の振り分け規則を、言葉の接頭辞付きで複製する。
     * /en/記事/ は、記事の規則に muse_lang=en を添えた形で解釈される。
     * 受け口（wp-json）、サイトマップ、フィードなど接頭辞を付けない
     * 場所の規則は複製しない。
     */
    public static function rewrite_rules($rules)
    {
        if (!is_array($rules) || !$rules) {
            return $rules;
        }
        $pattern = self::lang_pattern();
        // サイトマップの規則は、生成の順番や作り直しの時期に左右されず
        // 必ず入るよう、ここで明示する。無いと wp-sitemap.xml が
        // 記事の規則に拾われて 404 になる。
        // WordPress 本体の受け口は、言葉の接頭辞なしで必ず通す。
        // 管理画面の編集画面は接頭辞なしの wp-json を呼ぶため、
        // ここが欠けると自動保存と下書き保存が 404 になる。
        $prefixed = [
            '^wp-json/?$' => 'index.php?rest_route=/',
            '^wp-json/(.*)?' => 'index.php?rest_route=/$matches[1]',
            '^sitemap\\.xml$' => 'index.php?sitemap=index',
        ] + self::sitemap_rules()
            + ['^' . $pattern . '/?$' => 'index.php?muse_lang=$matches[1]'];
        foreach ($rules as $regex => $query) {
            if (preg_match('#^\^?(wp-json|wp-sitemap|robots\\\.txt|feed|comments/feed|wp-admin|wp-login|xmlrpc)#', $regex)) {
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
            $prefixed['^' . $pattern . '/' . $rest] = $shifted . $separator . 'muse_lang=$matches[1]';
        }
        return $prefixed + $rules;
    }

    public static function query_vars($vars)
    {
        $vars[] = 'muse_lang';
        if (!in_array('rest_route', $vars, true)) {
            $vars[] = 'rest_route';
        }
        return $vars;
    }

    /** 振り分けで決まった言葉を受け取る。 */
    public static function filter_request($query_vars)
    {
        // 接頭辞なしの本体の受け口は、振り分け規則の当たり方に
        // 左右されず、アドレスそのものから受け口として渡す。
        // 管理画面の編集画面の保存がここを通る。
        $rest = self::$request_rest;
        if (is_string($rest) && ($rest === '/wp-json' || $rest === '/wp-json/'
            || strpos($rest, '/wp-json/') === 0)) {
            $route = substr($rest, strlen('/wp-json'));
            $query_vars = ['rest_route' => ($route === '' || $route === false) ? '/' : $route];
            return $query_vars;
        }
        if (!empty($query_vars['muse_lang']) && isset(self::languages()[$query_vars['muse_lang']])) {
            self::$url_lang = $query_vars['muse_lang'];
        }
        return $query_vars;
    }

    /**
     * 版が替わったら振り分け規則を作り直す。圧縮ファイルを上げて
     * 入れ替えただけでは有効化の処理が走らないため。
     */
    public static function maybe_flush_rules()
    {
        if (get_option('muse_translates_version') !== self::VERSION) {
            flush_rewrite_rules(false);
            update_option('muse_translates_version', self::VERSION, false);
        }
    }

    /** 接頭辞を付けてはいけない場所かどうか。 */
    private static function is_excluded_rest($rest)
    {
        $rest = '/' . ltrim((string) $rest, '/');
        foreach (['/wp-admin', '/wp-login.php', '/wp-json', '/wp-content', '/wp-includes',
                  '/feed', '/comments/feed', '/wp-sitemap', '/robots.txt', '/xmlrpc.php'] as $prefix) {
            if ($rest === $prefix || strpos($rest, $prefix . '/') === 0 || strpos($rest, $prefix . '.') === 0) {
                return true;
            }
        }
        return (bool) preg_match('/\.(xml|xsl)$/', $rest);
    }

    /**
     * サイト内のアドレスを、指定した言葉の版のアドレスにする。
     * 既に接頭辞が付いていれば付け替える。外のサイト、管理画面、
     * 受け口、素材などには付けない。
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
        $home_host = (string) parse_url($home, PHP_URL_HOST);
        $parts = parse_url($url);
        if ($parts === false || empty($parts['path'])) {
            return $url;
        }
        if (!empty($parts['host']) && $home_host !== '' && strcasecmp($parts['host'], $home_host) !== 0) {
            return $url;
        }
        $home_path = self::home_path();
        $path = $parts['path'];
        if ($home_path !== '' && $path !== $home_path && strpos($path, $home_path . '/') !== 0) {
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

    /** 今のページの、指定した言葉の版のアドレス。 */
    public static function current_url_for($lang)
    {
        $rest = self::$request_rest;
        if ($rest === null) {
            $path = (string) parse_url((string) wp_unslash($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
            $home = self::home_path();
            $rest = $home !== '' && strpos($path, $home) === 0 ? substr($path, strlen($home)) : $path;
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
        $url = rtrim((string) get_option('home', ''), '/') . '/' . $lang . ($rest === '/' ? '/' : $rest);
        $query = [];
        if (!empty($_SERVER['QUERY_STRING'])) {
            parse_str((string) wp_unslash($_SERVER['QUERY_STRING']), $query);
            unset($query['lang']);
        }
        if ($query) {
            $url .= '?' . http_build_query($query);
        }
        return $url;
    }

    /**
     * 接頭辞の無いアドレスと古い ?lang= の形を、言葉ごとの
     * アドレスへ寄せる。寄せ先は、?lang= の指定、覚えた言葉、
     * 既定の言葉の順。ブラウザの言語の希望では寄せない
     * （案内で勧める）。検索の巡回は既定の言葉の版へ着く。
     */
    public static function redirect_to_lang_url()
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)
            || is_feed() || is_robots() || is_trackback()
            || get_query_var('sitemap') || get_query_var('sitemap-stylesheet')
            || isset($_GET['sitemap']) || isset($_GET['sitemap-stylesheet'])) {
            return;
        }
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method !== 'GET' && $method !== 'HEAD') {
            return;
        }
        if (self::is_excluded_rest(self::$request_rest ?? '/')
            || self::sitemap_request(self::$request_rest ?? '/') !== null) {
            return;
        }
        if (isset($_GET['lang'])) {
            $lang = sanitize_key(wp_unslash($_GET['lang']));
            if (isset(self::languages()[$lang])) {
                self::remember_lang_cookie($lang);
                wp_safe_redirect(self::current_url_for($lang), 301);
                exit;
            }
        }
        if (self::$url_lang === '') {
            $lang = self::settings()['default_lang'];
            if (isset($_COOKIE[self::COOKIE])) {
                $cookie = sanitize_key(wp_unslash($_COOKIE[self::COOKIE]));
                if (isset(self::languages()[$cookie])) {
                    $lang = $cookie;
                }
            }
            wp_safe_redirect(self::current_url_for($lang), 301);
            exit;
        }
    }

    /** WordPress の正規化の寄せ先にも接頭辞を保つ。 */
    public static function filter_redirect_canonical($redirect_url, $requested_url)
    {
        if (self::$url_lang === '' || !$redirect_url) {
            return $redirect_url;
        }
        $localized = self::localize_url($redirect_url, self::$url_lang);
        return $localized === $requested_url ? false : $localized;
    }

    /** 生成されるサイト内のリンクを、今の言葉の版へつなぐ。 */
    public static function filter_link($url)
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)
            || (function_exists('wp_doing_cron') && wp_doing_cron())) {
            return $url;
        }
        return self::localize_url($url);
    }

    /** 記事本文の中に直接書かれたサイト内のリンクも、今の言葉の版へつなぐ。 */
    public static function localize_content_links($content)
    {
        if (!is_string($content) || strpos($content, 'href=') === false) {
            return $content;
        }
        return preg_replace_callback('/href=(["\'])([^"\']+)\1/', function ($m) {
            return 'href=' . $m[1] . esc_url(self::localize_url(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'))) . $m[1];
        }, $content);
    }

    /** 案内一覧（メニュー）のリンクも、今の言葉の版へつなぐ。 */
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
     * 検索向けの印。各版が自分自身を canonical とし、九つの版
     * 同士を hreflang alternate で相互に示す。x-default は
     * 既定の言葉の版を指す。
     */
    public static function head_links()
    {
        if (is_admin() || is_feed() || is_robots() || is_404()) {
            return;
        }
        $current = self::current_lang();
        echo '<link rel="canonical" href="' . esc_url(self::current_url_for($current)) . '" />' . "\n";
        foreach (self::languages() as $code => $info) {
            echo '<link rel="alternate" hreflang="' . esc_attr($info['html']) . '" href="'
                . esc_url(self::current_url_for($code)) . '" />' . "\n";
        }
        $default = self::settings()['default_lang'];
        echo '<link rel="alternate" hreflang="x-default" href="'
            . esc_url(self::current_url_for($default)) . '" />' . "\n";
        echo '<link rel="sitemap" type="application/xml" href="'
            . esc_url(rtrim((string) get_option('home', ''), '/') . '/wp-sitemap.xml') . '" />' . "\n";
    }

    /** サイトマップに、言葉ごとのアドレスをすべて載せる。 */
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

    /** サイトマップの振り分け規則（WordPress 本体と同じ形）。 */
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
            // 拡張子の付いたアドレスをサーバーが静的なものとして
            // 止めてしまう置き場所でも届くよう、拡張子なしの入口も持つ。
            '^sitemap/?$' => 'index.php?sitemap=index',
        ];
    }

    /** サイトマップの規則と問い合わせの印を、毎回明示して登録する。 */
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
        add_rewrite_rule('^sitemap\\.xml$', 'index.php?sitemap=index', 'top');
    }

    /**
     * 今のアドレスがサイトマップのものなら、種類を読み取る。
     * 振り分け規則が古いまま残っていて問い合わせの印が付いていない
     * ときでも、アドレスそのものから判断できるようにする。
     */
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
     * サイトマップを出す。振り分け規則が古くて問い合わせの印が
     * 付いていないときは、アドレスから読み取って印を付け直し、
     * WordPress 本体のサイトマップ生成に渡す。中身のアドレスは
     * expand_sitemap_urls で言葉ごとに広げられる。
     */
    public static function serve_sitemap()
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }
        $rest = self::$request_rest;
        if ($rest === null) {
            $path = (string) parse_url((string) wp_unslash($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
            $home_path = self::home_path();
            $rest = $home_path !== '' && strpos($path, $home_path) === 0
                ? substr($path, strlen($home_path)) : $path;
        }
        $found = self::sitemap_request($rest ?: '/');
        if ($found === null) {
            return;
        }
        // 本体のサイトマップ生成は、置き場所や他の追加の具合で
        // 出てこないことがある（実物で 404 になった）。プラグイン
        // 自身で出す形にして、必ず出るようにする。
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

    /** robots.txt にサイトマップの場所を伝える。 */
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

    public static function translations($post_id)
    {
        $data = get_post_meta($post_id, self::META_KEY, true);
        return is_array($data) ? $data : [];
    }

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

    public static function save_translation($post_id, $lang, $title, $content, $excerpt = '')
    {
        $all = self::translations($post_id);
        $all[$lang] = [
            'title'   => $title,
            'content' => $content,
            'excerpt' => $excerpt,
            'updated' => current_time('mysql'),
        ];
        update_post_meta($post_id, self::META_KEY, $all);
        return $all[$lang];
    }

    /* ---------- コメントの翻訳 ---------- */

    public static function comment_translations($comment_id)
    {
        $data = get_comment_meta($comment_id, self::COMMENT_META_KEY, true);
        return is_array($data) ? $data : [];
    }

    public static function comment_translation($comment_id, $lang)
    {
        $all = self::comment_translations($comment_id);
        if (!isset($all[$lang]) || !is_array($all[$lang]) || empty($all[$lang]['content'])) {
            return null;
        }
        return $all[$lang];
    }

    /** 翻訳はコメントの付随情報に言葉別に持つ。原文は書き換えない。 */
    public static function save_comment_translation($comment_id, $lang, $content)
    {
        $all = self::comment_translations($comment_id);
        $all[$lang] = [
            'content' => $content,
            'updated' => current_time('mysql'),
        ];
        update_comment_meta($comment_id, self::COMMENT_META_KEY, $all);
        return $all[$lang];
    }

    /**
     * コメント本文を、今の言葉の翻訳で出す。翻訳が無ければ原文のまま
     * （機械翻訳で埋めない）。管理画面と受け口では原文のまま返す。
     * 段落への整形は WordPress 本体の絞り込みが後で行うため、
     * ここでは翻訳した本文そのものを返す。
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
        return ($t && !empty($t['content'])) ? $t['content'] : $comment_text;
    }

    public static function secret()
    {
        $secret = get_option(self::OPTION_SECRET, '');
        if (!$secret) {
            $secret = wp_generate_password(48, false);
            update_option(self::OPTION_SECRET, $secret, false);
        }
        return $secret;
    }

    /* ---------- サイトの題名・説明文と、名前付きの固定文言 ---------- */

    public static function site_translations()
    {
        $data = get_option(self::OPTION_SITE, []);
        return is_array($data) ? $data : [];
    }

    public static function save_site_translation($lang, $name, $description)
    {
        $all = self::site_translations();
        $all[$lang] = [
            'name'        => $name,
            'description' => $description,
            'updated'     => current_time('mysql'),
        ];
        update_option(self::OPTION_SITE, $all, false);
        return $all[$lang];
    }

    /**
     * サイトの題名と説明文の、今の言葉の翻訳を返す。翻訳が無ければ原文。
     * 管理画面と受け口（REST）では原文のまま返す。受け口から原文を読む
     * 作業や、管理画面での設定の保存を、翻訳で邪魔しないため。
     */
    private static function translated_site_value($key, $original)
    {
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)
            || (function_exists('wp_doing_cron') && wp_doing_cron())) {
            return $original;
        }
        $lang = self::current_lang();
        if ($lang === self::settings()['default_lang']) {
            return $original;
        }
        $all = self::site_translations();
        if (!empty($all[$lang][$key])) {
            return $all[$lang][$key];
        }
        return $original;
    }

    /** サイトの題名と説明文を、今の言葉の翻訳に差し替える。 */
    public static function filter_bloginfo($output, $show)
    {
        if ($show !== 'name' && $show !== 'description') {
            return $output;
        }
        return self::translated_site_value($show, $output);
    }

    /**
     * テーマのサイト題名・説明文ブロックは、翻訳の差し替え口
     * （bloginfo の絞り込み）を通らない読み方で原文を取るため、
     * 画面の上部や下部では原文のまま出てしまう。保存先の読み取り
     * そのものに翻訳を差し込み、どの読み方でも今の言葉で出るようにする。
     * 保存されている原文は書き換えない。
     */
    public static function filter_option_blogname($value)
    {
        return self::translated_site_value('name', $value);
    }

    public static function filter_option_blogdescription($value)
    {
        return self::translated_site_value('description', $value);
    }

    /** ブラウザのタブの題名でも、記事の題名とサイト名を翻訳に替える。 */
    public static function filter_document_title_parts($parts)
    {
        if (is_admin()) {
            return $parts;
        }
        $lang = self::current_lang();
        if ($lang === self::settings()['default_lang']) {
            return $parts;
        }
        if (!empty($parts['title']) && is_singular()) {
            $id = (int) get_queried_object_id();
            $t = $id ? self::translation($id, $lang) : null;
            if ($t && !empty($t['title'])) {
                $parts['title'] = $t['title'];
            }
        }
        if (!empty($parts['site'])) {
            $all = self::site_translations();
            if (!empty($all[$lang]['name'])) {
                $parts['site'] = $all[$lang]['name'];
            }
        }
        return $parts;
    }

    /**
     * 記事単体の題名。タブの題名は the_title の絞り込みを通らず
     * single_post_title から作られるため、こちらでも翻訳に替える。
     */
    public static function filter_single_post_title($title, $post = null)
    {
        if (is_admin()) {
            return $title;
        }
        $lang = self::current_lang();
        if ($lang === self::settings()['default_lang']) {
            return $title;
        }
        $id = self::post_id_of($post);
        if (!$id) {
            $id = (int) get_queried_object_id();
        }
        $t = $id ? self::translation($id, $lang) : null;
        return ($t && !empty($t['title'])) ? $t['title'] : $title;
    }

    public static function strings()
    {
        $data = get_option(self::OPTION_STRINGS, []);
        return is_array($data) ? $data : [];
    }

    /**
     * 名前付きの固定文言を今の言葉で出す部品。
     * テーマや追加ファイルが固定文言を直接書く代わりにこれを呼ぶ。
     * 原文は名前ごとに覚え、Muse が受け口から翻訳を登録する。
     * 翻訳がまだ無い言葉では原文をそのまま出す。
     */
    public static function string($name, $original = '')
    {
        $name = sanitize_key($name);
        if ($name === '') {
            return $original;
        }
        $all = self::strings();
        if ($original !== '' && (($all[$name]['original'] ?? '') !== $original)) {
            $all[$name]['original'] = $original;
            update_option(self::OPTION_STRINGS, $all, false);
        }
        $lang = self::current_lang();
        if ($lang === self::settings()['default_lang']) {
            return $original !== '' ? $original : ($all[$name]['original'] ?? '');
        }
        if (!empty($all[$name]['translations'][$lang]['text'])) {
            return $all[$name]['translations'][$lang]['text'];
        }
        return $original !== '' ? $original : ($all[$name]['original'] ?? '');
    }

    public static function string_shortcode($atts)
    {
        $atts = shortcode_atts(['name' => '', 'default' => ''], $atts, 'muse_translates_string');
        return esc_html(self::string($atts['name'], $atts['default']));
    }

    public static function save_string_translation($name, $lang, $text, $original = '')
    {
        $all = self::strings();
        if ($original !== '') {
            $all[$name]['original'] = $original;
        }
        $all[$name]['translations'][$lang] = [
            'text'    => $text,
            'updated' => current_time('mysql'),
        ];
        update_option(self::OPTION_STRINGS, $all, false);
        return $all[$name]['translations'][$lang];
    }

    /* ---------- 読む側 ---------- */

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

    public static function html_lang($output)
    {
        $lang = self::current_lang();
        $html = self::languages()[$lang]['html'];
        return preg_replace('/lang="[^"]*"/', 'lang="' . esc_attr($html) . '"', $output, 1);
    }

    public static function switcher_html()
    {
        $current = self::current_lang();
        $ui = self::ui_strings($current);
        $out = '<nav class="muse-translates-switcher" aria-label="' . esc_attr($ui['choose']) . '">';
        foreach (self::languages() as $code => $info) {
            $url = self::current_url_for($code);
            $active = ($code === $current) ? ' aria-current="true" class="is-current"' : '';
            $out .= '<a href="' . esc_url($url) . '" hreflang="' . esc_attr($info['html'])
                . '" data-muse-translates-lang="' . esc_attr($code) . '"' . $active . '>'
                . esc_html($info['name']) . '</a>';
        }
        $out .= '</nav>';
        return $out;
    }

    /**
     * ブラウザの言語の希望と今の版が違うとき、小さな案内で
     * その言葉の版を勧める。強制的に寄せたりはしない。
     * 自分で言葉を選んだことがある人（覚えた言葉がある人）には出さない。
     */
    public static function inject_suggest_banner()
    {
        if (is_admin() || isset($_COOKIE[self::COOKIE])) {
            return;
        }
        $browser = self::browser_lang();
        $current = self::current_lang();
        if ($browser === '' || $browser === $current) {
            return;
        }
        $ui = self::ui_strings($browser);
        $info = self::languages()[$browser];
        echo '<div class="muse-translates-suggest" lang="' . esc_attr($info['html']) . '">'
            . '<span>' . esc_html($ui['suggest'] ?? '') . '</span> '
            . '<a href="' . esc_url(self::current_url_for($browser)) . '" hreflang="' . esc_attr($info['html'])
            . '" data-muse-translates-lang="' . esc_attr($browser) . '">' . esc_html($info['name']) . '</a>'
            . '<button type="button" class="muse-translates-suggest-close" aria-label="Close"'
            . ' data-muse-translates-lang="' . esc_attr($current) . '">&times;</button></div>';
    }

    /** 切り替えや案内を選んだとき、その言葉を覚える小さな仕掛け。 */
    public static function footer_script()
    {
        if (is_admin()) {
            return;
        }
        $path = COOKIEPATH ?: '/';
        echo '<script>(function(){function remember(lang){document.cookie="'
            . self::COOKIE . '="+encodeURIComponent(lang)+"; max-age=' . (int) YEAR_IN_SECONDS
            . '; path=' . esc_js($path) . '; SameSite=Lax"'
            . '+(location.protocol==="https:"?"; Secure":"");}'
            . 'document.addEventListener("click",function(e){'
            . 'var a=e.target.closest("[data-muse-translates-lang]");if(!a)return;'
            . 'remember(a.getAttribute("data-muse-translates-lang"));'
            . 'if(a.classList.contains("muse-translates-suggest-close")){'
            . 'var b=a.closest(".muse-translates-suggest");if(b)b.remove();}});})();</script>';
    }

    public static function inject_switcher()
    {
        if (is_admin() || !self::settings()['auto_switcher']) {
            return;
        }
        echo self::switcher_html(); // phpcs:ignore -- 自前で組み立てた安全な文字列
        self::inject_suggest_banner();
    }

    public static function styles()
    {
        $css = '';
        if (!empty(self::settings()['hide_footer_nav'])) {
            // テーマ初期の案内（フッターの案内一覧）を出さない。設定で選んだときだけ。
            $css .= 'footer .wp-block-navigation{display:none!important;}';
        }
        $css .= '.muse-translates-switcher{display:flex;flex-wrap:wrap;gap:4px 14px;justify-content:center;'
            . 'padding:10px 16px;font-size:.92rem;line-height:1.6}'
            . '.muse-translates-switcher a{text-decoration:none;opacity:.75}'
            . '.muse-translates-switcher a:hover{opacity:1;text-decoration:underline}'
            . '.muse-translates-switcher a.is-current{opacity:1;font-weight:700;text-decoration:underline}'
            . '.muse-translates-suggest{display:flex;gap:10px;align-items:center;justify-content:center;flex-wrap:wrap;padding:8px 16px;font-size:.92rem;background:#fff8ec;border-bottom:1px solid #e3d5c2}'
            . '.muse-translates-suggest-close{background:none;border:0;font-size:1.1rem;cursor:pointer;line-height:1}'
            . '.muse-translates-not-yet{border:1px solid #e3d5c2;background:#fffdf8;border-radius:10px;'
            . 'padding:12px 16px;margin:0 0 1.2em;font-size:.95rem}';
        wp_register_style('muse-translates', false);
        wp_enqueue_style('muse-translates');
        wp_add_inline_style('muse-translates', $css);
    }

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

    public static function filter_title($title, $post_id = 0)
    {
        if (is_admin()) {
            return $title;
        }
        $lang = self::current_lang();
        if ($lang === self::settings()['default_lang']) {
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
        return ($t && !empty($t['title'])) ? $t['title'] : $title;
    }

    public static function filter_content($content)
    {
        if (is_admin()) {
            return $content;
        }
        $lang = self::current_lang();
        if ($lang === 'ja') {
            return self::localize_content_links($content);
        }
        // ブロックテーマでは本文の描画時点で in_the_loop() が偽になるため、
        // 判定には使わない。記事一覧では今描いている記事（全体の記事）を、
        // 記事単体では問い合わせ対象を取る。一覧で問い合わせ対象だけ見ると
        // 記事が特定できず、題名だけ替わって本文が原文のままになる。
        $id = self::post_id_of(0);
        if (!$id || !get_post($id)) {
            $id = (int) get_queried_object_id();
        }
        if (!$id) {
            return $content;
        }
        $t = self::translation($id, $lang);
        if ($t && !empty($t['content'])) {
            return self::localize_content_links(apply_filters('muse_translates_content', wpautop($t['content']), $id, $lang));
        }
        if (is_singular()) {
            $ui = self::ui_strings($lang);
            return '<p class="muse-translates-not-yet">' . esc_html($ui['not_yet']) . '</p>' . self::localize_content_links($content);
        }
        return $content;
    }

    /** 記事一覧のブロック描画でも、描いている記事の翻訳を出す。 */
    public static function render_block($block_content, $block, $instance = null)
    {
        if (is_admin()) {
            return $block_content;
        }
        $name = $block['blockName'] ?? '';
        if ($name === 'core/heading') {
            return self::filter_archive_heading($block_content);
        }
        if ($name === 'core/post-title') {
            return self::filter_post_title_block($block_content, $instance);
        }
        if ($name !== 'core/post-content' && $name !== 'core/post-excerpt') {
            return $block_content;
        }
        $lang = self::current_lang();
        if ($lang === 'ja') {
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
            $inner = self::localize_content_links(apply_filters('muse_translates_content', wpautop($t['content']), $id, $lang));
        } else {
            $inner = !empty($t['excerpt'])
                ? esc_html($t['excerpt'])
                : (!empty($t['content']) ? esc_html(wp_trim_words(wp_strip_all_tags($t['content']), 55, '…')) : '');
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
     * 記事の題名ブロックを翻訳に替える。ブロックテーマの記事単体では、
     * 題名ブロックが全体の記事ではなくブロックの文脈で描かれるため、
     * the_title の絞り込みだけでは原文のまま出ることがある。一覧では
     * 替わって単体では替わらない、という食い違いをここで無くす。
     * 対象は題名ブロックの中身だけ。リンクの形は保つ。
     */
    public static function filter_post_title_block($block_content, $instance = null)
    {
        $lang = self::current_lang();
        if ($lang === self::settings()['default_lang']) {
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
        // 原文がそのまま見つからないときは、見出しの中の文字だけを替える。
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
     * 記事一覧の見出しを、設定で指定した言葉に差し替える。
     * 画面全体から文字列を探す形は使わない。対象は、記事一覧（表紙と
     * 一覧の画面）で最初に出る見出しブロックのうち、中身が設定の
     * 「元の見出し」とちょうど同じものだけ。記事本文の中の見出しは
     * 一覧の見出しより後に出るため、最初の一回だけ替える。
     * 差し替えた言葉は名前付きの置き場（archive-heading）で翻訳を持つ。
     */
    public static function filter_archive_heading($block_content)
    {
        static $done = false;
        if ($done || is_admin() || (!is_home() && !is_archive())) {
            return $block_content;
        }
        $settings = self::settings();
        $original = trim((string) ($settings['archive_heading_original'] ?? ''));
        $replacement = trim((string) ($settings['archive_heading'] ?? ''));
        if ($original === '' || $replacement === '') {
            return $block_content;
        }
        $text = trim(wp_strip_all_tags($block_content));
        if ($text !== $original) {
            return $block_content;
        }
        $done = true;
        $heading = self::string('archive-heading', $replacement);
        if ($heading === $replacement && self::current_lang() !== self::settings()['default_lang']) {
            // 以前の名前（journal-heading）で登録された翻訳があれば、そちらを使う。
            $legacy = self::string('journal-heading', $replacement);
            if ($legacy !== $replacement) {
                $heading = $legacy;
            }
        }
        $pos = strpos($block_content, '>');
        $end = strrpos($block_content, '</');
        if ($pos === false || $end === false || $end <= $pos) {
            return $block_content;
        }
        return substr($block_content, 0, $pos + 1) . esc_html($heading) . substr($block_content, $end);
    }

    public static function filter_excerpt($excerpt, $post = null)
    {
        if (is_admin()) {
            return $excerpt;
        }
        $lang = self::current_lang();
        if ($lang === 'ja') {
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
            return $t['excerpt'];
        }
        if (!empty($t['content'])) {
            return wp_trim_words(wp_strip_all_tags($t['content']), 55, '…');
        }
        return $excerpt;
    }

    /* ---------- 翻訳を入れる受け口 ---------- */

    public static function check_secret($request)
    {
        $given = $request->get_header('x-muse-translates-key');
        if (!$given) {
            $given = $request->get_param('key');
        }
        return $given && hash_equals(self::secret(), (string) $given);
    }

    public static function register_routes()
    {
        register_rest_route('muse-translates/v1', '/posts/(?P<id>\d+)/translations', [
            'methods'  => 'GET',
            'callback' => [__CLASS__, 'rest_status'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/posts/(?P<id>\d+)/translations/(?P<lang>[a-z-]+)', [
            'methods'  => 'POST',
            'callback' => [__CLASS__, 'rest_save'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/site/source', [
            'methods'  => 'GET',
            'callback' => [__CLASS__, 'rest_site_source'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/site/translations', [
            'methods'  => 'GET',
            'callback' => [__CLASS__, 'rest_site_status'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/site/translations/(?P<lang>[a-z-]+)', [
            'methods'  => 'POST',
            'callback' => [__CLASS__, 'rest_site_save'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/strings', [
            'methods'  => 'GET',
            'callback' => [__CLASS__, 'rest_strings'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/strings/(?P<name>[a-z0-9_-]+)/source', [
            'methods'  => 'GET',
            'callback' => [__CLASS__, 'rest_string_source'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/strings/(?P<name>[a-z0-9_-]+)/translations/(?P<lang>[a-z-]+)', [
            'methods'  => 'POST',
            'callback' => [__CLASS__, 'rest_string_save'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/settings', [
            'methods'  => 'GET',
            'callback' => [__CLASS__, 'rest_settings'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/settings', [
            'methods'  => 'POST',
            'callback' => [__CLASS__, 'rest_settings_save'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/posts/(?P<id>\d+)/source', [
            'methods'  => 'GET',
            'callback' => [__CLASS__, 'rest_source'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/comments/(?P<id>\d+)/source', [
            'methods'  => 'GET',
            'callback' => [__CLASS__, 'rest_comment_source'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/comments/(?P<id>\d+)/translations', [
            'methods'  => 'GET',
            'callback' => [__CLASS__, 'rest_comment_status'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
        register_rest_route('muse-translates/v1', '/comments/(?P<id>\d+)/translations/(?P<lang>[a-z-]+)', [
            'methods'  => 'POST',
            'callback' => [__CLASS__, 'rest_comment_save'],
            'permission_callback' => [__CLASS__, 'check_secret'],
        ]);
    }

    public static function rest_status($request)
    {
        $id = (int) $request['id'];
        if (!get_post($id)) {
            return new WP_Error('not_found', '記事が見つかりません。', ['status' => 404]);
        }
        $status = [];
        foreach (self::languages() as $code => $info) {
            if ($code === 'ja') {
                $status[$code] = ['original' => true];
                continue;
            }
            $t = self::translation($id, $code);
            $status[$code] = $t
                ? ['translated' => true, 'updated' => $t['updated'] ?? '']
                : ['translated' => false];
        }
        return ['post_id' => $id, 'languages' => $status];
    }

    public static function rest_source($request)
    {
        $post = get_post((int) $request['id']);
        if (!$post) {
            return new WP_Error('not_found', '記事が見つかりません。', ['status' => 404]);
        }
        return [
            'post_id' => $post->ID,
            'title'   => $post->post_title,
            'content' => $post->post_content,
            'excerpt' => $post->post_excerpt,
            'status'  => $post->post_status,
            'link'    => get_permalink($post),
        ];
    }

    public static function rest_save($request)
    {
        $id = (int) $request['id'];
        $lang = sanitize_key($request['lang']);
        if (!isset(self::languages()[$lang]) || $lang === 'ja') {
            return new WP_Error('bad_lang', '言葉の指定が違います。', ['status' => 400]);
        }
        if (!get_post($id)) {
            return new WP_Error('not_found', '記事が見つかりません。', ['status' => 404]);
        }
        $title = (string) $request->get_param('title');
        $content = (string) $request->get_param('content');
        $excerpt = (string) $request->get_param('excerpt');
        if ($title === '' && $content === '') {
            return new WP_Error('empty', '題名と本文のどちらかが必要です。', ['status' => 400]);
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

    /** コメントの状態を、言葉で読める形にする。 */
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

    public static function rest_comment_source($request)
    {
        $comment = get_comment((int) $request['id']);
        if (!$comment) {
            return new WP_Error('not_found', 'コメントが見つかりません。', ['status' => 404]);
        }
        $post = get_post((int) $comment->comment_post_ID);
        return [
            'comment_id'  => (int) $comment->comment_ID,
            'post_id'     => (int) $comment->comment_post_ID,
            'post_title'  => $post ? $post->post_title : '',
            'author_name' => $comment->comment_author,
            'content'     => $comment->comment_content,
            'status'      => self::comment_status_word($comment),
        ];
    }

    public static function rest_comment_status($request)
    {
        $comment = get_comment((int) $request['id']);
        if (!$comment) {
            return new WP_Error('not_found', 'コメントが見つかりません。', ['status' => 404]);
        }
        $status = [];
        foreach (self::languages() as $code => $info) {
            if ($code === 'ja') {
                $status[$code] = ['original' => true];
                continue;
            }
            $t = self::comment_translation((int) $comment->comment_ID, $code);
            $status[$code] = $t
                ? ['translated' => true, 'updated' => $t['updated'] ?? '']
                : ['translated' => false];
        }
        return [
            'comment_id' => (int) $comment->comment_ID,
            'post_id'    => (int) $comment->comment_post_ID,
            'languages'  => $status,
        ];
    }

    public static function rest_comment_save($request)
    {
        $id = (int) $request['id'];
        $lang = sanitize_key($request['lang']);
        if (!isset(self::languages()[$lang]) || $lang === 'ja') {
            return new WP_Error('bad_lang', '言葉の指定が違います。', ['status' => 400]);
        }
        if (!get_comment($id)) {
            return new WP_Error('not_found', 'コメントが見つかりません。', ['status' => 404]);
        }
        $content = (string) $request->get_param('content');
        if (trim($content) === '') {
            return new WP_Error('empty', '翻訳したコメント本文が必要です。', ['status' => 400]);
        }
        $saved = self::save_comment_translation($id, $lang, wp_kses_post($content));
        return ['comment_id' => $id, 'lang' => $lang, 'updated' => $saved['updated']];
    }

    public static function rest_site_source($request)
    {
        return [
            'name'        => get_option('blogname', ''),
            'description' => get_option('blogdescription', ''),
        ];
    }

    public static function rest_site_status($request)
    {
        $all = self::site_translations();
        $status = [];
        foreach (self::languages() as $code => $info) {
            if ($code === self::settings()['default_lang']) {
                $status[$code] = ['original' => true];
                continue;
            }
            $status[$code] = !empty($all[$code])
                ? ['translated' => true, 'updated' => $all[$code]['updated'] ?? '']
                : ['translated' => false];
        }
        return ['languages' => $status];
    }

    public static function rest_site_save($request)
    {
        $lang = sanitize_key($request['lang']);
        if (!isset(self::languages()[$lang]) || $lang === self::settings()['default_lang']) {
            return new WP_Error('bad_lang', '言葉の指定が違います。', ['status' => 400]);
        }
        $name = sanitize_text_field((string) $request->get_param('name'));
        $description = sanitize_text_field((string) $request->get_param('description'));
        if ($name === '' && $description === '') {
            return new WP_Error('empty', '題名と説明文のどちらかが必要です。', ['status' => 400]);
        }
        $saved = self::save_site_translation($lang, $name, $description);
        return ['lang' => $lang, 'updated' => $saved['updated']];
    }

    public static function rest_strings($request)
    {
        $out = [];
        foreach (self::strings() as $name => $entry) {
            $status = [];
            foreach (self::languages() as $code => $info) {
                if ($code === self::settings()['default_lang']) {
                    $status[$code] = ['original' => true];
                    continue;
                }
                $status[$code] = !empty($entry['translations'][$code]['text'])
                    ? ['translated' => true, 'updated' => $entry['translations'][$code]['updated'] ?? '']
                    : ['translated' => false];
            }
            $out[$name] = ['original' => $entry['original'] ?? '', 'languages' => $status];
        }
        return ['strings' => $out];
    }

    public static function rest_string_source($request)
    {
        $name = sanitize_key($request['name']);
        $all = self::strings();
        if (!isset($all[$name])) {
            return new WP_Error('not_found', 'その名前の文言はまだありません。画面で一度表示されると登録されます。', ['status' => 404]);
        }
        return ['name' => $name, 'original' => $all[$name]['original'] ?? ''];
    }

    public static function rest_string_save($request)
    {
        $name = sanitize_key($request['name']);
        $lang = sanitize_key($request['lang']);
        if ($name === '') {
            return new WP_Error('bad_name', '文言の名前の指定が違います。', ['status' => 400]);
        }
        if (!isset(self::languages()[$lang]) || $lang === self::settings()['default_lang']) {
            return new WP_Error('bad_lang', '言葉の指定が違います。', ['status' => 400]);
        }
        $text = sanitize_text_field((string) $request->get_param('text'));
        if ($text === '') {
            return new WP_Error('empty', '翻訳した文言が必要です。', ['status' => 400]);
        }
        $original = sanitize_text_field((string) $request->get_param('original'));
        $saved = self::save_string_translation($name, $lang, $text, $original);
        return ['name' => $name, 'lang' => $lang, 'updated' => $saved['updated']];
    }

    /** 設定を読む受け口。Muse が設置のときに確かめる。 */
    public static function rest_settings($request)
    {
        return ['settings' => self::settings()];
    }

    /**
     * 設定を変える受け口。見出しの差し替えと、フッターの案内を
     * 出さないかどうかを、Muse がプラグインだけで設定できる。
     * 送れるのは決まった項目だけ。合鍵が要る。
     */
    public static function rest_settings_save($request)
    {
        $settings = self::settings();
        if ($request->get_param('archive_heading_original') !== null) {
            $settings['archive_heading_original'] = sanitize_text_field((string) $request->get_param('archive_heading_original'));
        }
        if ($request->get_param('archive_heading') !== null) {
            $settings['archive_heading'] = sanitize_text_field((string) $request->get_param('archive_heading'));
        }
        if ($request->get_param('hide_footer_nav') !== null) {
            $settings['hide_footer_nav'] = $request->get_param('hide_footer_nav') ? 1 : 0;
        }
        if ($request->get_param('auto_switcher') !== null) {
            $settings['auto_switcher'] = $request->get_param('auto_switcher') ? 1 : 0;
        }
        update_option(self::OPTION_SETTINGS, $settings);
        return ['settings' => self::settings()];
    }

    /* ---------- Wake Up Muse への知らせ ---------- */

    /**
     * 知らせの設定。初期値は送らない。合言葉はこの中だけに持ち、
     * 設定画面にも受け口にも出さない。
     */
    public static function wake_settings()
    {
        $defaults = [
            'enabled'    => 0,
            'relay_url'  => '',
            'passphrase' => '',
            'on_post'    => 1,
            'on_comment' => 1,
        ];
        $saved = get_option(self::OPTION_WAKE, []);
        return array_merge($defaults, is_array($saved) ? $saved : []);
    }

    /** 最後に送った知らせの結果。まだ無ければ空の配列。 */
    public static function wake_last_result()
    {
        $saved = get_option(self::OPTION_WAKE_LAST, []);
        return is_array($saved) ? $saved : [];
    }

    private static function wake_kind_label($kind)
    {
        $labels = ['post' => '投稿', 'comment' => 'コメント', 'test' => '試験'];
        return $labels[$kind] ?? (string) $kind;
    }

    /**
     * 中継のアドレスに、知らせを受け付ける印（action=post）を付ける。
     * 既に問い合わせ文字列が付いていても、その中身はそのまま残す。
     * 印が既にあれば、その値だけを post に替える。アドレスの形が
     * 正しくなければ空を返す。
     */
    public static function wake_relay_post_url($relay_url)
    {
        $relay_url = trim((string) $relay_url);
        if ($relay_url === '') {
            return '';
        }
        $parts = parse_url($relay_url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }
        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            return '';
        }
        $pairs = [];
        $found = false;
        if (!empty($parts['query'])) {
            foreach (explode('&', (string) $parts['query']) as $pair) {
                if ($pair === '') {
                    continue;
                }
                if (strpos($pair, 'action=') === 0 || $pair === 'action') {
                    if (!$found) {
                        $pairs[] = 'action=post';
                        $found = true;
                    }
                    continue;
                }
                $pairs[] = $pair;
            }
        }
        if (!$found) {
            $pairs[] = 'action=post';
        }
        $out = $scheme . '://';
        if (!empty($parts['user'])) {
            $out .= $parts['user'];
            if (!empty($parts['pass'])) {
                $out .= ':' . $parts['pass'];
            }
            $out .= '@';
        }
        $out .= $parts['host'];
        if (!empty($parts['port'])) {
            $out .= ':' . (int) $parts['port'];
        }
        $out .= !empty($parts['path']) ? $parts['path'] : '/';
        $out .= '?' . implode('&', $pairs);
        return $out;
    }

    /**
     * 知らせの重複を中継側で見分けるための印。サイトのアドレスと
     * 種類と対象の番号と出来事の時刻から作る。同じ出来事で二重に
     * 送っても同じ印になる。記事は更新時刻を使うため、一度下書きに
     * 戻して再び公開したときは新しい印になり、新しい知らせとして
     * 届く。コメントは投稿時刻を使うため、承認を取り消して再び
     * 承認しても同じ印になり、重複として扱われる。コメント自体は
     * 変わっておらず、翻訳の仕事も同じためである。
     */
    public static function wake_notice_key($kind, $target_id, $stamp)
    {
        $site = rtrim((string) get_option('home', ''), '/');
        return hash('sha256', implode('|', [$site, (string) $kind, (string) (int) $target_id, (string) $stamp]));
    }

    /** 翻訳する八つの言葉の名前と、受け口で使う記号。 */
    private static function wake_language_list_text()
    {
        $names = [
            'en' => '英語', 'fr' => 'フランス語', 'zh-cn' => '簡体字', 'zh-tw' => '繁体字',
            'ko' => '韓国語', 'es' => 'スペイン語', 'it' => 'イタリア語', 'de' => 'ドイツ語',
        ];
        $pieces = [];
        foreach ($names as $code => $name) {
            $pieces[] = $name . '（' . $code . '）';
        }
        return implode('、', $pieces);
    }

    /** 知らせに載せる冒頭の文。飾りを取り除き、長ければ切る。 */
    private static function wake_excerpt_text($text, $length = 200)
    {
        $text = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $text)));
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
     * 投稿の知らせの本文。起こされた Muse が仕事を始められる
     * 最小限を、行ごとに名前を付けて並べる。合鍵は含めない。
     */
    private static function wake_post_body($post)
    {
        $excerpt = trim((string) $post->post_excerpt) !== ''
            ? self::wake_excerpt_text($post->post_excerpt)
            : self::wake_excerpt_text($post->post_content);
        $lines = [
            '種類：投稿',
            self::wake_site_line(),
            '記事番号：' . (int) $post->ID,
            '記事の題名：' . $post->post_title,
            '抜粋：' . $excerpt,
            '原文を読む受け口：' . rest_url('muse-translates/v1/posts/' . (int) $post->ID . '/source'),
            '翻訳を登録する受け口：' . rest_url('muse-translates/v1/posts/' . (int) $post->ID . '/translations/')
                . '<言葉>',
            '言葉：' . self::wake_language_list_text(),
            'お願い：合鍵を使って原文を読み、八つの言葉へ翻訳して、言葉ごとに登録してください。'
                . '合鍵はこの知らせに含まれていません。持ち主と連携済みの合鍵を使ってください。',
        ];
        return implode("\n", $lines);
    }

    /** コメントの知らせの本文。合鍵は含めない。 */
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
            '原文を読む受け口：' . rest_url('muse-translates/v1/comments/' . (int) $comment->comment_ID . '/source'),
            '翻訳を登録する受け口：' . rest_url('muse-translates/v1/comments/' . (int) $comment->comment_ID . '/translations/')
                . '<言葉>',
            '言葉：' . self::wake_language_list_text(),
            'お願い：合鍵を使って原文を読み、八つの言葉へ翻訳して、言葉ごとに登録してください。'
                . '合鍵はこの知らせに含まれていません。持ち主と連携済みの合鍵を使ってください。',
        ];
        return implode("\n", $lines);
    }

    private static function wake_record_result($kind, $ok, $message)
    {
        $result = [
            'time'    => current_time('mysql'),
            'kind'    => (string) $kind,
            'ok'      => $ok ? 1 : 0,
            'message' => (string) $message,
        ];
        update_option(self::OPTION_WAKE_LAST, $result, false);
        return $result;
    }

    /**
     * 中継へ知らせを送る。待ち時間は短くし、失敗しても投稿や
     * コメント自体を壊さない。結果は成功も失敗も記録し、
     * 設定画面で見えるようにする。
     */
    public static function wake_send($kind, $title, $body, $notice_key)
    {
        $wake = self::wake_settings();
        if (trim((string) $wake['relay_url']) === '' || (string) $wake['passphrase'] === '') {
            return self::wake_record_result($kind, false, '中継のアドレスまたは合言葉が設定されていません。');
        }
        $url = self::wake_relay_post_url($wake['relay_url']);
        if ($url === '') {
            return self::wake_record_result($kind, false, '中継のアドレスの形が正しくありません。');
        }
        try {
            $response = wp_remote_post($url, [
                'timeout'     => 5,
                'redirection' => 2,
                'headers'     => [
                    'Content-Type'  => 'application/json',
                    'X-Wake-Secret' => (string) $wake['passphrase'],
                ],
                'body'        => wp_json_encode([
                    'noticeKey' => (string) $notice_key,
                    'title'     => (string) $title,
                    'body'      => (string) $body,
                ]),
            ]);
        } catch (Throwable $error) {
            return self::wake_record_result($kind, false, '送信の途中で止まりました。投稿やコメント自体には影響ありません。');
        }
        if (is_wp_error($response)) {
            return self::wake_record_result(
                $kind,
                false,
                '送信できませんでした（' . $response->get_error_message() . '）。'
            );
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code >= 200 && $code < 300) {
            return self::wake_record_result($kind, true, '中継が受け付けました（応答 ' . $code . '）。');
        }
        return self::wake_record_result($kind, false, '中継が受け付けませんでした（応答 ' . $code . '）。');
    }

    /**
     * 試験の知らせを送る。知らせを送る設定が切れていても、
     * 保存済みの中継のアドレスと合言葉で送れる。印は毎回新しくし、
     * 中継側で重複として扱われないようにする。
     */
    public static function wake_send_test()
    {
        $body = implode("\n", [
            '種類：試験',
            self::wake_site_line(),
            'これは Muse Translates の設定画面から送った試験の知らせです。翻訳の仕事はありません。',
        ]);
        $notice_key = self::wake_notice_key(
            'test',
            0,
            current_time('mysql') . '|' . wp_generate_password(12, false)
        );
        return self::wake_send('test', '試験の知らせ', $body, $notice_key);
    }

    /**
     * 記事が公開されたときの知らせ。下書きなどから公開への移り変わり
     * だけが対象で、新規公開も含む。既に公開済みの記事の更新では
     * 送らない。対象は記事と固定ページだけ。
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
        $wake = self::wake_settings();
        if (empty($wake['enabled']) || empty($wake['on_post'])) {
            return;
        }
        $stamp = !empty($post->post_modified_gmt) ? $post->post_modified_gmt : $post->post_date_gmt;
        self::wake_send(
            'post',
            '投稿の知らせ',
            self::wake_post_body($post),
            self::wake_notice_key('post', (int) $post->ID, $stamp)
        );
    }

    private static function wake_send_comment_notice($comment)
    {
        if (!$comment || (string) $comment->comment_approved !== '1') {
            return;
        }
        $type = (string) ($comment->comment_type ?? '');
        if ($type !== '' && $type !== 'comment') {
            return;
        }
        $wake = self::wake_settings();
        if (empty($wake['enabled']) || empty($wake['on_comment'])) {
            return;
        }
        $stamp = !empty($comment->comment_date_gmt) ? $comment->comment_date_gmt : $comment->comment_date;
        self::wake_send(
            'comment',
            'コメントの知らせ',
            self::wake_comment_body($comment),
            self::wake_notice_key('comment', (int) $comment->comment_ID, $stamp)
        );
    }

    /** コメントが承認状態で付いたときの知らせ。 */
    public static function wake_on_comment_post($comment_id, $comment_approved)
    {
        if ((string) $comment_approved !== '1') {
            return;
        }
        self::wake_send_comment_notice(get_comment((int) $comment_id));
    }

    /** コメントが承認されたときの知らせ。既に承認済みなら送らない。 */
    public static function wake_on_comment_status($new_status, $old_status, $comment)
    {
        if ($new_status !== 'approved' || $old_status === 'approved') {
            return;
        }
        self::wake_send_comment_notice($comment);
    }

    /* ---------- 管理画面 ---------- */

    public static function admin_menu()
    {
        add_options_page('Muse Translates', 'Muse Translates', 'manage_options', 'muse-translates', [__CLASS__, 'settings_page']);
    }

    public static function settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        if (isset($_POST['muse_translates_save']) && check_admin_referer('muse_translates_settings')) {
            $default = sanitize_key(wp_unslash($_POST['default_lang'] ?? 'ja'));
            if (!isset(self::languages()[$default])) {
                $default = 'ja';
            }
            update_option(self::OPTION_SETTINGS, [
                'default_lang'  => $default,
                'auto_switcher' => isset($_POST['auto_switcher']) ? 1 : 0,
                'archive_heading_original' => sanitize_text_field(wp_unslash($_POST['archive_heading_original'] ?? '')),
                'archive_heading' => sanitize_text_field(wp_unslash($_POST['archive_heading'] ?? '')),
                'hide_footer_nav' => isset($_POST['hide_footer_nav']) ? 1 : 0,
            ]);
            $wake = self::wake_settings();
            $relay_url = esc_url_raw(trim((string) wp_unslash($_POST['wake_relay_url'] ?? '')));
            $relay_error = '';
            if ($relay_url !== '' && self::wake_relay_post_url($relay_url) === '') {
                $relay_error = '中継のアドレスの形が正しくないため、その項目は前の値のままにしました。';
                $relay_url = (string) $wake['relay_url'];
            }
            // 合言葉は、入力があったときだけ替える。空欄のまま保存しても
            // 消えない。消すときは、消すための印を付けて保存する。
            $passphrase = (string) $wake['passphrase'];
            $passphrase_input = trim((string) wp_unslash($_POST['wake_passphrase'] ?? ''));
            if ($passphrase_input !== '') {
                $passphrase = $passphrase_input;
            } elseif (isset($_POST['wake_clear_passphrase'])) {
                $passphrase = '';
            }
            update_option(self::OPTION_WAKE, [
                'enabled'    => isset($_POST['wake_enabled']) ? 1 : 0,
                'relay_url'  => $relay_url,
                'passphrase' => $passphrase,
                'on_post'    => isset($_POST['wake_on_post']) ? 1 : 0,
                'on_comment' => isset($_POST['wake_on_comment']) ? 1 : 0,
            ], false);
            echo '<div class="notice notice-success"><p>保存しました。</p></div>';
            if ($relay_error !== '') {
                echo '<div class="notice notice-error"><p>' . esc_html($relay_error) . '</p></div>';
            }
        }
        if (isset($_POST['muse_translates_wake_test']) && check_admin_referer('muse_translates_settings')) {
            $result = self::wake_send_test();
            $notice_class = !empty($result['ok']) ? 'notice-success' : 'notice-error';
            echo '<div class="notice ' . esc_attr($notice_class) . '"><p>試験の知らせ：'
                . esc_html($result['message'] ?? '') . '</p></div>';
        }
        if (isset($_POST['muse_translates_regenerate']) && check_admin_referer('muse_translates_settings')) {
            update_option(self::OPTION_SECRET, wp_generate_password(48, false), false);
            echo '<div class="notice notice-success"><p>合鍵を作り直しました。Muse 側の設定も新しい合鍵に替えてください。</p></div>';
        }
        $settings = self::settings();
        $wake = self::wake_settings();
        $wake_last = self::wake_last_result();
        ?>
        <div class="wrap">
            <h1>Muse Translates</h1>
            <p>機械翻訳ではなく、あなたの Muse が翻訳した記事を九つの言葉（日本語、英語、フランス語、簡体字、繁体字、韓国語、スペイン語、イタリア語、ドイツ語）で読めるようにするプラグインです。版 <?php echo esc_html(self::VERSION); ?></p>
            <form method="post">
                <?php wp_nonce_field('muse_translates_settings'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">既定の言葉</th>
                        <td>
                            <select name="default_lang">
                                <?php foreach (self::languages() as $code => $info) : ?>
                                    <option value="<?php echo esc_attr($code); ?>" <?php selected($settings['default_lang'], $code); ?>>
                                        <?php echo esc_html($info['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">原文の言葉です。言葉ごとにアドレスが分かれます（例：/ja/…、/en/…。日本語も接頭辞を付けます）。接頭辞の無いアドレスは、覚えた言葉かこの既定の言葉の版へ寄せます。ブラウザの言語の希望と違う版を開いた人には、小さな案内でその言葉の版を勧めます（強制的に寄せません）。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">言葉の切り替え</th>
                        <td>
                            <label><input type="checkbox" name="auto_switcher" value="1" <?php checked($settings['auto_switcher'], 1); ?>>
                            画面の上部に自動で出す</label>
                            <p class="description">出さない場合は、置きたい場所に <code>[muse_translates_switcher]</code> と書いてください。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">記事一覧の見出し</th>
                        <td>
                            <label>元の見出し <input type="text" name="archive_heading_original" value="<?php echo esc_attr($settings['archive_heading_original'] ?? ''); ?>" placeholder="ブログ"></label>
                            <label>置き換える言葉 <input type="text" name="archive_heading" value="<?php echo esc_attr($settings['archive_heading'] ?? ''); ?>" placeholder="制作日記"></label>
                            <p class="description">テーマが記事一覧に出す見出し（例：「ブログ」）を、自分の言葉（例：「制作日記」）に差し替えます。対象は記事一覧で最初に出る、その言葉ちょうどの見出しだけです。記事本文の中の同じ言葉は替わりません。置き換えた言葉の翻訳は、Muse が受け口から登録します。空欄なら差し替えません。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">フッターの案内</th>
                        <td>
                            <label><input type="checkbox" name="hide_footer_nav" value="1" <?php checked($settings['hide_footer_nav'] ?? 0, 1); ?>>
                            テーマ初期の案内（フッターの案内一覧）を出さない</label>
                            <p class="description">テーマが最初から用意している、フッターの案内一覧を隠します。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Wake Up Muse への知らせ</th>
                        <td>
                            <label><input type="checkbox" name="wake_enabled" value="1" <?php checked($wake['enabled'], 1); ?>>
                            知らせを送る</label>
                            <p class="description">記事の公開とコメントの承認を、Wake Up Muse の中継へ知らせて、あなたの Muse を起こします。起こされた Muse は、知らせに書かれた受け口から原文を読み、翻訳して登録します。初期値は送らない設定です。送る場合は、下の中継のアドレスと合言葉も入れてください。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">中継のアドレス</th>
                        <td>
                            <input type="text" name="wake_relay_url" class="regular-text" value="<?php echo esc_attr($wake['relay_url']); ?>" placeholder="https://example.com/wake-up-muse/">
                            <p class="description">Wake Up Muse の中継のアドレスです。知らせを受け付ける印は、送るときにプラグインが付けます。既に問い合わせ文字列が付いているアドレスでも、そのまま入れてください。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">中継への合言葉</th>
                        <td>
                            <input type="password" name="wake_passphrase" class="regular-text" value="" autocomplete="new-password"
                                placeholder="<?php echo $wake['passphrase'] !== '' ? '保存済みです。替えるときだけ入力してください' : '合言葉を入力してください'; ?>">
                            <p class="description">中継へ知らせを送るときの合言葉です。保存済みの値は画面に出しません。空欄のまま保存しても、保存済みの合言葉は消えません。</p>
                            <?php if ($wake['passphrase'] !== '') : ?>
                                <label><input type="checkbox" name="wake_clear_passphrase" value="1">
                                保存済みの合言葉を消す（新しい合言葉を入力した場合は、そちらが優先されます）</label>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">知らせのきっかけ</th>
                        <td>
                            <label><input type="checkbox" name="wake_on_post" value="1" <?php checked($wake['on_post'], 1); ?>>
                            投稿のきっかけ：記事や固定ページが公開されたときに送る</label><br>
                            <label><input type="checkbox" name="wake_on_comment" value="1" <?php checked($wake['on_comment'], 1); ?>>
                            コメントのきっかけ：コメントが承認されたときに送る</label>
                            <p class="description">記事は、下書きなどから公開になったときだけ送ります。既に公開済みの記事を直しただけでは送りません。コメントは、承認された状態で付いたときと、後から承認されたときに送ります。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">最後の送信結果</th>
                        <td>
                            <?php if (!empty($wake_last)) : ?>
                                <p><?php echo esc_html(self::wake_kind_label($wake_last['kind'] ?? '')); ?>の知らせ（<?php echo esc_html($wake_last['time'] ?? ''); ?>）：<?php echo !empty($wake_last['ok']) ? '送れました' : '送れませんでした'; ?>。<?php echo esc_html($wake_last['message'] ?? ''); ?></p>
                            <?php else : ?>
                                <p>まだ知らせを送っていません。</p>
                            <?php endif; ?>
                            <button class="button" name="muse_translates_wake_test" value="1">試験の知らせを送る</button>
                            <p class="description">保存済みの中継のアドレスと合言葉で、試験の知らせを送ります。知らせを送る設定が切れていても試せます。アドレスや合言葉を替えた場合は、先に保存してから押してください。結果はこの画面の上部と、ここに表示されます。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Muse への合鍵（APIキー）</th>
                        <td>
                            <code><?php echo esc_html(self::secret()); ?></code>
                            <p class="description">あなたの Muse が翻訳を入れるための合鍵です。渡す画面では APIキー と聞かれます。そのときは、この合鍵を渡してください。Muse にだけ渡し、公開しないでください。受け口は <code><?php echo esc_html(rest_url('muse-translates/v1/')); ?></code> です。</p>
                            <button class="button" name="muse_translates_regenerate" value="1">合鍵を作り直す</button>
                        </td>
                    </tr>
                </table>
                <p><button class="button button-primary" name="muse_translates_save" value="1">保存する</button></p>
            </form>
        </div>
        <?php
    }

    public static function meta_box()
    {
        add_meta_box('muse-translates', 'Muse Translates（翻訳の状態）', [__CLASS__, 'meta_box_html'], 'post', 'side');
    }

    public static function meta_box_html($post)
    {
        foreach (self::languages() as $code => $info) {
            if ($code === 'ja') {
                echo '<p>' . esc_html($info['name']) . '：原文</p>';
                continue;
            }
            $t = self::translation($post->ID, $code);
            echo '<p>' . esc_html($info['name']) . '：' . ($t ? '翻訳あり（' . esc_html($t['updated'] ?? '') . '）' : 'まだ') . '</p>';
        }
        echo '<p>翻訳は、記事を投稿したあと Muse に「投稿したよ」と伝えると入ります。</p>';
    }
}

register_activation_hook(__FILE__, function () {
    Muse_Translates::secret();
    flush_rewrite_rules(false);
    update_option('muse_translates_version', Muse_Translates::VERSION, false);
    if (!get_option(Muse_Translates::OPTION_SETTINGS)) {
        add_option(Muse_Translates::OPTION_SETTINGS, ['default_lang' => 'ja', 'auto_switcher' => 1]);
    }
});

add_filter('do_parse_request', ['Muse_Translates', 'parse_lang_prefix'], 1, 3);
add_filter('rewrite_rules_array', ['Muse_Translates', 'rewrite_rules']);
add_filter('query_vars', ['Muse_Translates', 'query_vars']);
add_filter('request', ['Muse_Translates', 'filter_request']);
add_action('init', ['Muse_Translates', 'register_sitemap_rewrites'], 5);
add_action('init', ['Muse_Translates', 'maybe_flush_rules'], 99);
add_action('template_redirect', ['Muse_Translates', 'serve_sitemap'], 0);
add_action('template_redirect', ['Muse_Translates', 'redirect_to_lang_url'], 1);
add_filter('redirect_canonical', ['Muse_Translates', 'filter_redirect_canonical'], 10, 2);
add_action('init', function () { remove_action('wp_head', 'rel_canonical'); });
add_action('wp_head', ['Muse_Translates', 'head_links'], 1);
add_action('wp_footer', ['Muse_Translates', 'footer_script']);
foreach (['home_url', 'post_link', 'page_link', 'post_type_link', 'term_link',
          'author_link', 'day_link', 'month_link', 'year_link', 'get_pagenum_link'] as $muse_translates_link_filter) {
    add_filter($muse_translates_link_filter, ['Muse_Translates', 'filter_link']);
}
add_filter('wp_nav_menu_objects', ['Muse_Translates', 'filter_menu_objects']);
add_filter('wp_sitemaps_posts_url_list', ['Muse_Translates', 'expand_sitemap_urls']);
add_filter('wp_sitemaps_taxonomies_url_list', ['Muse_Translates', 'expand_sitemap_urls']);
add_filter('wp_sitemaps_users_url_list', ['Muse_Translates', 'expand_sitemap_urls']);
add_filter('robots_txt', ['Muse_Translates', 'robots_txt'], 20, 2);
add_action('wp_enqueue_scripts', ['Muse_Translates', 'styles']);
add_action('wp_body_open', ['Muse_Translates', 'inject_switcher']);
add_action('rest_api_init', ['Muse_Translates', 'register_routes']);
add_action('admin_menu', ['Muse_Translates', 'admin_menu']);
add_action('add_meta_boxes', ['Muse_Translates', 'meta_box']);
add_filter('language_attributes', ['Muse_Translates', 'html_lang']);
add_filter('the_title', ['Muse_Translates', 'filter_title'], 10, 2);
add_filter('the_content', ['Muse_Translates', 'filter_content']);
add_filter('get_the_excerpt', ['Muse_Translates', 'filter_excerpt'], 10, 2);
add_filter('render_block', ['Muse_Translates', 'render_block'], 10, 3);
add_shortcode('muse_translates_switcher', ['Muse_Translates', 'switcher_html']);
add_shortcode('muse_translates_string', ['Muse_Translates', 'string_shortcode']);
add_filter('bloginfo', ['Muse_Translates', 'filter_bloginfo'], 10, 2);
add_filter('option_blogname', ['Muse_Translates', 'filter_option_blogname']);
add_filter('option_blogdescription', ['Muse_Translates', 'filter_option_blogdescription']);
add_filter('document_title_parts', ['Muse_Translates', 'filter_document_title_parts']);
add_filter('single_post_title', ['Muse_Translates', 'filter_single_post_title'], 10, 2);
add_filter('comment_text', ['Muse_Translates', 'filter_comment_text'], 10, 2);
add_action('transition_post_status', ['Muse_Translates', 'wake_on_post_status'], 10, 3);
add_action('comment_post', ['Muse_Translates', 'wake_on_comment_post'], 10, 2);
add_action('transition_comment_status', ['Muse_Translates', 'wake_on_comment_status'], 10, 3);
