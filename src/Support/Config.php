<?php
/**
 * Plugin options, tags and allergens.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Support;

/**
 * Settings live in one option. Each price list is a private post.
 */
final class Config {

	/**
	 * Settings option.
	 *
	 * @var string
	 */
	const OPTION = 'cokama_pl_settings';

	/**
	 * Post type.
	 *
	 * @var string
	 */
	const POST_TYPE = 'cokama_price_list';

	/**
	 * List data meta key.
	 *
	 * @var string
	 */
	const META = '_cokama_pl_data';

	/**
	 * Undo transient.
	 *
	 * @var string
	 */
	const UNDO = 'cokama_pl_undo';

	/**
	 * Capability needed to manage price lists.
	 *
	 * @return string
	 */
	public static function capability() {
		$capability = (string) apply_filters( 'cokama_pl_capability', 'manage_options' );

		return '' === $capability ? 'manage_options' : $capability;
	}

	/**
	 * Defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'currency_symbol'     => '',
			'currency_position'   => '',
			'currency_decimals'   => '',
			'currency_thousands'  => '',
			'currency_decimal'    => '',
			'remove_on_uninstall' => false,
		);
	}

	/**
	 * Saved settings merged over defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Built-in tags.
	 *
	 * @return array<string,string>
	 */
	public static function tags() {
		return array(
			'vegan'       => __( 'Vegan', 'cokama-price-lists' ),
			'vegetarian'  => __( 'Vegetarian', 'cokama-price-lists' ),
			'gluten_free' => __( 'Gluten free', 'cokama-price-lists' ),
			'dairy_free'  => __( 'Dairy free', 'cokama-price-lists' ),
			'spicy'       => __( 'Spicy', 'cokama-price-lists' ),
			'new'         => __( 'New', 'cokama-price-lists' ),
			'popular'     => __( 'Popular', 'cokama-price-lists' ),
		);
	}

	/**
	 * The 14 EU allergens used on Irish menus.
	 *
	 * @return array<int,string>
	 */
	public static function allergens() {
		return array(
			1  => __( 'Celery', 'cokama-price-lists' ),
			2  => __( 'Cereals containing gluten', 'cokama-price-lists' ),
			3  => __( 'Crustaceans', 'cokama-price-lists' ),
			4  => __( 'Eggs', 'cokama-price-lists' ),
			5  => __( 'Fish', 'cokama-price-lists' ),
			6  => __( 'Lupin', 'cokama-price-lists' ),
			7  => __( 'Milk', 'cokama-price-lists' ),
			8  => __( 'Molluscs', 'cokama-price-lists' ),
			9  => __( 'Mustard', 'cokama-price-lists' ),
			10 => __( 'Nuts', 'cokama-price-lists' ),
			11 => __( 'Peanuts', 'cokama-price-lists' ),
			12 => __( 'Sesame', 'cokama-price-lists' ),
			13 => __( 'Soya', 'cokama-price-lists' ),
			14 => __( 'Sulphites', 'cokama-price-lists' ),
		);
	}

	/**
	 * Layouts.
	 *
	 * @return array<string,string>
	 */
	public static function layouts() {
		$layouts = array(
			'menu'  => __( 'Menu', 'cokama-price-lists' ),
			'cards' => __( 'Cards', 'cokama-price-lists' ),
		);

		$filtered = apply_filters( 'cokama_pl_layouts', $layouts );

		return is_array( $filtered ) ? $filtered : $layouts;
	}
}
