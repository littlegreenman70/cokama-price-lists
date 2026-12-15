#!/usr/bin/env bash
# PHP code passed to wp eval is intentionally single-quoted.
# shellcheck disable=SC2016
#
# Docker smoke test for Cokama Price Lists.
#
# Usage: bin/smoke-test.sh <php-version>   e.g. bin/smoke-test.sh 7.4
#        bin/smoke-test.sh --local         run against www.cokama.new with WP-CLI
#
# Starts WordPress + MySQL, activates this plugin alongside Elementor and
# Cokama Spreadsheet Tables, creates the demo lists, renders a shortcode,
# checks the debug log, then uninstalls with data removal enabled. Local mode
# runs the same render checks against www.cokama.new with throwaway lists.
#
# Options:
#   COKAMA_PL_SMOKE_EXTRA  tar.gz of extra plugins, or one plugin folder.
#   COKAMA_PL_SMOKE_CORE   WordPress core folder mounted over /usr/src/wordpress.
#   COKAMA_PL_SMOKE_PORT   Host port for the test site (default 8898).
#
# Docker is required. Nothing is written outside the containers.

set -euo pipefail

LOCAL=0
if [ "${1:-}" = "--local" ]; then
	LOCAL=1
	VERSION="local"
	SITE="${COKAMA_SMOKE_SITE:-/opt/homebrew/var/www/www.cokama.new}"
else
	VERSION="${1:?Usage: bin/smoke-test.sh <--local|php-version>}"
fi
ROOT="${COKAMA_PL_SMOKE_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
KEY="${VERSION//./}"
DB="cokama-pl-smoke-db-${KEY}"
WEB="cokama-pl-smoke-web-${KEY}"
NET="cokama-pl-smoke-net-${KEY}"
PORT="${COKAMA_PL_SMOKE_PORT:-8898}"
PLUGIN="cokama-price-lists"
DEBUG_OFFSET=0
if [ "${LOCAL}" = "1" ]; then
	WP_PATH="${SITE}"
	if [ -f "${WP_PATH}/wp-content/debug.log" ]; then
		DEBUG_OFFSET="$(wc -c < "${WP_PATH}/wp-content/debug.log" | tr -d ' ')"
	fi
else
	WP_PATH="/var/www/html"
fi

cleanup() {
	if [ "${LOCAL}" = "1" ]; then
		wp_cli eval --allow-root '
			$ids = get_option( "cokama_pl_smoke_ids", array() );
			if ( is_array( $ids ) ) {
				$lists = new Cokama\PriceLists\Storage\Lists();
				foreach ( $ids as $id ) {
					$lists->delete( (int) $id );
				}
			}
			delete_option( "cokama_pl_smoke_ids" );
		' >/dev/null 2>&1 || true
		return
	fi
	docker rm -f "${WEB}" >/dev/null 2>&1 || true
	docker rm -f "${DB}" >/dev/null 2>&1 || true
	docker network rm "${NET}" >/dev/null 2>&1 || true
}
if [ "${LOCAL}" = "1" ]; then
	wp_cli() {
		php -d memory_limit=512M /opt/homebrew/bin/wp --path="${SITE}" "$@"
	}
	trap cleanup EXIT
	echo "== local: using ${SITE} =="
else
trap cleanup EXIT

echo "== PHP ${VERSION}: starting MySQL and WordPress =="
docker network create "${NET}" >/dev/null
docker run -d --name "${DB}" --network "${NET}" \
	-e MYSQL_ROOT_PASSWORD=root \
	-e MYSQL_DATABASE=wordpress \
	mysql:8.0 >/dev/null

MYSQL_WAIT=0
until docker exec "${DB}" mysql -uroot -proot -h127.0.0.1 -e 'SELECT 1' >/dev/null 2>&1; do
	MYSQL_WAIT=$((MYSQL_WAIT + 2))
	if [ "${MYSQL_WAIT}" -ge 120 ]; then
		echo "FAIL: MySQL did not accept queries within 120 seconds" >&2
		exit 1
	fi
	sleep 2
done

docker run -d --name "${WEB}" --network "${NET}" -p "${PORT}:80" \
	-e WORDPRESS_DB_HOST="${DB}" \
	-e WORDPRESS_DB_USER=root \
	-e WORDPRESS_DB_PASSWORD=root \
	-e WORDPRESS_DB_NAME=wordpress \
	-e WORDPRESS_DEBUG=1 \
	${COKAMA_PL_SMOKE_CORE:+-v "${COKAMA_PL_SMOKE_CORE}:/usr/src/wordpress:ro"} \
	"wordpress:php${VERSION}-apache" >/dev/null

for _ in $(seq 1 90); do
	if docker exec "${WEB}" test -f "${WP_PATH}/wp-config.php"; then
		break
	fi
	sleep 2
done

echo "== PHP ${VERSION}: installing WordPress =="
wp_cli() {
	docker run --rm --user root --volumes-from "${WEB}" --network "${NET}" \
		-e WORDPRESS_DB_HOST="${DB}" -e WORDPRESS_DB_USER=root -e WORDPRESS_DB_PASSWORD=root -e WORDPRESS_DB_NAME=wordpress \
		--entrypoint wp "wordpress:cli-php${VERSION}" "$@"
}

wp_cli core install --allow-root --url="http://localhost:${PORT}" \
	--title="Cokama PL smoke ${VERSION}" \
	--admin_user=admin --admin_password=admin --admin_email=smoke@example.test \
	--skip-email >/dev/null

wp_cli config set WP_DEBUG true --raw --allow-root >/dev/null
wp_cli config set WP_DEBUG_LOG true --raw --allow-root >/dev/null

echo "== PHP ${VERSION}: copying this plugin =="
docker exec "${WEB}" mkdir -p "${WP_PATH}/wp-content/plugins/${PLUGIN}"
tar -C "${ROOT}" \
	--exclude='.git' \
	--exclude='node_modules' \
	--exclude='vendor' \
	--exclude='test-results' \
	--exclude='tests/wordpress' \
	--exclude='tests/e2e/.auth' \
	-cf - . | docker exec -i "${WEB}" tar -xf - -C "${WP_PATH}/wp-content/plugins/${PLUGIN}"

echo "== PHP ${VERSION}: activating alongside Elementor and Cokama Spreadsheet Tables =="
if [ -n "${COKAMA_PL_SMOKE_EXTRA:-}" ]; then
	if [ -d "${COKAMA_PL_SMOKE_EXTRA}" ]; then
		EXTRA_NAME="$(basename "${COKAMA_PL_SMOKE_EXTRA}")"
		docker exec "${WEB}" mkdir -p "${WP_PATH}/wp-content/plugins/${EXTRA_NAME}"
		tar -C "${COKAMA_PL_SMOKE_EXTRA}" \
			--exclude='.git' --exclude='node_modules' --exclude='vendor' \
			--exclude='test-results' --exclude='tests/wordpress' \
			-cf - . | docker exec -i "${WEB}" tar -xf - -C "${WP_PATH}/wp-content/plugins/${EXTRA_NAME}"
	else
		docker exec -i "${WEB}" tar -xzf - -C "${WP_PATH}/wp-content/plugins" < "${COKAMA_PL_SMOKE_EXTRA}"
	fi
	wp_cli plugin activate --all --allow-root
elif [ -d "${ROOT}/../cokama-spreadsheet-tables" ]; then
	SIBLING="$(cd "${ROOT}/../cokama-spreadsheet-tables" && pwd)"
	docker exec "${WEB}" mkdir -p "${WP_PATH}/wp-content/plugins/cokama-spreadsheet-tables"
	tar -C "${SIBLING}" \
		--exclude='.git' --exclude='node_modules' --exclude='vendor' \
		--exclude='test-results' --exclude='tests/wordpress' \
		-cf - . | docker exec -i "${WEB}" tar -xf - -C "${WP_PATH}/wp-content/plugins/cokama-spreadsheet-tables"
	wp_cli plugin install elementor --activate --allow-root >/dev/null
	wp_cli plugin activate cokama-spreadsheet-tables --allow-root
else
	wp_cli plugin install elementor cokama-spreadsheet-tables --activate --allow-root >/dev/null
fi
wp_cli plugin activate "${PLUGIN}" --allow-root
fi

echo "== PHP ${VERSION}: creating the demo lists and rendering a shortcode =="
if [ "${LOCAL}" = "1" ]; then
	wp_cli eval --allow-root '
		$lists = new Cokama\PriceLists\Storage\Lists();
		$cafe = Cokama\PriceLists\Support\Schema::blank();
		$cafe["layout"] = "menu";
		$cafe["sections"] = array(
			array(
				"title" => "Breakfast",
				"items" => array(
					array(
						"name" => "Porridge with berries",
						"description" => "Oats, milk and seasonal berries.",
						"price" => 4.5,
						"tags" => array( "vegetarian" ),
						"allergens" => array( 7 ),
					),
				),
			),
		);
		$hall = Cokama\PriceLists\Support\Schema::blank();
		$hall["layout"] = "cards";
		$hall["sections"] = array(
			array(
				"title" => "Rooms",
				"items" => array(
					array(
						"name" => "Main hall",
						"description" => "Large hall with stage.",
						"price" => 120,
					),
				),
			),
		);
		$cafe_id = $lists->create( "Smoke café menu " . time(), $cafe );
		$hall_id = $lists->create( "Smoke room hire " . time(), $hall );
		update_option( "cokama_pl_smoke_ids", array( (int) $cafe_id, (int) $hall_id ) );
	' >/dev/null
	CAFE="$(wp_cli eval --allow-root 'echo (int) ( get_option("cokama_pl_smoke_ids", array() )[0] ?? 0 );')"
	HALL="$(wp_cli eval --allow-root 'echo (int) ( get_option("cokama_pl_smoke_ids", array() )[1] ?? 0 );')"
else
	wp_cli cokama-pl demo --allow-root
	CAFE="$(wp_cli eval --allow-root 'echo (int) ( new Cokama\PriceLists\Storage\Lists() )->find_by_title("Harbour Café menu");')"
	HALL="$(wp_cli eval --allow-root 'echo (int) ( new Cokama\PriceLists\Storage\Lists() )->find_by_title("Room hire");')"
fi

RENDER="$(wp_cli eval --allow-root "echo do_shortcode('[cokama_price_list id=\"${CAFE}\" layout=\"menu\"]');")"
grep -q 'class="cokama-pl' <<<"${RENDER}" || { echo "FAIL: the café menu did not render" >&2; exit 1; }
grep -q 'cokama-pl--layout-menu' <<<"${RENDER}" || { echo "FAIL: the Menu layout was ignored" >&2; exit 1; }
grep -q 'Porridge with berries' <<<"${RENDER}" || { echo "FAIL: a café item was not rendered" >&2; exit 1; }
grep -q '<data value=' <<<"${RENDER}" || { echo "FAIL: a price was not rendered" >&2; exit 1; }
grep -q 'aria-hidden="true"' <<<"${RENDER}" || { echo "FAIL: the dotted leader was not marked decorative" >&2; exit 1; }
if grep -q '<script' <<<"${RENDER}"; then
	echo "FAIL: the free plugin printed front-end JavaScript" >&2
	exit 1
fi

CARDS="$(wp_cli eval --allow-root "echo do_shortcode('[cokama_price_list id=\"${HALL}\" layout=\"cards\"]');")"
grep -q 'cokama-pl--layout-cards' <<<"${CARDS}" || { echo "FAIL: the Cards layout was ignored" >&2; exit 1; }
grep -q 'Main hall' <<<"${CARDS}" || { echo "FAIL: the room-hire list did not render" >&2; exit 1; }

echo "== PHP ${VERSION}: checking debug.log =="
if [ "${LOCAL}" = "1" ]; then
	if [ -f "${WP_PATH}/wp-content/debug.log" ]; then
		NEW_LOG="$(tail -c +$((DEBUG_OFFSET + 1)) "${WP_PATH}/wp-content/debug.log" | grep -i cokama || true)"
		if [ -n "${NEW_LOG}" ]; then
			echo "FAIL: debug.log has lines from Cokama plugins" >&2
			echo "${NEW_LOG}" | tail -40 >&2
			exit 1
		fi
	fi
elif docker exec "${WEB}" sh -c "test -f ${WP_PATH}/wp-content/debug.log && grep -qi cokama ${WP_PATH}/wp-content/debug.log"; then
	echo "FAIL: debug.log has lines from Cokama plugins" >&2
	docker exec "${WEB}" grep -i cokama "${WP_PATH}/wp-content/debug.log" | tail -40 >&2
	exit 1
fi

if [ "${LOCAL}" = "1" ]; then
	echo "== local: skipping uninstall (shared site plugin stays active) =="
else
echo "== PHP ${VERSION}: uninstalling and checking data removal =="
wp_cli eval --allow-root '
	$settings = get_option("cokama_pl_settings", array());
	if ( ! is_array( $settings ) ) {
		$settings = array();
	}
	$settings["remove_on_uninstall"] = true;
	update_option("cokama_pl_settings", $settings);
'
UNINSTALL_LOG="$(wp_cli plugin uninstall "${PLUGIN}" --deactivate --allow-root 2>&1)" || {
	echo "${UNINSTALL_LOG}" >&2
	echo "FAIL: uninstall exited non-zero (possible fatal)" >&2
	exit 1
}
if grep -qi 'fatal error' <<<"${UNINSTALL_LOG}"; then
	echo "${UNINSTALL_LOG}" >&2
	echo "FAIL: uninstall printed a fatal error" >&2
	exit 1
fi

if wp_cli option get cokama_pl_settings --allow-root >/dev/null 2>&1; then
	echo "FAIL: settings option still exists after uninstall" >&2
	exit 1
fi
fi

echo "PASS: PHP ${VERSION} smoke test"
