#!/usr/bin/env bash
#
# Builds the installable plugin ZIP with rewuu-feedback-forms/ at its root,
# which is the folder name WordPress.org expects for this slug.

set -euo pipefail

cd "$(dirname "$0")/.."

VERSION="$(sed -n 's/^ \* Version:[[:space:]]*//p' rewuu-feedback-forms.php | head -1)"

if [[ -z "${VERSION}" ]]; then
  echo "Could not read the plugin version." >&2
  exit 1
fi

STAGE="dist/rewuu-feedback-forms"
ZIP="dist/rewuu-feedback-forms-${VERSION}.zip"

rm -rf dist
mkdir -p "${STAGE}"

rsync -a \
  --exclude '.git' \
  --exclude '.github' \
  --exclude '.gitignore' \
  --exclude '.distignore' \
  --exclude '.DS_Store' \
  --exclude 'bin' \
  --exclude 'dist' \
  --exclude 'README.md' \
  ./ "${STAGE}/"

(
  cd dist
  zip -qr "rewuu-feedback-forms-${VERSION}.zip" rewuu-feedback-forms
)

rm -rf "${STAGE}"

echo "Built ${ZIP}"
