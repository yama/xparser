<?php
/**
 * Plugin Name: XParser
 * Description: MODX Evolution風のタグをWordPressのHTMLテンプレートで利用できます。
 * Version: 0.3.0
 * Author: Yamamoto
 * Author URI: http://kyms.jp
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * License: MIT
 * License URI: https://opensource.org/license/mit
 * Text Domain: xparser
 */
if (!defined('ABSPATH')) {
    exit;
}

// The legacy XPERSER plugin declares the same class; do not fatal if both are active.
// "xparser" loads before "xperser" alphabetically, so check the active plugin list too.
if (class_exists('XPARSE', false) || in_array('xperser/xparser.php', (array) get_option('active_plugins', []), true)) {
    add_action('admin_notices', static function () {
        if (current_user_can('activate_plugins')) {
            echo '<div class="notice notice-error"><p>XParser: 旧版のXPERSERが有効なため、XParserは動作していません。旧版を無効化してください。</p></div>';
        }
    });
    return;
}

define('XPARSER_VERSION', '0.3.0');
require_once __DIR__ . '/includes/xparser.class.inc.php';
require_once __DIR__ . '/includes/xparser.hooks.inc.php';
XParser_Hooks::init();
