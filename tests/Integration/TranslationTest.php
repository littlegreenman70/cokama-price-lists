<?php
/**
 * German translation proof for the price list renderer and admin screen.
 *
 * @package Cokama\PriceLists\Tests\Integration
 */

namespace Cokama\PriceLists\Tests\Integration;

use Cokama\PriceLists\Admin\Admin;
use Cokama\PriceLists\Frontend\Renderer;
use Cokama\PriceLists\Plugin;
use Cokama\PriceLists\Storage\Lists;
use Cokama\PriceLists\Support\Schema;
use Cokama\PriceLists\Vendor\Cokama\Core\Core;
use WP_UnitTestCase;

/**
 * Loads the shipped de_DE catalog and checks real front-end and admin output.
 */
final class TranslationTest extends WP_UnitTestCase {

	/**
	 * Lists helper.
	 *
	 * @var Lists
	 */
	private $lists;

	/**
	 * Switch to German, load the catalog and register the post type.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		Plugin::boot();
		$this->lists = new Lists();
		$this->lists->register_post_type();
		switch_to_locale( 'de_DE' );
		$this->assertTrue( load_textdomain( 'cokama-price-lists', dirname( __DIR__, 2 ) . '/languages/cokama-price-lists-de_DE.mo' ) );
	}

	/**
	 * Restore the locale and unload the catalog.
	 *
	 * @return void
	 */
	public function tear_down() {
		unload_textdomain( 'cokama-price-lists' );
		restore_previous_locale();
		parent::tear_down();
	}

	/**
	 * The shortcode output uses the German allergen label.
	 *
	 * @return void
	 */
	public function test_shortcode_renders_german_strings() {
		$id = $this->lists->create(
			'Cafe',
			Schema::sanitize(
				array(
					'show_allergens' => true,
					'sections'       => array(
						array(
							'title' => 'Lunch',
							'items' => array(
								array(
									'name'      => 'Soup',
									'price'     => 5,
									'allergens' => array( 1 ),
								),
							),
						),
					),
				)
			)
		);
		$html = ( new Renderer( $this->lists ) )->render( $id );

		$this->assertStringContainsString( 'Allergene:', $html );
		$this->assertStringNotContainsString( 'Allergens:', $html );
	}

	/**
	 * The price list admin list uses the German add action.
	 *
	 * @return void
	 */
	public function test_admin_screen_renders_german_actions() {
		$core = Core::boot(
			array(
				'plugin_file' => COKAMA_PL_FILE,
				'slug'        => COKAMA_PL_SLUG,
				'prefix'      => 'cokama_pl',
				'name'        => 'Cokama Price Lists',
				'version'     => COKAMA_PL_VERSION,
				'text_domain' => 'cokama-price-lists',
			)
		);
		$admin = new Admin( $core, $this->lists, new Renderer( $this->lists ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET = array();

		ob_start();
		$admin->render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Preisliste hinzufügen', $html );
		$this->assertStringNotContainsString( '>Add price list<', $html );
	}
}
