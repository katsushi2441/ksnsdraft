<?php
/** デモ（https://proto.exbridge.jp/ksnsdraft/）の設定。架空の会社。訪問者ごとに別の見本データを作り、2日で消す。
 *  AI は当社サーバーの gemma4。つなぎ先と合言葉は配置のときに入れる（リポジトリに置かない）。 */
define('KS_ORG_NAME', 'くらげリフォーム（見本）');
define('KS_DEMO', true);
define('KS_BLOG_FEED', __DIR__ . '/demo_seed/blog.xml');
define('KS_API_BASE', '__KS_API_BASE__');
define('KS_API_KEY', '__KS_API_KEY__');
define('KS_MODEL', 'gemma4:12b-it-qat');
define('KS_JSON_MODE', 'schema');
define('KS_EXTRA_PARAMS', array('reasoning_effort' => 'none'));
define('KS_AI_TIMEOUT', 100);
define('KS_DAY_MAX', 150);       // デモ全体の1日の回数（訪問者をまたいで数える）
define('KS_PERSON_HOUR', 12);
