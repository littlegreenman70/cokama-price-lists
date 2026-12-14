<?php
/**
 * Price lists: one private post per list.
 *
 * Sections and items live in one post meta value. A café menu is a few dozen
 * items, so a custom table would add schema work without a useful gain.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Storage;

use Cokama\PriceLists\Support\Config;
use Cokama\PriceLists\Support\Schema;

/**
 * Register, read, save and duplicate lists.
 */
final class Lists {

	/**
	 * Register the post type.
	 *
	 * @return void
	 */
	public function register_post_type() {
		register_post_type(
			Config::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Price lists', 'cokama-price-lists' ),
					'singular_name' => __( 'Price list', 'cokama-price-lists' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'supports'            => array( 'title' ),
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'rewrite'             => false,
				'query_var'           => false,
			)
		);
	}

	/**
	 * All lists, title order.
	 *
	 * @return array<int,\WP_Post>
	 */
	public function all() {
		$posts = get_posts(
			array(
				'post_type'        => Config::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);

		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * One list post, or null.
	 *
	 * @param int $id Post id.
	 * @return \WP_Post|null
	 */
	public function get( $id ) {
		$post = get_post( (int) $id );
		if ( ! $post instanceof \WP_Post || Config::POST_TYPE !== $post->post_type ) {
			return null;
		}

		return $post;
	}

	/**
	 * Sanitized data for a list.
	 *
	 * @param int $id Post id.
	 * @return array<string,mixed>
	 */
	public function data( $id ) {
		$raw = get_post_meta( (int) $id, Config::META, true );

		return Schema::sanitize( $raw );
	}

	/**
	 * Create a list.
	 *
	 * @param string              $title Title.
	 * @param array<string,mixed> $data  Data.
	 * @return int Post id, or 0.
	 */
	public function create( $title, array $data = array() ) {
		$id = wp_insert_post(
			array(
				'post_type'   => Config::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => sanitize_text_field( $title ),
			),
			true
		);

		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}

		$this->save_data( (int) $id, $data );

		return (int) $id;
	}

	/**
	 * Save title and data.
	 *
	 * @param int                 $id    Post id.
	 * @param string              $title Title.
	 * @param array<string,mixed> $data  Data.
	 * @return bool
	 */
	public function save( $id, $title, array $data ) {
		$post = $this->get( $id );
		if ( ! $post ) {
			return false;
		}

		$result = wp_update_post(
			array(
				'ID'         => (int) $id,
				'post_title' => sanitize_text_field( $title ),
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			return false;
		}

		$this->save_data( (int) $id, $data );

		return true;
	}

	/**
	 * Save sanitized data.
	 *
	 * @param int                 $id   Post id.
	 * @param array<string,mixed> $data Data.
	 * @return void
	 */
	public function save_data( $id, array $data ) {
		update_post_meta( (int) $id, Config::META, Schema::sanitize( $data ) );
	}

	/**
	 * Duplicate a list.
	 *
	 * @param int $id Source id.
	 * @return int New id, or 0.
	 */
	public function duplicate( $id ) {
		$post = $this->get( $id );
		if ( ! $post ) {
			return 0;
		}

		$title = sprintf(
			/* translators: %s: original list title. */
			__( '%s (copy)', 'cokama-price-lists' ),
			$post->post_title
		);

		return $this->create( $title, $this->data( $id ) );
	}

	/**
	 * Delete a list.
	 *
	 * @param int $id Post id.
	 * @return bool
	 */
	public function delete( $id ) {
		if ( ! $this->get( $id ) ) {
			return false;
		}

		return (bool) wp_delete_post( (int) $id, true );
	}

	/**
	 * Find a published list by exact title.
	 *
	 * @param string $title Title.
	 * @return int
	 */
	public function find_by_title( $title ) {
		foreach ( $this->all() as $post ) {
			if ( $post->post_title === $title ) {
				return (int) $post->ID;
			}
		}

		return 0;
	}
}
