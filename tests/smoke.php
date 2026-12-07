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
function get_template_directory() { return dirname(__DIR__) . '/examples/xparser-sample'; }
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
function current_user_can($cap, $id) { return $GLOBALS['canRead']; }
function post_password_required($p) { return $GLOBALS['protected']; }
function get_the_title($p) { return $p->post_title; }
function get_permalink($p) { return 'https://example.test/?p=7'; }
function get_the_content($more, $strip, $p) { return $p->post_content; }
function apply_filters($name, $v) { return $v; }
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
$post->post_status = 'publish';
check('', $x->parseFile('../../../LICENSE'), 'path traversal rejected');
check('', $x->parseFile('index.php'), 'PHP file rejected');
check('', $x->parseFile('missing.tpl'), 'missing template');
check(true, str_contains($x->parseFile('tpl/single.tpl'), '<h1>A &lt; B &quot;title&quot;</h1>'), 'sample template rendering');
$singular = false;
check('A &amp; B / [*content*]', $x->parse('[(site_name)] / [*content*]'), 'non-singular');
check(true, str_contains($x->parseFile('tpl/404.tpl'), 'ページが見つかりません'), '404 template');
check(str_repeat('日',120), $x->getSummary(str_repeat('日',150)), 'UTF-8 summary');
check('[+b+] / x', $x->parseText('[+a+] / [+b+]', ['a'=>'[+b+]', 'b'=>'x']), 'placeholder single pass');
echo "All stub tests passed.\n";
