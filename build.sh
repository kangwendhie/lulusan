#!/usr/bin/env bash
# Membuat paket instalasi .zip siap unggah ke aaPanel.
# Pemakaian: bash build.sh   -> dist/pengumuman-kelulusan-v<versi>.zip
set -euo pipefail
cd "$(dirname "$0")"
VERSION=$(sed -n "s/.*define('APP_VERSION', '\([^']*\)').*/\1/p" app/bootstrap.php)
OUT_DIR="$(pwd)/dist"
OUT="$OUT_DIR/pengumuman-kelulusan-v$VERSION.zip"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

mkdir -p "$OUT_DIR" "$TMP/pkg"
# salin file aplikasi saja (tanpa data, sesi, unggahan, atau skrip build)
cp -r .htaccess index.php api.php skl.php install.php README.md admin app assets "$TMP/pkg/"
mkdir -p "$TMP/pkg/storage" "$TMP/pkg/uploads"
cp storage/.htaccess storage/index.html "$TMP/pkg/storage/"
cp uploads/.htaccess uploads/index.html "$TMP/pkg/uploads/"

find "$TMP/pkg" -type d -exec chmod 755 {} +
find "$TMP/pkg" -type f -exec chmod 644 {} +
rm -f "$OUT"
(cd "$TMP/pkg" && zip -qr -X "$OUT" .)
echo "Paket dibuat: $OUT"
unzip -l "$OUT" | tail -1
