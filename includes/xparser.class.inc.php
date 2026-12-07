<?php
if (!defined('ABSPATH')) {
    exit;
}

/** Render trusted, theme-owned HTML templates. Never pass visitor input here. */
class XPARSE {
    /** Post tags that must not be expanded inside post content (hooks, nested content, page-level values). */
    const PAGE_ONLY_TAGS = ['content', 'post_content', 'wp_head', 'wp_footer', 'wp_body_open', 'body_class', 'ogp-type'];

    public $template_path;
    public $default_attachment_image = '';

    public function __construct() {
        // Child theme first; parseFile() falls back to the parent theme.
        $this->template_path = get_stylesheet_directory() . '/';
    }

    public function getOptionVars() {
        $name = esc_html(get_bloginfo('name', 'raw'));
        $description = esc_html(get_bloginfo('description', 'raw'));
        $url = esc_url(home_url());
        return [
            'site_name' => $name, 'blogname' => $name,
            'site_description' => $description, 'blogdescription' => $description,
            'description' => $description,
            'site_url' => $url, 'home' => $url,
            'siteurl' => esc_url(site_url()),
            'charset' => esc_attr(get_bloginfo('charset')),
            'blog_charset' => esc_attr(get_bloginfo('charset')),
            'lang_code' => esc_attr(get_bloginfo('language')),
            'language_attributes' => get_language_attributes(),
            'theme_url' => esc_url(trailingslashit(get_template_directory_uri())),
        ];
    }

    /** Returns the post only if the current visitor may read it. */
    private function readablePost($post) {
        if (!($post instanceof WP_Post)) {
            return null;
        }
        if ($post->post_status !== 'publish' && !current_user_can('read_post', $post->ID)) {
            return null;
        }
        return $post;
    }

    private function currentPost($post_id = 0) {
        if (!is_singular()) {
            return null;
        }
        $post = get_queried_object();
        if (!($post instanceof WP_Post) || ($post_id && (int) $post_id !== (int) $post->ID)) {
            return null;
        }
        return $this->readablePost($post);
    }

    /** Field values of one post; callbacks are evaluated on demand. */
    private function postFieldResolvers(WP_Post $post) {
        $id = (int) $post->ID;
        $protected = post_password_required($post);
        $title = esc_html(get_the_title($post));
        $url = esc_url(get_permalink($post));
        $vars = [
            'ID' => (string) $id, 'id' => (string) $id,
            'title' => $title, 'pagetitle' => $title, 'post_title' => $title,
            'permalink' => $url, 'url' => $url,
            'description' => fn() => $protected ? '' : esc_html($this->getSummary($post->post_excerpt)),
            'post_excerpt' => fn() => $protected ? '' : esc_html($post->post_excerpt),
            'pict_url' => fn() => $protected ? '' : esc_url($this->get_the_attachment_image_url($id)),
            'content' => fn() => $protected ? get_the_password_form($post) : $this->renderContent($post),
            'post_content' => fn() => $protected ? '' : esc_html($post->post_content),
        ];
        foreach (['post_author', 'post_date', 'post_date_gmt', 'post_status', 'comment_status', 'ping_status', 'post_name', 'post_modified', 'post_modified_gmt', 'post_parent', 'menu_order', 'post_type', 'post_mime_type', 'comment_count'] as $key) {
            $vars[$key] = esc_html((string) $post->$key);
        }
        return $vars;
    }

    private function renderContent(WP_Post $post) {
        // Content filters (shortcodes, blocks) read the global post.
        $GLOBALS['post'] = $post;
        setup_postdata($post);
        return apply_filters('the_content', get_the_content(null, false, $post));
    }

    /** Values for the main singular post only, plus page-level tags. */
    private function postResolvers($post_id = 0) {
        $vars = [
            'ogp-type' => is_front_page() || !is_singular() ? 'website' : 'article',
            'body_class' => fn() => esc_attr(implode(' ', get_body_class())),
            'wp_head' => fn() => $this->get_wp_head(),
            'wp_footer' => fn() => $this->get_wp_footer(),
            'wp_body_open' => fn() => $this->capture('wp_body_open'),
        ];
        $post = $this->currentPost($post_id);
        return $post ? $vars + $this->postFieldResolvers($post) : $vars;
    }

    public function getPostVars($post_id = 0) {
        // Explicit accessor: like the legacy method, this resolves all available tags.
        return array_map(static fn($value) => $value instanceof Closure ? $value() : $value, $this->postResolvers($post_id));
    }

    public function parse($content) {
        return $this->replaceTags($content, $this->getOptionVars(), $this->postResolvers());
    }

    /**
     * Expand tags written inside post content. Only the safe subset is used:
     * site tags and the fields of the post being rendered (no hooks, no nested content).
     */
    public function parseContent($content, $post = null) {
        $post = $this->readablePost(get_post($post));
        $fields = $post ? array_diff_key($this->postFieldResolvers($post), array_flip(self::PAGE_ONLY_TAGS)) : [];
        return $this->replaceTags($content, $this->getOptionVars(), $fields);
    }

    private function replaceTags($content, array $options, array $posts) {
        $content = (string) $content;
        if (strpos($content, '[(') === false && strpos($content, '[*') === false) {
            return $content;
        }
        $cache = [];
        // One pass only: tags within a replacement (e.g. post content) stay literal.
        return preg_replace_callback('/\[\(([A-Za-z0-9_-]+)\)\]|\[\*([A-Za-z0-9_-]+)\*\]/', static function ($match) use ($options, $posts, &$cache) {
            $option = $match[1] !== '';
            $key = $option ? $match[1] : $match[2];
            $values = $option ? $options : $posts;
            if (!array_key_exists($key, $values)) {
                return $match[0];
            }
            $cacheKey = ($option ? 'option:' : 'post:') . $key;
            if (!array_key_exists($cacheKey, $cache)) {
                $value = $values[$key];
                $cache[$cacheKey] = (string) ($value instanceof Closure ? $value() : $value);
            }
            return $cache[$cacheKey];
        }, $content) ?? $content;
    }

    public function parseFile($tpl_path = '') {
        if (!is_string($tpl_path) || $tpl_path === '' || str_contains($tpl_path, "\0")) {
            return '';
        }
        $roots = array_unique([$this->template_path, get_template_directory()]);
        foreach ($roots as $dir) {
            $root = realpath((string) $dir);
            if ($root === false) {
                continue;
            }
            $path = realpath($root . DIRECTORY_SEPARATOR . $tpl_path);
            if ($path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path) || !is_readable($path) || !in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['tpl', 'html', 'htm'], true)) {
                continue;
            }
            $content = file_get_contents($path);
            return $content === false ? '' : $this->parse($content);
        }
        return '';
    }

    public function parseText($tpl, $ph = [], $left = '[+', $right = '+]') {
        $replace = [];
        foreach ($ph as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $replace[$left . $key . $right] = (string) $value;
            }
        }
        return strtr((string) $tpl, $replace);
    }

    public function getSummary($content = '') {
        $content = wp_strip_all_tags((string) $content);
        $content = trim(preg_replace('/\s+/u', ' ', str_replace('&nbsp;', ' ', $content)) ?? $content);
        return wp_html_excerpt($content, 120, '');
    }

    private function capture($callback) {
        ob_start();
        try {
            $callback();
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function get_wp_head() {
        return $this->capture('wp_head');
    }

    public function get_wp_footer() {
        return $this->capture('wp_footer');
    }

    public function get_the_attachment_image_url($postid = 0) {
        $url = get_the_post_thumbnail_url($postid ?: get_queried_object_id(), 'full');
        return $url ?: $this->default_attachment_image;
    }
}
