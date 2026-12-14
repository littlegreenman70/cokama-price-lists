<?php
/**
 * Lists inside WordPress.
 *
 * @package Cokama\PriceLists\Tests\Integration
 */

namespace Cokama\PriceLists\Tests\Integration;

use Cokama\PriceLists\Admin\Admin;
use Cokama\PriceLists\Frontend\Renderer;
use Cokama\PriceLists\Plugin;
use Cokama\PriceLists\Storage\Lists;
use Cokama\PriceLists\Support\Config;
use Cokama\PriceLists\Support\Schema;
use Cokama\PriceLists\Vendor\Cokama\Import\Theme\Theme;
use WP_UnitTestCase;

/**
 * Save, render, duplicate and permissions.
 */
final class ListsTest extends WP_UnitTestCase {

	/**
	 * Lists helper.
	 *
	 * @var Lists
	 */
	private $lists;

	/**
	 * Set up.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		Plugin::boot();
		$this->lists = new Lists();
		$this->lists->register_post_type();
	}

	/**
	 * Shortcode is registered.
	 */
	public function test_shortcode_registered() {
		$this->assertTrue( shortcode_exists( 'cokama_price_list' ) );
	}

	/**
	 * Hidden items stay off the page, and one section can be shown alone.
	 */
	public function test_hidden_item_and_one_section() {
		$data = Schema::sanitize(
			array(
				'sections' => array(
					array(
						'title' => 'Lunch',
						'items' => array(
							array(
								'name'  => 'Soup',
								'price' => 5,
							),
							array(
								'name'   => 'Secret',
								'price'  => 9,
								'hidden' => true,
							),
						),
					),
					array(
						'title' => 'Drinks',
						'items' => array(
							array(
								'name'  => 'Tea',
								'price' => 2,
							),
						),
					),
				),
			)
		);
		$id   = $this->lists->create( 'Cafe', $data );
		$html = ( new Renderer( $this->lists ) )->render( $id, array( 'section' => 'Lunch' ) );

		$this->assertStringContainsString( 'Soup', $html );
		$this->assertStringNotContainsString( 'Secret', $html );
		$this->assertStringNotContainsString( 'Tea', $html );
	}

	/**
	 * Both layouts and every theme render, and default accent contrast is clean.
	 */
	public function test_layouts_themes_and_contrast() {
		$id = $this->lists->create(
			'Menu',
			Schema::sanitize(
				array(
					'sections' => array(
						array(
							'title' => 'Lunch',
							'items' => array(
								array(
									'name'  => 'Soup',
									'price' => 5,
								),
							),
						),
					),
				)
			)
		);
		$renderer = new Renderer( $this->lists );
		foreach ( array( 'menu', 'cards' ) as $layout ) {
			$html = $renderer->render( $id, array( 'layout' => $layout ) );
			$this->assertStringContainsString( 'cokama-pl--layout-' . $layout, $html );
		}
		foreach ( array_keys( Theme::themes() ) as $theme ) {
			$html = $renderer->render( $id, array( 'theme' => $theme ) );
			$this->assertStringContainsString( 'cokama-pl--theme-' . $theme, $html );
			$this->assertSame( '', Theme::warning( $theme, Theme::DEFAULT_ACCENT ) );
		}
	}

	/**
	 * Allergens are visible words, sorted numerically, with a numeric key.
	 *
	 * @return void
	 */
	public function test_allergens_are_visible_and_sorted() {
		$id   = $this->lists->create(
			'Menu',
			Schema::sanitize(
				array(
					'show_allergens' => true,
					'sections'       => array(
						array(
							'title' => 'Lunch',
							'items' => array(
								array(
									'name'      => 'Toast',
									'price'     => 3,
									'allergens' => array( 7, 2 ),
								),
								array(
									'name'      => 'Soup',
									'price'     => 5,
									'allergens' => array( 14, 5 ),
								),
							),
						),
					),
				)
			)
		);
		$html = ( new Renderer( $this->lists ) )->render( $id );

		$this->assertStringContainsString( '<p class="cokama-pl__item-allergens">Allergens: 2, 7</p>', $html );
		$this->assertStringContainsString( '<p class="cokama-pl__item-allergens">Allergens: 5, 14</p>', $html );
		$this->assertStringNotContainsString( 'cokama-pl__vh">Allergens', $html );
		$this->assertMatchesRegularExpression( '/<li value="5">[^<]+<\/li><li value="7">.*<li value="14">/s', $html );
	}

	/**
	 * Cards layout puts the item name on its own line and prices below it.
	 *
	 * @return void
	 */
	public function test_cards_markup_puts_prices_below_name() {
		$id   = $this->lists->create(
			'Hall',
			Schema::sanitize(
				array(
					'layout'   => 'cards',
					'sections' => array(
						array(
							'title' => 'Main hall',
							'items' => array(
								array(
									'name'         => 'Main hall',
									'price_label'  => 'Half day',
									'price'        => 80,
									'price2_label' => 'Full day',
									'price2'       => 140,
								),
							),
						),
					),
				)
			)
		);
		$html = ( new Renderer( $this->lists ) )->render( $id );

		$this->assertStringContainsString( '</span></div><div class="cokama-pl__prices">', $html );
		$this->assertStringContainsString( 'class="cokama-pl__price-sep" aria-hidden="true">·</span>', $html );
	}

	/**
	 * Duplicate copies the list.
	 */
	public function test_duplicate_list() {
		$id  = $this->lists->create( 'Hall', Schema::blank() );
		$new = $this->lists->duplicate( $id );
		$this->assertNotSame( $id, $new );
		$post = $this->lists->get( $new );
		$this->assertNotNull( $post );
		$this->assertSame( 'Hall (copy)', $post->post_title );
	}

	/**
	 * Save handler refuses a user without the capability.
	 */
	public function test_save_requires_capability() {
		$this->use_die_handler();
		$admin = new Admin( Plugin::instance()->core(), $this->lists, new Renderer( $this->lists ) );
		$user  = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $user );

		$this->expectException( \WPDieException::class );
		$admin->handle_save();
	}

	/**
	 * Save handler refuses a missing nonce.
	 */
	public function test_save_requires_nonce() {
		$this->use_die_handler();
		$admin = new Admin( Plugin::instance()->core(), $this->lists, new Renderer( $this->lists ) );
		$user  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );

		$this->expectException( \WPDieException::class );
		$admin->handle_save();
	}

	/**
	 * Delete, duplicate, restore, settings, import, sample and preview refuse a missing nonce.
	 *
	 * @dataProvider handler_provider
	 * @param string $method Handler.
	 */
	public function test_handlers_require_nonce( $method ) {
		$this->use_die_handler();
		$admin = new Admin( Plugin::instance()->core(), $this->lists, new Renderer( $this->lists ) );
		$user  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );

		$this->expectException( \WPDieException::class );
		$admin->{$method}();
	}

	/**
	 * Handlers that must check a nonce.
	 *
	 * @return array<int,array<int,string>>
	 */
	public function handler_provider() {
		return array(
			array( 'handle_delete' ),
			array( 'handle_duplicate' ),
			array( 'handle_restore' ),
			array( 'handle_settings' ),
			array( 'handle_import' ),
			array( 'handle_sample' ),
			array( 'handle_preview' ),
		);
	}

	/**
	 * The test bootstrap marks the request as Ajax, so every die handler must throw.
	 *
	 * @return void
	 */
	private function use_die_handler() {
		add_filter( 'wp_die_handler', array( $this, 'die_handler' ) );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		add_filter( 'wp_die_json_handler', array( $this, 'die_handler' ) );
	}

	/**
	 * Turn wp_die into an exception.
	 *
	 * @return callable
	 */
	public function die_handler() {
		return static function ( $message ) {
			throw new \WPDieException( is_string( $message ) ? $message : 'died' );
		};
	}

	/**
	 * Capability filter is honoured.
	 */
	public function test_capability_defaults_to_manage_options() {
		$this->assertSame( 'manage_options', Config::capability() );
	}
}
