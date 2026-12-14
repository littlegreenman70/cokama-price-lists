<?php
/**
 * CSV import parsing.
 *
 * @package Cokama\PriceLists\Tests\Unit
 */

namespace Cokama\PriceLists\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\PriceLists\Import\CsvImport;
use PHPUnit\Framework\TestCase;

/**
 * Comma and semicolon files, BOM, prices, tags and allergens.
 */
final class CsvImportTest extends TestCase {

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
				return trim( strip_tags( (string) $value ) );
			}
		);
		Functions\when( 'sanitize_textarea_field' )->alias(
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
	 * Sample CSV previews the café rows.
	 */
	public function test_sample_preview() {
		$result = ( new CsvImport() )->preview( CsvImport::sample(), 'sample.csv' );
		$this->assertTrue( $result['ok'] );
		$this->assertSame( 'Porridge with berries', $result['rows'][0]['name'] );
		$this->assertSame( 'from', $result['rows'][1]['price_kind'] );
	}

	/**
	 * Semicolon file, BOM and a European price.
	 */
	public function test_semicolon_bom_and_european_price() {
		$csv = "\xEF\xBB\xBFsection;item;description;price;price 2 label;price 2;tags;allergens\nDrinks;Wine;Glass;€1.234,50;;;Popular;14\n";
		$result = ( new CsvImport() )->preview( $csv, 'wine.csv' );
		$this->assertTrue( $result['ok'], $result['error'] );
		$this->assertSame( 1234.5, $result['rows'][0]['price'] );
		$this->assertSame( 'Popular', $result['rows'][0]['tags'] );
	}

	/**
	 * Missing required columns fail the preview.
	 */
	public function test_missing_columns() {
		$result = ( new CsvImport() )->preview( "name,cost\nSoup,4\n", 'bad.csv' );
		$this->assertFalse( $result['ok'] );
		$this->assertNotSame( '', $result['error'] );
	}
}
