<?php
/**
 * Kurage SNS下書き（ksnsdraft）
 *
 * 仕事の中であったこと（ネタ）から、1か月分のSNSの下書きを作り、出す前に点検する。人が確かめた文だけを写せる。
 * SNS へは投稿しない。SNS の ID と合言葉を入れる欄も無い。出すのは、人が公式のアプリで行う。
 *
 *   ?p=        きょう出すもの   ?p=plan 予定と、1か月分の枠   ?p=post 1つの投稿（書く・点検・確かめる・写す）
 *   ?p=neta    ネタ   ?p=neta_edit ネタを書く   ?p=blog 会社のブログから   ?p=react 反応の記録   ?p=csv 書き出す
 *   ?p=rules   会社の決めごと   ?p=users 使う人   ?p=settings 設定の確かめ
 *   ?p=mcp     AI の入口（MCP。合言葉つき。確かめる・出した印を付ける・消す命令は無い）
 *
 * 置くもの: ksnsdraft.php / ksnsdraft_boot.php / ksnsdraft_lib.php / ksnsdraft_core.php / ksnsdraft_user.php / ksnsdraft_pages.php / ksnsdraft_mcp.php / ksnsdraft-mascot.png / ksnsdraft_config.php / .htaccess
 * データ : ksnsdraft_data/（SQLite。初回に .htaccess で外から読めないようにする）
 * 必要  : PHP 8.1 以上・PDO SQLite・mbstring・intl・simplexml（ブログの新着と画面の AI を使うなら curl）
 *
 * MIT License / (c) 株式会社エクスブリッジ
 */
declare(strict_types=1);
require __DIR__ . '/ksnsdraft_boot.php';
if (PHP_SAPI !== 'cli' || getenv('KS_WEB_TEST')) ks_main();

function ks_main(): void
{
    header('Referrer-Policy: same-origin'); $p = ks_get_s('p'); $id = ks_get_i('id');
    if ($p === 'mcp') { require __DIR__ . '/ksnsdraft_mcp.php'; ks_mcp_main(); return; }
    ks_session_start();
    if (KS_DEMO && isset(ks_roles()[ks_get_s('as')])) $_SESSION['ks_demo_role'] = ks_get_s('as');
    if (KS_DEMO && $p === 'role') { if (ks_post() && ks_csrf_ok() && isset(ks_roles()[ks_post_s('role')])) $_SESSION['ks_demo_role'] = ks_post_s('role'); ks_go(ks_u()); return; }
    if (!ks_me()) { ks_page_login(); return; }
    if (ks_post() && !ks_csrf_ok()) { ks_404('画面が古くなっています。前の画面を開き直して、もう一度送ってください', 400); return; }
    $ok = in_array($p, array('', 'plan', 'post', 'act', 'neta', 'neta_edit', 'blog', 'react', 'csv', 'logout', 'password'), true) || (ks_admin() && in_array($p, array('rules', 'users', 'user_edit', 'settings'), true));
    if (KS_DEMO && in_array($p, array('user_edit', 'password', 'logout'), true)) $ok = false;
    if (!$ok) { ks_404(); return; }
    ('ks_page_' . ($p === '' ? 'home' : $p))($id);
}
