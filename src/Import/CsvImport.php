<?php
/**
 * One-off CSV import into a price list.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Import;

use Cokama\PriceLists\Support\Money;
use Cokama\PriceLists\Support\Schema;
use Cokama\PriceLists\Vendor\Cokama\Import\Exception\ImportException;
use Cokama\PriceLists\Vendor\Cokama\Import\Model\ReadOptions;
use Cokama\PriceLists\Vendor\Cokama\Import\Model\Source;
use Cokama\PriceLists\Vendor\Cokama\Import\Reader\SpreadsheetReader;

/**
 * Reads CSV through the shared import engine. XLSX is refused: the free
 * plugin does not ship PhpSpreadsheet.
 */
final class CsvImport {

	/**
	 * Required columns, in sample order.
	 *
	 * @return array<int,string>
	 */
	public static function columns() {
		return array( 'section', 'item', 'description', 'price', 'price 2 label', 'price 2', 'tags', 'allergens' );
	}

	/**
	 * Sample CSV body.
	 *
	 * @return string
	 */
	public static function sample() {
		$lines = array(
			implode( ',', self::columns() ),
			'Breakfast,Porridge with berries,Oats cooked in milk,4.50,,,Vegetarian,"7"',
			'Breakfast,Sourdough toast,With butter or jam,from 3.20,,,Vegetarian,"2,7"',
			'Lunch,Soup of the day,Ask at the counter,POA,,,Vegetarian,""',
			'Drinks,Flat white,Small or large,3.20,Large,3.80,Popular,7',
		);

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Preview rows from CSV bytes.
	 *
	 * @param string $bytes File bytes.
	 * @param string $name  File name.
	 * @return array{ok:bool,error:string,rows:array<int,array<string,mixed>>,data:array<string,mixed>}
	 */
	public function preview( $bytes, $name ) {
		try {
			$rows = $this->rows( $bytes, $name );
		} catch ( ImportException $exception ) {
			return array(
				'ok'    => false,
				'error' => $exception->getMessage(),
				'rows'  => array(),
				'data'  => Schema::blank(),
			);
		}

		if ( empty( $rows ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'The CSV file has no rows.', 'cokama-price-lists' ),
				'rows'  => array(),
				'data'  => Schema::blank(),
			);
		}

		$header = array_shift( $rows );
		$map    = $this->map_header( $header );
		if ( ! isset( $map['section'], $map['item'], $map['price'] ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'The CSV needs at least section, item and price columns.', 'cokama-price-lists' ),
				'rows'  => array(),
				'data'  => Schema::blank(),
			);
		}

		$preview  = array();
		$sections = array();
		$index    = array();

		foreach ( $rows as $row ) {
			$section = $this->cell( $row, $map, 'section' );
			$item    = $this->cell( $row, $map, 'item' );
			if ( '' === $section && '' === $item ) {
				continue;
			}
			if ( '' === $item ) {
				continue;
			}
			if ( '' === $section ) {
				$section = __( 'Menu', 'cokama-price-lists' );
			}

			$price     = Money::parse( $this->cell( $row, $map, 'price' ) );
			$price2    = Money::parse( $this->cell( $row, $map, 'price 2' ) );
			$record    = array(
				'section'      => $section,
				'name'         => $item,
				'description'  => $this->cell( $row, $map, 'description' ),
				'price_kind'   => $price['kind'],
				'price'        => $price['amount'],
				'price_raw'    => $this->cell( $row, $map, 'price' ),
				'price2_label' => $this->cell( $row, $map, 'price 2 label' ),
				'price2_kind'  => $price2['kind'],
				'price2'       => $price2['amount'],
				'tags'         => $this->cell( $row, $map, 'tags' ),
				'allergens'    => $this->cell( $row, $map, 'allergens' ),
			);
			$preview[] = $record;

			$key = strtolower( $section );
			if ( ! isset( $index[ $key ] ) ) {
				$index[ $key ] = count( $sections );
				$sections[]    = array(
					'title' => $section,
					'items' => array(),
				);
			}
			$sections[ $index[ $key ] ]['items'][] = $record;
		}

		$data             = Schema::blank();
		$data['sections'] = $sections;

		return array(
			'ok'    => true,
			'error' => '',
			'rows'  => $preview,
			'data'  => Schema::sanitize( $data ),
		);
	}

	/**
	 * Read CSV rows through the shared reader.
	 *
	 * @param string $bytes Bytes.
	 * @param string $name  Name.
	 * @return array<int,array<int,string>>
	 * @throws ImportException When the file cannot be read.
	 */
	private function rows( $bytes, $name ) {
		$source = new Source(
			array(
				'id'      => 'cokama_pl_csv',
				'type'    => Source::TYPE_CSV,
				'name'    => $name ? $name : 'menu.csv',
				'content' => $bytes,
			)
		);
		$table  = ( new SpreadsheetReader() )->read( $source, new ReadOptions( array( 'header_rows' => 0 ) ) );
		$rows   = array();

		foreach ( $table->rows() as $row ) {
			$cells = array();
			if ( ! is_array( $row ) ) {
				continue;
			}
			foreach ( $row as $cell ) {
				if ( is_array( $cell ) && isset( $cell['v'] ) ) {
					$cells[] = (string) $cell['v'];
				} else {
					$cells[] = is_scalar( $cell ) ? (string) $cell : '';
				}
			}
			$rows[] = $cells;
		}

		return $rows;
	}

	/**
	 * Map header labels to column indexes.
	 *
	 * @param array<int,string> $header Header row.
	 * @return array<string,int>
	 */
	private function map_header( array $header ) {
		$map = array();
		foreach ( $header as $index => $label ) {
			$key = strtolower( trim( (string) $label ) );
			$key = str_replace( array( '_', '-' ), ' ', $key );
			$key = preg_replace( '/\s+/', ' ', $key );
			if ( is_string( $key ) && '' !== $key ) {
				$map[ $key ] = (int) $index;
			}
		}

		return $map;
	}

	/**
	 * One cell.
	 *
	 * @param array<int,string> $row Row.
	 * @param array<string,int> $map Header map.
	 * @param string            $key Column.
	 * @return string
	 */
	private function cell( array $row, array $map, $key ) {
		if ( ! isset( $map[ $key ] ) ) {
			return '';
		}
		$index = $map[ $key ];

		return isset( $row[ $index ] ) ? trim( (string) $row[ $index ] ) : '';
	}
}
