<?php
/**
 * Uninstall behaviour.
 *
 * @package Cokama\PriceLists\Tests\Unit
 */

namespace Cokama\PriceLists\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\PriceLists\Support\Config;
use PHPUnit\Framework\TestCase;

/**
 * Data is removed only when the owner asked, and uninstall never boots the plugin.
 */
final class UninstallTest extends TestCase {

	/**
	 * Set up.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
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
	 * Run uninstall.php.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return void
	 */
	private function uninstall( array $settings ) {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'cokama-price-lists/cokama-price-lists.php' );
		}
		Functions\when( 'get_option' )->alias(
			static function ( $key, $fallback = false ) use ( $settings ) {
				return Config::OPTION === $key ? $settings : $fallback;
			}
		);
		require dirname( __DIR__, 2 ) . '/uninstall.php';
	}

	/**
	 * uninstall.php does not load the plugin.
	 */
	public function test_uninstall_does_not_boot_the_plugin() {
		$source = (string) file_get_contents( dirname( __DIR__, 2 ) . '/uninstall.php' );
		$this->assertStringNotContainsString( 'cokama-price-lists.php', $source );
		$this->assertStringNotContainsString( 'Plugin::boot', $source );
	}

	/**
	 * Box off keeps data.
	 */
	public function test_box_off_keeps_data() {
		Functions\expect( 'delete_option' )->never();
		$this->uninstall( array( 'remove_on_uninstall' => false ) );
		$this->assertTrue( true );
	}

	/**
	 * Box on deletes settings and lists.
	 */
	public function test_box_on_removes_data() {
		Functions\expect( 'delete_option' )->once()->with( Config::OPTION );
		Functions\when( 'get_posts' )->justReturn( array() );
		Functions\when( 'get_users' )->justReturn( array() );
		Functions\expect( 'delete_transient' )->once()->with( 'cokama_pl_undo' );
		$this->uninstall( array( 'remove_on_uninstall' => true ) );
		$this->assertTrue( true );
	}
}
