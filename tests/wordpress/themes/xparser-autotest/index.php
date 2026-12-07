<!doctype html><html [(language_attributes)]><head><meta charset="[(charset)]"><title>[*pagetitle*] | [(site_name)]</title>[*wp_head*]</head>
<body class="[*body_class*]">[*wp_body_open*]
<p id="search">search=<?php echo esc_html(get_search_query()); ?></p>
<?php while (have_posts()) : the_post(); ?>
<h1 id="loop-title"><?php the_title(); ?></h1><div id="loop-content"><?php the_content(); ?></div>
<?php if (is_singular()) { echo '<ol id="comments">'; wp_list_comments([], get_comments(['post_id' => get_the_ID()])); echo '</ol>'; } ?>
<?php endwhile; ?>
<p id="tpl">tpl=[(site_name)] secret=[(admin_email)] pw=[*post_password*] ogp=[*ogp-type*]</p>
[*wp_footer*]</body></html>
