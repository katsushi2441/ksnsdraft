# 入れ方

PHP 8.1 以上が動くサーバーに、`public/` の中身を置きます。レンタルサーバーでも動きます。

## 1. 置く

1. `public/` の中身を、公開フォルダの下に置きます（例 `https://www.example.co.jp/sns/`）。`.htaccess` も忘れずに置きます
2. `ksnsdraft_config.php.example` を写して `ksnsdraft_config.php` という名前にします
3. `KS_ORG_NAME`（会社の名前）と `KS_SETUP_PASS`（最初の登録の合言葉。長いもの）を書きます
4. そのフォルダに PHP が書き込めるようにします。`ksnsdraft_data/` が自動で作られます

`.htaccess` が効かないサーバー（nginx など）では、設定の `KS_DATA_DIR` に、公開フォルダの外の場所を書きます。

## 2. 確かめる

1. `ksnsdraft.php` を開き、最初の1人（管理）を登録します。済んだら `KS_SETUP_PASS` を空にします
2. いちばん下の「設定の確かめ」で、データの置き場と https を見ます
3. ブラウザで `ksnsdraft_data/ksnsdraft.sqlite` を直接開き、読めない（403 か 404）ことを確かめます

## 3. 使い始める

1. 「決めごと」に、見てほしい人、してほしいこと、出す曜日、出す所、書かない言葉、出さない名前を書きます
2. 使う人を足します。役割は、管理・確かめる人・書く人の3つです。書く人と確かめる人は、分けるのがおすすめです
3. 「ネタ」に、今週あったことを5つ書きます
4. 「予定」で枠を作り、下書きします

## 4. 会社のブログとつなぐ（使うときだけ）

`KS_BLOG_FEED` に、RSS 2.0 の新着の URL を書きます。Kurage VibeBlog なら、ブログの場所の `feed.xml` です。

## 5. 画面の AI（使うときだけ）

`KS_API_BASE`・`KS_API_KEY`・`KS_MODEL` を書きます。社内の Ollama なら、`KS_JSON_MODE` を `'schema'` にします。

## 6. 長さの上限が変わったとき

`ksnsdraft_boot.php` の `KS_PLACES` の数を直します。いまの数は、2026年12月に確かめたものです。

## 7. 毎日の控え・新しい版

`ksnsdraft_data/` を丸ごと写せば、ネタと投稿と記録が残ります。写すあいだは、画面を使わないでください。新しい版にするときは、控えを取ってから、`ksnsdraft_config.php` と `ksnsdraft_data/` を残し、ほかのファイルを入れ替えます。
