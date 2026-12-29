#!/usr/bin/env python3
"""画面と AI の入口の通しの試験（playwright が要る）: /usr/bin/python3 tests/e2e.py [--demo だけ | --plain だけ]
サーバーは OS が貸す番号で起こし、終わりに必ず止める。KS_TEST_API を渡すと、試験用の AI の代わりにそれを使う（デモの下書きだけ）。"""
import json, os, pathlib, re, shutil, signal, socket, subprocess, sys, tempfile, time, urllib.error, urllib.request
from playwright.sync_api import sync_playwright
ROOT = pathlib.Path(__file__).resolve().parent.parent; SHOTS = ROOT / "outputs" / "shots"; SHOTS.mkdir(parents=True, exist_ok=True); REAL = os.environ.get("KS_TEST_API")
TMP = pathlib.Path(tempfile.mkdtemp(prefix="ksnsdraft_e2e_")); TOKEN = "t" * 32; UA = "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130 Safari/537.36"; n = 0; bad = []
def check(t, a, b=True):
    global n; n += 1
    if a != b: bad.append(t); print(f"  NG {t}: {str(a)[:300]!r}", flush=True)
def _die_with_parent(): __import__("ctypes").CDLL("libc.so.6").prctl(1, signal.SIGTERM)
procs = []
def php(d, log):
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    procs.append(subprocess.Popen(["php", "-d", "display_errors=1", "-S", f"127.0.0.1:{port}", "-t", str(d)], env={**os.environ, "KS_FAKE_LOG": str(TMP / "ai.txt")}, stdout=log, stderr=log, preexec_fn=_die_with_parent)); return f"http://127.0.0.1:{port}"
def serve(demo):
    d = TMP / ("demo" if demo else "plain"); d.mkdir(); ai = TMP / "ai"; ai.mkdir(exist_ok=True); shutil.copy(ROOT / "tests" / "fake_ai.php", ai); log = open(TMP / f"{d.name}.log", "w"); base = php(d, log); fake = php(ai, log) + "/fake_ai.php?x="
    for f in (ROOT / "public").iterdir():
        if f.name not in ("ksnsdraft_config.php", "ksnsdraft_data"): (d / f.name).symlink_to(f)
    if demo:
        (d / "demo_seed").symlink_to(ROOT / "demo" / "demo_seed"); (d / "index.php").symlink_to(ROOT / "demo" / "index.php"); c = (ROOT / "demo" / "ksnsdraft_config.php").read_text().replace("__KS_API_BASE__", REAL or fake).replace("__KS_API_KEY__", "local").replace("'KS_PERSON_HOUR', 12", "'KS_PERSON_HOUR', 500") + f"\ndefine('KS_DATA_DIR', '{d}/data');\n"
    else: c = f"<?php\ndefine('KS_ORG_NAME', '試験株式会社');\ndefine('KS_SETUP_PASS', 'setup-a');\ndefine('KS_MCP_TOKEN', '{TOKEN}');\ndefine('KS_API_BASE', '{fake}');\ndefine('KS_API_KEY', 'local');\ndefine('KS_MODEL', 'fake');\ndefine('KS_DATA_DIR', '{d}/data');\n"
    (d / "ksnsdraft_config.php").write_text(c)
    for _ in range(50):
        try: urllib.request.urlopen(base + "/ksnsdraft-mascot.png", timeout=2); return base
        except OSError: time.sleep(.1)
    raise SystemExit("サーバーが起きない")
def http(u, data=None, head=None):
    try:
        with urllib.request.urlopen(urllib.request.Request(u, data=data, headers={"User-Agent": UA, **(head or {})}), timeout=30) as r: return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e: return e.code, e.read().decode("utf-8", "replace")
def ctx(b, w=1280):
    c = b.new_context(viewport={"width": w, "height": 850}, locale="ja-JP", user_agent=UA, permissions=["clipboard-read", "clipboard-write"]); g = c.new_page(); g.set_default_timeout(120000 if REAL else 12000); g.on("pageerror", lambda e: (bad.append("JS"), print("  JS", e))); g.on("dialog", lambda d: d.accept()); return c, g
def press(g, sel):
    with g.expect_navigation(): (g.locator(sel) if isinstance(sel, str) else sel).first.click()
def T(g):
    t = g.inner_text("body")
    if re.search(r"(Warning|Notice|Fatal error|Deprecated): ", t): bad.append("PHP"); print("  PHP", g.url, re.search(r"(Warning|Notice|Fatal error|Deprecated): .*", t)[0])
    return t
def shot(g, name): T(g); check(f"{name} 横にはみ出さない", g.evaluate("document.documentElement.scrollWidth <= innerWidth")); g.screenshot(path=str(SHOTS / f"{name}.png"), full_page=True)

def demo(b, base):
    U = base + "/ksnsdraft.php"; c, g = ctx(b); g.goto(U + "?as=check"); t = T(g); check("きょうの1件", "きょう出すもの" in t and "出してよい" in t); shot(g, "home")
    for p in ("plan", "neta", "react", "blog"): g.goto(f"{U}?p={p}"); shot(g, p)
    g.goto(U + "?p=react"); check("5件は比べられる", "比べられる" in T(g) and "まだ比べられない" in T(g))
    # 止まる投稿を直す
    g.goto(U + "?p=post&id=10"); t = T(g); shot(g, "stop")
    for w in ("「98」という数", "業界一", "見本様", "人が写るか", "日という日付", "です。文では"): check("止まる " + w, w in t)
    check("写せない", g.locator("#cp").count(), 0); check("確かめられない", g.locator("button[value=ok]").count(), 0)
    g.fill("#f_body", "トイレの工事の段取りを変えました。\n\n前は2日に分けていました。\nいまは朝から始めて、その日の夕方に使えるようにしています。"); g.select_option("#f_people", "none"); press(g, "button[name=save]"); check("直すところ0", "直すところ 0" in T(g)); press(g, "button[value=ok]"); check("読んだ印が要る", "全文を読んで" in T(g)); g.locator("input[name=read]").check(); press(g, "button[value=ok]"); check("写すボタン", g.locator("#cp").count(), 1); g.click("#cp"); g.wait_for_function("document.getElementById('cm').textContent!==''"); check("写した文", g.evaluate("navigator.clipboard.readText()").startswith("トイレの工事")); shot(g, "ok")
    g.fill("#f_body", "1字だけ直した"); press(g, "button[name=save]"); check("直すと外れる", g.locator("#cp").count(), 0)
    # AI の下書き
    g.goto(U + "?p=post&id=12"); s = time.time(); press(g, "button[value=ai]"); check("AI", "AI が下書きしました" in T(g)); print("  AI", round(time.time() - s, 1), "秒\n   ", g.input_value("#f_body").replace("\n", " / "), "|", g.input_value("#f_tags"), "|", g.input_value("#f_photo"), "|", g.locator(".ng").all_inner_texts()); shot(g, "ai")
    # 枠を作り、まとめて頼む
    g.goto(U + "?p=blog"); press(g, "button:has-text('ネタに入れる')"); check("ブログから", "ネタに入れました" in T(g)); g.goto(U + "?p=plan"); g.fill("#n", "8"); press(g, "button:has-text('枠を作る')"); t = T(g); check("ネタの数まで", "5件の枠を作りました" in t and "あと3件" in t); s = time.time()
    with g.expect_navigation(timeout=300000): g.click("#bk")
    check("まとめて", g.locator("#bulk").count(), 0); print("  4件", round(time.time() - s, 1), "秒"); shot(g, "plan_after")
    for a in g.locator("a.rw").evaluate_all("l=>l.map(a=>a.href)"):
        if REAL and int(a.split("id=")[1]) > 12: g.goto(a); print("   ", g.input_value("#f_body").replace("\n", " / "), "|", g.input_value("#f_photo"), "|", g.locator(".ng").all_inner_texts())
    # 止める
    g.goto(U); g.fill("#why", "地震のため"); press(g, "button[value=stop]"); check("帯", "すべての投稿を止めています" in T(g)); g.goto(U + "?p=post&id=9"); check("写せない", g.locator("#cp").count(), 0); g.goto(U); press(g, "button[value=go]"); g.goto(U + "?p=post&id=9"); check("再開", g.locator("#cp").count(), 1); press(g, "button[value=posted]"); check("出した", "出した印" in T(g)); check("直せない", g.locator("#f_body").count(), 0)
    g.goto(U + "?p=react"); f = g.locator("form.card").first; f.locator("input[name=seen]").fill("１，２３４"); press(g, f.locator("button")); check("反応", g.locator("input[name=seen][value='1234']").count(), 1)
    # 役割
    g.goto(U + "?p=post&id=11&as=write"); check("書く人は確かめられない", g.locator("button[value=ok]").count() == 0 and "確かめる人が読むのを待っています" in T(g)); g.goto(U + "?p=rules"); check("書く人は決めごとを変えられない", "見つかりません" in T(g)); g.goto(U + "?as=admin&p=rules"); shot(g, "rules"); g.goto(U + "?p=settings"); shot(g, "settings"); check("デモの入口は閉じる", http(U + "?p=mcp", b"{}")[0], 404)
    c2, m = ctx(b, 390)
    for i, p in enumerate(("", "?as=check", "?p=post&id=9", "?p=post&id=10", "?p=neta", "?p=plan", "?p=react", "?as=admin&p=rules")): m.goto((base + "/index.php") if not i else U + p); shot(m, f"m{i}")
    m.goto(U + "?p=neta_edit"); shot(m, "m9"); m.fill("#f_fact", "<script>alert(1)</script>の話"); press(m, "button.btn:has-text('保存')"); check("文字のまま", "<script>alert(1)</script>の話" in T(m)); g.goto(U + "?p=neta"); check("別の人には見えない", "alert(1)" in T(g), False)

def plain(b, base):
    U = base + "/ksnsdraft.php"; c, g = ctx(b); g.goto(U); check("最初の登録", "最初" in T(g)); print("  登録の欄", g.locator("input").evaluate_all("l=>l.map(x=>x.name)")); g.fill("[name=setup]", "setup-a") if g.locator("[name=setup]").count() else None
    g.fill("[name=name]", "管理 一"); g.fill("[name=login]", "admin"); g.fill("[name=pass]", "nagai-aikotoba-desu"); press(g, "form button"); check("入れた", "きょう出すもの" in T(g)); shot(g, "plain")
    g.goto(U + "?p=user_edit"); g.fill("#f_name", "書く 三"); g.fill("#f_login", "san"); g.select_option("#f_role", "write"); g.fill("#pass", "nagai-aikotoba-desu"); press(g, "button.btn:has-text('保存')"); check("人を足した", "書く 三" in T(g))
    g.goto(U + "?p=rules"); g.fill("#f_who", "近所の人"); g.fill("#f_names", "ひみつの名前"); g.locator("input[value=x]").check(); press(g, "button.btn:has-text('保存')"); check("決めごと", "保存しました" in T(g))
    H = {"Authorization": "Bearer " + TOKEN, "Content-Type": "application/json"}; M = U + "?p=mcp"; call = lambda n, **k: json.loads(http(M, json.dumps({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": n, "arguments": k}}).encode(), H)[1])["result"]; J = lambda r: json.loads(r["content"][0]["text"])
    check("合言葉なし", http(M, b"{}")[0], 401); check("GET", http(M, None, H)[0], 405); check("10個", len(json.loads(http(M, b'{"jsonrpc":"2.0","id":1,"method":"tools/list"}', H)[1])["result"]["tools"]), 10); check("名前の一覧を返さない", "ひみつの名前" in json.dumps(call("sns_rules"), ensure_ascii=False), False)
    a = J(call("neta_add", fact="網戸は1枚から頼めると答えた", kind="asked"))["ネタの番号"]; day = J(call("sns_rules"))["今日"][:10]; p = J(call("post_new", day=day, place="x", neta=a)); r = J(call("post_draft", id=p["id"], rev=1, body="網戸は、1枚から頼めます。")); check("未確認で止まる", "確かめて" in json.dumps(r["直すところ"], ensure_ascii=False)); check("型違い", call("post_get", id="1").get("isError"), True); check("無い種類", call("neta_add", fact="x", kind="zzz").get("isError"), True); check("無い引数", call("post_get", id=1, zzz=1).get("isError"), True)
    g.goto(U + "?p=neta"); press(g, "button[value=nok]"); g.goto(f"{U}?p=post&id={p['id']}"); g.locator("input[name=read]").check(); press(g, "button[value=ok]"); check("写せる", g.locator("#cp").count(), 1); check("AI は直せない", call("post_draft", id=p["id"], rev=2, body="別の文").get("isError"), True)
    c2, w = ctx(b, 390); w.goto(U); w.fill("#login", "san"); w.fill("#pass", "nagai-aikotoba-desu"); press(w, "button[name=enter]"); w.goto(f"{U}?p=post&id={p['id']}"); check("書く人も写せる", w.locator("#cp").count(), 1); check("同じ画面を2人で", g.goto(f"{U}?p=post&id={p['id']}").status, 200); w.fill("#f_body", "網戸は、1枚から頼めます。どうぞ。"); press(w, "button[name=save]"); g.fill("#f_body", "あとから"); press(g, "button[name=save]"); check("あとの人は止まる", "ほかの人が先に" in T(g) and g.input_value("#f_body") == "あとから"); press(g, "button[name=save]"); check("もう一度押しても止まる", "ほかの人が先に" in T(g))
    # 人が書いたネタが変わると、確かめた印が外れる
    g.goto(f"{U}?p=post&id={p['id']}"); g.locator("input[name=read]").check(); press(g, "button[value=ok]"); g.goto(f"{U}?p=neta_edit&id={a}"); g.fill("#f_fact", "網戸は2枚から頼めると答えた"); press(g, "button.btn:has-text('保存')"); g.goto(f"{U}?p=post&id={p['id']}"); check("ネタが変わると外れる", g.locator("#cp").count() == 0 and "「1」という数" in T(g))
    press(g, "button[value=ai]"); log = (TMP / "ai.txt").read_text(); check("出さない名前を送らない", "ひみつの名前" in log, False); check("ネタを送る", "網戸は2枚から" in log)
    r = c.request.get(U + "?p=csv"); check("CSV", "網戸" in r.body().decode("utf-8-sig")); check("部品を直に開けない", http(base + "/ksnsdraft_mcp.php")[0], 404); check("印なしの送信", c.request.post(U + "?p=act", form={"do": "stop"}).status, 400)
    g.goto(U); press(g, "button:has-text('ログアウト')"); check("出た", g.locator("#login").count(), 1)
    for _ in range(12): g.fill("#login", "admin"); g.fill("#pass", "chigau-kotoba"); press(g, "button[name=enter]")
    check("続けて間違えると止まる", "しばらく入れません" in T(g))

if __name__ == "__main__":
    try:
        with sync_playwright() as pw:
            b = pw.chromium.launch(); a = sys.argv[1:]
            if "--plain" not in a: demo(b, serve(True))
            if "--demo" not in a: plain(b, serve(False))
            b.close()
    finally:
        for p in procs: p.terminate(); p.wait()
        for f in TMP.glob("*.log"):
            for l in f.read_text(errors="replace").splitlines():
                if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)|Uncaught", l): bad.append("log"); print("  LOG", l)
        shutil.rmtree(TMP, ignore_errors=True)
    print(f"NG {len(bad)} / {n}" if bad else f"OK {n}"); sys.exit(bool(bad))
