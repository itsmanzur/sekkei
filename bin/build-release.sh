#!/usr/bin/env bash
# Build a clean Sekkei release: dist/sekkei/ (copy into SVN trunk) and dist/sekkei-<version>.zip.
# Uses an allowlist, so roadmap/notes files, package.json, bin/ and source maps never ship.
# Usage (Git Bash, from the plugin folder):  bash bin/build-release.sh
set -euo pipefail

cd "$(dirname "$0")/.."
ROOT="$(pwd)"

VERSION="$(grep -m1 -E '^[[:space:]]*\*[[:space:]]*Version:' sekkei.php | sed -E 's/.*Version:[[:space:]]*//' | tr -d '\r')"
CONST="$(grep -m1 "ITSPC_VERSION'," sekkei.php | sed -E "s/.*'ITSPC_VERSION', '([^']+)'.*/\1/")"
STABLE="$(grep -m1 '^Stable tag:' readme.txt | sed -E 's/Stable tag:[[:space:]]*//' | tr -d '\r')"

if [ "$VERSION" != "$CONST" ] || [ "$VERSION" != "$STABLE" ]; then
  echo "Version mismatch: header=$VERSION constant=$CONST stable=$STABLE" >&2
  exit 1
fi
if ! grep -q "^= $VERSION =" readme.txt; then
  echo "readme.txt has no changelog entry for $VERSION" >&2
  exit 1
fi

# Rebuild minified assets when Node is available.
if command -v npx >/dev/null 2>&1; then
  for f in itspc-tool itspc-editor itspc-admin itspc-gutenberg; do
    npx -y terser "assets/js/$f.js" -o "assets/js/$f.min.js" --compress --mangle
  done
else
  echo "npx not found: using existing .min files" >&2
fi

# Optional PHP lint.
PHP_BIN="$(command -v php || true)"
if [ -n "$PHP_BIN" ]; then
  for f in sekkei.php uninstall.php includes/*.php; do "$PHP_BIN" -l "$f" >/dev/null; done
  echo "PHP lint OK"
fi

DIST="$ROOT/dist"
OUT="$DIST/sekkei"
rm -rf "$OUT" "$DIST/sekkei-$VERSION.zip"
mkdir -p "$OUT"

cp sekkei.php uninstall.php readme.txt "$OUT/"
cp -r includes languages assets "$OUT/"
find "$OUT" -name '*.map' -delete

# Windows bsdtar writes a standard zip with forward-slash paths.
( cd "$DIST" && tar -a -cf "sekkei-$VERSION.zip" sekkei )

echo "Built $DIST/sekkei-$VERSION.zip"
echo "Files: $(find "$OUT" -type f | wc -l)"
