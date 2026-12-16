#!/usr/bin/env bash
#
# Build the wordpress.org zip for Cokama Price Lists.
#
# Usage: bin/build-zip.sh
# Output: ~/Downloads/cokama-price-lists.zip

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SLUG="cokama-price-lists"
OUT="${HOME}/Downloads/${SLUG}.zip"
TMP="$(mktemp -d)"
trap 'rm -rf "${TMP}"' EXIT

cd "${ROOT}"

if [[ ! -f vendor-prefixed/autoload.php ]]; then
	echo "vendor-prefixed/autoload.php is missing. Run composer install first." >&2
	exit 1
fi

STAGE="${TMP}/${SLUG}"
mkdir -p "${STAGE}"

FILES=(
	"${SLUG}.php"
	uninstall.php
	readme.txt
	LICENSE
	assets
	block
	src
	languages
	vendor-prefixed
)

for item in "${FILES[@]}"; do
	if [[ ! -e "${item}" ]]; then
		echo "Missing required file: ${item}" >&2
		exit 1
	fi
	cp -R "${item}" "${STAGE}/"
done

find "${STAGE}" -name '.DS_Store' -delete
find "${STAGE}" -name '*.map' -delete
find "${STAGE}" -name '.git*' -delete

find "${STAGE}/vendor-prefixed" -name '*.md' ! -iname '*license*' -delete
find "${STAGE}/vendor-prefixed" -type d -name '.*' -exec rm -rf {} +
find "${STAGE}/vendor-prefixed" -name '.*' -type f -delete
find "${STAGE}/vendor-prefixed" -name 'phpunit.xml*' -delete
find "${STAGE}/vendor-prefixed" -type d -name '.github' -exec rm -rf {} +
find "${STAGE}/vendor-prefixed" -type d -name 'tests' -exec rm -rf {} +
find "${STAGE}/vendor-prefixed" -type d -name 'test' -exec rm -rf {} +
find "${STAGE}/vendor-prefixed" -type d -name 'PHPUnit' -exec rm -rf {} +
find "${STAGE}/vendor-prefixed" -type d -name 'docs' -exec rm -rf {} +
find "${STAGE}/vendor-prefixed" -type d -name 'examples' -exec rm -rf {} +
find "${STAGE}/vendor-prefixed" -name '*.dist' -delete
find "${STAGE}/vendor-prefixed" -name '.php-cs-fixer*' -delete
find "${STAGE}/vendor-prefixed" -name 'phpstan*' -delete
find "${STAGE}/vendor-prefixed" -name 'psalm*' -delete

if [[ -n "$(find "${STAGE}" -iname '*phpspreadsheet*')" ]]; then
	echo "PhpSpreadsheet must not ship in the free Price Lists zip." >&2
	exit 1
fi

bash "${ROOT}/bin/strip-dev-files.sh" "${STAGE}"

php "${ROOT}/bin/check-prefixed-namespace.php" "${STAGE}/vendor-prefixed" 'Cokama\PriceLists\Vendor' 'Cokama_PriceLists_Vendor_' >&2

rm -f "${OUT}"
find "${TMP}" -exec touch -t 202001010000 {} +

( cd "${TMP}" && zip -qrX "${OUT}" "${SLUG}" )

SIZE="$(du -h "${OUT}" | cut -f1)"
BYTES="$(stat -f%z "${OUT}")"
SHA="$(shasum -a 256 "${OUT}" | awk '{print $1}')"

echo "Built ${OUT}"
echo "Size: ${SIZE} (${BYTES} bytes)"
echo "SHA-256: ${SHA}"
