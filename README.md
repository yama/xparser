# XParser

WordPressのクラシックテーマで、MODX Evolution風のタグを使ってHTMLテンプレートを記述するプラグインです。2016年のXPERSERをもとに、名称をXParserに統一し、現行PHP向けに安全性と互換性を見直しました。MODX本体は不要です。

**v0.2.0 は検証用の改修版です。** WordPress 6.5以上、PHP 8.1以上を想定しています（実際のWordPress環境での動作検証は未実施）。本番導入の前に検証環境で確認してください。ブロックテーマへの自動適用、MODXのスニペット・チャンク・TV等には対応しません。

## インストール

1. GitHub Releasesから `xparser.zip` を取得します（公開前は `scripts/build.sh` で生成）。GitHubの「Source code (zip)」ではなく、配布用ZIPを使用してください。
2. WordPress管理画面 → プラグイン → 新規プラグインを追加 → プラグインのアップロード。
3. `xparser.zip` を選択してインストールし、有効化します。
4. サンプルを試す場合は、外観 → テーマ → 新規テーマを追加 → テーマのアップロードから `xparser-sample.zip` をインストールし、有効化します。既存サイトのテーマを切り替えるため、検証環境で行ってください。
5. 固定ページを作成し、設定 → 表示設定でホームページに指定すると `front.tpl` を確認できます。固定ページ・投稿では `single.tpl`、存在しないURLでは `404.tpl` を使用します。

## テーマで利用する

テーマ内の `tpl/single.tpl` に次のように記述します。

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

クラシックテーマのPHPテンプレートから明示的に呼び出してください。メインのループで `the_post()` を呼び出した後の使用を想定しています。

```php
if (class_exists('XPARSE') && is_singular() && have_posts()) {
    the_post();
    echo (new XPARSE())->parseFile('tpl/single.tpl');
    return;
}
// プラグイン無効時などの通常のテーマ処理を続ける。
```

`parseFile()` は親テーマディレクトリ内の `.tpl` / `.html` / `.htm` のみを読み込みます。`parse()` に渡す文字列も信頼できるテーマのHTMLに限定してください。タグはHTML本文・引用符付き属性専用です。JavaScript、CSS、イベント属性、任意のURL組み立てには使用しないでください。`wp_head` / `wp_footer` / `wp_body_open` はそれぞれ1ページにつき1回だけ配置してください。

タグ一覧: [docs/tags.md](docs/tags.md)

## 旧版からの変更

- 全レスポンスへの自動置換を廃止しました。旧サンプルの `echo $html;` は `echo (new XPARSE())->parse($html);` へ変更するか、`parseFile()` を利用してください。
- サイト設定・投稿データを許可リスト方式に変更しました。削除されたタグや未定義タグはそのまま残ります。
- パスワード保護中の本文にはWordPressのパスワードフォームを表示し、抜粋・画像などは空にします。
- タグ置換は1回限りです。置換された投稿本文などに含まれるタグは再解析しません。
- WordPress標準のフックやjQueryを無効化しません。テーマの出力に標準フックを明示してください。
- 旧 `xperser` フォルダと `xparser` フォルダの同時有効化は避けてください（同じクラス名を使用します）。旧版を無効化してからインストールしてください。

## 開発・配布

```sh
php tests/smoke.php
find . -name '*.php' -print0 | xargs -0 -n1 php -l
bash scripts/build.sh
```

`dist/xparser.zip` と `dist/xparser-sample.zip` が生成されます。`v*` タグをpushすると、GitHub ActionsがPHPの構文チェック・スタブテストを実行し、配布用ZIPをGitHubのドラフトReleaseに登録します。検証が完了したら手動で公開してください。

[実環境の確認項目](docs/verification.md) / [変更履歴](CHANGELOG.md)

## 出典・ライセンス

原作者: Yamamoto（元のプラグインヘッダー記載）。
元の公開先として共有されたURL: https://forum.modx.jp/viewtopic.php?t=1695 （投稿本文は未確認、提供された2016年のコードを基に改修）。

プラグインは元の `GPL2` 表記に基づく GPL-2.0-only、サンプルテーマは GPL-2.0-or-later です。詳細は [LICENSE](LICENSE) を参照してください。公開前に原作者・配布権限および名称の確認をお願いします。
