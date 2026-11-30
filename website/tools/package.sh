#!/usr/bin/env bash
# Build the two upload files for a real WordPress host:
#   dist/jtcollective-theme.zip       -> Appearance → Themes → Add New → Upload Theme
#   dist/jtc-site-importer.zip        -> Plugins → Add New → Upload Plugin
set -euo pipefail
cd "$(dirname "$0")/.."
rm -rf dist && mkdir -p dist/build/jtc-site-importer/{tools,import,inventory}
python3 tools/build_import.py
(cd wp-content/themes && zip -qr ../../dist/jtcollective-theme.zip jtcollective -x '*.DS_Store')
cp importer/jtc-site-importer.php dist/build/jtc-site-importer/
cp tools/import.php tools/localize_images.php dist/build/jtc-site-importer/tools/
cp import/content.json dist/build/jtc-site-importer/import/
cp inventory/images.csv dist/build/jtc-site-importer/inventory/
(cd dist/build && zip -qr ../jtc-site-importer.zip jtc-site-importer)
rm -rf dist/build
ls -la dist
