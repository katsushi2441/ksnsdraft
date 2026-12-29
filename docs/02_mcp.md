# Claude Code などの AI から使う（MCP）

## つなぐ

1. 合言葉を作ります: `php -r "echo bin2hex(random_bytes(24));"`
2. `ksnsdraft_config.php` の `KS_MCP_TOKEN` に書きます（24字以上。短いと入口は閉じたままです）
3. つなぎます

```sh
claude mcp add --transport http ksnsdraft "https://www.example.co.jp/sns/ksnsdraft.php?p=mcp" --header "Authorization: Bearer 作った合言葉"
```

合言葉が間違いだと言われるときは、サーバーが Authorization を PHP に渡していないことがあります。付属の `.htaccess` に、渡すための行が入っています。

## 頼み方の例

- 「今週のネタを、1つずつ質問して聞き出して」
- 「まだ使っていないネタで、来週の投稿を下書きして。直すところが0になるまで」
- 「どの種類のネタが読まれているか教えて」

## AI ができること

- `sns_rules` 決まりと進め方
- `neta_list` `neta_add` ネタを読む・書き留める（人が確かめるまで投稿に使えません）
- `blog_list` 会社のブログの新着
- `post_list` `post_get` `post_new` `post_draft` 投稿を読む・枠を作る・下書きする
- `text_check` 文だけを点検する（保存しません）
- `react_summary` 反応のまとめ

## AI ができないこと

確かめた印を付ける、出した印を付ける、消す、決めごとを変える、SNS へ投稿する。この命令は作っていません。だれから聞いたかと、出さない名前の一覧は、AI に返しません。
