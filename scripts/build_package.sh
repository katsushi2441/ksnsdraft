#!/usr/bin/env bash
# 配布用の zip を作る。鍵・データ・デモの設定は入れない。
set -euo pipefail
cd "$(dirname "$0")/.."
out=outputs/kurage-snsdraft.zip; tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT; d="$tmp/kurage-snsdraft"; mkdir -p "$d/public" "$d/docs" "$d/tests" "$d/demo"
cp public/*.php public/ksnsdraft_config.php.example public/ksnsdraft-mascot.png public/.htaccess "$d/public/"; rm -f "$d/public/ksnsdraft_config.php"
cp README.md LICENSE "$d/"; cp docs/*.md "$d/docs/"; cp tests/*.php tests/*.py "$d/tests/"; cp -r demo/. "$d/demo/"
if find "$d" \( -name '*.sqlite*' -o -name 'ksnsdraft_data' -o -name '.env*' -o -name '__pycache__' \) | grep -q . || [ -e "$d/public/ksnsdraft_config.php" ]; then echo "設定かデータが混ざった。止める" >&2; exit 1; fi
if grep -rqE "sk-[A-Za-z0-9]{20}|/home/[a-z]+/|192\.168\.|RELAY_" "$d"; then echo "鍵か社内の場所らしい文字がある。止める" >&2; exit 1; fi
rm -f "$out"; (cd "$tmp" && zip -qrX - kurage-snsdraft) > "$out"; unzip -l "$out"
