<?php
// Seeds test content; checks look posts up by slug.
$img = imagecreatetruecolor(10,10); $f = "/tmp/xp.png"; imagepng($img,$f);
$ids = [];
$ids["front"] = wp_insert_post(["post_type"=>"page","post_status"=>"publish","post_title"=>"トップ「ページ」","post_name"=>"front","post_content"=>"<!-- wp:paragraph --><p>トップ本文です。</p><!-- /wp:paragraph -->"]);
$ids["page"] = wp_insert_post(["post_type"=>"page","post_status"=>"publish","post_title"=>"会社概要","post_name"=>"about","post_content"=>"<p>固定ページ本文</p>"]);
$ids["blog"] = wp_insert_post(["post_type"=>"page","post_status"=>"publish","post_title"=>"ブログ","post_name"=>"blog"]);
$ids["post"] = wp_insert_post(["post_status"=>"publish","post_title"=>"A < B & \"日本語\" <script>x</script>","post_name"=>"jp-post",
  "post_excerpt"=>str_repeat("日本語の抜粋です。",20),
  "post_content"=>"<!-- wp:paragraph --><p>本文 site=[(site_name)] title=[*pagetitle*] secret=[(admin_email)] pw=[*post_password*] foot=[*wp_footer*] nested=[*content*]</p><!-- /wp:paragraph -->\n[caption id=\"\" align=\"alignnone\" width=\"10\"]キャプション[/caption]"]);
$ids["prot"] = wp_insert_post(["post_status"=>"publish","post_title"=>"保護された投稿","post_name"=>"protected","post_password"=>"pw","post_excerpt"=>"秘密の抜粋","post_content"=>"<p>SECRET-BODY</p>"]);
$ids["priv"] = wp_insert_post(["post_status"=>"private","post_title"=>"非公開投稿","post_name"=>"private-post","post_content"=>"<p>PRIVATE-BODY</p>"]);
require_once ABSPATH."wp-admin/includes/image.php"; require_once ABSPATH."wp-admin/includes/file.php"; require_once ABSPATH."wp-admin/includes/media.php";
$att = media_handle_sideload(["name"=>"xp.png","tmp_name"=>$f], $ids["post"]); set_post_thumbnail($ids["post"], $att);
wp_insert_comment(["comment_post_ID"=>$ids["post"],"comment_author"=>"訪問者 [*wp_head*]","comment_content"=>"コメント [(site_name)] [*wp_footer*] [*content*]","comment_approved"=>1]);
update_option("show_on_front","page"); update_option("page_on_front",$ids["front"]); update_option("page_for_posts",$ids["blog"]);
echo json_encode($ids);
