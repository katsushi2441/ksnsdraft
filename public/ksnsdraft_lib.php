<?php
/** Kurage SNS下書き — 共通の部品（日付・入力欄・データの置き場・ログイン・画面の枠・CSV）。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ks_self(): string { return (string)strtok((string)($_SERVER['REQUEST_URI'] ?? '/ksnsdraft.php'), '?'); }
function ks_u(string $p = '', array $q = array()): string { $q = ($p !== '' ? array('p' => $p) : array()) + $q; return ks_self() . ($q ? '?' . http_build_query($q) : ''); }
function ks_https(): bool { return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' && $_SERVER['HTTPS'] !== '') || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'; }
function ks_path(): string { return rtrim(str_replace('\\', '/', dirname(ks_self())), '/') . '/'; }
function ks_now(): string { return defined('KS_TODAY') ? KS_TODAY . date(' H:i:s') : date('Y-m-d H:i:s'); }
function ks_today(): string { return defined('KS_TODAY') ? KS_TODAY : date('Y-m-d'); }
function ks_days(string $from, string $to): int { return (int)round((strtotime($to . ' 12:00') - strtotime($from . ' 12:00')) / 86400); }
function ks_add_days(string $ymd, int $n): string { return $ymd === '' ? '' : date('Y-m-d', strtotime($ymd . ' 12:00 ' . ($n >= 0 ? '+' : '') . $n . ' days')); }
function ks_rmtree(string $d): void
{
    foreach (array_diff(@scandir($d) ?: array(), array('.', '..')) as $f) { $f = $d . '/' . $f; is_dir($f) && !is_link($f) ? ks_rmtree($f) : @unlink($f); }
    @rmdir($d);
}
function ks_sandbox(): string
{
    static $id = null;
    if ($id !== null) return $id;
    $id = '';
    if (!KS_DEMO) return $id;
    $c = (string)($_COOKIE['ks_d'] ?? '');
    if (preg_match('/^[a-f0-9]{16}$/', $c) && is_dir(KS_DATA_DIR . '/demo/' . $c)) $id = $c;
    elseif (preg_match('/bot|crawl|spider|slurp|preview|fetch|curl|python|http|monitor/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? 'bot'))) return $id = '0000000000000000';
    else $id = bin2hex(random_bytes(8));
    if ($id !== $c && PHP_SAPI !== 'cli') setcookie('ks_d', $id, array('expires' => time() + 86400 * 2, 'path' => rtrim(str_replace('\\', '/', dirname(ks_self())), '/') . '/', 'secure' => ks_https(), 'httponly' => true, 'samesite' => 'Lax'));
    return $id;
}
function ks_dir(): string
{
    $d = KS_DATA_DIR . (KS_DEMO ? '/demo/' . ks_sandbox() : '');
    if (!is_dir($d)) {
        @mkdir($d, 0700, true);
        if (KS_DEMO) ks_demo_sweep();
    }
    if (!is_file(KS_DATA_DIR . '/.htaccess')) @file_put_contents(KS_DATA_DIR . '/.htaccess', "Require all denied\n");
    return $d;
}
function ks_demo_sweep(): void { foreach (glob(KS_DATA_DIR . '/demo/*', GLOB_ONLYDIR) ?: array() as $d) if (filemtime($d) < time() - 86400 * 2) ks_rmtree($d); }
/** まとめて書く。途中で失敗したら、全部を元に戻す。中で呼ばれたら、外側と一緒にまとめる（PDO の inTransaction は、exec で始めた分を数えない版がある）。 */
function ks_tx(callable $f)
{
    static $in = false; if ($in) return $f();
    $db = ks_db(); if ($in) return $f();
    $db->exec('BEGIN IMMEDIATE'); $in = true;
    try { $r = $f(); $db->exec('COMMIT'); return $r; } catch (Throwable $e) { try { $db->exec('ROLLBACK'); } catch (Throwable $x) { } throw $e; } finally { $in = false; }
}
/** 数は数のまま渡す（文字として渡すと、式と比べたときに一致しない）。 */
function ks_stmt(string $sql, array $a): PDOStatement { $s = ks_db()->prepare($sql); foreach (array_values($a) as $i => $v) $s->bindValue($i + 1, $v, is_int($v) || is_bool($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR)); $s->execute(); return $s; }
function ks_one(string $sql, array $a = array()): ?array { return ks_stmt($sql, $a)->fetch() ?: null; }
function ks_all(string $sql, array $a = array()): array { return ks_stmt($sql, $a)->fetchAll(); }
function ks_exec(string $sql, array $a = array()): void { ks_stmt($sql, $a); }
function ks_count(string $sql, array $a = array()): int { return (int)array_values(ks_one($sql, $a) ?? array(0))[0]; }
function ks_set(string $k, ?string $v = null): string
{
    if ($v !== null) { ks_exec('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v', array($k, $v)); return $v; }
    return (string)(ks_one('SELECT v FROM settings WHERE k = ?', array($k))['v'] ?? '');
}
function ks_insert(string $table, array $v): int
{
    $v += array('created_at' => ks_now(), 'updated_at' => ks_now());
    ks_exec('INSERT INTO ' . $table . ' (' . implode(', ', array_keys($v)) . ') VALUES (' . implode(', ', array_fill(0, count($v), '?')) . ')', array_values($v));
    return (int)ks_db()->lastInsertId();
}
function ks_update(string $table, int $id, array $v): void
{
    $v['updated_at'] = ks_now();
    ks_exec('UPDATE ' . $table . ' SET ' . implode(', ', array_map(fn($k) => $k . ' = ?', array_keys($v))) . ' WHERE id = ?', array_merge(array_values($v), array($id)));
}
function ks_get(string $table, int $id): ?array { return $id ? ks_one('SELECT * FROM ' . $table . ' WHERE id = ?', array($id)) : null; }
function ks_new_stamp(): string { return bin2hex(random_bytes(12)); }
function ks_session_start(): void
{
    session_name('ksnsdraft_' . substr(hash('sha256', KS_HOME . "\0" . KS_DATA_DIR), 0, 12));
    ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1'); ini_set('session.gc_maxlifetime', '28800');
    session_set_cookie_params(array('lifetime' => 0, 'path' => ks_path(), 'secure' => ks_https(), 'httponly' => true, 'samesite' => 'Lax'));
    session_start();
}
function ks_in(): bool { return ks_me() !== null; }
function ks_enter(array $u): void { session_regenerate_id(true); $_SESSION = array('ks_in' => array('id' => (int)$u['id'], 'fp' => ks_fp($u))); }
/** 合言葉の決まり。戻り値はエラーの言葉。 */
function ks_pass_check(string $p, string $login): string
{
    if (mb_strlen($p) < KS_PASS_MIN) return '合言葉は ' . KS_PASS_MIN . ' 文字以上にしてください。'; if (strlen($p) > 72) return '合言葉が長すぎます（72バイトまで）。';
    return $login !== '' && mb_stripos($p, $login) !== false ? '合言葉に、入るときの名前を入れないでください。' : (count(array_unique(mb_str_split($p))) < 4 ? '同じ文字の繰り返しの合言葉は使えません。' : '');
}
function ks_csrf(): string { if (empty($_SESSION['ks_csrf'])) $_SESSION['ks_csrf'] = bin2hex(random_bytes(16)); return '<input type="hidden" name="csrf" value="' . h($_SESSION['ks_csrf']) . '">'; }
function ks_csrf_ok(): bool { return isset($_SESSION['ks_csrf'], $_POST['csrf']) && is_string($_POST['csrf']) && hash_equals((string)$_SESSION['ks_csrf'], $_POST['csrf']); }
function ks_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function ks_go(string $url): void { header('Location: ' . $url); }
function ks_gate(string $file, string $login = '', bool $undo = false): bool
{
    $h = @fopen(ks_dir() . '/' . $file, 'c+'); if (!$h) return false;
    flock($h, LOCK_EX); $now = time(); $keys = array('ip:' . (string)($_SERVER['REMOTE_ADDR'] ?? '') => 10); if ($login !== '') $keys['login:' . hash('sha256', mb_strtolower($login))] = 20;
    $a = json_decode((string)stream_get_contents($h), true) ?: array();
    foreach ($a as $k => $ts) { $a[$k] = array_values(array_filter((array)$ts, fn($t) => $t > $now - 600)); if (!$a[$k]) unset($a[$k]); }
    $ok = true; foreach ($keys as $k => $max) if (count($a[$k] ?? array()) >= $max) $ok = false;
    if ($undo) { foreach ($keys as $k => $_) if (!empty($a[$k])) { array_pop($a[$k]); if (!$a[$k]) unset($a[$k]); } } elseif ($ok) foreach ($keys as $k => $_) $a[$k][] = $now;
    ftruncate($h, 0); rewind($h); fwrite($h, (string)json_encode($a)); fflush($h); flock($h, LOCK_UN); fclose($h);
    return $ok;
}
function ks_msgs(string $msg, string $err): string { return ($msg !== '' ? '<div class="ok-msg">' . h($msg) . '</div>' : '') . ($err !== '' ? '<div class="err">' . nl2br(h($err)) . '</div>' : ''); }
function ks_tag(string $cls, string $text): string { return '<span class="lv ' . h($cls) . '">' . h($text) . '</span>'; }
function ks_flash(?string $s = null): string { if ($s !== null) { $_SESSION['ks_flash'] = $s; return ''; } $m = (string)($_SESSION['ks_flash'] ?? ''); unset($_SESSION['ks_flash']); return $m; }
function ks_get_i(string $k): int { return is_scalar($_GET[$k] ?? 0) ? (int)($_GET[$k] ?? 0) : 0; }
function ks_get_s(string $k): string { return is_string($_GET[$k] ?? '') ? ($_GET[$k] ?? '') : ''; }
function ks_post_s(string $k, int $n = 300): string { return is_string($_POST[$k] ?? '') ? mb_substr(trim(mb_scrub($_POST[$k] ?? '', 'UTF-8')), 0, $n) : ''; }
function ks_json(string $s): array { $a = json_decode($s, true); return is_array($a) ? $a : array(); }
function ks_h1(string $t, string $btn = ''): string { return '<div class="bar" style="justify-content:space-between"><h1>' . h($t) . '</h1><div class="bar noprint">' . $btn . '</div></div>'; }
function ks_a(string $label, string $p, array $q = array(), string $cls = 'btn ghost sm'): string { return '<a class="' . $cls . '" href="' . h(ks_u($p, $q)) . '">' . h($label) . '</a>'; }
/** $stack=true は、スマホで1行ずつ縦に並べる（押す所が画面の外に出ないように）。 */
function ks_table(array $head, array $rows, string $empty, bool $stack = false): string
{
    if (!$rows) return '<p class="mut">' . h($empty) . '</p>';
    $o = '<div class="scroll-x"><table' . ($stack ? ' class="stack"' : '') . '><tr>'; foreach ($head as $x) $o .= '<th>' . h($x) . '</th>'; $o .= '</tr>';
    foreach ($rows as $r) { $o .= '<tr>'; foreach ($r as $c) $o .= '<td>' . $c . '</td>'; $o .= '</tr>'; }
    return $o . '</table></div>';
}
function ks_card(string $h, string $body): string { return '<div class="card"><h2>' . h($h) . '</h2>' . $body . '</div>'; }
function ks_csv_out(string $name) { header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name . '_' . date('Ymd') . '.csv')); $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); return $o; }
/** 表計算で式として動く頭の文字（前に空白や改行があっても、全角でも）には ' を付ける。数だけの値はそのまま。 */
function ks_csv_cell($x): string { $x = (string)$x; return preg_match('/^[\s\x{3000}\x00-\x1F]*[=+\-@＝＋－＠|%]/u', $x) && !preg_match('/^-?\d+(\.\d+)?$/D', $x) || preg_match('/^[\t\r\n]/', $x) ? "'" . $x : $x; }
function ks_put($o, array $row): void { fputcsv($o, array_map('ks_csv_cell', $row), ',', '"', ''); }
function ks_fields(array $spec, array $v): string
{
    $o = '<div class="fg">';
    foreach ($spec as $f) {
        $k = $f['k']; $t = $f['t'] ?? 'text'; $val = (string)($v[$k] ?? ''); $w = 'w' . ($f['w'] ?? 2);
        if (!empty($f['g'])) $o .= '<h3 class="g" data-g="' . h($k) . '">' . h($f['g']) . '</h3>';
        $lab = h($f['l']) . (!empty($f['req']) ? ' <span class="req">*</span>' : ''); $help = !empty($f['help']) ? '<p class="mut" style="margin:2px 0 0">' . h($f['help']) . '</p>' : '';
        if ($t === 'check') { $o .= '<div class="' . $w . '" data-f="' . h($k) . '"><label class="c"><input type="checkbox" id="f_' . h($k) . '" name="' . h($k) . '" value="1"' . ((int)$val ? ' checked' : '') . '> <span>' . $lab . '</span></label>' . $help . '</div>'; continue; }
        $o .= '<div class="' . $w . '" data-f="' . h($k) . '"><label class="f" for="f_' . h($k) . '">' . $lab . '</label>';
        if ($t === 'select' || $t === 'ref') { $o .= '<select id="f_' . h($k) . '" name="' . h($k) . '">'; foreach ($f['o'] ?? array('' => '（なし）') as $ok => $ot) $o .= '<option value="' . h($ok) . '"' . ((string)$ok === $val ? ' selected' : '') . '>' . h($ot) . '</option>'; $o .= '</select>'; }
        elseif ($t === 'textarea') $o .= '<textarea id="f_' . h($k) . '" name="' . h($k) . '"' . (!empty($f['rows']) ? ' style="min-height:' . (int)$f['rows'] * 30 . 'px"' : '') . ' placeholder="' . h($f['ph'] ?? '') . '">' . h($val) . '</textarea>';
        else $o .= '<input type="text" id="f_' . h($k) . '" name="' . h($k) . '" value="' . h($val) . '" placeholder="' . h($f['ph'] ?? ($t === 'date' ? '2026-04-01' : '')) . '"' . ($t === 'num' ? ' inputmode="decimal"' : '') . ($t === 'date' ? ' autocomplete="off"' : '') . '>';
        $o .= $help . '</div>';
    }
    return $o . '</div>';
}

function ks_db(): PDO
{
    static $db = null, $at = ''; $path = ks_dir() . '/ksnsdraft.sqlite'; if ($db !== null && $at === $path) return $db;
    $at = $path; $db = new PDO('sqlite:' . $path, null, null, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
    $db->exec('PRAGMA busy_timeout=15000'); $db->exec('PRAGMA foreign_keys=ON'); $db->exec('PRAGMA secure_delete=ON');
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < KS_SCHEMA) {   // 表を作るのは、鍵を取った1人だけ（同時に開かれてもぶつからない）
        $h = fopen(ks_dir() . '/schema.lock', 'c'); if (!$h || !flock($h, LOCK_EX)) throw new RuntimeException('データの置き場に書けません');
        try { if ((int)$db->query('PRAGMA user_version')->fetchColumn() < KS_SCHEMA) ks_make_tables($db); } finally { flock($h, LOCK_UN); fclose($h); }
    }
    if (KS_DEMO) @touch(ks_dir());
    return $db;
}
function ks_make_tables(PDO $db): void
{
    $db->query('PRAGMA journal_mode=' . (KS_DEMO ? 'DELETE' : 'WAL'))->fetchAll();
    $new = !$db->query("SELECT COUNT(*) FROM sqlite_master WHERE name = 'users'")->fetchColumn();
    $id = '(id INTEGER PRIMARY KEY AUTOINCREMENT, '; $t = 'created_at TEXT, updated_at TEXT)';
    $s = fn(string $k) => $k . " TEXT NOT NULL DEFAULT '', ";
    $db->exec("CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT)");
    // 使う人。stamp は合言葉・役割・停止を変えるたびに作り直す印
    $db->exec("CREATE TABLE IF NOT EXISTS users $id login TEXT NOT NULL UNIQUE, name TEXT NOT NULL, role TEXT NOT NULL, hash TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, stamp TEXT NOT NULL, $t");
    // ネタ。fact は実際にあったこと（投稿はここに書いてあることだけで書く）・who_ はだれから聞いたか（AI に渡さない）・ok は人が確かめたか
    $db->exec("CREATE TABLE IF NOT EXISTS neta $id day TEXT NOT NULL, kind TEXT NOT NULL, " . $s('who_') . "fact TEXT NOT NULL, " . $s('url') . "ok INTEGER NOT NULL DEFAULT 0, " . $s('ok_by') . $s('by_') . $t);
    // 投稿。rev は直すたびに増える・ok_rev は確かめた版（rev と同じときだけ、文を写せる）・posted_at は人が出した時
    $db->exec("CREATE TABLE IF NOT EXISTS posts $id day TEXT NOT NULL, place TEXT NOT NULL, neta_id INTEGER NOT NULL DEFAULT 0, " . $s('body') . $s('tags') . $s('photo') . $s('people') . "gift INTEGER NOT NULL DEFAULT 0, rev INTEGER NOT NULL DEFAULT 1, ok_rev INTEGER NOT NULL DEFAULT 0, " . $s('ok_by') . $s('ok_at') . $s('posted_at') . $s('posted_by') . "seen INTEGER, saved INTEGER, asked INTEGER, " . $s('by_') . $t);
    $db->exec("CREATE TABLE IF NOT EXISTS hist $id post_id INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE, " . $s('who') . "act TEXT NOT NULL, " . $s('body') . "rev INTEGER NOT NULL, $t");
    $db->exec("CREATE TABLE IF NOT EXISTS logs $id who TEXT NOT NULL, act TEXT NOT NULL, $t");
    $db->exec('CREATE INDEX IF NOT EXISTS p_d ON posts(day); CREATE INDEX IF NOT EXISTS h_p ON hist(post_id)');
    if ($new && KS_DEMO) ks_demo_seed();
    $db->exec('PRAGMA user_version=' . KS_SCHEMA);
}
function ks_log(string $act): void { ks_insert('logs', array('who' => (string)($GLOBALS['ks_agent'] ?? '') ?: (string)(ks_me()['name'] ?? '設定'), 'act' => mb_substr($act, 0, 300))); }

/* ================= ログイン（1人ずつ） ================= */
function ks_roles(): array { return array('admin' => '管理', 'check' => '確かめる人', 'write' => '書く人'); }
/** 入った印。置いたフォルダ・人・役割・合言葉のハッシュ・stamp から作り、開くたびに確かめる（同じホストに複数置いても混ざらない・停止や変更ですぐ止まる）。 */
function ks_fp(array $u): string { return hash('sha256', implode("\0", array(KS_HOME, realpath(KS_DATA_DIR) ?: KS_DATA_DIR, $u['id'], $u['role'], $u['hash'], $u['stamp']))); }
function ks_me(): ?array
{
    static $me = false, $key = '';
    $k = serialize(array($_SESSION['ks_in'] ?? null, $_SESSION['ks_demo_role'] ?? null));
    if ($me !== false && $k === $key) return $me;
    $key = $k;
    if (KS_DEMO) { $r = (string)($_SESSION['ks_demo_role'] ?? 'admin'); return $me = ks_one('SELECT * FROM users WHERE login = ?', array('demo-' . (isset(ks_roles()[$r]) ? $r : 'admin'))); }
    $s = $_SESSION['ks_in'] ?? null; if (!is_array($s)) return $me = null;
    $u = ks_get('users', (int)($s['id'] ?? 0));
    if (!$u || (int)$u['active'] !== 1 || !hash_equals(ks_fp($u), (string)($s['fp'] ?? ''))) return $me = null;
    return $me = $u;
}
function ks_role(): string { return (string)(ks_me()['role'] ?? ''); }
function ks_admin(): bool { return ks_role() === 'admin'; }
/** 出してよいかを決められる人（管理・確かめる人）か。書く人は、下書きと、出した記録まで。 */
function ks_can_ok(): bool { return in_array(ks_role(), array('admin', 'check'), true); }
function ks_other_admin(int $id): bool { return ks_count("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1 AND id <> ?", array($id)) > 0; }


/* ================= 画面 ================= */
function ks_head(string $title, string $lang = 'ja', bool $private = true): void
{
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('X-Frame-Options: SAMEORIGIN');
    $robots = !KS_DEMO || !$private;   // 会社の画面は検索に出さない。公開デモだけは載せる
    if ($robots) header('X-Robots-Tag: noindex');
    $c = h(KS_BRAND_COLOR);
    echo '<!doctype html><html lang="' . h($lang) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">'
       . ($robots ? '<meta name="robots" content="noindex">' : '') . '<meta name="color-scheme" content="light only"><meta name="theme-color" content="' . $c . '"><title>' . h($title) . '</title><style>'
       . ':root{--b:' . $c . ';--bd:#8a3352;--ink:#1b2329;--mut:#55626c;--line:#ecd5dd;--paper:#fdf7f9;--soft:#f8e6ec}'
       . '*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}'
       . 'body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",Meiryo,sans-serif;line-height:1.7;-webkit-text-size-adjust:100%}'
       . 'img{max-width:100%}.wrap{max-width:1140px;margin:0 auto;padding:14px}a{color:var(--bd)}'
       . 'header.top{background:#fff;border-bottom:3px solid var(--b)}header.top .wrap{display:flex;align-items:center;gap:10px;padding:9px 14px;flex-wrap:wrap}'
       . 'a.brand{display:flex;align-items:center;gap:8px;color:var(--ink);text-decoration:none;font-weight:900;font-size:16.5px;min-width:0}a.brand img{width:32px;height:36px;object-fit:contain;flex:0 0 auto}a.brand small{display:block;font-size:11px;font-weight:400;color:var(--mut);line-height:1.2}'
       . 'nav.tabs{display:flex;gap:6px;flex-wrap:wrap;margin-left:auto;align-items:center}nav.tabs a{font-size:13px;padding:5px 11px;border:1px solid var(--line);border-radius:99px;text-decoration:none;color:var(--mut);background:#fff;white-space:nowrap}nav.tabs a.on{border-color:var(--b);color:var(--bd);font-weight:800}'
       . '.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px;margin:12px 0;min-width:0}'
       . 'h1{font-size:21px;margin:2px 0 8px;line-height:1.4;word-break:break-word}h2{font-size:16.5px;margin:0 0 8px}h3{font-size:15px;margin:12px 0 6px}p{margin:0 0 8px}.mut{color:var(--mut);font-size:13.5px}'
       . '.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--b);color:#fff;border:0;border-radius:12px;padding:11px 18px;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none;font-family:inherit;-webkit-appearance:none}'
       . '.btn.ghost{background:#fff;color:var(--bd);border:2px solid var(--b)}.btn.gray{background:#fff;color:var(--mut);border:2px solid #ccd7de}.btn.sm{font-size:13px;padding:6px 12px;border-radius:9px;white-space:nowrap}'
       . '.lv{display:inline-block;border-radius:7px;padding:1px 9px;font-size:12.5px;font-weight:900;max-width:100%}.lv.over,.lv.leak,.lv.trouble,.lv.notfixed,.lv.ng{background:#fdeaea;color:#a11d1d;border:1px solid #eab6b6}.lv.near,.lv.draft,.lv.unknown,.lv.hold{background:#fff4d6;color:#7a5200;border:1px solid #ecd08a}.lv.ok,.lv.fixed{background:#e7f5ea;color:#1c5e2c;border:1px solid #addcb7}.lv.gray,.lv.na{background:#eef0f2;color:#4b5563;border:1px solid #d1d5db}'
       . 'input[type=text],input[type=password],input[type=search],input[type=file],select,textarea{width:100%;font-size:16px;font-family:inherit;border:2px solid var(--line);border-radius:11px;padding:9px 12px;background:#fff;color:var(--ink)}textarea{min-height:80px;line-height:1.7}'
       . 'label.f{display:block;font-size:13px;font-weight:800;margin:10px 0 4px}label.c{display:inline-flex;gap:6px;align-items:flex-start;margin:10px 12px 2px 0;font-size:14.5px;font-weight:700}label.c input{margin-top:6px}.req{color:#b42318}'
       . '.fg{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:0 12px}.fg>*{min-width:0}.w1{grid-column:span 6}.w2{grid-column:span 3}.w3{grid-column:span 2}.fg h3.g{grid-column:span 6;border-top:1px dashed var(--line);padding-top:10px;margin:14px 0 0;color:var(--bd)}'
       . '.grid2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px}.grid2>*{min-width:0}.grid4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.grid4>*{min-width:0}'
       . '.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch;max-width:100%}table{border-collapse:collapse;width:100%;font-size:13.5px}th,td{border-bottom:1px solid var(--line);padding:7px 9px;text-align:left;vertical-align:top;word-break:break-word}th{background:#f8e6ec;white-space:nowrap;font-size:12.5px}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}td.d{white-space:nowrap}'
       . 'dl.meta{display:grid;grid-template-columns:max-content minmax(0,1fr);gap:3px 14px;margin:0;font-size:13.5px}dl.meta dt{color:var(--mut)}dl.meta dd{margin:0;word-break:break-word}'
       . '.stat{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px 14px;min-width:0;display:block}.stat b{display:block;font-size:24px;line-height:1.2}.stat span{font-size:12.5px;color:var(--mut)}a.stat{text-decoration:none;color:var(--ink)}.stat b.ng{color:#a11d1d}'
       . '.note{background:#fff8e6;border:1px solid #e9c46a;color:#5e4500;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}.info{background:#fbeef2;border:1px solid #e3b6c5;color:#8a3352;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}'
       . '.demo{background:#fff8e6;border:1px solid #e3b440;color:#6b4d00;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}.err{background:#fdeaea;border:1px solid #eab6b6;color:#8a2f2f;border-radius:10px;padding:8px 12px;font-size:14px;margin:10px 0}.ok-msg{background:#e7f5ea;border:1px solid #addcb7;color:#1c5e2c;border-radius:10px;padding:8px 12px;font-size:14px;margin:10px 0}'
       . '.bar{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.bar select{width:auto;max-width:100%}.bar input[type=search]{max-width:320px;flex:1 1 0;min-width:0}li{overflow-wrap:anywhere}'
              . 'details.box{background:#fdf9fa;border:1px solid var(--line);border-radius:12px;padding:10px 14px;margin:8px 0}'
       . '.chips{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0}.chips a{font-size:13px;padding:4px 11px;border:1px solid var(--line);border-radius:99px;text-decoration:none;color:var(--mut);background:#fff}.chips a.on{border-color:var(--b);color:var(--bd);font-weight:800;background:var(--soft)}'
       . '.rw{display:block;background:#fff;border:1px solid var(--line);border-left:6px solid var(--line);border-radius:12px;padding:10px 14px;margin:8px 0;text-decoration:none;color:var(--ink)}.rw:hover{background:var(--soft)}.rw.over{border-left-color:#c23b3b}.rw.near{border-left-color:#e0a100}.rw.fin{color:var(--mut)}.rw b{font-size:16px;word-break:break-word}.rw dl{display:flex;flex-wrap:wrap;gap:1px 14px;margin:4px 0 0;font-size:13.5px}.rw dl div{display:flex;gap:5px;min-width:0}.rw dt{color:var(--mut);white-space:nowrap}.rw dd{margin:0;word-break:break-word;min-width:0}'
       . '.it{border:1px solid var(--line);border-radius:12px;padding:10px 14px;margin:10px 0;background:#fff}.it.off{background:#f3f5f7}.cf{border:2px solid #e3b440;background:#fffaf0;border-radius:12px;padding:10px 14px;margin:10px 0}.cf label{display:flex;gap:8px;align-items:flex-start;padding:7px 4px;cursor:pointer}.cf input{width:20px;height:20px;flex:0 0 auto;margin-top:3px}.cf span{min-width:0;word-break:break-word;white-space:pre-wrap}'
       . 'input[type=date]{width:100%;font-size:16px;font-family:inherit;border:2px solid var(--line);border-radius:11px;padding:8px 12px;background:#fff;color:var(--ink);min-height:46px}.nw{white-space:nowrap}.lnk{border:0;background:none;color:var(--mut);text-decoration:underline;font:inherit;cursor:pointer;padding:0}h3.g{color:var(--bd)}'
       . '.src{border-left:5px solid var(--b);background:var(--soft);border-radius:0 10px 10px 0;padding:9px 13px;margin:8px 0;word-break:break-word}.src small{display:block;color:var(--mut);font-size:12.5px}.ctx{color:var(--mut);font-size:13px;margin:4px 0}.old{text-decoration:line-through;color:#8a2f2f;background:#fdeaea}.new{background:#e7f5ea;color:#1c5e2c}'
       . '.pick{display:flex;gap:10px;align-items:flex-start;padding:8px 6px;border-bottom:1px solid var(--line);cursor:pointer}.pick:hover{background:var(--paper)}.pick input{width:20px;height:20px;margin-top:3px;flex:0 0 auto}.pick>span{min-width:0;word-break:break-word}'
       . '.ch{display:block;width:100%;text-align:left;background:#fff;border:2px solid var(--line);border-radius:14px;padding:14px 16px;margin:10px 0;font:inherit;font-size:16.5px;font-weight:700;color:var(--ink);cursor:pointer}.ch:hover,.ch:focus{border-color:var(--b);background:var(--soft)}.ql{margin:0;padding-left:1.4em}.ql li.y{font-weight:800;color:#1c5e2c}'
       . '.pg{height:10px;background:#f0dde4;border-radius:99px;overflow:hidden;margin:6px 0}.pg i{display:block;height:100%;background:var(--b)}.big{font-size:19px;font-weight:800;line-height:1.6}'
       . '[hidden]{display:none!important}footer{text-align:center;font-size:12px;color:var(--mut);padding:14px 0 calc(26px + env(safe-area-inset-bottom))}footer a{color:var(--mut)}'
       . '@media(max-width:760px){.grid2{grid-template-columns:minmax(0,1fr)}.grid4{grid-template-columns:repeat(2,minmax(0,1fr))}.w2,.w3{grid-column:span 6}nav.tabs{margin-left:0;width:100%}.scroll-x>table{min-width:680px}.scroll-x>table.stack{min-width:0}.stack,.stack tbody,.stack tr,.stack td{display:block}.stack tr:first-child{display:none}.stack tr{border-bottom:1px solid var(--line);padding:8px 0}.stack td{border:0;padding:3px 0}}'
       . '@media print{header.top,.noprint,footer,.demo,.owner-bar{display:none!important}body{background:#fff;font-size:10.5pt}.card{border:0;padding:0;margin:0 0 10px}.wrap{max-width:none;padding:0}th{background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.scroll-x{overflow:visible}}'
       . '.post{white-space:pre-wrap;overflow-wrap:anywhere;font-size:16.5px;line-height:1.85;background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px;margin:8px 0}.stopbar{background:#a32020;color:#fff;border-radius:12px;padding:12px 16px;font-weight:800;margin:10px 0}.btn[disabled]{opacity:.5}ul.ng li{margin:4px 0}ul.ng{margin:6px 0;padding-left:1.3em}'
       . '</style></head><body>';
}

function ks_top(string $on = ''): void
{
    $me = $on !== 'login' ? ks_me() : null;
    $tabs = array('' => 'きょう', 'plan' => '予定', 'neta' => 'ネタ', 'react' => '反応') + (ks_admin() ? array('rules' => '決めごと', 'users' => '使う人') : array()); if ($me && ($w = ks_count('SELECT COUNT(*) FROM neta WHERE ok = 0'))) $tabs['neta'] .= '（未確認' . $w . '）';
    echo '<header class="top"><div class="wrap"><a class="brand" href="' . h(ks_u()) . '"><img src="ksnsdraft-mascot.png" width="32" height="36" alt="Kurage"><span>' . KS_NAME . '<small>' . h(KS_ORG_NAME) . ($me ? '・' . h($me['name'] . '（' . ks_roles()[$me['role']] . '）') : '') . '</small></span></a>';
    if ($me && count($tabs) > 1) { echo '<nav class="tabs">'; foreach ($tabs as $p => $t) echo '<a class="' . ($p === $on ? 'on' : '') . '" href="' . h(ks_u($p)) . '">' . h($t) . '</a>'; echo '</nav>'; }
    echo '</div></header><div class="wrap">';
    if (KS_DEMO) {
        echo '<div class="demo bar" style="justify-content:space-between"><span>これはデモです。架空の会社の見本で、あなた専用です（ほかの人には見えません）。2日で消えます。本当のお客様のことは入れないでください。</span><form method="post" class="bar" action="' . h(ks_u('role')) . '">' . ks_csrf();
        foreach (ks_roles() as $k => $l) if ($k !== ks_role()) echo '<button class="btn gray sm" name="role" value="' . $k . '">' . h($l) . 'の画面にする</button>';
        echo '</form></div>';
    }
}
function ks_foot(): void
{
    $me = ks_me();
    echo '</div><footer>' . KS_NAME;
    if (ks_admin()) echo '　<a href="' . h(ks_u('settings')) . '">設定の確かめ</a>';
    if (!KS_DEMO && $me) echo '　<a href="' . h(ks_u('password')) . '">自分の合言葉</a>　<form method="post" action="' . h(ks_u('logout')) . '" style="display:inline">' . ks_csrf() . '<button class="lnk">ログアウト</button></form>';
    if (KS_DEMO) echo '<p style="margin:6px 0">これはデモです。<a href="./#ref=ksnsdraft-demo-foot">製品の説明を見る</a></p>';
    echo '</footer></body></html>';
}
function ks_404(string $why = '見つかりません', int $code = 404): void { http_response_code($code); ks_head($why . '｜' . KS_NAME); ks_top('x'); echo '<div class="card"><h1>' . h($why) . '</h1><a class="btn" href="' . h(ks_u()) . '">はじめの画面へ</a></div>'; ks_foot(); }
function ks_begin(string $title, string $tab, string $btn = '', string $err = ''): void { ks_head($title . '｜' . KS_NAME); ks_top($tab); if (ks_set('stop') === '1') echo '<div class="stopbar">いまは、すべての投稿を止めています。' . h(ks_set('stop_why')) . '</div>'; echo ks_msgs(ks_flash(), $err) . ks_h1($title, $btn); }
/** 送られた値を欄の決まりで読む。戻り値は [値, エラー]。読めない値は、黙って空にしない。 */
function ks_read(array $spec, array $src): array
{
    $v = array(); $err = '';
    foreach ($spec as $f) {
        $k = $f['k']; $t = $f['t'] ?? 'text'; $in = $src[$k] ?? ''; $in = is_scalar($in) ? (string)$in : ''; $e = '';
        if ($t === 'check') { $v[$k] = $in !== '' && $in !== '0' ? 1 : 0; continue; }
        $raw = trim(str_replace("\r\n", "\n", mb_scrub($in, 'UTF-8'))); $max = $f['max'] ?? ($t === 'textarea' ? 4000 : 200);
        // 給与・時間・日付は、全角・コンマ・「円」が付いていても、同じ形にそろえてしまう（読めないものはそのまま残し、点検で知らせる）
        if ($t === 'num') { $x = str_replace(array(',', '、', ' '), '', mb_convert_kana($raw, 'as', 'UTF-8')); if (preg_match('/^(\d+(?:\.\d+)?)(円|時間|分|日)?$/u', $x, $m)) $raw = $m[1]; }
        if ($t === 'date' && preg_match('#^(\d{4})[-/.年](\d{1,2})[-/.月](\d{1,2})日?$#u', mb_convert_kana($raw, 'as', 'UTF-8'), $m)) $raw = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        if (!empty($f['req']) && $raw === '') $e = $f['l'] . ($t === 'select' ? 'を選んでください。' : 'を入れてください。');
        elseif ($t === 'int') { $x = mb_convert_kana($raw, 'as', 'UTF-8'); if (!preg_match('/^\d{1,6}$/', $x)) $e = $f['l'] . 'は、数字で入れてください。'; $raw = $x; }
        elseif ($t === 'select' && !array_key_exists($raw, $f['o'])) $e = $f['l'] . 'の値が選ぶ欄にありません。';
        elseif (mb_strlen($raw) > $max) $e = $f['l'] . 'は ' . number_format($max) . ' 字までです（いま ' . number_format(mb_strlen($raw)) . ' 字）。';
        if ($e !== '' && $err === '') $err = $e;
        $v[$k] = $raw;
    }
    return array($v, $err);
}
/** 登録と直しの共通の形。 */
function ks_edit_form(string $title, array $spec, array $v, string $err, string $tab, string $lead = '', string $extra = '', string $del = ''): void
{
    ks_head($title . '｜' . KS_NAME); ks_top($tab);
    echo '<div class="card"><h1>' . h($title) . '</h1>' . ($lead !== '' ? '<p class="mut">' . h($lead) . '</p>' : '') . ks_msgs(ks_flash(), $err) . '<form method="post" enctype="multipart/form-data" id="ef">' . ks_csrf() . ks_fields($spec, $v) . $extra . '<p style="margin-top:14px"><button class="btn" name="save" value="1">保存する</button></p></form>'
       . ($del !== '' ? '<form method="post" onsubmit="return confirm(\'消します。元に戻せません。よろしいですか？\')">' . ks_csrf() . '<button class="btn gray sm" name="del" value="1">' . h($del) . '</button></form>' : '') . '</div>';
    ks_foot();
}
