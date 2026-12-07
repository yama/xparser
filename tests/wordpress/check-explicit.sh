#!/bin/bash
# Usage: check-explicit.sh <min|latest>  -- sample theme (explicit parseFile) checks
source "$(dirname "$0")/env.sh" "${1:-latest}"
PORT=$WP_PORT; B=http://localhost:$PORT; pass=0; fail=0
POST_ID=$(wpcli post list --name=jp-post --field=ID --post_type=post)
FRONT_ID=$(wpcli option get page_on_front)
t(){ if eval "$2"; then echo "PASS  $1"; pass=$((pass+1)); else echo "FAIL  $1"; fail=$((fail+1)); fi; }
get(){ curl -s -o ${TMPDIR:-/tmp}/xp_body -w '%{http_code}' "$@"; }
code=$(get $B/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "front: 200 + front.tpl title" '[ $code = 200 ] && grep -q "<title>トップ「ページ」 - テスト &amp; サイト</title>" <<<"$body"'
t "front: block content rendered" 'grep -q "<p[^>]*>トップ本文です。</p>" <<<"$body"'
t "front: wp_head output present" 'grep -q "wp-block-library\|wp-emoji\|<style" <<<"$body"'
t "front: body_class" 'grep -q "<body class=\"home [^\"]*page-id-$FRONT_ID"  <<<"$body"'
t "front: no leftover tags" '! grep -q "\[(\|\[\*" <<<"$body"'
code=$(get $B/jp-post/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "post: 200 + escaped title" '[ $code = 200 ] && grep -q "<h1>A &lt; B &#038; &quot;日本語&quot; &lt;script&gt;" <<<"$body"'
t "post: content tags NOT expanded by default" 'grep -q "site=\[(site_name)\] title=\[\*pagetitle\*\] secret=\[(admin_email)\]" <<<"$body"'
t "post: admin email not leaked" '! grep -q "admin@example.com" <<<"$body"'
t "post: shortcode [caption] processed" 'grep -q "^キャプション</div>" <<<"$body" && ! grep -q "\[caption" <<<"$body"'
t "post: wp_footer once" '[ $(grep -c "wp-emoji-settings\|</body>" <<<"$body") -ge 1 ] && [ $(grep -o "id=\"wp-emoji-settings\"" <<<"$body" | wc -l) -le 1 ]'
code=$(get $B/about/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "page: 200 + single.tpl" '[ $code = 200 ] && grep -q "<h1>会社概要</h1>" <<<"$body" && grep -q "固定ページ本文" <<<"$body"'
code=$(get $B/no-such-page/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "404: status 404 + 404.tpl" '[ $code = 404 ] && grep -q "<h1>ページが見つかりません</h1>" <<<"$body" && grep -q "href=\"http://localhost:$PORT\"" <<<"$body"'
code=$(get $B/blog/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "posts page (home): fallback archive" '[ $code = 200 ] && grep -q "jp-post" <<<"$body"'
code=$(get $B/protected/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "protected: password form, body hidden" '[ $code = 200 ] && grep -q "post-password-form" <<<"$body" && ! grep -q "SECRET-BODY\|秘密の抜粋" <<<"$body"'
rm -f ${TMPDIR:-/tmp}/xp_jar; curl -s -c ${TMPDIR:-/tmp}/xp_jar -o /dev/null -d "post_password=pw&Submit=Enter" "$B/wp-login.php?action=postpass"
code=$(get -b ${TMPDIR:-/tmp}/xp_jar $B/protected/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "protected: body visible after password" 'grep -q "SECRET-BODY" <<<"$body"'
code=$(get $B/private-post/); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "private: 404 for anonymous, no body" '[ $code = 404 ] && ! grep -q "PRIVATE-BODY" <<<"$body"'
code=$(get "$B/wp-json/wp/v2/posts/$POST_ID"); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "REST: 200, tags untouched, JSON valid" '[ $code = 200 ] && python3 -c "import json,sys; d=json.load(open(\"${TMPDIR:-/tmp}/xp_body\")); assert \"[(site_name)]\" in d[\"content\"][\"rendered\"]"'
code=$(get "$B/feed/"); body=$(cat ${TMPDIR:-/tmp}/xp_body)
t "feed: 200, valid XML, tags untouched" '[ $code = 200 ] && python3 -c "import xml.dom.minidom as m; m.parse(\"${TMPDIR:-/tmp}/xp_body\")" && grep -q "\[(site_name)\]" <<<"$body"'
t "no PHP notices in pages" '! curl -s $B/ $B/jp-post/ $B/about/ $B/no-such-page/ $B/blog/ $B/protected/ | grep -qi "<b>\(warning\|notice\|deprecated\|fatal error\)</b>"'
echo "== $pass passed, $fail failed"
[ $fail = 0 ]
