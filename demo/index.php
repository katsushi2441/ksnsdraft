<?php
// デモのトップ：Kurage SNS下書き の説明。画面は ksnsdraft.php
$url = 'https://proto.exbridge.jp/ksnsdraft/';
$kapp = 'b0d699b8442f8e72';   // Kurage App Store の商品の番号
$title = '会社のSNS投稿を1か月分下書きし、出す前に点検するシステム（Kurage SNS下書き）';
$desc = '会社のSNS（X・Instagram・Threads・Facebook）の投稿を、仕事の中で実際にあったことから下書きするシステムのデモです。事実に無い数字、お客様の名前、違う曜日、長すぎる文を出す前に止めます。投稿は人が公式のアプリで行います。';
$share = '【Kurage SNS下書き】会社のSNSの投稿を、実際にあったことから1か月分下書き。事実に無い数字やお客様の名前は、出す前に止まります。架空の会社の見本で試せます。';
$faq = array(
    array('SNS へ自動で投稿しますか？', 'しません。SNS の ID と合言葉を入れる欄もありません。人が確かめた文に「この文を写す」ボタンが出るので、公式のアプリに貼って出します。決まった時刻に出したいときは、各社の公式の予約の機能を使います。'),
    array('AI がうそを書きませんか？', 'AI には、ネタに書いてあることだけで書くように頼みます。それでも混ざることがあるので、ネタに無い数と日付は機械で止め、最後に人がもとのネタと見比べます。数を使わない作り話は機械では見つけられないので、人が読む必要があります。'),
    array('何を投稿すればよいか、思いつきません', '「今週、お客様に聞かれたことは」「断ったことは」など5つの問いに答えて、ネタとして1行ずつ書き留めます。ネタの数より多くは、投稿の枠を作りません。話を作って数を合わせることを防ぐためです。'),
    array('どの SNS に使えますか？', 'X、Instagram、Threads、Facebook です。長さは、それぞれの数え方で見ます（X は日本語1字を2と数えます）。長さの上限は2026年12月に確かめたものです。変わったときは、プログラムの1行を直します。'),
    array('会社のブログの記事から作れますか？', '作れます。Kurage VibeBlog など、RSS 2.0 の新着を出すブログなら、記事の題名と説明を1回押してネタに入れられます。'),
    array('Claude Code などの AI から使えますか？', '使えます（MCP）。聞き取ったことをネタに書き留める、下書きを書く、点検するところまでです。確かめた印を付ける命令と、投稿する命令は作っていません。このデモでは閉じています。'),
    array('フォロワーや売上は増えますか？', 'お約束できません。月に1回、見た数・保存された数・電話や店で聞かれた数を書くと、どの種類のネタが読まれたかを比べられます。5件そろわないうちは「まだ比べられない」と出ます。'),
    array('中身は、外へ送られますか？', '「AIに下書きを頼む」を押したときだけ、ネタ1つと、見てほしい人・してほしいこと・書き方の好みを、設定した AI へ送ります。だれから聞いたかと、出さない名前の一覧は送りません。社内で動かす AI（Ollama など）につなげば、社外へは出ません。'),
);
$ld = array('@context' => 'https://schema.org', '@graph' => array(
    array('@type' => 'WebPage', 'name' => $title, 'url' => $url, 'description' => $desc, 'inLanguage' => 'ja'),
    array('@type' => 'SoftwareApplication', 'name' => 'Kurage SNS下書き', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web（PHP）', 'url' => $url, 'image' => $url . 'ksnsdraft-ogp.png', 'description' => $desc, 'publisher' => array('@type' => 'Organization', 'name' => '株式会社エクスブリッジ', 'url' => 'https://exbridge.jp/')),
    array('@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => array('@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $q[1])), $faq)),
    array('@type' => 'BreadcrumbList', 'itemListElement' => array(array('@type' => 'ListItem', 'position' => 1, 'name' => 'デモ一覧', 'item' => 'https://proto.exbridge.jp/'), array('@type' => 'ListItem', 'position' => 2, 'name' => 'Kurage SNS下書き', 'item' => $url))),
));
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="ja"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($url) ?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="color-scheme" content="light only">
<meta property="og:type" content="website"><meta property="og:site_name" content="株式会社エクスブリッジ">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($url) ?>"><meta property="og:image" content="<?= e($url) ?>ksnsdraft-ogp.png"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:locale" content="ja_JP">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="<?= e($url) ?>ksnsdraft-ogp.png">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style>
:root{--b:#b0476a;--bd:#8a3352;--ink:#1b2329;--mut:#55626c;--line:#ecd5dd;--paper:#fdf7f9}
*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}
body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",sans-serif;line-height:1.8}
img{max-width:100%;height:auto}a{color:var(--bd)}
.wrap{width:min(1060px,calc(100% - 32px));margin:0 auto}
header{background:#fff;border-bottom:1px solid var(--line)}
header .wrap{display:flex;align-items:center;gap:10px;padding:12px 0}
header a.brand{display:flex;align-items:center;gap:9px;color:var(--ink);text-decoration:none;font-weight:900}
.brand-mark{width:32px;height:32px;object-fit:contain}
.hero{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,.8fr);gap:28px;align-items:center;padding:36px 0 18px}
.hero>*{min-width:0}
.eyebrow{display:inline-block;background:#f8e6ec;color:var(--bd);border-radius:99px;padding:4px 12px;font-size:12.5px;font-weight:900}
h1{font-size:clamp(25px,5.4vw,40px);line-height:1.35;margin:12px 0}
.lead{color:var(--mut);font-size:16.5px;margin:0 0 14px}
.mascot{width:240px;height:auto;object-fit:contain;justify-self:center}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--b);color:#fff;font-weight:900;text-decoration:none;padding:13px 24px;border-radius:999px;border:0;font-size:16px;font-family:inherit;cursor:pointer}
.btn.ghost{background:#fff;color:var(--bd);border:1.5px solid var(--b)}
.pshare{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 18px}
.pshare .btn{padding:7px 15px;font-size:13.5px;background:#fff;color:var(--ink);border:1.5px solid #e3b6c5}
.pshare .btn.xb{background:#1b2329;color:#fff;border-color:#1b2329}.pshare .ok{font-size:13px;color:var(--bd);font-weight:800}
.hint{font-size:13px;color:var(--mut);margin-top:8px}
section{padding:22px 0}
h2{font-size:23px;margin:0 0 12px}
h3{font-size:17px;margin:0 0 6px}
.grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:0 1px 2px rgba(20,40,25,.04);min-width:0}
.card p{margin:0;font-size:15px;color:#2c373f}
.tag{display:inline-block;font-size:12px;font-weight:900;color:var(--bd);background:#f8e6ec;border-radius:99px;padding:2px 10px;margin-bottom:8px}
.rule{border-left:6px solid var(--b)}
.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{border-collapse:collapse;width:100%;font-size:14.5px;background:#fff}th,td{border:1px solid var(--line);padding:8px 10px;text-align:left;vertical-align:top}th{background:#f8e6ec}
.steps{counter-reset:s;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.steps .card::before{counter-increment:s;content:counter(s);display:inline-flex;width:30px;height:30px;border-radius:50%;background:var(--b);color:#fff;font-weight:900;align-items:center;justify-content:center;margin-bottom:8px}
details{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin:0 0 10px}
summary{font-weight:800;cursor:pointer}details p{margin:8px 0 0;color:#2c373f}
footer{padding:26px 0 36px;text-align:center;font-size:13px;color:var(--mut)}footer a{color:var(--mut)}
@media(max-width:820px){.hero,.grid3,.grid2,.steps{grid-template-columns:minmax(0,1fr)}.mascot{width:150px}}</style><?php if (($_SERVER['HTTP_HOST'] ?? '') === 'proto.exbridge.jp'): ?><script>(function(){var s=document.createElement("script");s.src="https://kurage.exbridge.jp/simpletrack.php?url="+encodeURIComponent(location.href)+"&ref="+encodeURIComponent(document.referrer);s.async=true;document.head.appendChild(s)})();</script><?php endif; ?></head><body>
<header><div class="wrap"><a class="brand" href="./"><img class="brand-mark" src="https://exbridge.jp/images/logo-mark-128.png" width="32" height="32" alt="株式会社エクスブリッジ">Kurage SNS下書き</a></div></header>
<main class="wrap">
<div class="hero">
  <div>
    <span class="eyebrow">会社のSNSを、続けたい会社へ</span>
    <h1>1か月分の投稿を下書きし、<br>出す前に点検する。</h1>
    <p class="lead">仕事の中で実際にあったことを書き留めると、AIがそれだけを使って下書きします。事実に無い数字、お客様の名前、違う曜日は、出す前に止まります。出すのは人です。</p>
    <div class="pshare">
      <a class="btn xb" target="_blank" rel="noopener" href="https://x.com/intent/post?<?= e(http_build_query(array('text' => $share, 'url' => $url . '#ref=x-share-ksnsdraft'))) ?>">𝕏 Xで共有</a>
      <button class="btn cp" type="button" data-copy="<?= e($share . "\n" . $url . '#ref=copy-ksnsdraft') ?>">紹介文とURLをコピー</button>
      <span class="ok" hidden>コピーしました</span>
    </div>
    <div class="btns"><a class="btn" href="ksnsdraft.php?as=check">確かめる人の画面を開く</a> <a class="btn ghost" href="ksnsdraft.php?p=neta&amp;as=write">書く人の画面を開く</a><?php if ($kapp !== ''): ?> <a class="btn ghost" href="https://kappstore.exbridge.jp/app.php?id=<?= e($kapp) ?>#ref=ksnsdraft-demo">導入版を見る</a><?php endif; ?></div>
    <p class="hint">架空のリフォーム会社の見本が入っています。あなた専用で、2日で消えます。デモの AI は回数に上限があります。</p>
  </div>
  <img class="mascot" src="ksnsdraft-mascot.png" width="213" height="240" alt="Kurage のマスコット">
</div>
<section><h2>まず試すこと</h2><div class="steps">
  <div class="card"><h3>止まる投稿を見る</h3><p>ネタに無い「98%」、お客様の名前、違う曜日が入った下書きです。1つずつ直すと、直すところが0になります。</p><p style="margin-top:10px"><a href="ksnsdraft.php?p=post&amp;id=10&amp;as=check">止まっている投稿を開く</a></p></div>
  <div class="card"><h3>AI に下書きしてもらう</h3><p>ネタだけが入った枠です。「下書きを頼む」を押すと、ネタに書いてあることだけで書きます。</p><p style="margin-top:10px"><a href="ksnsdraft.php?p=post&amp;id=12&amp;as=check">空いている枠を開く</a></p></div>
  <div class="card"><h3>確かめて、文を写す</h3><p>全文を読んで「出してよい」を押すと、写すボタンが出ます。1字でも直すと、確かめた印は外れます。</p><p style="margin-top:10px"><a href="ksnsdraft.php?p=post&amp;id=11&amp;as=check">確かめ待ちの投稿を開く</a></p></div>
</div></section>
<section><h2>できること</h2><div class="grid3">
  <div class="card"><span class="tag">ネタ</span><h3>あったことを書き留める</h3><p>聞かれたこと、断ったこと、やり方を変えたこと。会社のブログの記事からも入れられます。</p></div>
  <div class="card"><span class="tag">予定</span><h3>1か月分の枠を作る</h3><p>決めた曜日に、使っていないネタを1つずつ割り当てます。同じ種類が続かないように並べます。</p></div>
  <div class="card"><span class="tag">点検</span><h3>出す前に止める</h3><p>ネタに無い数と日付、お客様の名前、違う曜日、過ぎた締め切り、長すぎる文、「広告」の書き忘れ。</p></div>
  <div class="card"><span class="tag">確かめ</span><h3>人が読んだ文だけを写せる</h3><p>だれが、いつ確かめたかが残ります。災害や事故のときは、ボタン1つで全部を止めます。</p></div>
  <div class="card"><span class="tag">反応</span><h3>読まれた種類を比べる</h3><p>見た数、保存された数、聞かれた数を書きます。5件そろうまでは、比べません。</p></div>
  <div class="card"><span class="tag">AI の入口</span><h3>Claude Code から使う（MCP）</h3><p>聞き取り、下書き、点検まで。確かめるのも、出すのも、人が行います。</p></div>
</div></section>
<section><h2>できないこと</h2><div class="card rule"><p>SNS への投稿、返信、いいねはしません。反応の数は、自動では集めません。画像と動画は作りません。写真のファイルを入れる場所も無く、撮るものを文で書いておくだけです。写真に写り込んだ名前や、言い換えた名前、数を使わない作り話は見つけられません。法律や各社の規約に合っているかの判断もしません。実際の会社の投稿で使った試験は、まだしていません。</p></div></section>
<section><h2>よくある質問</h2><?php foreach ($faq as $q): ?><details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details><?php endforeach; ?></section>
</main>
<footer>株式会社エクスブリッジ　<a href="https://exbridge.jp/">exbridge.jp</a></footer>
<script>document.querySelectorAll('.cp').forEach(function(b){b.addEventListener('click',function(){navigator.clipboard.writeText(b.dataset.copy).then(function(){var o=b.parentNode.querySelector('.ok');o.hidden=false;setTimeout(function(){o.hidden=true},2000)})})})</script>
</body></html>
