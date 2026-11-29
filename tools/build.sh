#!/usr/bin/env bash
# Builds ilux-invoice.zip and publishes it as a GitHub release.
# Called by .github/workflows/release.yml; can also be run locally with GH_TOKEN set.
set -euo pipefail

LIVE_PLUGIN="${LIVE_PLUGIN:-https://daryasmart.com/wp-content/plugins/ilux-invoice}"

# ---------------------------------------------------------------- version
VERSION=$(grep -m1 '^ \* Version:' ilux-invoice.php | sed 's/.*Version:[[:space:]]*//' | tr -d ' \r')
if [ -z "${VERSION}" ]; then
  echo "::error::cannot read Version from ilux-invoice.php"
  exit 1
fi
echo "plugin version: ${VERSION}"
if [ -n "${GITHUB_OUTPUT:-}" ]; then
  echo "version=${VERSION}" >> "$GITHUB_OUTPUT"
fi

# ---------------------------------------------------------------- app/app.html
if [ ! -s app/app.html ]; then
  echo "app/app.html missing, fetching from ${LIVE_PLUGIN}"
  mkdir -p app
  curl -fsSL --retry 3 --retry-delay 2 "${LIVE_PLUGIN}/app/app.html" -o app/app.html
fi
SIZE=$(wc -c < app/app.html | tr -d ' ')
echo "app/app.html: ${SIZE} bytes"
if [ "${SIZE}" -lt 300000 ]; then
  echo "::error::app/app.html is incomplete (${SIZE} bytes)"
  exit 1
fi
if ! grep -qi '</html>' app/app.html; then
  echo "::error::app/app.html has no closing </html>"
  exit 1
fi

# ---------------------------------------------------------------- data/seed.php
if [ ! -s data/seed.php ]; then
  mkdir -p data
  if curl -fsSL --retry 2 "${LIVE_PLUGIN}/data/seed.php" -o data/seed.php 2>/dev/null && grep -q 'ILUX_SEED_JSON' data/seed.php; then
    echo "data/seed.php fetched from the live site"
  else
    echo "::warning::data/seed.php is not public; shipping an empty placeholder"
    printf '%s\n' '<?php' "defined( 'ABSPATH' ) || exit;" "return '{\"app\":\"ilux-invoice\",\"version\":1,\"catalog\":[],\"invoices\":[],\"counter\":{\"next\":2048}}';" > data/seed.php
  fi
fi

# ---------------------------------------------------------------- sanity
for f in ilux-invoice.php readme.txt uninstall.php \
         includes/class-ilux-app.php includes/class-ilux-store.php \
         includes/class-ilux-page.php includes/class-ilux-rest.php \
         includes/class-ilux-admin.php includes/class-ilux-updater.php \
         includes/patches/ilux-app-1.4.0-a.php includes/patches/ilux-app-1.4.0-b.php \
         includes/patches/ilux-app-1.4.0-c.php includes/patches/ilux-app-1.4.0-d.php; do
  if [ ! -s "$f" ]; then
    echo "::error::missing file: $f"
    exit 1
  fi
done

# ---------------------------------------------------------------- package
rm -rf build
mkdir -p build/ilux-invoice
rsync -a \
  --exclude '.git' \
  --exclude '.github' \
  --exclude 'build' \
  --exclude 'tools' \
  --exclude '.gitignore' \
  --exclude '*.zip' \
  --exclude '*.ps1' \
  --exclude 'README.md' \
  --exclude 'MANIFEST.txt' \
  --exclude 'BUILD.md' \
  ./ build/ilux-invoice/
rm -f ilux-invoice.zip
( cd build && zip -qr ../ilux-invoice.zip ilux-invoice )
echo "package: $(wc -c < ilux-invoice.zip | tr -d ' ') bytes"
unzip -l ilux-invoice.zip | tail -n 5

# ---------------------------------------------------------------- release
if [ -n "${GH_TOKEN:-}" ]; then
  TAG="v${VERSION}"
  if gh release view "$TAG" >/dev/null 2>&1; then
    echo "release ${TAG} exists, uploading asset"
    gh release upload "$TAG" ilux-invoice.zip --clobber
  else
    gh release create "$TAG" ilux-invoice.zip \
      --title "iLUX Invoice ${VERSION}" \
      --generate-notes
  fi
  echo "published ${TAG}"
else
  echo "GH_TOKEN is not set: package built only"
fi
