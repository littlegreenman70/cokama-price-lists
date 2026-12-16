<?php
/**
 * Plugin bootstrap.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists;

use Cokama\PriceLists\Vendor\Cokama\Import\Support\Strings;
use Cokama\PriceLists\Admin\Admin;
use Cokama\PriceLists\Cli\Demo;
use Cokama\PriceLists\Elementor\Elementor;
use Cokama\PriceLists\Frontend\Assets;
use Cokama\PriceLists\Frontend\Block;
use Cokama\PriceLists\Frontend\Renderer;
use Cokama\PriceLists\Storage\Lists;
use Cokama\PriceLists\Support\Config;
use Cokama\PriceLists\Vendor\Cokama\Core\Core;

/**
 * Wires the plugin together once WordPress is loaded.
 */
final class Plugin {

	/**
	 * Singleton.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Shared core.
	 *
	 * @var Core|null
	 */
	private $core = null;

	/**
	 * Lists.
	 *
	 * @var Lists|null
	 */
	private $lists = null;

	/**
	 * Renderer.
	 *
	 * @var Renderer|null
	 */
	private $renderer = null;

	/**
	 * Boot once.
	 *
	 * @return void
	 */
	public static function boot() {
		Strings::set_text_domain( 'cokama-price-lists' );
		self::instance();
	}

	/**
	 * Instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->start();
		}

		return self::$instance;
	}

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	private function start() {
		$this->core = Core::boot(
			array(
				'plugin_file' => COKAMA_PL_FILE,
				'slug'        => COKAMA_PL_SLUG,
				'prefix'      => 'cokama_pl',
				'name'        => __( 'Cokama Price Lists', 'cokama-price-lists' ),
				'version'     => COKAMA_PL_VERSION,
				'text_domain' => 'cokama-price-lists',
				'capability'  => Config::capability(),
				'description' => __( 'Menus and price lists for cafés, restaurants, trades and halls.', 'cokama-price-lists' ),
				'tagline'     => __( 'Menus and price lists, kept tidy.', 'cokama-price-lists' ),
				'wporg_url'   => 'https://wordpress.org/plugins/cokama-price-lists/',
				'icon'        => 'dashicons-food',
			)
		);

		$this->lists    = new Lists();
		$this->renderer = new Renderer( $this->lists );

		add_action( 'init', array( $this->lists, 'register_post_type' ) );

		( new Assets() )->register();
		( new Block( $this->renderer, $this->lists ) )->hooks();
		( new Elementor( $this->renderer ) )->hooks();

		add_shortcode( 'cokama_price_list', array( $this->renderer, 'shortcode' ) );

		if ( is_admin() ) {
			( new Admin( $this->core, $this->lists, $this->renderer ) )->hooks();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			( new Demo( $this->lists ) )->register();
		}
	}

	/**
	 * Shared core.
	 *
	 * @return Core
	 * @throws \RuntimeException When the plugin has not booted.
	 */
	public function core() {
		if ( ! $this->core instanceof Core ) {
			throw new \RuntimeException( 'Cokama Price Lists has not booted.' );
		}

		return $this->core;
	}

	/**
	 * Activation stores default settings.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( false === get_option( Config::OPTION, false ) ) {
			add_option( Config::OPTION, Config::defaults() );
		}
	}

	/**
	 * Nothing to unschedule: the free plugin has no cron.
	 *
	 * @return void
	 */
	public static function deactivate() {
	}
}
