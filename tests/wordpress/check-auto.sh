#!/bin/bash
# Usage: check-auto.sh <min|latest>  -- add_theme_support('xparser'), content tags, deactivation
source "$(dirname "$0")/env.sh" "${1:-latest}"
PORT=$WP_PORT; B=http://localhost:$PORT; S=wpcli; P=; pass=0; fail=0
POST_ID=$(wpcli post list --name=jp-post --field=ID --post_type=post)
FRONT_ID=$(wpcli option get page_on_front)
t(){ if eval "$2"; then echo "PASS  $1"; pass=$((pass+1)); else echo "FAIL  $1"; fail=$((fail+1)); fi; }
get(){ curl -s -o ${TMPDIR:-/tmp}/xp_body -w '%{http_code}' "$@"; }
mu(){ wpcli eval "file_put_contents(WPMU_PLUGIN_DIR.'/xp-test.php', '$1');" >/dev/null; sleep 3; }  # opcache.revalidate_freq=2
mu ''
# --- legacy 2016 sample theme + add_theme_support('xparser')
wpcli theme activate xparser-legacy >/dev/null
code=$(get $B/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "legacy: front.tpl auto-parsed" '[ $code = 200 ] && grep -q "<title>トップ「ページ」 - テスト &amp; サイト</title>" <<<"$body" && grep -q "トップ本文です。" <<<"$body"'
code=$(get $B/about/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "legacy: page single.tpl" 'grep -q "<h1>会社概要 (single)</h1>" <<<"$body"'
code=$(get $B/no-such-page/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "legacy: 404.tpl" '[ $code = 404 ] && grep -q "<title>テスト &amp; サイト</title>" <<<"$body"'
code=$(get $B/protected/); body=$(cat ${TMPDIR:-/tmp}/xp_body)   # legacy index.php: is_page() only -> redirect for posts
t "legacy: post URL redirect (original behaviour), not parsed" '[ $code = 302 ]'
# --- autotest theme: user text neutralization
wpcli theme activate xparser-autotest >/dev/null
code=$(get $B/jp-post/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "auto: template tags expanded" 'grep -q "<title>A &lt; B &#038; &quot;日本語&quot; &lt;script&gt;x&lt;/script&gt; | テスト &amp; サイト</title>" <<<"$body" && grep -q "tpl=テスト &amp; サイト" <<<"$body"'
t "auto: sensitive tags literal" 'grep -q "secret=\[(admin_email)\] pw=\[\*post_password\*\] ogp=article" <<<"$body" && ! grep -q "admin@example.com" <<<"$body"'
t "auto: post content tags neutralized" 'grep -q "site=&#91;(site_name)\] title=&#91;\*pagetitle\*\]" <<<"$body"'
t "auto: comment author/text neutralized" 'grep -q "訪問者 &#91;\*wp_head\*\]" <<<"$body" && grep -q "コメント &#91;(site_name)\] &#91;\*wp_footer\*\]" <<<"$body"'
t "auto: wp_head/wp_footer once each" '[ $(grep -c "<link rel=\"https://api.w.org/\"" <<<"$body") = 1 ] && [ $(grep -c "</body>" <<<"$body") = 1 ]'
code=$(get "$B/?s=%5B*wp_footer*%5D%5B(site_name)%5D"); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "auto: reflected search query neutralized" 'grep -q "search=&#0*91;\*wp_footer\*\]&#0*91;(site_name)\]" <<<"$body"'
code=$(get $B/protected/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "auto: protected post hidden" 'grep -q "post-password-form" <<<"$body" && ! grep -q "SECRET-BODY" <<<"$body"'
code=$(get "$B/wp-json/wp/v2/posts/$POST_ID"); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "auto: REST untouched" '[ $code = 200 ] && grep -q "site=\[(site_name)\]" <<<"$body"'
code=$(get "$B/feed/"); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "auto: feed untouched" '[ $code = 200 ] && grep -q "\[(site_name)\]" <<<"$body" && python3 -c "import xml.dom.minidom as m; m.parse(\"${TMPDIR:-/tmp}/xp_body\")"'
code=$(get "$B/wp-sitemap.xml"); t "auto: sitemap ok" '[ $code = 200 ] && python3 -c "import xml.dom.minidom as m; m.parse(\"${TMPDIR:-/tmp}/xp_body\")"'
code=$(get "$B/robots.txt"); t "auto: robots.txt ok" '[ $code = 200 ]'
code=$(get "$B/?p=$POST_ID"); t "auto: redirect not broken" '[ $code = 301 ]'
code=$(get -X POST -d action=heartbeat "$B/wp-admin/admin-ajax.php"); t "auto: admin-ajax untouched" '[ $code = 400 ] || [ $code = 200 ]'
# --- content tags opt-in (filter)
mu "<?php add_filter(\"xparser_content_tags\", \"__return_true\");"
code=$(get $B/jp-post/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "content tags(auto): safe subset expanded" 'grep -q "site=テスト &amp; サイト title=A &lt; B" <<<"$body"'
t "content tags(auto): unsafe tags literal" 'grep -q "secret=&#91;(admin_email)\] pw=&#91;\*post_password\*\] foot=&#91;\*wp_footer\*\] nested=&#91;\*content\*\]" <<<"$body"'
code=$(get "$B/wp-json/wp/v2/posts/$POST_ID"); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "content tags: REST gets safe subset too" 'grep -q "site=\\\\u30c6\|site=テスト" <<<"$body" && grep -q "secret=\[(admin_email)\]" <<<"$body"'
wpcli theme activate xparser-sample >/dev/null
code=$(get $B/jp-post/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "content tags(explicit theme): expanded" 'grep -q "site=テスト &amp; サイト" <<<"$body" && grep -q "secret=\[(admin_email)\]" <<<"$body"'
mu ''
# --- plugin deactivated: sample theme fallback
wpcli plugin deactivate xparser >/dev/null
code=$(get $B/jp-post/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "deactivated: sample theme fallback renders" '[ $code = 200 ] && grep -q "<article><h2>" <<<"$body" && ! grep -qi "fatal" <<<"$body"'
wpcli theme activate xparser-legacy >/dev/null
code=$(get $B/); t "deactivated: legacy theme no fatal" '[ $code = 200 ]'
wpcli plugin activate xparser >/dev/null; wpcli theme activate xparser-sample >/dev/null
t "debug.log has no xparser entries" '! wpcli eval "echo @file_get_contents(WP_CONTENT_DIR.\"/debug.log\");" | grep -i "xparser\|Deprecated\|Warning"'
echo "== $pass passed, $fail failed"
[ $fail = 0 ]
