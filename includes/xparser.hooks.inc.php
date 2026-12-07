<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Opt-in integrations:
 * - add_theme_support('xparser') parses the whole front-end HTML response (legacy behaviour).
 * - add_theme_support('xparser', ['content_tags' => true]) or the `xparser_content_tags` filter
 *   expands the safe subset of tags written inside post content.
 */
final class XParser_Hooks {
    /** Filters whose output may contain visitor- or author-supplied text. */
    const NEUTRALIZE_FILTERS = [
        'the_content', 'the_excerpt', 'the_title', 'single_post_title', 'document_title',
        'comment_text', 'get_comment_author', 'get_search_query',
        'the_archive_title', 'the_archive_description',
        'widget_text_content', 'widget_block_content',
    ];

    private static $level = null;

    public static function init() {
        add_filter('the_content', [__CLASS__, 'contentTags'], 8);
        add_action('template_redirect', [__CLASS__, 'start'], PHP_INT_MAX);
    }

    private static function themeOption($key) {
        $support = get_theme_support('xparser');
        return is_array($support) && isset($support[0][$key]) ? $support[0][$key] : null;
    }

    public static function contentTagsEnabled() {
        return (bool) apply_filters('xparser_content_tags', (bool) self::themeOption('content_tags'));
    }

    public static function contentTags($content) {
        if (!self::contentTagsEnabled()) {
            return $content;
        }
        return (new XPARSE())->parseContent($content);
    }

    public static function autoParseEnabled() {
        $enabled = current_theme_supports('xparser')
            && !is_admin() && !wp_doing_ajax() && !wp_doing_cron()
            && !(defined('REST_REQUEST') && REST_REQUEST)
            && !(defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)
            && !is_feed() && !is_embed() && !is_robots() && !is_favicon() && !is_trackback()
            && !get_query_var('sitemap');
        return (bool) apply_filters('xparser_auto_parse', $enabled);
    }

    public static function start() {
        if (self::$level !== null || !self::autoParseEnabled()) {
            return;
        }
        ob_start();
        self::$level = ob_get_level();
        foreach (self::NEUTRALIZE_FILTERS as $filter) {
            add_filter($filter, [__CLASS__, 'neutralize'], PHP_INT_MAX);
        }
        // Before wp_ob_end_flush_all() (priority 1).
        add_action('shutdown', [__CLASS__, 'finish'], 0);
    }

    /** Keep tags in user-supplied text literal: `&#91;` renders as `[` but is not a tag. */
    public static function neutralize($value) {
        return is_string($value) ? str_replace(['[(', '[*'], ['&#91;(', '&#91;*'], $value) : $value;
    }

    public static function finish() {
        $level = self::$level;
        self::$level = null;
        try {
            if ($level === null || ob_get_level() < $level) {
                return;
            }
            while (ob_get_level() > $level) {
                ob_end_flush();
            }
            $output = (string) ob_get_clean();
            echo self::isHtmlResponse() ? (new XPARSE())->parse($output) : $output;
        } finally {
            foreach (self::NEUTRALIZE_FILTERS as $filter) {
                remove_filter($filter, [__CLASS__, 'neutralize'], PHP_INT_MAX);
            }
        }
    }

    private static function isHtmlResponse() {
        $status = http_response_code();
        if (is_int($status) && ($status === 204 || ($status >= 300 && $status < 400))) {
            return false;
        }
        foreach (headers_list() as $header) {
            if (stripos($header, 'content-type:') === 0) {
                return stripos($header, 'text/html') !== false;
            }
        }
        return true;
    }
}
