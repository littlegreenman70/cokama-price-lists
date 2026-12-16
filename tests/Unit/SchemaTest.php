<?php
/**
 * Schema sanitising.
 *
 * @package Cokama\PriceLists\Tests\Unit
 */

namespace Cokama\PriceLists\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\PriceLists\Support\Schema;
use PHPUnit\Framework\TestCase;

/**
 * Hostile input must come out as a safe list.
 */
final class SchemaTest extends TestCase {

	/**
	 * Set up.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'sanitize_key' )->alias(
			static function ( $value ) {
				return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $value ) );
			}
		);
		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $value ) {
				return trim( wp_strip_all_tags( (string) $value ) );
			}
		);
		Functions\when( 'sanitize_textarea_field' )->alias(
			static function ( $value ) {
				return trim( wp_strip_all_tags( (string) $value ) );
			}
		);
		Functions\when( 'wp_strip_all_tags' )->alias(
			static function ( $value ) {
				return trim( strip_tags( (string) $value ) );
			}
		);
		Functions\when( 'wp_generate_password' )->justReturn( 'abcd1234' );
		Functions\when( 'apply_filters' )->alias(
			static function ( $filter, $value ) {
				return $value;
			}
		);
		Functions\when( '__' )->returnArg();
	}

	/**
	 * Tear down.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Script tags and bad allergens are removed.
	 */
	public function test_hostile_item_is_sanitized() {
		$clean = Schema::sanitize(
			array(
				'layout'   => 'cards',
				'sections' => array(
					array(
						'title' => '<script>alert(1)</script>Lunch',
						'items' => array(
							array(
								'name'      => '<b>Soup</b>',
								'price'     => 'from 4.50',
								'allergens' => array( 2, 99, '7' ),
								'tags'      => 'Vegan, House special',
							),
						),
					),
				),
			)
		);

		$item = $clean['sections'][0]['items'][0];
		$this->assertSame( 'Soup', $item['name'] );
		$this->assertSame( 'from', $item['price_kind'] );
		$this->assertSame( array( 2, 7 ), $item['allergens'] );
		$this->assertContains( 'vegan', $item['tags'] );
	}
}
