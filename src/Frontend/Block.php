<?php
/**
 * The Cokama Price List block.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Frontend;

use Cokama\PriceLists\Storage\Lists;
use Cokama\PriceLists\Vendor\Cokama\Import\Theme\Theme;

/**
 * Server-side render with the same options as the shortcode.
 */
final class Block {

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Lists.
	 *
	 * @var Lists
	 */
	private $lists;

	/**
	 * Build the block.
	 *
	 * @param Renderer $renderer Renderer.
	 * @param Lists    $lists    Lists.
	 */
	public function __construct( Renderer $renderer, Lists $lists ) {
		$this->renderer = $renderer;
		$this->lists    = $lists;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register the block.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'register_block_type' ) || ! file_exists( COKAMA_PL_DIR . 'block/block.json' ) ) {
			return;
		}

		$choices = array();
		foreach ( $this->lists->all() as $post ) {
			$choices[] = array(
				'value' => (int) $post->ID,
				'label' => $post->post_title,
			);
		}

		wp_register_script(
			'cokama-pl-block',
			COKAMA_PL_URL . 'block/index.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-server-side-render' ),
			COKAMA_PL_VERSION,
			true
		);
		wp_localize_script(
			'cokama-pl-block',
			'cokamaPlBlock',
			array(
				'lists'  => $choices,
				'themes' => array_keys( Theme::themes() ),
			)
		);

		wp_set_script_translations( 'cokama-pl-block', 'cokama-price-lists', COKAMA_PL_DIR . 'languages' );

		register_block_type(
			COKAMA_PL_DIR . 'block',
			array( 'render_callback' => array( $this, 'render' ) )
		);
	}

	/**
	 * Server render.
	 *
	 * @param array<string,mixed> $attributes Attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		$id = isset( $attributes['listId'] ) ? (int) $attributes['listId'] : 0;

		return $this->renderer->render(
			$id,
			array(
				'layout'      => isset( $attributes['layout'] ) ? (string) $attributes['layout'] : '',
				'theme'       => isset( $attributes['theme'] ) ? (string) $attributes['theme'] : '',
				'columns'     => isset( $attributes['columns'] ) ? (string) $attributes['columns'] : '',
				'section'     => isset( $attributes['section'] ) ? (string) $attributes['section'] : '',
				'show_legend' => isset( $attributes['showLegend'] ) ? (string) $attributes['showLegend'] : '',
			)
		);
	}
}
