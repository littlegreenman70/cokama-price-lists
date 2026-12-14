<?php
/**
 * Elementor widget. Display only.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Elementor;

use Cokama\PriceLists\Frontend\Assets;
use Cokama\PriceLists\Frontend\Renderer;
use Cokama\PriceLists\Storage\Lists;
use Cokama\PriceLists\Support\Config;
use Cokama\PriceLists\Vendor\Cokama\Import\Theme\Theme;

/**
 * List picker plus the shortcode options.
 */
class Widget extends \Elementor\Widget_Base {

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Elementor calls this with two arrays.
	 *
	 * @param array<string,mixed> $data Data.
	 * @param array<string,mixed> $args Args.
	 */
	public function __construct( $data = array(), $args = null ) {
		parent::__construct( $data, $args );
		$this->renderer = new Renderer( new Lists() );
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'cokama-price-list';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Cokama Price List', 'cokama-price-lists' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-price-list';
	}

	/**
	 * Categories.
	 *
	 * @return array<int,string>
	 */
	public function get_categories() {
		return array( 'cokama', 'general' );
	}

	/**
	 * Styles the widget needs in the editor preview and on the front end.
	 *
	 * @return array<int,string>
	 */
	public function get_style_depends() {
		return array( Assets::STYLE );
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$lists = array( '' => __( 'Choose a price list', 'cokama-price-lists' ) );
		foreach ( ( new Lists() )->all() as $post ) {
			$lists[ (string) $post->ID ] = $post->post_title;
		}

		$themes = array( '' => __( 'Use the list setting', 'cokama-price-lists' ) );
		foreach ( Theme::themes() as $key => $theme ) {
			$themes[ (string) $key ] = isset( $theme['label'] ) ? (string) $theme['label'] : (string) $key;
		}

		$this->start_controls_section(
			'content',
			array( 'label' => __( 'Price list', 'cokama-price-lists' ) )
		);
		$this->add_control(
			'list_id',
			array(
				'label'   => __( 'Price list', 'cokama-price-lists' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $lists,
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'cokama-price-lists' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array_merge( array( '' => __( 'Use the list setting', 'cokama-price-lists' ) ), Config::layouts() ),
			)
		);
		$this->add_control(
			'theme',
			array(
				'label'   => __( 'Theme', 'cokama-price-lists' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $themes,
			)
		);
		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Cards columns', 'cokama-price-lists' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''  => __( 'Use the list setting', 'cokama-price-lists' ),
					'1' => '1',
					'2' => '2',
					'3' => '3',
				),
			)
		);
		$this->add_control(
			'section',
			array(
				'label' => __( 'One section', 'cokama-price-lists' ),
				'type'  => \Elementor\Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'show_legend',
			array(
				'label'   => __( 'Tag legend', 'cokama-price-lists' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''    => __( 'Use the list setting', 'cokama-price-lists' ),
					'yes' => __( 'Show', 'cokama-price-lists' ),
					'no'  => __( 'Hide', 'cokama-price-lists' ),
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Front end.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$id       = isset( $settings['list_id'] ) ? (int) $settings['list_id'] : 0;
		echo wp_kses_post(
			$this->renderer->render(
				$id,
				array(
					'layout'      => isset( $settings['layout'] ) ? (string) $settings['layout'] : '',
					'theme'       => isset( $settings['theme'] ) ? (string) $settings['theme'] : '',
					'columns'     => isset( $settings['columns'] ) ? (string) $settings['columns'] : '',
					'section'     => isset( $settings['section'] ) ? (string) $settings['section'] : '',
					'show_legend' => isset( $settings['show_legend'] ) ? (string) $settings['show_legend'] : '',
				)
			)
		);
	}
}
