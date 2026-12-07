# XParser

WordPressのクラシックテーマで、MODX Evolution風のタグ（`[(site_name)]`、`[*pagetitle*]` など）を使ってHTMLテンプレートを記述できるプラグインです。2016年に公開した XPERSER をもとに、名称を XParser に統一し、現行のWordPress・PHP向けに安全性と互換性を見直しました。MODX本体は不要です。

- 動作確認環境: WordPress 6.5.5（PHP 8.1）、WordPress 7.1.5（PHP 8.4）
- 必要環境: WordPress 6.5以上、PHP 8.1以上
- ブロックテーマへの自動適用や、MODXのスニペット・チャンク・TVには対応していません。

## インストール

1. GitHub Releasesから `xparser.zip` をダウンロードします。GitHubの「Source code (zip)」ではなく、配布用のZIPを使用してください。
2. WordPress管理画面で「プラグイン」→「新規プラグインを追加」→「プラグインのアップロード」を開きます。
3. `xparser.zip` を選択してインストールし、有効化します。
4. サンプルを試す場合は、「外観」→「テーマ」→「新規テーマを追加」→「テーマのアップロード」から `xparser-sample.zip` をインストールし、有効化します。テーマが切り替わるので、検証環境で試してください。
5. 固定ページを作成し、「設定」→「表示設定」でホームページに指定すると `front.tpl` が使われます。固定ページと投稿では `single.tpl`、存在しないURLでは `404.tpl` が使われます。

## 使い方

タグの記述方法は同じで、テンプレートを解析する方法を2通りから選べます。

### 1. テーマから明示的に呼び出す（推奨）

テーマ内の `tpl/single.tpl` に、次のように記述します。

```html
<!doctype html>
<html [(language_attributes)]>
<head>
  <meta charset="[(charset)]">
  <title>[*pagetitle*] - [(site_name)]</title>
  [*wp_head*]
</head>
<body class="[*body_class*]">
  [*wp_body_open*]
  <h1>[*pagetitle*]</h1>
  <div>[*content*]</div>
  [*wp_footer*]
</body>
</html>
```

テーマのPHPテンプレート（`index.php` など）から呼び出します。メインループで `the_post()` を実行した後に使用してください。

```php
if (class_exists('XPARSE') && is_singular() && have_posts()) {
    the_post();
    echo (new XPARSE())->parseFile('tpl/single.tpl');
    return;
}
// プラグインが無効な場合は、通常のテーマ処理を続けます。
```

`parseFile()` が読み込むのは、テーマディレクトリ内の `.tpl` / `.html` / `.htm` ファイルだけです。子テーマを優先し、見つからない場合は親テーマを探します。

### 2. 出力全体を自動で置換する（旧版互換）

テーマの `functions.php` に次の1行を追加すると、旧版と同じように、ページ出力全体に含まれるタグを自動で置換します。

```php
add_theme_support('xparser');
```

旧版用に作成したテーマは、この1行を追加すればそのまま動作します。宣言したテーマにだけ適用され、ほかのテーマには影響しません。

- 対象はフロント画面のHTMLレスポンスだけです。管理画面、REST API、フィード、admin-ajax、cron、XML-RPC、埋め込み、robots.txt、サイトマップ、リダイレクト、HTML以外のレスポンスは置換しません。
- 投稿本文、タイトル、抜粋、コメント、検索語、ウィジェットなど、利用者が入力した文字列に含まれるタグは置換しません（`[` を `&#91;` に変換して表示します）。
- 自動置換は `xparser_auto_parse` フィルターで個別に無効化できます。

### 投稿本文中のタグ（任意）

旧版では、投稿本文に書いたタグも展開されていました。この機能は初期状態では無効になっています。有効にするには、テーマで次のいずれかを記述します。

```php
add_theme_support('xparser', ['content_tags' => true]); // 自動置換と併用する場合
add_filter('xparser_content_tags', '__return_true');   // 明示呼び出し方式で使う場合
```

本文中で展開されるのは、サイト設定のタグと、表示中の投稿の基本情報（タイトル、URL、抜粋など）だけです。`[*content*]`、`[*post_content*]`、`[*wp_head*]`、`[*wp_footer*]`、`[*wp_body_open*]`、`[*body_class*]`、`[*ogp-type*]` は展開されません。本文は `the_content` フィルターで処理されるため、REST APIの `content.rendered` でも同じ結果になります。

### 注意事項

- `parse()` に渡せる文字列は、信頼できるテーマのHTMLに限ります。訪問者の入力を渡さないでください。
- タグはHTML本文と、引用符で囲んだ属性値の中でだけ使用してください。JavaScript、CSS、イベント属性、任意のURLの組み立てには使用できません。
- `[*wp_head*]`、`[*wp_footer*]`、`[*wp_body_open*]` は、それぞれ1ページに1回だけ配置してください。

使用できるタグの一覧: [docs/tags.md](docs/tags.md)

## 旧版（XPERSER 0.1）からの変更点

- 出力全体の自動置換は、テーマが `add_theme_support('xparser')` を宣言した場合だけ行います。
- サイト設定と投稿データは、許可したタグだけを展開します。`[(admin_email)]` や `[*post_password*]` など、許可していないタグは文字列のまま残ります。
- パスワードで保護された投稿では、本文の代わりにパスワード入力フォームを表示し、抜粋やアイキャッチ画像などは空にします。
- タグの置換は1回だけ行います。置換結果に含まれるタグを再度置換することはありません。
- WordPress標準のフック出力やjQueryを無効にしなくなりました。
- 旧版 `xperser` と同時に有効化すると、XParserは動作を停止し、管理画面に通知を表示します。旧版を無効化してから使用してください。

## 開発

```sh
php tests/smoke.php                                   # WordPress関数のスタブを使った単体テスト
find . -name '*.php' -print0 | xargs -0 -n1 php -l    # 構文チェック
bash scripts/build.sh                                 # dist/xparser.zip と dist/xparser-sample.zip を生成
```

WordPressの実環境での検証（Dockerを使用）: [tests/wordpress/README.md](tests/wordpress/README.md) / [確認項目と結果](docs/verification.md)

`main` ブランチへのpushとプルリクエストでは、GitHub ActionsがPHP 8.1〜8.4の構文チェックとスタブテストを実行します。`v*` 形式のタグをpushすると、バージョン番号の整合性を確認したうえで配布用ZIPを生成し、GitHub Releasesに下書きとして登録します。内容を確認してから手動で公開してください。

[変更履歴](CHANGELOG.md)

## 作者・ライセンス

作者: Yamamoto（[kyms.jp](http://kyms.jp)）

初版は2016年に [MODX日本フォーラム](https://forum.modx.jp/viewtopic.php?t=1695) で公開しました。公開時のコードは、このリポジトリの最初のコミットに収録しています。

プラグインは GPL-2.0-only、サンプルテーマは GPL-2.0-or-later で配布しています。詳しくは [LICENSE](LICENSE) を参照してください。
