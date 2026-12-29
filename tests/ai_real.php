<?php
/** 本物の AI に、デモの見本のネタで下書きさせて読む: KS_TEST_API=http://…/v1 php tests/ai_real.php [instagram|x] */
$tmp = sys_get_temp_dir() . '/ksnsdraft_ai_' . bin2hex(random_bytes(4)); mkdir($tmp); define('KS_DATA_DIR', $tmp . '/d'); define('KS_API_BASE', getenv('KS_TEST_API')); define('KS_API_KEY', 'local'); define('KS_MODEL', 'gemma4:12b-it-qat'); define('KS_JSON_MODE', 'schema'); define('KS_EXTRA_PARAMS', array('reasoning_effort' => 'none'));
require __DIR__ . '/../public/ksnsdraft.php'; require __DIR__ . '/../demo/demo_seed/seed.php'; ks_demo_seed(); $pl = $argv[1] ?? 'instagram';
foreach (ks_all('SELECT * FROM neta WHERE id IN (3, 9, 10, 11, 12, 13, 14, 15)') as $n) { $p = array('id' => 0, 'day' => ks_today(), 'place' => $pl, 'neta_id' => $n['id'], 'body' => '', 'tags' => '', 'photo' => '', 'people' => 'none', 'gift' => 0, 'posted_at' => ''); list($v, $e) = ks_ai_draft($p); echo "■ {$n['fact']}\n", $e ?: $v['body'] . "\n  [" . $v['photo'] . '] [' . $v['tags'] . ']', "\n"; if (!$e) { $c = ks_p_check($v + $p, array()); echo '  直す: ', implode(' / ', $c['stop']), "\n  見る: ", implode(' / ', $c['look']), "\n\n"; } }
exec('rm -rf ' . escapeshellarg($tmp));
