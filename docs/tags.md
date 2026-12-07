# 対応タグ（v0.2.0）

## サイト設定

| タグ | 内容 |
| --- | --- |
| `[(site_name)]`, `[(blogname)]` | サイト名 |
| `[(site_description)]`, `[(blogdescription)]`, `[(description)]` | サイトの説明 |
| `[(site_url)]`, `[(home)]` | 公開サイトURL |
| `[(siteurl)]` | WordPressの設置URL |
| `[(charset)]`, `[(blog_charset)]` | 文字コード |
| `[(lang_code)]` | 言語コード |
| `[(language_attributes)]` | html要素用の言語属性一式（引用符で囲まない） |
| `[(theme_url)]` | 親テーマのURL（末尾スラッシュ付き） |

## メインの固定ページ・投稿

| タグ | 内容 |
| --- | --- |
| `[*ID*]`, `[*id*]` | 投稿ID |
| `[*pagetitle*]`, `[*title*]`, `[*post_title*]` | タイトル（HTMLエスケープ済み） |
| `[*content*]` | WordPressの本文フィルターを通したHTML。パスワード保護時はフォーム |
| `[*post_content*]` | 本文の原文をHTMLエスケープしたもの。保護時は空 |
| `[*description*]` | 抜粋の先頭120文字まで（HTML除去）。保護時は空 |
| `[*post_excerpt*]` | 抜粋（HTMLエスケープ済み）。保護時は空 |
| `[*permalink*]`, `[*url*]` | 投稿URL |
| `[*pict_url*]` | アイキャッチURL。未設定・保護時は空 |

このほか、`[*post_author*]`、`[*post_date*]`、`[*post_date_gmt*]`、`[*post_status*]`、`[*comment_status*]`、`[*ping_status*]`、`[*post_name*]`、`[*post_modified*]`、`[*post_modified_gmt*]`、`[*post_parent*]`、`[*menu_order*]`、`[*post_type*]`、`[*post_mime_type*]`、`[*comment_count*]` に対応します。

## 共通タグ（404やアーカイブでも利用可能）

| タグ | 内容 |
| --- | --- |
| `[*ogp-type*]` | トップ・非個別ページでは website、それ以外の個別ページでは article |
| `[*body_class*]` | bodyのクラス名（`class="[*body_class*]"`） |
| `[*wp_head*]` | `wp_head()` の出力 |
| `[*wp_body_open*]` | `wp_body_open()` の出力 |
| `[*wp_footer*]` | `wp_footer()` の出力 |

## 廃止・変更

許可リストにないサイト設定は展開しません（例: `[(admin_email)]`、`[(active_plugins)]`、`[(cron)]`、`[(rewrite_rules)]`、`[(wp_user_roles)]`）。投稿の `[*post_password*]`、`[*to_ping*]`、`[*pinged*]`、`[*post_content_filtered*]`、`[*guid*]`、`[*filter*]` も対象外です。旧一覧の `[*wp_footer]` は `[*wp_footer*]` が正しい記法です。

未対応タグは置換されず、入力のまま残ります。本文などの置換結果も再解析されません。
