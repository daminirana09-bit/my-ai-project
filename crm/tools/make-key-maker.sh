#!/usr/bin/env bash
# Builds the private Solvix Key Maker (one HTML file) from the template, the tweetnacl script and
# Solvix's signing keypair. The output holds the SECRET key: never commit it, never upload it.
# usage: make-key-maker.sh secret.b64 public.b64 nacl-fast.min.js out.html
set -euo pipefail
python3 - "$@" <<'PY'
import sys, pathlib
secret, public, nacl, out = sys.argv[1:5]
tpl = pathlib.Path('tools/key-maker.template.html').read_text()
tpl = tpl.replace('__NACL__', pathlib.Path(nacl).read_text()).replace('__SECRET__', pathlib.Path(secret).read_text().strip()).replace('__PUBLIC__', pathlib.Path(public).read_text().strip())
pathlib.Path(out).write_text(tpl)
PY
chmod 600 "$4"
echo "Built $4"
