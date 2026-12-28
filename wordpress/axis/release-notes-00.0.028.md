# Axis 00.0.028 ベータ

00.0.027のサイトエディター、Axis Studio、変更履歴、文字なしサムネイルに、検索・SNS共有の設定確認を追加しました。

## 記事表示の修正

ブロックテンプレートでWordPressが投稿ループを事前に進めた場合に備え、Axisの描画前にループを巻き戻すようにしました。テスト環境の00.0.027では、HTTP 200でも記事本文が空になる事象を確認しました。

## 検索・共有

- 投稿と固定ページの編集画面に「検索・共有の確認」を追加しました。保存済みのタイトル、抜粋または本文から作る説明文、アイキャッチ画像を確認できます。
- 公開済みの投稿・固定ページには、説明文、Open Graph、共有カード情報を出力します。投稿には公開日時と更新日時も付けます。WordPress標準のcanonical、robots、サイトマップは引き続きWordPressが扱います。
- Yoast SEO、Rank Math、All in One SEO、SEOPressなどの対応プラグインを検出すると、Axis側の追加出力を停止します。個別のSEO構成では `axis_has_seo_provider` フィルターで出力元を切り替えられます。
- 検索結果や共有カードの表示は、サービス側の処理によってプレビューと異なる場合があります。

## 外部からのダウン検知

別添の `axis-site-availability.yml` はGitHub Actions用です。対象リポジトリの既定ブランチの `.github/workflows/` に配置し、「Settings → Secrets and variables → Actions → Variables」で次の4つを設定します。

| 変数 | 内容 |
|---|---|
| `AXIS_MONITOR_HOME_URL` | トップページのHTTPS URL |
| `AXIS_MONITOR_ARTICLE_URL` | 代表記事のHTTPS URL |
| `AXIS_MONITOR_HOME_MARKER` | トップのHTMLに常時含まれる文字列 |
| `AXIS_MONITOR_ARTICLE_MARKER` | 記事のHTMLに常時含まれる文字列 |

ワークフローは30分間隔のスケジュールと手動実行に対応します。接続・HTTPのエラーに加え、正常なHTTPステータスでも期待するページ内容が返らない場合は実行を失敗として記録します。通知はGitHub Actionsの通知設定に従います。GitHub側の混雑による遅延があり、復旧のプッシュ通知は設定していません。

## 検証状況

ZIPと設定ファイルの構成を確認しました。外部チェックでは、00.0.027のトップは合格、記事ページは期待する本文マーカーの欠落で失敗しました。00.0.028をWordPressに入れた後の記事表示、メタ出力、SEOプラグインとの併用、GitHub上の定期実行は未確認です。
