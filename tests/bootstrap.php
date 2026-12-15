<?php
/**
 * PHPUnit bootstrap for unit and integration runs.
 *
 * @package Cokama\PriceLists\Tests
 */

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';

$cokama_pl_suite = getenv( 'COKAMA_PL_TESTSUITE' );
if ( ! $cokama_pl_suite ) {
	$cokama_pl_suite = 'unit';
}

if ( 'integration' !== $cokama_pl_suite ) {
	defined( 'ABSPATH' ) || define( 'ABSPATH', dirname( __DIR__ ) . '/tests/wordpress/wordpress/' );
	define( 'COKAMA_PL_VERSION', '1.2.22' );
	define( 'COKAMA_PL_FILE', dirname( __DIR__ ) . '/cokama-price-lists.php' );
	define( 'COKAMA_PL_DIR', dirname( __DIR__ ) . '/' );
	define( 'COKAMA_PL_URL', 'https://example.test/wp-content/plugins/cokama-price-lists/' );
	define( 'COKAMA_PL_SLUG', 'cokama-price-lists' );
	define( 'COKAMA_PL_PREFIX', 'cokama_pl_' );
}

if ( 'integration' === $cokama_pl_suite ) {
	$cokama_pl_wp_tests = getenv( 'WP_TESTS_DIR' );
	if ( ! $cokama_pl_wp_tests ) {
		$cokama_pl_wp_tests = dirname( __DIR__ ) . '/tests/wordpress/wordpress-tests-lib';
	}
	if ( ! is_readable( $cokama_pl_wp_tests . '/includes/functions.php' ) ) {
		fwrite( STDERR, "WP test suite not found at {$cokama_pl_wp_tests}.\n" );
		exit( 1 );
	}

	if ( ! defined( 'DOING_AJAX' ) ) {
		define( 'DOING_AJAX', true );
	}

	require_once $cokama_pl_wp_tests . '/includes/functions.php';

	tests_add_filter(
		'muplugins_loaded',
		static function () {
			require_once dirname( __DIR__ ) . '/cokama-price-lists.php';
		}
	);

	require_once $cokama_pl_wp_tests . '/includes/bootstrap.php';
}
