<?php
if (!defined('ABSPATH')) {
    exit;
}

if (class_exists('XPARSE') && (is_singular() || is_404())) {
    // Set up the main Loop so WordPress content filters see the correct post.
    if (is_singular() && have_posts()) {
        the_post();
    }
    $parser = new XPARSE();
    $file = is_404() ? '404.tpl' : (is_front_page() ? 'front.tpl' : 'single.tpl');
    echo $parser->parseFile('tpl/' . $file); // Trusted theme template.
    return;
}
// Standard WordPress fallback (archives, posts index, inactive plugin).
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html(wp_get_document_title()); ?></title>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<main>
<?php if (is_404()) : ?>
<h1>ページが見つかりません</h1>
<?php elseif (have_posts()) : ?>
<?php while (have_posts()) : the_post(); ?>
<article><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
<?php if (is_singular()) { the_content(); } else { the_excerpt(); } ?></article>
<?php endwhile; the_posts_pagination(); ?>
<?php else : ?><p>投稿がありません。</p><?php endif; ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
