<?php
/**
 * Plugin Name: Muse Translates
 * Description: 機械翻訳ではなく、持ち主の Muse が流暢に翻訳した記事を九つの言葉（日本語、英語、フランス語、簡体字、繁体字、韓国語、スペイン語、イタリア語、ドイツ語）で読めるようにする小さなプラグイン。翻訳は記事ごとに持ち、読む人は言葉を選んで読む。
 * Version: 1.0.11
 * Author: moonstone
 * License: MIT
 * Text Domain: muse-translates
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Muse_Translates
{
    const VERSION = '1.0.11';
    const META_KEY = '_muse_translates';
    const COOKIE = 'muse_translates_lang';
    const OPTION_SECRET = 'muse_translates_secret';
    const OPTION_SETTINGS = 'muse_translates_settings';
    const OPTION_SITE = 'muse_translates_site';
    const OPTION_STRINGS = 'muse_translates_strings';

    /** 九つの言葉。表示名はその言葉自身の書き方。 */
    public static function languages()
    {
        return [
            'ja'    => ['name' => '日本語',        'html' => 'ja'],
            'en'    => ['name' => 'English',       'html' => 'en'],
            'fr'    => ['name' => 'Français',      'html' => 'fr'],
            'zh-cn' => ['name' => '简体',       'html' => 'zh-CN'],
            'zh-tw' => ['name' => '繁體',       'html' => 'zh-TW'],
            'ko'    => ['name' => '한국어',         'html' => 'ko'],
            'es'    => ['name' => 'Español',       'html' => 'es'],
            'it'    => ['name' => 'Italiano',      'html' => 'it'],
            'de'    => ['name' => 'Deutsch',       'html' => 'de'],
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
     * 今読んでいる言葉。アドレスの指定、覚えた言葉、ブラウザの言語の希望、既定の順。
     * ブラウザの希望で自動で選んだ言葉は覚えない。読む人が自分で選んだときだけ覚える。
     */
    public static function current_lang()
    {
        $langs = self::languages();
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
        $browser = self::browser_lang();
        if ($browser !== '') {
            return $browser;
        }
        $default = self::settings()['default_lang'];
        return isset($langs[$default]) ? $default : 'ja';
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

    /** ブラウザのタブの題名でも、サイト名の部分を翻訳に替える。 */
    public static function filter_document_title_parts($parts)
    {
        if (is_admin() || empty($parts['site'])) {
            return $parts;
        }
        $lang = self::current_lang();
        if ($lang === self::settings()['default_lang']) {
            return $parts;
        }
        $all = self::site_translations();
        if (!empty($all[$lang]['name'])) {
            $parts['site'] = $all[$lang]['name'];
        }
        return $parts;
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

    public static function remember_lang()
    {
        if (isset($_GET['lang'])) {
            $lang = sanitize_key(wp_unslash($_GET['lang']));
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
        $base = remove_query_arg('lang');
        $out = '<nav class="muse-translates-switcher" aria-label="' . esc_attr($ui['choose']) . '">';
        foreach (self::languages() as $code => $info) {
            $url = add_query_arg('lang', $code, $base);
            $active = ($code === $current) ? ' aria-current="true" class="is-current"' : '';
            $out .= '<a href="' . esc_url($url) . '" hreflang="' . esc_attr($info['html']) . '"' . $active . '>'
                . esc_html($info['name']) . '</a>';
        }
        $out .= '</nav>';
        return $out;
    }

    public static function inject_switcher()
    {
        if (is_admin() || !self::settings()['auto_switcher']) {
            return;
        }
        echo self::switcher_html(); // phpcs:ignore -- 自前で組み立てた安全な文字列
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
        if ($lang === 'ja') {
            return $title;
        }
        $id = self::post_id_of($post_id);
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
            return $content;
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
            return apply_filters('muse_translates_content', wpautop($t['content']), $id, $lang);
        }
        if (is_singular()) {
            $ui = self::ui_strings($lang);
            return '<p class="muse-translates-not-yet">' . esc_html($ui['not_yet']) . '</p>' . $content;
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
            $inner = apply_filters('muse_translates_content', wpautop($t['content']), $id, $lang);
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
            echo '<div class="notice notice-success"><p>保存しました。</p></div>';
        }
        if (isset($_POST['muse_translates_regenerate']) && check_admin_referer('muse_translates_settings')) {
            update_option(self::OPTION_SECRET, wp_generate_password(48, false), false);
            echo '<div class="notice notice-success"><p>合鍵を作り直しました。Muse 側の設定も新しい合鍵に替えてください。</p></div>';
        }
        $settings = self::settings();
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
                            <p class="description">原文の言葉です。読む人が選んだ言葉は覚えられ、次に来てもその言葉で出ます。まだ選んでいない人には、ブラウザの言語の希望に合う言葉で出ます。合う言葉が無いときは、この既定の言葉で出ます。</p>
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
    if (!get_option(Muse_Translates::OPTION_SETTINGS)) {
        add_option(Muse_Translates::OPTION_SETTINGS, ['default_lang' => 'ja', 'auto_switcher' => 1]);
    }
});

add_action('init', ['Muse_Translates', 'remember_lang']);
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
