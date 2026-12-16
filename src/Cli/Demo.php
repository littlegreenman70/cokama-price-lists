<?php
/**
 * WP-CLI demo lists.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Cli;

use Cokama\PriceLists\Storage\Lists;
use Cokama\PriceLists\Support\Schema;

/**
 * `wp cokama-pl demo` creates a café menu and a room-hire list.
 */
final class Demo {

	/**
	 * Lists.
	 *
	 * @var Lists
	 */
	private $lists;

	/**
	 * Build the command.
	 *
	 * @param Lists $lists Lists.
	 */
	public function __construct( Lists $lists ) {
		$this->lists = $lists;
	}

	/**
	 * Register.
	 *
	 * @return void
	 */
	public function register() {
		\WP_CLI::add_command( 'cokama-pl demo', array( $this, 'demo' ) );
	}

	/**
	 * Create the two demo lists if they are missing.
	 *
	 * @return void
	 */
	public function demo() {
		$cafe = $this->ensure( 'Harbour Café menu', $this->cafe() );
		$hall = $this->ensure( 'Room hire', $this->hall() );
		\WP_CLI::success( sprintf( /* translators: 1: café list id, 2: hall list id. */ __( 'Harbour Café menu id %1$d. Room hire id %2$d.', 'cokama-price-lists' ), $cafe, $hall ) );
	}

	/**
	 * Create or reuse a list.
	 *
	 * @param string              $title Title.
	 * @param array<string,mixed> $data  Data.
	 * @return int
	 */
	private function ensure( $title, array $data ) {
		$id = $this->lists->find_by_title( $title );
		if ( $id ) {
			$this->lists->save( $id, $title, $data );
			return $id;
		}

		return $this->lists->create( $title, $data );
	}

	/**
	 * Café menu.
	 *
	 * @return array<string,mixed>
	 */
	private function cafe() {
		$data                   = Schema::blank();
		$data['layout']         = 'menu';
		$data['show_legend']    = true;
		$data['show_allergens'] = true;
		$data['sections']       = array(
			array(
				'title' => 'Breakfast',
				'items' => array(
					array(
						'name'        => 'Porridge with berries',
						'description' => 'Oats, milk and seasonal berries.',
						'price'       => 4.5,
						'tags'        => array( 'vegetarian' ),
						'allergens'   => array( 7 ),
					),
					array(
						'name'        => 'Sourdough toast',
						'description' => 'Butter or jam.',
						'price_kind'  => 'from',
						'price'       => 3.2,
						'tags'        => array( 'vegetarian' ),
						'allergens'   => array( 2, 7 ),
					),
				),
			),
			array(
				'title' => 'Lunch',
				'items' => array(
					array(
						'name'        => 'Tomato soup',
						'description' => 'Served with brown bread.',
						'price'       => 6.5,
						'tags'        => array( 'vegan', 'dairy_free' ),
						'allergens'   => array( 2 ),
					),
					array(
						'name'        => 'Catch of the day',
						'description' => 'Ask what came in this morning.',
						'price_kind'  => 'poa',
						'price'       => 0,
						'allergens'   => array( 5 ),
					),
				),
			),
			array(
				'title' => 'Drinks',
				'items' => array(
					array(
						'name'         => 'Flat white',
						'description'  => 'House espresso.',
						'price'        => 3.2,
						'price2_label' => 'Large',
						'price2'       => 3.8,
						'tags'         => array( 'popular' ),
						'allergens'    => array( 7 ),
					),
					array(
						'name'        => 'Ginger and lemon',
						'description' => 'Fresh ginger, honey optional.',
						'price'       => 3.5,
						'tags'        => array( 'new', 'spicy' ),
					),
				),
			),
		);

		return Schema::sanitize( $data );
	}

	/**
	 * Room hire list.
	 *
	 * @return array<string,mixed>
	 */
	private function hall() {
		$data             = Schema::blank();
		$data['layout']   = 'cards';
		$data['columns']  = 2;
		$data['sections'] = array(
			array(
				'title' => 'Main hall',
				'items' => array(
					array(
						'name'         => 'Main hall',
						'description'  => 'Seats 120. Tables and chairs included.',
						'price_label'  => 'Half day',
						'price'        => 80,
						'price2_label' => 'Full day',
						'price2'       => 140,
					),
				),
			),
			array(
				'title' => 'Meeting room',
				'items' => array(
					array(
						'name'         => 'Meeting room',
						'description'  => 'Seats 12. Screen and flipchart.',
						'price_label'  => 'Half day',
						'price'        => 35,
						'price2_label' => 'Full day',
						'price2'       => 60,
					),
				),
			),
			array(
				'title' => 'Kitchen',
				'items' => array(
					array(
						'name'         => 'Kitchen',
						'description'  => 'Prep kitchen for caterers.',
						'price_label'  => 'Half day',
						'price'        => 40,
						'price2_label' => 'Full day',
						'price2'       => 70,
					),
				),
			),
		);

		return Schema::sanitize( $data );
	}
}
