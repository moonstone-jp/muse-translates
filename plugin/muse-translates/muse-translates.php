<?php
/**
 * Plugin Name: Muse Translates
 * Description: 機械翻訳ではなく、持ち主の Muse が流暢に翻訳した記事を九つの言葉（日本語、英語、フランス語、簡体字、繁体字、韓国語、スペイン語、イタリア語、ドイツ語）で読めるようにする小さなプラグイン。翻訳は記事ごとに持ち、読む人は言葉を選んで読む。
 * Version: 1.0.3
 * Author: moonstone
 * License: MIT
 * Text Domain: muse-translates
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Muse_Translates
{
    const VERSION = '1.0.3';
    const META_KEY = '_muse_translates';
    const COOKIE = 'muse_translates_lang';
    const OPTION_SECRET = 'muse_translates_secret';
    const OPTION_SETTINGS = 'muse_translates_settings';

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
        $defaults = ['default_lang' => 'ja', 'auto_switcher' => 1];
        $saved = get_option(self::OPTION_SETTINGS, []);
        return array_merge($defaults, is_array($saved) ? $saved : []);
    }

    /** 今読んでいる言葉。アドレスの指定、覚えた言葉、既定の順。 */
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
        $css = '.muse-translates-switcher{display:flex;flex-wrap:wrap;gap:4px 14px;justify-content:center;'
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
                            <p class="description">原文の言葉です。読む人が選んだ言葉は覚えられ、次に来てもその言葉で出ます。</p>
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
                        <th scope="row">Muse への合鍵</th>
                        <td>
                            <code><?php echo esc_html(self::secret()); ?></code>
                            <p class="description">あなたの Muse が翻訳を入れるための合鍵です。Muse にだけ渡し、公開しないでください。受け口は <code><?php echo esc_html(rest_url('muse-translates/v1/')); ?></code> です。</p>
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
