# WordPress実環境での検証

Docker上で WordPress・MariaDB・WP-CLI を起動し、`dist/` にある配布用ZIPをインストールして動作を確認します。

| 環境名 | WordPress | PHP | URL |
| --- | --- | --- | --- |
| `min` | 6.5 | 8.1 | http://localhost:8065 |
| `latest` | 最新版 | 8.4 | http://localhost:8084 |

```sh
bash scripts/build.sh                            # 先に dist/*.zip を生成
bash tests/wordpress/setup.sh latest             # 起動、インストール、テストデータの投入
bash tests/wordpress/check-explicit.sh latest    # サンプルテーマ（明示的な呼び出し）
bash tests/wordpress/check-auto.sh latest        # 自動置換、本文タグ、無効化時の動作
```

管理画面には `admin` / `admin` でログインできます。環境を削除するには、次のコマンドを実行します。

```sh
source tests/wordpress/env.sh latest && docker compose -f tests/wordpress/compose.yml -p "$XP_PROJECT" down -v
```

`themes/` には、検証用に次の2つのテーマがあります。

- `xparser-legacy`: 2016年版のサンプルテーマに `add_theme_support('xparser')` を1行追加したもの
- `xparser-autotest`: コメントや検索語など、利用者が入力した文字列を表示する検証用のテーマ

`check-auto.sh` は、検証のためにテーマやプラグインの有効・無効を切り替えます。終了時には、XParserとサンプルテーマが有効な状態に戻ります。
