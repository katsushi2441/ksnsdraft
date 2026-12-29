# Kurage SNS下書き（ksnsdraft）

会社のSNS（Instagram・X・Threads・Facebook）の投稿を、仕事の中で実際にあったことから1か月分下書きし、出す前に点検するシステムです。人が確かめた文だけを写せます。投稿は、人が公式のアプリで行います。

- デモ: https://proto.exbridge.jp/ksnsdraft/
- 導入版（Kurage App Store）: https://kappstore.exbridge.jp/app.php?id=b0d699b8442f8e72
- 組の本『AI駆動 会社のSNS発信の続け方』: https://www.exdirect.net/mind/sns-hasshin
- 入れ方: [docs/01_setup.md](docs/01_setup.md)
- Claude Code などの AI から使う（MCP）: [docs/02_mcp.md](docs/02_mcp.md)

## できること

- ネタ: 聞かれたこと、断ったこと、やり方を変えたことを書き留めます。会社のブログの新着（RSS 2.0）からも入れられます
- 予定: 決めた曜日に、使っていないネタを1つずつ割り当てます。ネタの数より多くは作りません
- 下書き: AI が、ネタに書いてあることだけで書きます
- 点検: ネタに無い数と日付、お客様の名前、書かないと決めた言葉、違う曜日、過ぎた締め切り、長すぎる文、「広告」の書き忘れを止めます
- 確かめ: 人が全文を読むと「この文を写す」が出ます。1字でも直すと、確かめた印は外れます
- 止める: 災害や事故のときに、すべての投稿を1回で止めます
- 反応: 見た数・保存・聞かれた数を書き、ネタの種類で比べます。5件そろうまでは比べません

## しないこと

- SNS への投稿、返信、いいねはしません。SNS の ID と合言葉を入れる欄もありません
- 反応の数は、自動では集めません
- 画像と動画は作りません。写真のファイルも預かりません
- 数を使わない作り話、言い換えた名前、写真に写り込んだものは見つけられません
- 法律や各社の規約に合っているかは判断しません

## 必要なもの

PHP 8.1 以上（PDO SQLite・mbstring・intl・simplexml。ブログの新着と画面の AI を使うなら curl）。データベースのサーバーは要りません。

## 試験

```sh
php tests/logic.php               # 点検・確かめ・枠・AI の入口
/usr/bin/python3 tests/e2e.py     # 画面の通し（playwright が要ります）
```

MIT License / (c) 株式会社エクスブリッジ
