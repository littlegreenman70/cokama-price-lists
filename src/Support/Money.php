<?php
/**
 * Currency formatting and price parsing.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Support;

/**
 * Prices follow the site locale, WooCommerce when it is active, then the
 * plugin settings when the owner overrides them.
 */
final class Money {

	/**
	 * Format rules for this site.
	 *
	 * @param array<string,mixed> $override Optional per-list override.
	 * @return array<string,mixed>
	 */
	public static function rules( array $override = array() ) {
		$rules = self::site_defaults();
		$saved = Config::all();

		foreach ( array( 'symbol', 'position', 'decimals', 'thousands', 'decimal' ) as $key ) {
			$setting = 'currency_' . $key;
			if ( isset( $saved[ $setting ] ) && '' !== (string) $saved[ $setting ] ) {
				$rules[ $key ] = $saved[ $setting ];
			}
			if ( isset( $override[ $setting ] ) && '' !== (string) $override[ $setting ] ) {
				$rules[ $key ] = $override[ $setting ];
			}
		}

		$rules['decimals'] = max( 0, min( 4, (int) $rules['decimals'] ) );
		$position          = sanitize_key( (string) $rules['position'] );
		if ( ! in_array( $position, array( 'before', 'after', 'before_space', 'after_space' ), true ) ) {
			$position = 'before';
		}
		$rules['position']  = $position;
		$rules['thousands'] = substr( (string) $rules['thousands'], 0, 1 );
		$rules['decimal']   = substr( (string) $rules['decimal'], 0, 1 );
		if ( '' === $rules['decimal'] ) {
			$rules['decimal'] = '.';
		}
		$rules['symbol'] = (string) $rules['symbol'];

		return $rules;
	}

	/**
	 * Locale and WooCommerce defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function site_defaults() {
		$locale = function_exists( 'get_locale' ) ? (string) get_locale() : 'en_US';
		$comma  = (bool) preg_match( '/^(de|fr|es|it|nl|pt|pl|cs|sk|hu|ro|el|fi|sv|da|nb|nn)_/i', $locale );

		$rules = array(
			'symbol'    => '€',
			'position'  => 'before',
			'decimals'  => 2,
			'thousands' => $comma ? '.' : ',',
			'decimal'   => $comma ? ',' : '.',
		);

		if ( 0 === strpos( $locale, 'en_US' ) ) {
			$rules['symbol'] = '$';
		} elseif ( 0 === strpos( $locale, 'en_GB' ) ) {
			$rules['symbol'] = '£';
		}

		if ( class_exists( 'WooCommerce' ) && function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$rules['symbol'] = html_entity_decode( (string) get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
			if ( function_exists( 'get_option' ) ) {
				$position = (string) get_option( 'woocommerce_currency_pos', 'left' );
				$map      = array(
					'left'        => 'before',
					'right'       => 'after',
					'left_space'  => 'before_space',
					'right_space' => 'after_space',
				);
				if ( isset( $map[ $position ] ) ) {
					$rules['position'] = $map[ $position ];
				}
				$rules['decimals']  = (int) get_option( 'woocommerce_price_num_decimals', $rules['decimals'] );
				$rules['thousands'] = (string) get_option( 'woocommerce_price_thousand_sep', $rules['thousands'] );
				$rules['decimal']   = (string) get_option( 'woocommerce_price_decimal_sep', $rules['decimal'] );
			}
		}

		return $rules;
	}

	/**
	 * Format a stored price for display.
	 *
	 * @param array<string,mixed> $price Price fields.
	 * @param array<string,mixed> $rules Format rules.
	 * @return array{text:string,value:string}
	 */
	public static function display( array $price, array $rules ) {
		$kind = isset( $price['kind'] ) ? (string) $price['kind'] : 'amount';
		if ( 'poa' === $kind ) {
			return array(
				'text'  => __( 'POA', 'cokama-price-lists' ),
				'value' => '',
			);
		}

		$amount = isset( $price['amount'] ) ? (float) $price['amount'] : 0.0;
		$text   = self::format_amount( $amount, $rules );
		if ( 'from' === $kind ) {
			$text = sprintf(
				/* translators: %s: formatted price. */
				__( 'from %s', 'cokama-price-lists' ),
				$text
			);
		}

		return array(
			'text'  => $text,
			'value' => (string) $amount,
		);
	}

	/**
	 * Format a number with the site currency rules.
	 *
	 * @param float               $amount Amount.
	 * @param array<string,mixed> $rules  Rules.
	 * @return string
	 */
	public static function format_amount( $amount, array $rules ) {
		$number = number_format( (float) $amount, (int) $rules['decimals'], (string) $rules['decimal'], (string) $rules['thousands'] );
		$symbol = (string) $rules['symbol'];

		switch ( (string) $rules['position'] ) {
			case 'after':
				return $number . $symbol;
			case 'before_space':
				return $symbol . ' ' . $number;
			case 'after_space':
				return $number . ' ' . $symbol;
			default:
				return $symbol . $number;
		}
	}

	/**
	 * Parse a typed or imported price.
	 *
	 * Accepts POA, "from" prices, and amounts such as €1.234,50 or 1,234.50.
	 *
	 * @param string $raw Raw price.
	 * @return array{kind:string,amount:float}
	 */
	public static function parse( $raw ) {
		$text = trim( (string) $raw );
		if ( '' === $text ) {
			return array(
				'kind'   => 'amount',
				'amount' => 0.0,
			);
		}

		if ( preg_match( '/^poa$/i', $text ) ) {
			return array(
				'kind'   => 'poa',
				'amount' => 0.0,
			);
		}

		$kind = 'amount';
		if ( preg_match( '/^from\b/i', $text ) ) {
			$kind = 'from';
			$text = trim( (string) preg_replace( '/^from\b/i', '', $text ) );
		}

		$text   = (string) preg_replace( '/[^\d,.\-]/', '', $text );
		$amount = self::to_float( $text );

		return array(
			'kind'   => $kind,
			'amount' => $amount,
		);
	}

	/**
	 * Turn a cleaned numeric string into a float.
	 *
	 * @param string $text Cleaned text.
	 * @return float
	 */
	public static function to_float( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text || '-' === $text ) {
			return 0.0;
		}

		$last_comma = strrpos( $text, ',' );
		$last_dot   = strrpos( $text, '.' );

		if ( false !== $last_comma && false !== $last_dot ) {
			if ( $last_comma > $last_dot ) {
				$text = str_replace( '.', '', $text );
				$text = str_replace( ',', '.', $text );
			} else {
				$text = str_replace( ',', '', $text );
			}
		} elseif ( false !== $last_comma ) {
			$parts = explode( ',', $text );
			if ( 2 === count( $parts ) && strlen( $parts[1] ) > 0 && strlen( $parts[1] ) <= 2 ) {
				$text = str_replace( ',', '.', $text );
			} else {
				$text = str_replace( ',', '', $text );
			}
		}

		return (float) $text;
	}
}
