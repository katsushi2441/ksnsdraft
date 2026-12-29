<?php
/** Kurage SNS下書き — 設定の読み込みと、初めの値。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);
date_default_timezone_set('Asia/Tokyo'); mb_internal_encoding('UTF-8');
define('KS_HOME', PHP_SAPI === 'cli' && !getenv('KS_WEB_TEST') ? __DIR__ : dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? __FILE__)));
if (is_file(KS_HOME . '/ksnsdraft_config.php')) require KS_HOME . '/ksnsdraft_config.php';
function ks_def(string $k, $v): void { if (!defined($k)) define($k, $v); }
ks_def('KS_ORG_NAME', '株式会社サンプル');       // 画面に出す会社の名前
ks_def('KS_SETUP_PASS', '');                    // 最初の1人を登録するときだけ使う合言葉（空のままでは登録できない）
ks_def('KS_MCP_TOKEN', '');                     // AI の入口（MCP）の合言葉。24字以上。空なら閉じている
ks_def('KS_BLOG_FEED', '');                     // 会社のブログの新着（RSS 2.0）の URL。Kurage VibeBlog なら …/feed.xml
ks_def('KS_API_BASE', '');                      // 画面の「AI に下書きを頼む」に使う AI（OpenAI 互換の API）の URL。空なら使わない
ks_def('KS_API_KEY', '');
ks_def('KS_MODEL', '');
ks_def('KS_JSON_MODE', true);                   // 'schema'＝形まで指定する・true＝JSON とだけ指定する・false＝指定しない
ks_def('KS_EXTRA_PARAMS', array());
ks_def('KS_AI_TIMEOUT', 90);
ks_def('KS_DAY_MAX', 200);                      // 1日の AI の回数
ks_def('KS_PERSON_HOUR', 40);                   // 1人の1時間の AI の回数
ks_def('KS_DATA_DIR', KS_HOME . '/ksnsdraft_data');
ks_def('KS_DEMO', false);
ks_def('KS_BRAND_COLOR', '#b0476a');
const KS_NAME = 'Kurage SNS下書き';
const KS_SCHEMA = 1;
const KS_PASS_MIN = 10;
const KS_WEEK = '月火水木金土日';
/** 出す所。max は長さの上限（2026年12月に各社の説明で確かめた数。変わったら直す。0 は見ない）。数え方は ks_len()。 */
const KS_PLACES = array('instagram' => array('Instagram', 2200), 'x' => array('X', 280), 'threads' => array('Threads', 500), 'facebook' => array('Facebook', 0));
const KS_KINDS = array('asked' => '聞かれたこと', 'work' => '仕事の途中', 'no' => '断ったこと', 'fix' => 'やり方を変えたこと', 'team' => '働く人・職場', 'news' => 'お知らせ', 'blog' => '会社のブログ');
require __DIR__ . '/ksnsdraft_lib.php';
require __DIR__ . '/ksnsdraft_core.php';
require __DIR__ . '/ksnsdraft_user.php';
require __DIR__ . '/ksnsdraft_pages.php';
if (KS_DEMO) require KS_HOME . '/demo_seed/seed.php';
