<?php
/**
 * Price parsing and formatting.
 *
 * @package Cokama\PriceLists\Tests\Unit
 */

namespace Cokama\PriceLists\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\PriceLists\Support\Money;
use PHPUnit\Framework\TestCase;

/**
 * Locale amounts, POA and from-prices.
 */
final class MoneyTest extends TestCase {

	/**
	 * Set up.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( '__' )->returnArg();
		Functions\when( 'sanitize_key' )->returnArg();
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
	 * European thousands and decimal separators.
	 */
	public function test_parses_european_amount() {
		$parsed = Money::parse( '€1.234,50' );
		$this->assertSame( 'amount', $parsed['kind'] );
		$this->assertSame( 1234.5, $parsed['amount'] );
	}

	/**
	 * POA and from.
	 */
	public function test_parses_poa_and_from() {
		$this->assertSame( 'poa', Money::parse( 'POA' )['kind'] );
		$this->assertSame( 'from', Money::parse( 'from 3,20' )['kind'] );
		$this->assertSame( 3.2, Money::parse( 'from 3,20' )['amount'] );
	}

	/**
	 * Format with symbol before.
	 */
	public function test_formats_amount() {
		$text = Money::format_amount(
			1234.5,
			array(
				'symbol'    => '€',
				'position'  => 'before',
				'decimals'  => 2,
				'thousands' => ',',
				'decimal'   => '.',
			)
		);
		$this->assertSame( '€1,234.50', $text );
	}
}
