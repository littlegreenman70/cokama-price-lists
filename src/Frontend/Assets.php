<?php
/**
 * Front-end assets, only on pages that show a list.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Frontend;

/**
 * One small stylesheet. No front-end script.
 */
final class Assets {

	/**
	 * Style handle.
	 *
	 * @var string
	 */
	const STYLE = 'cokama-pl-frontend';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'front' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor' ) );
	}

	/**
	 * Register the style.
	 *
	 * @return void
	 */
	public function front() {
		wp_register_style( self::STYLE, COKAMA_PL_URL . 'assets/css/frontend.css', array(), COKAMA_PL_VERSION );
	}

	/**
	 * Block editor preview.
	 *
	 * @return void
	 */
	public function editor() {
		wp_enqueue_style( self::STYLE, COKAMA_PL_URL . 'assets/css/frontend.css', array(), COKAMA_PL_VERSION );
	}

	/**
	 * Load the stylesheet for a rendered list.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! wp_style_is( self::STYLE, 'registered' ) ) {
			wp_register_style( self::STYLE, COKAMA_PL_URL . 'assets/css/frontend.css', array(), COKAMA_PL_VERSION );
		}
		wp_enqueue_style( self::STYLE );
	}
}
