<?php
/**
 * PHPStan bootstrap: the plugin's constants and the prefixed engine autoloader.
 *
 * @package Cokama\PriceLists
 */

defined( 'ABSPATH' ) || define( 'ABSPATH', __DIR__ . '/wordpress-stub/' );
define( 'COKAMA_PL_VERSION', '1.2.21' );
define( 'COKAMA_PL_FILE', dirname( __DIR__ ) . '/cokama-price-lists.php' );
define( 'COKAMA_PL_DIR', dirname( __DIR__ ) . '/' );
define( 'COKAMA_PL_URL', 'https://example.test/wp-content/plugins/cokama-price-lists/' );
define( 'COKAMA_PL_SLUG', 'cokama-price-lists' );
define( 'COKAMA_PL_PREFIX', 'cokama_pl_' );

require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';
require_once dirname( __DIR__ ) . '/src/Support/Autoload.php';

\Cokama\PriceLists\Support\Autoload::register();
