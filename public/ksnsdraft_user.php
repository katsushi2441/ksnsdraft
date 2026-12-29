<?php
/** Kurage SNS下書き — ログインと、使う人の画面。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);

/* ================= ログイン ================= */
function ks_page_login(): void
{
    $first = ks_count('SELECT COUNT(*) FROM users') === 0; $err = ''; $login = ks_post_s('login', 60); $name = ks_post_s('name', 60);
    $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    if (ks_post() && isset($_POST['enter'])) {
        if (!ks_csrf_ok()) $err = '画面が古くなっています。もう一度入れてください。';
        elseif (!ks_gate('gate.json', $login)) $err = '続けて間違えたため、しばらく入れません。10分ほど待ってください。';
        elseif ($first) {
            if (KS_SETUP_PASS === '' || !hash_equals(KS_SETUP_PASS, is_string($_POST['setup'] ?? null) ? $_POST['setup'] : '')) $err = '登録の合言葉が違います（設定ファイルの KS_SETUP_PASS）。';
            elseif ($name === '' || !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $login)) $err = '名前と、入るときの名前（半角の英数字）を入れてください。';
            elseif (($err = ks_pass_check($pw, $login)) === '') {
                $id = ks_tx(fn() => ks_count('SELECT COUNT(*) FROM users') ? 0 : ks_insert('users', array('login' => $login, 'name' => $name, 'role' => 'admin', 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'stamp' => ks_new_stamp())));
                if ($id) { ks_gate('gate.json', $login, true); ks_enter(ks_get('users', $id)); ks_log('最初の1人を登録した'); ks_go(ks_u()); return; }
                $err = 'もう登録されています。';
            }
        } else {
            $u = ks_one('SELECT * FROM users WHERE login = ?', array($login));
            // 名前が無いときも同じだけ時間を使う（登録があるかどうかを、かかる時間から分からないように）
            $hit = password_verify($pw, $u ? $u['hash'] : '$2y$10$1atPin6PcKS3MbtDcVAfOuSbV5vjP/whyxyihdOtkqLr4q1F6btAi') && $u && (int)$u['active'] === 1;
            if ($hit) { ks_gate('gate.json', $login, true); ks_enter($u); ks_go(ks_u()); return; }
            $err = '入るときの名前か、合言葉が違います。';
        }
    }
    ks_head(($first ? '最初の1人の登録' : '入る') . '｜' . KS_NAME); ks_top('login');
    echo '<div class="card" style="max-width:480px;margin:20px auto"><h1>' . ($first ? '最初の1人（管理）を登録する' : KS_NAME . 'に入る') . '</h1>' . ks_msgs('', $err) . '<form method="post">' . ks_csrf();
    if ($first) echo '<label class="f" for="setup">登録の合言葉（設定ファイルの KS_SETUP_PASS）</label><input type="password" id="setup" name="setup" autocomplete="off"><label class="f" for="name">名前</label><input type="text" id="name" name="name" value="' . h($name) . '">';
    echo '<label class="f" for="login">入るときの名前</label><input type="text" id="login" name="login" value="' . h($login) . '" autocomplete="username" autocapitalize="none"><label class="f" for="pass">合言葉' . ($first ? '（' . KS_PASS_MIN . '文字以上）' : '') . '</label><input type="password" id="pass" name="pass" autocomplete="' . ($first ? 'new-password' : 'current-password') . '"><p style="margin-top:14px"><button class="btn" name="enter" value="1">' . ($first ? '登録して入る' : '入る') . '</button></p></form></div>';
    ks_foot();
}
function ks_page_logout(int $id): void { if (ks_post()) { $_SESSION = array(); session_regenerate_id(true); } ks_go(ks_u()); }
function ks_page_password(int $id): void
{
    $me = ks_me(); $err = '';
    if (ks_post()) {
        $a = is_string($_POST['now'] ?? null) ? $_POST['now'] : ''; $b = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
        if (!ks_gate('gate.json', $me['login'])) $err = '続けて間違えたため、しばらく変えられません。';
        elseif (!password_verify($a, $me['hash'])) $err = 'いまの合言葉が違います。';
        elseif (($err = ks_pass_check($b, $me['login'])) === '') { ks_gate('gate.json', $me['login'], true); ks_update('users', (int)$me['id'], array('hash' => password_hash($b, PASSWORD_DEFAULT), 'stamp' => ks_new_stamp())); ks_enter(ks_get('users', (int)$me['id'])); ks_flash('合言葉を変えました。'); ks_go(ks_u()); return; }
    }
    ks_begin('自分の合言葉を変える', '', '', $err);
    echo '<div class="card" style="max-width:480px"><form method="post">' . ks_csrf() . '<label class="f" for="now">いまの合言葉</label><input type="password" id="now" name="now" autocomplete="current-password"><label class="f" for="pass">新しい合言葉（' . KS_PASS_MIN . '文字以上）</label><input type="password" id="pass" name="pass" autocomplete="new-password"><p style="margin-top:14px"><button class="btn">変える</button></p></form></div>'; ks_foot();
}

function ks_page_user_edit(int $id): void
{
    $u = $id ? ks_get('users', $id) : null; if ($id && !$u) { ks_404(); return; } $err = '';
    $spec = array(array('k' => 'name', 'l' => '名前', 'req' => 1, 'max' => 60), array('k' => 'login', 'l' => '入るときの名前（半角の英数字）', 'req' => 1, 'max' => 60), array('k' => 'role', 'l' => '役割', 't' => 'select', 'o' => ks_roles()), array('k' => 'active', 'l' => '使える（外すと、すぐに入れなくなります）', 't' => 'check', 'w' => 1)); $v = $u ?? array('active' => 1, 'role' => 'write');
    if (ks_post() && isset($_POST['del']) && $u) { if ($id === (int)ks_me()['id']) $err = '自分は消せません。'; elseif (!ks_other_admin($id)) $err = '管理の人がいなくなるので、消せません。'; else { ks_exec('DELETE FROM users WHERE id = ?', array($id)); ks_log('使う人を消した：' . $u['name']); ks_flash('消しました。'); ks_go(ks_u('users')); return; } }
    elseif (ks_post()) {
        list($v, $err) = ks_read($spec, $_POST); $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : ''; if ($err === '' && !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $v['login'])) $err = '入るときの名前は、半角の英数字と . _ @ - で2文字以上にしてください。'; if ($err === '' && ks_one('SELECT 1 x FROM users WHERE login = ? AND id <> ?', array($v['login'], $id))) $err = '同じ「入るときの名前」の人がいます。';
        if ($err === '' && (!$u || $pw !== '')) $err = ks_pass_check($pw, $v['login']); if ($err === '' && $u && $u['role'] === 'admin' && ($v['role'] !== 'admin' || !$v['active']) && !ks_other_admin($id)) $err = '管理の人がいなくなるので、変えられません。';
        if ($err === '') { if ($pw !== '') $v['hash'] = password_hash($pw, PASSWORD_DEFAULT); if (!$u || $pw !== '' || $u['role'] !== $v['role'] || (int)$u['active'] !== $v['active']) $v['stamp'] = ks_new_stamp(); if ($u) ks_update('users', $id, $v); else $id = ks_insert('users', $v); if ($id === (int)(ks_me()['id'] ?? 0) || ($_SESSION['ks_in']['id'] ?? 0) === $id) ks_enter(ks_get('users', $id)); ks_log('使う人を保存した：' . $v['name']); ks_flash('保存しました。'); ks_go(ks_u('users')); return; }
    }
    ks_edit_form($u ? '使う人を直す' : '使う人を足す', $spec, $v, $err, 'users', '', '<label class="f" for="pass">' . ($u ? '新しい合言葉（変えないなら空）' : '合言葉（' . KS_PASS_MIN . '文字以上）') . '</label><input type="password" id="pass" name="pass" autocomplete="new-password">', $u ? 'この人を消す' : '');
}

function ks_page_users(int $id): void
{
    $rows = array(); foreach (ks_all('SELECT * FROM users ORDER BY active DESC, id') as $u) $rows[] = array(KS_DEMO ? h($u['name']) : '<a href="' . h(ks_u('user_edit', array('id' => $u['id']))) . '">' . h($u['name']) . '</a>', h($u['login']), h(ks_roles()[$u['role']]) . ((int)$u['active'] ? '' : ' ' . ks_tag('gray', '停止中')));
    ks_begin('使う人', 'users', KS_DEMO ? '' : ks_a('1人足す', 'user_edit', array(), 'btn sm')); if (KS_DEMO) echo '<div class="info">デモでは、使う人の登録と合言葉の変更は止めています。</div>';
    echo '<div class="card"><p class="mut">管理：決めごとと、使う人を決めます。確かめる人：ネタと投稿を読み、出してよいかを決めます。書く人：ネタと下書きを書き、出した記録と反応を付けます。</p>' . ks_table(array('名前', '入るときの名前', '役割'), $rows, 'まだありません。', true) . '</div>'; ks_foot();
}
