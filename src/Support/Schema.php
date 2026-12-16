<?php
/**
 * Price list JSON schema and sanitising.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Support;

use Cokama\PriceLists\Vendor\Cokama\Import\Theme\Theme;

/**
 * One meta value holds the whole list. Every field is cleaned on the way in.
 */
final class Schema {

	/**
	 * Current schema version.
	 *
	 * @var int
	 */
	const VERSION = 1;

	/**
	 * Empty list data.
	 *
	 * @return array<string,mixed>
	 */
	public static function blank() {
		return array(
			'version'            => self::VERSION,
			'layout'             => 'menu',
			'theme'              => 'clean',
			'accent'             => Theme::DEFAULT_ACCENT,
			'columns'            => 2,
			'show_legend'        => true,
			'show_allergens'     => true,
			'currency_symbol'    => '',
			'currency_position'  => '',
			'currency_decimals'  => '',
			'currency_thousands' => '',
			'currency_decimal'   => '',
			'sections'           => array(),
		);
	}

	/**
	 * Sanitize raw list data, including hostile input.
	 *
	 * @param mixed $raw Raw data.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $raw ) {
		if ( is_string( $raw ) ) {
			$decoded = json_decode( $raw, true );
			$raw     = is_array( $decoded ) ? $decoded : array();
		}
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}

		$clean = self::blank();

		$layout = isset( $raw['layout'] ) ? sanitize_key( (string) $raw['layout'] ) : 'menu';
		if ( ! array_key_exists( $layout, Config::layouts() ) ) {
			$layout = 'menu';
		}
		$clean['layout'] = $layout;

		$theme           = isset( $raw['theme'] ) ? sanitize_key( (string) $raw['theme'] ) : 'clean';
		$clean['theme']  = Theme::resolve( $theme );
		$accent          = isset( $raw['accent'] ) ? Theme::colour( (string) $raw['accent'] ) : '';
		$clean['accent'] = '' !== $accent ? $accent : Theme::DEFAULT_ACCENT;

		$columns          = isset( $raw['columns'] ) ? (int) $raw['columns'] : 2;
		$clean['columns'] = max( 1, min( 3, $columns ) );

		$clean['show_legend']    = ! empty( $raw['show_legend'] );
		$clean['show_allergens'] = ! empty( $raw['show_allergens'] );

		foreach ( array( 'currency_symbol', 'currency_position', 'currency_decimals', 'currency_thousands', 'currency_decimal' ) as $key ) {
			$clean[ $key ] = isset( $raw[ $key ] ) ? sanitize_text_field( (string) $raw[ $key ] ) : '';
		}
		if ( '' !== $clean['currency_decimals'] ) {
			$clean['currency_decimals'] = (string) max( 0, min( 4, (int) $clean['currency_decimals'] ) );
		}

		$sections = isset( $raw['sections'] ) && is_array( $raw['sections'] ) ? $raw['sections'] : array();
		foreach ( $sections as $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}
			$clean['sections'][] = self::section( $section );
		}

		$filtered = apply_filters( 'cokama_pl_list_data', $clean, $raw );

		return is_array( $filtered ) ? $filtered : $clean;
	}

	/**
	 * Sanitize one section.
	 *
	 * @param array<string,mixed> $section Raw section.
	 * @return array<string,mixed>
	 */
	public static function section( array $section ) {
		$id = isset( $section['id'] ) ? sanitize_key( (string) $section['id'] ) : '';
		if ( '' === $id ) {
			$id = 's' . wp_generate_password( 8, false, false );
		}

		$items = array();
		$raw   = isset( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
		foreach ( $raw as $item ) {
			if ( is_array( $item ) ) {
				$items[] = self::item( $item );
			}
		}

		return array(
			'id'    => $id,
			'title' => isset( $section['title'] ) ? sanitize_text_field( (string) $section['title'] ) : '',
			'items' => $items,
		);
	}

	/**
	 * Sanitize one item.
	 *
	 * @param array<string,mixed> $item Raw item.
	 * @return array<string,mixed>
	 */
	public static function item( array $item ) {
		$id = isset( $item['id'] ) ? sanitize_key( (string) $item['id'] ) : '';
		if ( '' === $id ) {
			$id = 'i' . wp_generate_password( 8, false, false );
		}

		$price  = self::price_fields( $item, 'price' );
		$price2 = self::price_fields( $item, 'price2' );

		$tags = array();
		$raw  = isset( $item['tags'] ) ? $item['tags'] : array();
		if ( is_string( $raw ) ) {
			$raw = preg_split( '/[,;]/', $raw );
		}
		if ( is_array( $raw ) ) {
			$known = Config::tags();
			foreach ( $raw as $tag ) {
				$tag = sanitize_text_field( (string) $tag );
				if ( '' === $tag ) {
					continue;
				}
				$key = sanitize_key( str_replace( array( ' ', '-' ), '_', strtolower( $tag ) ) );
				if ( isset( $known[ $key ] ) ) {
					$tags[] = $key;
				} else {
					$tags[] = $tag;
				}
			}
		}
		$tags = array_values( array_unique( $tags ) );

		$allergens = array();
		$raw_all   = isset( $item['allergens'] ) ? $item['allergens'] : array();
		if ( is_string( $raw_all ) ) {
			$raw_all = preg_split( '/[,;]/', $raw_all );
		}
		if ( is_array( $raw_all ) ) {
			foreach ( $raw_all as $allergen ) {
				$number = (int) $allergen;
				if ( $number >= 1 && $number <= 14 ) {
					$allergens[] = $number;
				}
			}
		}
		$allergens = array_values( array_unique( $allergens ) );
		sort( $allergens );

		$clean = array(
			'id'           => $id,
			'name'         => isset( $item['name'] ) ? sanitize_text_field( (string) $item['name'] ) : '',
			'description'  => isset( $item['description'] ) ? sanitize_textarea_field( (string) $item['description'] ) : '',
			'price_kind'   => $price['kind'],
			'price'        => $price['amount'],
			'price_label'  => isset( $item['price_label'] ) ? sanitize_text_field( (string) $item['price_label'] ) : '',
			'price2_label' => isset( $item['price2_label'] ) ? sanitize_text_field( (string) $item['price2_label'] ) : '',
			'price2_kind'  => $price2['kind'],
			'price2'       => $price2['amount'],
			'tags'         => $tags,
			'allergens'    => $allergens,
			'hidden'       => ! empty( $item['hidden'] ),
		);

		/**
		 * Filter one sanitized item, so add-ons can keep their own item fields.
		 *
		 * @param array<string,mixed> $clean Sanitized item.
		 * @param array<string,mixed> $item  Raw posted item.
		 */
		$filtered = apply_filters( 'cokama_pl_item_data', $clean, $item );

		return is_array( $filtered ) ? $filtered : $clean;
	}

	/**
	 * Price kind and amount from mixed input.
	 *
	 * @param array<string,mixed> $item Item.
	 * @param string              $key  price or price2.
	 * @return array{kind:string,amount:float}
	 */
	private static function price_fields( array $item, $key ) {
		$kind_key = $key . '_kind';
		$kind     = isset( $item[ $kind_key ] ) ? sanitize_key( (string) $item[ $kind_key ] ) : '';
		$raw      = isset( $item[ $key ] ) ? $item[ $key ] : '';

		if ( is_string( $raw ) && '' !== trim( $raw ) && ! is_numeric( $raw ) ) {
			$parsed = Money::parse( $raw );
			if ( '' === $kind || ! in_array( $kind, array( 'amount', 'poa', 'from' ), true ) ) {
				$kind = $parsed['kind'];
			}
			return array(
				'kind'   => in_array( $kind, array( 'amount', 'poa', 'from' ), true ) ? $kind : 'amount',
				'amount' => $parsed['amount'],
			);
		}

		if ( ! in_array( $kind, array( 'amount', 'poa', 'from' ), true ) ) {
			$kind = 'amount';
		}

		return array(
			'kind'   => $kind,
			'amount' => is_numeric( $raw ) ? (float) $raw : Money::parse( (string) $raw )['amount'],
		);
	}
}
