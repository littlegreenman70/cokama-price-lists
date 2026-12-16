<?php
/**
 * Fallback autoloader for the unprefixed source tree.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Support;

/**
 * PSR-4 loader for Cokama\PriceLists.
 */
final class Autoload {

	/**
	 * Register the loader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register(
			static function ( $class_name ) {
				$prefix = 'Cokama\\PriceLists\\';
				$length = strlen( $prefix );
				if ( 0 !== strncmp( $prefix, $class_name, $length ) ) {
					return;
				}

				$relative = substr( $class_name, $length );
				$file     = __DIR__ . '/../' . str_replace( '\\', '/', $relative ) . '.php';
				if ( is_readable( $file ) ) {
					require_once $file;
				}
			}
		);
	}
}
