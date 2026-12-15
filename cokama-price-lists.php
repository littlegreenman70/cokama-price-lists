<?php
/**
 * Plugin Name: Cokama Price Lists
 * Plugin URI: https://cokama.com/plugins/cokama-price-lists/
 * Description: Menus and price lists for cafés, restaurants, trades, halls and small suppliers.
 * Version: 1.2.22
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: iWorks Ireland
 * Author URI: https://cokama.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cokama-price-lists
 * Domain Path: /languages
 *
 * @package Cokama\PriceLists
 */

defined( 'ABSPATH' ) || exit;

define( 'COKAMA_PL_VERSION', '1.2.22' );
define( 'COKAMA_PL_FILE', __FILE__ );
define( 'COKAMA_PL_DIR', plugin_dir_path( __FILE__ ) );
define( 'COKAMA_PL_URL', plugin_dir_url( __FILE__ ) );
define( 'COKAMA_PL_SLUG', 'cokama-price-lists' );
define( 'COKAMA_PL_PREFIX', 'cokama_pl_' );

$cokama_pl_autoload = COKAMA_PL_DIR . 'vendor-prefixed/autoload.php';
if ( is_readable( $cokama_pl_autoload ) ) {
	require_once $cokama_pl_autoload;
	require_once COKAMA_PL_DIR . 'src/Support/Autoload.php';
	Cokama\PriceLists\Support\Autoload::register();
} else {
	require_once COKAMA_PL_DIR . 'vendor/autoload.php';
}

register_activation_hook( __FILE__, array( 'Cokama\\PriceLists\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Cokama\\PriceLists\\Plugin', 'deactivate' ) );

add_action( 'init', array( 'Cokama\\PriceLists\\Plugin', 'boot' ), -1 );
