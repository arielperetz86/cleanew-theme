#!/bin/sh
set -e
cd "$(dirname "$0")/.."
python3 tools/build_css.py
mkdir -p dist
rm -f dist/cleanew.zip
zip -qr dist/cleanew.zip cleanew -x 'cleanew/assets/src/*' -x '*/.DS_Store'
ls -la dist/cleanew.zip
