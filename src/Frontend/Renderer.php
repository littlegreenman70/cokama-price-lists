<?php
/**
 * One renderer for the shortcode, the block and the Elementor widget.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Frontend;

use Cokama\PriceLists\Storage\Lists;
use Cokama\PriceLists\Support\Config;
use Cokama\PriceLists\Support\Money;
use Cokama\PriceLists\Vendor\Cokama\Import\Theme\Theme;

/**
 * Server-side only. No front-end JavaScript.
 */
final class Renderer {

	/**
	 * Lists.
	 *
	 * @var Lists
	 */
	private $lists;

	/**
	 * Build the renderer.
	 *
	 * @param Lists $lists Lists.
	 */
	public function __construct( Lists $lists ) {
		$this->lists = $lists;
	}

	/**
	 * Shortcode.
	 *
	 * @param array<string,mixed>|string $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$defaults = array(
			'id'          => 0,
			'layout'      => '',
			'theme'       => '',
			'columns'     => '',
			'section'     => '',
			'show_legend' => '',
		);
		/**
		 * Filter the shortcode defaults, so add-ons can accept extra attributes.
		 *
		 * @param array<string,mixed> $defaults Shortcode defaults.
		 */
		$defaults = apply_filters( 'cokama_pl_shortcode_defaults', $defaults );
		$atts     = shortcode_atts(
			is_array( $defaults ) ? $defaults : array(),
			is_array( $atts ) ? $atts : array(),
			'cokama_price_list'
		);

		return $this->render( (int) $atts['id'], $atts );
	}

	/**
	 * Render a list.
	 *
	 * @param int                 $id        List id.
	 * @param array<string,mixed> $overrides Placement overrides.
	 * @return string
	 */
	public function render( $id, array $overrides = array() ) {
		$post = $this->lists->get( $id );
		if ( ! $post ) {
			return '';
		}

		return $this->render_data( $this->lists->data( $id ), $overrides, (int) $id );
	}

	/**
	 * Render list data without writing it back to the database.
	 *
	 * @param array<string,mixed> $data      Sanitized list data.
	 * @param array<string,mixed> $overrides Placement overrides.
	 * @param int                 $id        List id, for the render filter.
	 * @return string
	 */
	public function render_data( array $data, array $overrides = array(), $id = 0 ) {
		$data = \Cokama\PriceLists\Support\Schema::sanitize( $data );
		Assets::enqueue();

		$layout = isset( $overrides['layout'] ) && '' !== (string) $overrides['layout'] ? sanitize_key( (string) $overrides['layout'] ) : (string) $data['layout'];
		if ( ! array_key_exists( $layout, Config::layouts() ) ) {
			$layout = 'menu';
		}

		$theme = isset( $overrides['theme'] ) && '' !== (string) $overrides['theme'] ? sanitize_key( (string) $overrides['theme'] ) : (string) $data['theme'];
		$theme = Theme::resolve( $theme );

		$columns = isset( $overrides['columns'] ) && '' !== (string) $overrides['columns'] ? (int) $overrides['columns'] : (int) $data['columns'];
		$columns = max( 1, min( 3, $columns ) );

		$show_legend = $this->flag( $overrides, 'show_legend', ! empty( $data['show_legend'] ) );
		$section     = isset( $overrides['section'] ) ? sanitize_text_field( (string) $overrides['section'] ) : '';

		$style = Theme::css( $theme, (string) $data['accent'], '--cokama-pl', true );
		$rules = Money::rules( $data );

		$used_tags      = array();
		$used_allergens = array();

		ob_start();
		echo '<div class="cokama-pl cokama-pl--layout-' . esc_attr( $layout ) . ' cokama-pl--theme-' . esc_attr( $theme ) . ' cokama-pl--cols-' . esc_attr( (string) $columns ) . '" style="' . esc_attr( $style ) . '">';

		foreach ( $data['sections'] as $one ) {
			if ( ! is_array( $one ) ) {
				continue;
			}
			if ( '' !== $section && strtolower( (string) $one['title'] ) !== strtolower( $section ) && (string) $one['id'] !== $section ) {
				continue;
			}
			$this->section( $one, $layout, $rules, $used_tags, $used_allergens );
		}

		$used_tags      = array_values( array_unique( $used_tags ) );
		$used_allergens = array_values( array_unique( array_map( 'intval', $used_allergens ) ) );
		sort( $used_allergens, SORT_NUMERIC );

		if ( $show_legend && ! empty( $used_tags ) ) {
			echo '<div class="cokama-pl__legend">';
			echo '<p class="cokama-pl__legend-title">' . esc_html__( 'Tags', 'cokama-price-lists' ) . '</p>';
			echo '<ul class="cokama-pl__legend-list">';
			foreach ( $used_tags as $tag ) {
				echo '<li>' . wp_kses( $this->tag_html( $tag ), self::tag_kses() ) . '</li>';
			}
			echo '</ul></div>';
		}

		if ( ! empty( $data['show_allergens'] ) && ! empty( $used_allergens ) ) {
			$names = Config::allergens();
			echo '<div class="cokama-pl__allergens">';
			echo '<p class="cokama-pl__legend-title">' . esc_html__( 'Allergens', 'cokama-price-lists' ) . '</p>';
			echo '<ol class="cokama-pl__allergen-key">';
			foreach ( $used_allergens as $number ) {
				$label = isset( $names[ $number ] ) ? $names[ $number ] : (string) $number;
				echo '<li value="' . esc_attr( (string) $number ) . '">' . esc_html( $label ) . '</li>';
			}
			echo '</ol></div>';
		}

		echo '</div>';

		$html = (string) ob_get_clean();
		/**
		 * Replace or extend the rendered price list.
		 *
		 * @param string              $html      Rendered HTML.
		 * @param int                 $id        List id.
		 * @param array<string,mixed> $overrides Placement overrides.
		 * @param array<string,mixed> $data      Sanitized list data.
		 */
		$html = (string) apply_filters( 'cokama_pl_rendered', $html, $id, $overrides, $data );

		return $html;
	}

	/**
	 * One section.
	 *
	 * @param array<string,mixed> $section         Section.
	 * @param string              $layout          Layout.
	 * @param array<string,mixed> $rules           Money rules.
	 * @param array<int,string>   $used_tags       Tags seen.
	 * @param array<int,int>      $used_allergens  Allergens seen.
	 * @return void
	 */
	private function section( array $section, $layout, array $rules, array &$used_tags, array &$used_allergens ) {
		echo '<section class="cokama-pl__section">';
		if ( '' !== (string) $section['title'] ) {
			echo '<h3 class="cokama-pl__heading">' . esc_html( (string) $section['title'] ) . '</h3>';
		}
		echo '<ul class="cokama-pl__items">';
		$items = isset( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || ! empty( $item['hidden'] ) ) {
				continue;
			}
			$this->item( $item, $layout, $rules, $used_tags, $used_allergens );
		}
		echo '</ul></section>';
	}

	/**
	 * One item.
	 *
	 * @param array<string,mixed> $item            Item.
	 * @param string              $layout          Layout.
	 * @param array<string,mixed> $rules           Rules.
	 * @param array<int,string>   $used_tags       Tags.
	 * @param array<int,int>      $used_allergens  Allergens.
	 * @return void
	 */
	private function item( array $item, $layout, array $rules, array &$used_tags, array &$used_allergens ) {
		$has_second = '' !== (string) $item['price2_label'] || (float) $item['price2'] > 0 || 'poa' === (string) $item['price2_kind'];

		echo '<li class="cokama-pl__item">';
		echo '<div class="cokama-pl__row">';
		echo '<span class="cokama-pl__name">' . esc_html( (string) $item['name'] ) . '</span>';
		if ( 'menu' === $layout ) {
			echo '<span class="cokama-pl__leader" aria-hidden="true"></span>';
			echo '<span class="cokama-pl__prices">';
			$this->price_html( $item, 'price', isset( $item['price_label'] ) ? (string) $item['price_label'] : '', $rules );
			if ( $has_second ) {
				$this->price_html( $item, 'price2', (string) $item['price2_label'], $rules );
			}
			echo '</span></div>';
		} else {
			echo '</div>';
			echo '<div class="cokama-pl__prices">';
			$this->price_html( $item, 'price', isset( $item['price_label'] ) ? (string) $item['price_label'] : '', $rules );
			if ( $has_second ) {
				echo ' <span class="cokama-pl__price-sep" aria-hidden="true">·</span> ';
				$this->price_html( $item, 'price2', (string) $item['price2_label'], $rules );
			}
			echo '</div>';
		}

		if ( '' !== (string) $item['description'] ) {
			echo '<p class="cokama-pl__desc">' . esc_html( (string) $item['description'] ) . '</p>';
		}

		$tags = isset( $item['tags'] ) && is_array( $item['tags'] ) ? $item['tags'] : array();
		if ( ! empty( $tags ) ) {
			echo '<ul class="cokama-pl__tags">';
			foreach ( $tags as $tag ) {
				$used_tags[] = (string) $tag;
				echo '<li>' . wp_kses( $this->tag_html( (string) $tag ), self::tag_kses() ) . '</li>';
			}
			echo '</ul>';
		}

		$allergens = isset( $item['allergens'] ) && is_array( $item['allergens'] ) ? array_map( 'intval', $item['allergens'] ) : array();
		if ( ! empty( $allergens ) ) {
			$allergens = array_values( array_unique( $allergens ) );
			sort( $allergens, SORT_NUMERIC );
			echo '<p class="cokama-pl__item-allergens">' . esc_html__( 'Allergens:', 'cokama-price-lists' ) . ' ';
			echo esc_html( implode( ', ', array_map( 'strval', $allergens ) ) );
			echo '</p>';
			foreach ( $allergens as $number ) {
				$used_allergens[] = (int) $number;
			}
		}

		echo '</li>';
	}

	/**
	 * One price.
	 *
	 * @param array<string,mixed> $item  Item.
	 * @param string              $key   price or price2.
	 * @param string              $label Optional label.
	 * @param array<string,mixed> $rules Rules.
	 * @return void
	 */
	private function price_html( array $item, $key, $label, array $rules ) {
		$display = Money::display(
			array(
				'kind'   => isset( $item[ $key . '_kind' ] ) ? $item[ $key . '_kind' ] : 'amount',
				'amount' => isset( $item[ $key ] ) ? $item[ $key ] : 0,
			),
			$rules
		);
		echo '<span class="cokama-pl__price">';
		if ( '' !== $label ) {
			echo '<span class="cokama-pl__price-label">' . esc_html( $label ) . '</span> ';
		}
		if ( '' !== $display['value'] ) {
			echo '<data value="' . esc_attr( $display['value'] ) . '">' . esc_html( $display['text'] ) . '</data>';
		} else {
			echo '<span>' . esc_html( $display['text'] ) . '</span>';
		}
		echo '</span>';
	}

	/**
	 * Tag badge with icon and text.
	 *
	 * @param string $tag Tag key or custom label.
	 * @return string
	 */
	public function tag_html( $tag ) {
		$known = Config::tags();
		$label = isset( $known[ $tag ] ) ? $known[ $tag ] : $tag;

		return '<span class="cokama-pl__tag">' . $this->icon( $tag ) . '<span class="cokama-pl__tag-text">' . esc_html( $label ) . '</span></span>';
	}

	/**
	 * Inline SVG icon. Text is always present, so the icon is decorative.
	 *
	 * @param string $tag Tag.
	 * @return string
	 */
	private function icon( $tag ) {
		$paths = array(
			'vegan'       => 'M12 3c-4 4-6 7-6 10a6 6 0 0 0 12 0c0-3-2-6-6-10z',
			'vegetarian'  => 'M5 19c6-1 10-6 12-14-7 2-11 6-12 14z',
			'gluten_free' => 'M4 4l16 16M8 6c2 2 2 5 0 8m8-8c-2 2-2 5 0 8',
			'dairy_free'  => 'M7 8h10l-1 12H8L7 8zm2-4h6l1 4H8l1-4z',
			'spicy'       => 'M12 3c2 4 5 6 5 10a5 5 0 0 1-10 0c0-4 3-6 5-10z',
			'new'         => 'M12 3l2.2 6.6H21l-5.4 4 2.1 6.4L12 16.8 6.3 20l2.1-6.4L3 9.6h6.8z',
			'popular'     => 'M12 20s-7-4.4-7-9a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 4.6-7 9-7 9z',
		);
		$path  = isset( $paths[ $tag ] ) ? $paths[ $tag ] : 'M12 4v16M4 12h16';

		return '<svg class="cokama-pl__icon" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path d="' . esc_attr( $path ) . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	/**
	 * Allowed markup for a tag badge.
	 *
	 * @return array<string,array<string,bool>>
	 */
	private static function tag_kses() {
		return array(
			'span' => array(
				'class' => true,
			),
			'svg'  => array(
				'class'       => true,
				'viewbox'     => true,
				'width'       => true,
				'height'      => true,
				'aria-hidden' => true,
				'focusable'   => true,
			),
			'path' => array(
				'd'               => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
		);
	}

	/**
	 * Override flag.
	 *
	 * @param array<string,mixed> $overrides Overrides.
	 * @param string              $key       Key.
	 * @param bool                $fallback  Fallback.
	 * @return bool
	 */
	private function flag( array $overrides, $key, $fallback ) {
		if ( ! isset( $overrides[ $key ] ) || '' === (string) $overrides[ $key ] ) {
			return (bool) $fallback;
		}
		$value = strtolower( (string) $overrides[ $key ] );

		return in_array( $value, array( '1', 'yes', 'true', 'on' ), true );
	}
}
