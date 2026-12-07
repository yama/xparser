<?php
// Isolated WordPress API stubs; does not load or test WordPress itself.
error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
define('ABSPATH', __DIR__);
class WP_Post {
    public $ID = 7, $post_status = 'publish', $post_title = 'A < B "title"', $post_excerpt = '日本語の説明', $post_content = '<p>body [(site_name)]</p>';
    public $post_author = 1, $post_date = '', $post_date_gmt = '', $comment_status = '', $ping_status = '', $post_name = '', $post_modified = '', $post_modified_gmt = '', $post_parent = 0, $menu_order = 0, $post_type = 'page', $post_mime_type = '', $comment_count = 0;
}
$post = new WP_Post();
$singular = true;
$protected = false;
$canRead = false;
$hooks = [];
$filters = [];
$themeSupport = false;
$activePlugins = [];
$stylesheetDir = dirname(__DIR__) . '/examples/xparser-sample';
function get_template_directory() { return dirname(__DIR__) . '/examples/xparser-sample'; }
function get_stylesheet_directory() { return $GLOBALS['stylesheetDir']; }
function get_template_directory_uri() { return 'https://example.test/theme'; }
function get_bloginfo($key, $filter = 'raw') { return ['name'=>'A & B', 'description'=>'Test', 'charset'=>'UTF-8', 'language'=>'ja'][$key]; }
function esc_html($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8', false); }
function esc_attr($v) { return esc_html($v); }
function esc_url($v) { return esc_html($v); }
function home_url() { return 'https://example.test'; }
function site_url() { return 'https://example.test/wp'; }
function get_language_attributes() { return 'lang="ja"'; }
function trailingslashit($v) { return rtrim($v, '/') . '/'; }
function is_singular() { return $GLOBALS['singular']; }
function is_front_page() { return false; }
function get_queried_object() { return $GLOBALS['post']; }
function get_queried_object_id() { return 7; }
function get_post($p = null) { return $p instanceof WP_Post ? $p : $GLOBALS['post']; }
function setup_postdata($p) { return true; }
function current_user_can($cap, $id = null) { return $GLOBALS['canRead']; }
function post_password_required($p) { return $GLOBALS['protected']; }
function get_the_title($p) { return apply_filters('the_title', $p->post_title); }
function get_permalink($p) { return 'https://example.test/?p=7'; }
function get_the_content($more, $strip, $p) { return $p->post_content; }
function add_filter($name, $cb, $priority = 10) { $GLOBALS['filters'][$name][$priority][] = $cb; return true; }
function add_action($name, $cb, $priority = 10) { return add_filter($name, $cb, $priority); }
function remove_filter($name, $cb, $priority = 10) {
    foreach ($GLOBALS['filters'][$name][$priority] ?? [] as $i => $f) {
        if ($f === $cb) { unset($GLOBALS['filters'][$name][$priority][$i]); }
    }
    return true;
}
function apply_filters($name, $v, ...$args) {
    $list = $GLOBALS['filters'][$name] ?? [];
    ksort($list);
    foreach ($list as $cbs) { foreach ($cbs as $cb) { $v = $cb($v, ...$args); } }
    return $v;
}
function do_action($name) { apply_filters($name, null); }
function get_theme_support($f) { return $GLOBALS['themeSupport']; }
function current_theme_supports($f) { return $GLOBALS['themeSupport'] !== false; }
function is_admin() { return false; }
function wp_doing_ajax() { return false; }
function wp_doing_cron() { return false; }
function is_feed() { return false; }
function is_embed() { return false; }
function is_robots() { return false; }
function is_favicon() { return false; }
function is_trackback() { return false; }
function get_query_var($k) { return ''; }
function get_option($k, $d = false) { return $k === 'active_plugins' ? $GLOBALS['activePlugins'] : $d; }
function get_the_password_form($p) { return '<form>password</form>'; }
function get_the_post_thumbnail_url($id, $size) { return false; }
function get_body_class() { return ['page', 'page-id-7']; }
function wp_head() { $GLOBALS['hooks'][] = 'head'; echo '<!--head-->'; }
function wp_footer() { $GLOBALS['hooks'][] = 'footer'; echo '<!--footer-->'; }
function wp_body_open() { $GLOBALS['hooks'][] = 'body'; echo '<!--body-->'; }
function wp_strip_all_tags($v) { return strip_tags($v); }
function wp_html_excerpt($v, $n, $suffix) { return implode('', array_slice(preg_split('//u', $v, -1, PREG_SPLIT_NO_EMPTY), 0, $n)); }
require dirname(__DIR__) . '/xparser.php';
function check($expected, $actual, $label) {
    if ($expected !== $actual) { throw new RuntimeException($label . ': ' . var_export($actual, true)); }
    echo "PASS: $label\n";
}
$x = new XPARSE();

// Explicit parsing.
check('plain', $x->parse('plain'), 'plain text');
check('A &amp; B / A &lt; B &quot;title&quot;', $x->parse('[(site_name)] / [*pagetitle*]'), 'site and post tags escaped');
check('<p>body [(site_name)]</p>', $x->parse('[*content*]'), 'no recursive evaluation');
check('[(admin_email)] [*post_password*] [(cron)]', $x->parse('[(admin_email)] [*post_password*] [(cron)]'), 'sensitive tags not expanded');
check('', $x->parse('[*pict_url*]'), 'missing thumbnail');
check([], $hooks, 'hooks not run without tags');
check('<!--head--><!--head--><!--body--><!--footer-->', $x->parse('[*wp_head*][*wp_head*][*wp_body_open*][*wp_footer*]'), 'hook output');
check(['head','body','footer'], $hooks, 'each hook runs once per parse');
$protected = true;
check('<form>password</form>|||', $x->parse('[*content*]|[*post_excerpt*]|[*post_content*]|[*description*]'), 'protected post');
$protected = false;
$post->post_status = 'private';
check('[*content*]', $x->parse('[*content*]'), 'private post not readable');
$canRead = true;
check('<p>body [(site_name)]</p>', $x->parse('[*content*]'), 'private post readable with capability');
$canRead = false;
$post->post_status = 'publish';

// Template files.
check('', $x->parseFile('../../tests/fixtures/outside.tpl'), 'path traversal to .tpl outside theme rejected');
check('', $x->parseFile('/etc/hostname'), 'absolute path rejected');
check('', $x->parseFile('index.php'), 'PHP file rejected');
check('', $x->parseFile('missing.tpl'), 'missing template');
check(true, str_contains($x->parseFile('tpl/single.tpl'), '<h1>A &lt; B &quot;title&quot;</h1>'), 'sample template rendering');
$stylesheetDir = __DIR__ . '/fixtures/child';
$child = new XPARSE();
check("child A &amp; B\n", $child->parseFile('tpl/single.tpl'), 'child theme template overrides parent');
check(true, str_contains($child->parseFile('tpl/404.tpl'), 'ページが見つかりません'), 'parent theme fallback');
$stylesheetDir = get_template_directory();
$singular = false;
check('A &amp; B / [*content*]', $x->parse('[(site_name)] / [*content*]'), 'non-singular');
check(true, str_contains($x->parseFile('tpl/404.tpl'), 'ページが見つかりません'), '404 template');
$singular = true;
check(str_repeat('日',120), $x->getSummary(str_repeat('日',150)), 'UTF-8 summary');
check('[+b+] / x', $x->parseText('[+a+] / [+b+]', ['a'=>'[+b+]', 'b'=>'x']), 'placeholder single pass');

// Tags inside post content (opt-in).
$post->post_content = '<p>[(site_name)] [*pagetitle*] [*content*] [*wp_footer*] [(admin_email)]</p>';
check($post->post_content, apply_filters('the_content', $post->post_content), 'content tags disabled by default');
$themeSupport = [['content_tags' => true]];
check('<p>A &amp; B A &lt; B &quot;title&quot; [*content*] [*wp_footer*] [(admin_email)]</p>', apply_filters('the_content', $post->post_content), 'content tags: safe subset only');
$hooks = [];
check('<p>A &amp; B A &lt; B &quot;title&quot; [*content*] [*wp_footer*] [(admin_email)]</p>', $x->parse('[*content*]'), 'content tags via [*content*], no hooks rerun');
check([], $hooks, 'content tags never run hooks');
$themeSupport = false;
add_filter('xparser_content_tags', '__return_true_stub');
function __return_true_stub() { return true; }
check(true, XParser_Hooks::contentTagsEnabled(), 'content tags enabled by filter');
remove_filter('xparser_content_tags', '__return_true_stub');

// Automatic whole-response parsing (opt-in by theme support).
$post->post_content = '<p>user [(site_name)]</p>';
$post->post_title = 'T [*wp_head*]';
check(false, XParser_Hooks::autoParseEnabled(), 'auto parse disabled without theme support');
$level = ob_get_level();
XParser_Hooks::start();
check($level, ob_get_level(), 'no buffer without theme support');
$themeSupport = true;
$hooks = [];
ob_start();
XParser_Hooks::start();
echo '<title>[*pagetitle*] - [(site_name)]</title>[*wp_head*]<h1>' . esc_html(get_the_title($post)) . '</h1>' . apply_filters('the_content', $post->post_content) . '<p>[(cron)]</p>';
XParser_Hooks::finish();
$out = ob_get_clean();
check('<title>T &#91;*wp_head*] - A &amp; B</title><!--head--><h1>T &#91;*wp_head*]</h1><p>user &#91;(site_name)]</p><p>[(cron)]</p>', $out, 'auto parse: template expanded, user text neutralized');
check(['head'], $hooks, 'auto parse: hook from user text not executed');
check($level, ob_get_level(), 'auto parse: buffers balanced');
check('x', apply_filters('the_title', 'x'), 'neutralize filters removed after response');
$themeSupport = false;

echo "All stub tests passed.\n";
