<?php
/**
 * Elementor integration.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Elementor;

use Cokama\PriceLists\Frontend\Assets;

/**
 * Registers the widget only when Elementor is loaded.
 */
final class Elementor {

	/**
	 * Kept so the plugin bootstrap can pass the shared renderer.
	 *
	 * @param mixed $renderer Unused. The widget builds its own renderer.
	 */
	public function __construct( $renderer = null ) {
		unset( $renderer );
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'elementor/widgets/register', array( $this, 'register' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'category' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'preview_styles' ) );
	}

	/**
	 * Load the front-end stylesheet inside the Elementor preview iframe.
	 *
	 * @return void
	 */
	public function preview_styles() {
		Assets::enqueue();
	}

	/**
	 * Category.
	 *
	 * @param object $manager Manager.
	 * @return void
	 */
	public function category( $manager ) {
		if ( is_object( $manager ) && method_exists( $manager, 'add_category' ) ) {
			$manager->add_category(
				'cokama',
				array(
					'title' => __( 'Cokama', 'cokama-price-lists' ),
					'icon'  => 'fa fa-cutlery',
				)
			);
		}
	}

	/**
	 * Register widget.
	 *
	 * @param object $widgets Widgets manager.
	 * @return void
	 */
	public function register( $widgets ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $widgets ) || ! method_exists( $widgets, 'register' ) ) {
			return;
		}

		$widgets->register( new Widget() );
	}
}
