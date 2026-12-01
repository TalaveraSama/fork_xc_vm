#!/bin/sh
#
# Build an installable module archive for the Yaxun admin panel.
#
#   Modules → Upload module → pick the .zip
#
# The panel's ModuleManager::uploadAndInstall() extracts the archive, reads
# `name` and `hash_id` from module.json, places the files under
# Modules/{name}_{hash_id:0:5}/, applies database.sql and runs install().
# Nothing here talks to the marketplace, so the archive installs offline on
# any Yaxun >= 2.3 regardless of how the panel itself was deployed.
#
# Usage:  sh package.sh [output-directory]      (default: ./dist)

set -e

MODULE_DIR=$(cd "$(dirname "$0")" && pwd)
MODULE_NAME=$(sed -n 's/.*"name"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' "$MODULE_DIR/module.json" | head -1)
VERSION=$(sed -n 's/.*"version"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' "$MODULE_DIR/module.json" | head -1)

if [ -z "$MODULE_NAME" ] || [ -z "$VERSION" ]; then
  echo "package.sh: cannot read name/version from module.json" >&2
  exit 1
fi

OUT_DIR=${1:-$MODULE_DIR/dist}
mkdir -p "$OUT_DIR"
OUT_DIR=$(cd "$OUT_DIR" && pwd)
ARCHIVE="$OUT_DIR/${MODULE_NAME}_${VERSION}.zip"

# Staging copy so the archive contains a single clean `flussonic/` directory.
STAGE=$(mktemp -d)
trap 'rm -rf "$STAGE"' EXIT
mkdir -p "$STAGE/$MODULE_NAME"

# Everything the panel needs at runtime. `dev/` (the offline preview harness),
# build output and VCS noise are deliberately left out.
tar -c -C "$MODULE_DIR" \
  --exclude='dev' \
  --exclude='dist' \
  --exclude='.git*' \
  --exclude='package.sh' \
  --exclude='*.zip' \
  . | tar -x -C "$STAGE/$MODULE_NAME"

rm -f "$ARCHIVE"
if command -v zip >/dev/null 2>&1; then
  (cd "$STAGE" && zip -q -r -X "$ARCHIVE" "$MODULE_NAME")
else
  python3 - "$STAGE" "$MODULE_NAME" "$ARCHIVE" <<'PY'
import os, sys, zipfile
stage, name, out = sys.argv[1], sys.argv[2], sys.argv[3]
base = os.path.join(stage, name)
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as zf:
    for root, dirs, files in os.walk(base):
        dirs.sort()
        for fn in sorted(files):
            full = os.path.join(root, fn)
            rel = os.path.relpath(full, stage).replace(os.sep, "/")
            zf.write(full, rel)
PY
fi

echo "$ARCHIVE"
if command -v unzip >/dev/null 2>&1; then
  unzip -l "$ARCHIVE" | tail -1
fi
