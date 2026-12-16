<?php
/**
 * Admin screens under Cokama Tools > Price Lists.
 *
 * @package Cokama\PriceLists
 */

namespace Cokama\PriceLists\Admin;

use Cokama\PriceLists\Frontend\Renderer;
use Cokama\PriceLists\Import\CsvImport;
use Cokama\PriceLists\Storage\Lists;
use Cokama\PriceLists\Support\Config;
use Cokama\PriceLists\Support\Schema;
use Cokama\PriceLists\Vendor\Cokama\Core\Core;
use Cokama\PriceLists\Vendor\Cokama\Import\Theme\Theme;

/**
 * List, editor, CSV import and settings.
 */
final class Admin {

	/**
	 * Core.
	 *
	 * @var Core
	 */
	private $core;

	/**
	 * Lists.
	 *
	 * @var Lists
	 */
	private $lists;

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Build the admin.
	 *
	 * @param Core     $core     Core.
	 * @param Lists    $lists    Lists.
	 * @param Renderer $renderer Renderer.
	 */
	public function __construct( Core $core, Lists $lists, Renderer $renderer ) {
		$this->core     = $core;
		$this->lists    = $lists;
		$this->renderer = $renderer;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_cokama_pl_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_cokama_pl_delete', array( $this, 'handle_delete' ) );
		add_action( 'admin_post_cokama_pl_duplicate', array( $this, 'handle_duplicate' ) );
		add_action( 'admin_post_cokama_pl_restore', array( $this, 'handle_restore' ) );
		add_action( 'admin_post_cokama_pl_settings', array( $this, 'handle_settings' ) );
		add_action( 'admin_post_cokama_pl_import', array( $this, 'handle_import' ) );
		add_action( 'admin_post_cokama_pl_sample', array( $this, 'handle_sample' ) );
		add_action( 'wp_ajax_cokama_pl_preview', array( $this, 'handle_preview' ) );
		add_action( 'wp_ajax_cokama_pl_dismiss_pro', array( $this, 'handle_dismiss_pro' ) );
		add_action( 'admin_notices', array( $this, 'undo_notice' ) );
	}

	/**
	 * Menu.
	 *
	 * @return void
	 */
	public function menu() {
		$this->core->menu()->add_submenu(
			__( 'Cokama Price Lists', 'cokama-price-lists' ),
			__( 'Price Lists', 'cokama-price-lists' ),
			COKAMA_PL_SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Assets.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( ! $this->core->is_our_screen( $hook ) ) {
			return;
		}
		wp_enqueue_style( 'cokama-pl-admin', COKAMA_PL_URL . 'assets/css/admin.css', array(), COKAMA_PL_VERSION );
		wp_enqueue_style( 'cokama-pl-frontend', COKAMA_PL_URL . 'assets/css/frontend.css', array(), COKAMA_PL_VERSION );
		wp_enqueue_script( 'cokama-pl-admin', COKAMA_PL_URL . 'assets/js/admin.js', array( 'wp-i18n' ), COKAMA_PL_VERSION, true );
		wp_set_script_translations( 'cokama-pl-admin', 'cokama-price-lists', COKAMA_PL_DIR . 'languages' );
		wp_localize_script(
			'cokama-pl-admin',
			'cokamaPlAdmin',
			array(
				'ajax'  => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce' => wp_create_nonce( 'cokama_pl_preview' ),
			)
		);
	}

	/**
	 * Screen router.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You cannot manage price lists.', 'cokama-price-lists' ) );
		}

		$action = '';
		$id     = 0;
		if ( isset( $_GET['action'] ) || isset( $_GET['list'] ) ) {
			check_admin_referer( 'cokama_pl_screen' );
			$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( (string) $_GET['action'] ) ) : '';
			$id     = isset( $_GET['list'] ) ? absint( wp_unslash( (string) $_GET['list'] ) ) : 0;
		}

		echo '<div class="wrap cokama-pl-admin">';
		$this->pro_link();

		if ( 'edit' === $action || 'add' === $action ) {
			$this->editor( $id );
		} elseif ( 'import' === $action ) {
			$this->import_screen( $id );
		} elseif ( 'settings' === $action ) {
			$this->settings_screen();
		} else {
			$this->list_screen();
		}

		echo '</div>';
	}

	/**
	 * List screen.
	 *
	 * @return void
	 */
	private function list_screen() {
		$lists = $this->lists->all();
		echo '<h1>' . esc_html__( 'Price Lists', 'cokama-price-lists' ) . '</h1>';
		echo '<p><a class="button button-primary" href="' . esc_url( $this->url( array( 'action' => 'add' ) ) ) . '">' . esc_html__( 'Add price list', 'cokama-price-lists' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( $this->url( array( 'action' => 'settings' ) ) ) . '">' . esc_html__( 'Settings', 'cokama-price-lists' ) . '</a></p>';

		if ( empty( $lists ) ) {
			echo '<div class="cokama-pl-empty">';
			echo '<h2>' . esc_html__( 'No price lists yet', 'cokama-price-lists' ) . '</h2>';
			echo '<p>' . esc_html__( 'Add a menu or a price list, then place it on a page with the shortcode, the block or the Elementor widget.', 'cokama-price-lists' ) . '</p>';
			echo '<p><a class="button button-primary" href="' . esc_url( $this->url( array( 'action' => 'add' ) ) ) . '">' . esc_html__( 'Add price list', 'cokama-price-lists' ) . '</a></p>';
			echo '</div>';
			return;
		}

		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Title', 'cokama-price-lists' ) . '</th><th>' . esc_html__( 'Shortcode', 'cokama-price-lists' ) . '</th><th>' . esc_html__( 'Actions', 'cokama-price-lists' ) . '</th></tr></thead><tbody>';
		foreach ( $lists as $post ) {
			$code = '[cokama_price_list id="' . (int) $post->ID . '"]';
			echo '<tr><td><a href="' . esc_url(
				$this->url(
					array(
						'action' => 'edit',
						'list'   => (int) $post->ID,
					)
				)
			) . '">' . esc_html( $post->post_title ) . '</a></td>';
			echo '<td><code class="cokama-pl-code">' . esc_html( $code ) . '</code> <button type="button" class="button cokama-pl-copy" data-code="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'cokama-price-lists' ) . '</button></td>';
			echo '<td>';
			echo '<a href="' . esc_url(
				$this->url(
					array(
						'action' => 'edit',
						'list'   => (int) $post->ID,
					)
				)
			) . '">' . esc_html__( 'Edit', 'cokama-price-lists' ) . '</a> · ';
			echo '<a href="' . esc_url( $this->action_url( 'cokama_pl_duplicate', (int) $post->ID ) ) . '">' . esc_html__( 'Duplicate list', 'cokama-price-lists' ) . '</a> · ';
			echo '<a href="' . esc_url(
				$this->url(
					array(
						'action' => 'import',
						'list'   => (int) $post->ID,
					)
				)
			) . '">' . esc_html__( 'Import CSV', 'cokama-price-lists' ) . '</a>';
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Editor.
	 *
	 * @param int $id List id.
	 * @return void
	 */
	private function editor( $id ) {
		$post  = $id ? $this->lists->get( $id ) : null;
		$data  = $post ? $this->lists->data( $id ) : Schema::blank();
		$title = $post ? $post->post_title : '';
		if ( $id && ! $post ) {
			echo '<p>' . esc_html__( 'That price list was not found.', 'cokama-price-lists' ) . '</p>';
			return;
		}

		echo '<h1>' . esc_html( $post ? __( 'Edit price list', 'cokama-price-lists' ) : __( 'Add price list', 'cokama-price-lists' ) ) . '</h1>';
		echo '<div id="cokama-pl-section-undo" class="notice notice-success cokama-notice" hidden><p>' . esc_html__( 'Section deleted.', 'cokama-price-lists' ) . ' <button type="button" class="button-link" id="cokama-pl-undo-section">' . esc_html__( 'Undo', 'cokama-price-lists' ) . '</button></p></div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="cokama-pl-editor" id="cokama-pl-editor">';
		echo '<input type="hidden" name="action" value="cokama_pl_save" />';
		echo '<input type="hidden" name="list_id" value="' . esc_attr( (string) (int) $id ) . '" />';
		wp_nonce_field( 'cokama_pl_save' );

		echo '<p><label>' . esc_html__( 'Title', 'cokama-price-lists' ) . ' <input type="text" name="title" class="regular-text" value="' . esc_attr( $title ) . '" required /></label></p>';

		echo '<p><label>' . esc_html__( 'Layout', 'cokama-price-lists' ) . ' <select name="layout">';
		foreach ( Config::layouts() as $key => $label ) {
			echo '<option value="' . esc_attr( (string) $key ) . '"' . selected( $data['layout'], $key, false ) . '>' . esc_html( (string) $label ) . '</option>';
		}
		echo '</select></label> ';

		echo '<label>' . esc_html__( 'Theme', 'cokama-price-lists' ) . ' <select name="theme">';
		foreach ( Theme::themes() as $key => $theme ) {
			$label = isset( $theme['label'] ) ? (string) $theme['label'] : (string) $key;
			echo '<option value="' . esc_attr( (string) $key ) . '"' . selected( $data['theme'], $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label> ';

		echo '<label>' . esc_html__( 'Accent', 'cokama-price-lists' ) . ' <input type="color" name="accent" value="' . esc_attr( (string) $data['accent'] ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Cards columns', 'cokama-price-lists' ) . ' <select name="columns">';
		for ( $i = 1; $i <= 3; $i++ ) {
			echo '<option value="' . esc_attr( (string) $i ) . '"' . selected( (int) $data['columns'], $i, false ) . '>' . esc_html( (string) $i ) . '</option>';
		}
		echo '</select></label></p>';

		echo '<p><label><input type="checkbox" name="show_legend" value="1"' . checked( ! empty( $data['show_legend'] ), true, false ) . ' /> ' . esc_html__( 'Show tag legend', 'cokama-price-lists' ) . '</label> ';
		echo '<label><input type="checkbox" name="show_allergens" value="1"' . checked( ! empty( $data['show_allergens'] ), true, false ) . ' /> ' . esc_html__( 'Show allergen key', 'cokama-price-lists' ) . '</label></p>';

		echo '<p><label>' . esc_html__( 'Currency symbol', 'cokama-price-lists' ) . ' <input type="text" name="currency_symbol" value="' . esc_attr( (string) $data['currency_symbol'] ) . '" class="small-text" /></label> ';
		echo '<label>' . esc_html__( 'Position', 'cokama-price-lists' ) . ' <input type="text" name="currency_position" value="' . esc_attr( (string) $data['currency_position'] ) . '" class="small-text" placeholder="before" /></label> ';
		echo '<label>' . esc_html__( 'Decimals', 'cokama-price-lists' ) . ' <input type="text" name="currency_decimals" value="' . esc_attr( (string) $data['currency_decimals'] ) . '" class="small-text" /></label></p>';

		echo '<div id="cokama-pl-sections">';
		foreach ( $data['sections'] as $s => $section ) {
			$this->section_fields( (int) $s, $section );
		}
		echo '</div>';
		echo '<p><button type="button" class="button" id="cokama-pl-add-section">' . esc_html__( 'Add section', 'cokama-price-lists' ) . '</button></p>';

		if ( $post ) {
			$code = '[cokama_price_list id="' . (int) $post->ID . '"]';
			echo '<p><code>' . esc_html( $code ) . '</code> <button type="button" class="button cokama-pl-copy" data-code="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'cokama-price-lists' ) . '</button></p>';
		}

		echo '<div class="cokama-pl-preview-tools">';
		echo '<button type="button" class="button" data-preview="desktop">' . esc_html__( 'Desktop', 'cokama-price-lists' ) . '</button> ';
		echo '<button type="button" class="button" data-preview="tablet">' . esc_html__( 'Tablet', 'cokama-price-lists' ) . '</button> ';
		echo '<button type="button" class="button" data-preview="phone">' . esc_html__( 'Phone', 'cokama-price-lists' ) . '</button>';
		echo '</div>';
		echo '<div id="cokama-pl-preview" class="cokama-pl-preview is-desktop"></div>';

		submit_button( __( 'Save price list', 'cokama-price-lists' ) );
		echo '</form>';

		if ( $post ) {
			echo '<p><a href="' . esc_url( $this->action_url( 'cokama_pl_delete', (int) $post->ID ) ) . '">' . esc_html__( 'Delete price list', 'cokama-price-lists' ) . '</a></p>';
		}
	}

	/**
	 * One section in the editor.
	 *
	 * @param int                 $index   Index.
	 * @param array<string,mixed> $section Section.
	 * @return void
	 */
	private function section_fields( $index, array $section ) {
		echo '<fieldset class="cokama-pl-section" data-section="' . esc_attr( (string) $index ) . '" draggable="true">';
		echo '<legend>' . esc_html__( 'Section', 'cokama-price-lists' ) . '</legend>';
		echo '<input type="hidden" name="sections[' . esc_attr( (string) $index ) . '][id]" value="' . esc_attr( isset( $section['id'] ) ? (string) $section['id'] : '' ) . '" />';
		echo '<p><label>' . esc_html__( 'Section title', 'cokama-price-lists' ) . ' <input type="text" name="sections[' . esc_attr( (string) $index ) . '][title]" value="' . esc_attr( isset( $section['title'] ) ? (string) $section['title'] : '' ) . '" /></label> ';
		echo '<button type="button" class="button cokama-pl-up">' . esc_html__( 'Move up', 'cokama-price-lists' ) . '</button> ';
		echo '<button type="button" class="button cokama-pl-down">' . esc_html__( 'Move down', 'cokama-price-lists' ) . '</button> ';
		echo '<button type="button" class="button cokama-pl-delete-section">' . esc_html__( 'Delete section', 'cokama-price-lists' ) . '</button></p>';
		echo '<div class="cokama-pl-items">';
		$items = isset( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
		foreach ( $items as $i => $item ) {
			$this->item_fields( (int) $index, (int) $i, is_array( $item ) ? $item : array() );
		}
		echo '</div>';
		echo '<p><button type="button" class="button cokama-pl-add-item">' . esc_html__( 'Add item', 'cokama-price-lists' ) . '</button></p>';
		echo '</fieldset>';
	}

	/**
	 * One item in the editor.
	 *
	 * @param int                 $section Section index.
	 * @param int                 $index   Item index.
	 * @param array<string,mixed> $item    Item.
	 * @return void
	 */
	private function item_fields( $section, $index, array $item ) {
		$base = 'sections[' . (int) $section . '][items][' . (int) $index . ']';
		echo '<div class="cokama-pl-item" draggable="true">';
		echo '<input type="hidden" name="' . esc_attr( $base ) . '[id]" value="' . esc_attr( isset( $item['id'] ) ? (string) $item['id'] : '' ) . '" />';
		echo '<p><label>' . esc_html__( 'Item', 'cokama-price-lists' ) . ' <input type="text" class="cokama-pl-quick-name" name="' . esc_attr( $base ) . '[name]" value="' . esc_attr( isset( $item['name'] ) ? (string) $item['name'] : '' ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Price', 'cokama-price-lists' ) . ' <input type="text" class="cokama-pl-quick-price" name="' . esc_attr( $base ) . '[price]" value="' . esc_attr( $this->price_value( $item, 'price' ) ) . '" /></label></p>';
		echo '<p><label>' . esc_html__( 'Description', 'cokama-price-lists' ) . '<br /><textarea name="' . esc_attr( $base ) . '[description]" rows="2" class="large-text">' . esc_textarea( isset( $item['description'] ) ? (string) $item['description'] : '' ) . '</textarea></label></p>';
		echo '<p><label>' . esc_html__( 'First price label', 'cokama-price-lists' ) . ' <input type="text" name="' . esc_attr( $base ) . '[price_label]" value="' . esc_attr( isset( $item['price_label'] ) ? (string) $item['price_label'] : '' ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Second price label', 'cokama-price-lists' ) . ' <input type="text" name="' . esc_attr( $base ) . '[price2_label]" value="' . esc_attr( isset( $item['price2_label'] ) ? (string) $item['price2_label'] : '' ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Second price', 'cokama-price-lists' ) . ' <input type="text" name="' . esc_attr( $base ) . '[price2]" value="' . esc_attr( $this->price_value( $item, 'price2' ) ) . '" /></label></p>';
		echo '<p>' . esc_html__( 'Tags', 'cokama-price-lists' ) . ' ';
		$tags = isset( $item['tags'] ) && is_array( $item['tags'] ) ? $item['tags'] : array();
		foreach ( Config::tags() as $key => $label ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $base ) . '[tags][]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $tags, true ), true, false ) . ' /> ' . esc_html( $label ) . '</label> ';
		}
		$custom = array();
		foreach ( $tags as $tag ) {
			if ( ! isset( Config::tags()[ $tag ] ) ) {
				$custom[] = $tag;
			}
		}
		echo '<label>' . esc_html__( 'Custom tags', 'cokama-price-lists' ) . ' <input type="text" name="' . esc_attr( $base ) . '[custom_tags]" value="' . esc_attr( implode( ', ', $custom ) ) . '" /></label></p>';
		echo '<p>' . esc_html__( 'Allergens', 'cokama-price-lists' ) . ' ';
		$allergens = isset( $item['allergens'] ) && is_array( $item['allergens'] ) ? $item['allergens'] : array();
		foreach ( Config::allergens() as $number => $label ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $base ) . '[allergens][]" value="' . esc_attr( (string) $number ) . '"' . checked( in_array( (int) $number, array_map( 'intval', $allergens ), true ), true, false ) . ' /> ' . esc_html( (string) $number . ' ' . $label ) . '</label> ';
		}
		echo '</p>';
		echo '<p><label><input type="checkbox" name="' . esc_attr( $base ) . '[hidden]" value="1"' . checked( ! empty( $item['hidden'] ), true, false ) . ' /> ' . esc_html__( 'Hidden', 'cokama-price-lists' ) . '</label> ';
		echo '<button type="button" class="button cokama-pl-item-up">' . esc_html__( 'Move item up', 'cokama-price-lists' ) . '</button> ';
		echo '<button type="button" class="button cokama-pl-item-down">' . esc_html__( 'Move item down', 'cokama-price-lists' ) . '</button></p>';
		/**
		 * Print extra fields for one item in the editor.
		 *
		 * @param string              $base Field name prefix, already escaped by the add-on.
		 * @param array<string,mixed> $item Item data.
		 */
		do_action( 'cokama_pl_item_fields', $base, $item );
		echo '</div>';
	}

	/**
	 * Price field value for the editor.
	 *
	 * @param array<string,mixed> $item Item.
	 * @param string              $key  Key.
	 * @return string
	 */
	private function price_value( array $item, $key ) {
		$kind = isset( $item[ $key . '_kind' ] ) ? (string) $item[ $key . '_kind' ] : 'amount';
		if ( 'poa' === $kind ) {
			return 'POA';
		}
		$amount = isset( $item[ $key ] ) ? (string) $item[ $key ] : '';
		if ( 'from' === $kind ) {
			return 'from ' . $amount;
		}

		return $amount;
	}

	/**
	 * Import screen.
	 *
	 * @param int $id List id.
	 * @return void
	 */
	private function import_screen( $id ) {
		$post = $this->lists->get( $id );
		if ( ! $post ) {
			echo '<p>' . esc_html__( 'Choose a price list before importing.', 'cokama-price-lists' ) . '</p>';
			return;
		}
		echo '<h1>' . esc_html__( 'Import CSV', 'cokama-price-lists' ) . '</h1>';
		echo '<p>' . esc_html__( 'Upload a CSV with columns section, item, description, price, price 2 label, price 2, tags and allergens. You will see a preview before anything is saved.', 'cokama-price-lists' ) . '</p>';
		echo '<p><a href="' . esc_url( $this->action_url( 'cokama_pl_sample', 0 ) ) . '">' . esc_html__( 'Download sample CSV', 'cokama-price-lists' ) . '</a></p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data">';
		echo '<input type="hidden" name="action" value="cokama_pl_import" />';
		echo '<input type="hidden" name="list_id" value="' . esc_attr( (string) (int) $id ) . '" />';
		wp_nonce_field( 'cokama_pl_import' );
		$accept = (string) apply_filters( 'cokama_pl_import_accept', '.csv,text/csv' );
		echo '<p><input type="file" name="csv" accept="' . esc_attr( $accept ) . '" required /></p>';
		submit_button( __( 'Preview import', 'cokama-price-lists' ) );
		echo '</form>';

		$preview = get_transient( 'cokama_pl_import_' . get_current_user_id() );
		if ( is_array( $preview ) && ! empty( $preview['rows'] ) ) {
			echo '<h2>' . esc_html__( 'Preview', 'cokama-price-lists' ) . '</h2>';
			echo '<table class="widefat striped" id="cokama-pl-import-preview"><thead><tr><th>Section</th><th>Item</th><th>Price</th><th>Tags</th><th>Allergens</th></tr></thead><tbody>';
			foreach ( $preview['rows'] as $row ) {
				echo '<tr><td>' . esc_html( (string) $row['section'] ) . '</td><td>' . esc_html( (string) $row['name'] ) . '</td><td>' . esc_html( (string) $row['price_raw'] ) . '</td><td>' . esc_html( (string) $row['tags'] ) . '</td><td>' . esc_html( (string) $row['allergens'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="cokama_pl_import" />';
			echo '<input type="hidden" name="list_id" value="' . esc_attr( (string) (int) $id ) . '" />';
			echo '<input type="hidden" name="confirm" value="1" />';
			wp_nonce_field( 'cokama_pl_import' );
			submit_button( __( 'Save imported items', 'cokama-price-lists' ) );
			echo '</form>';
		}
	}

	/**
	 * Settings.
	 *
	 * @return void
	 */
	private function settings_screen() {
		$settings = Config::all();
		echo '<h1>' . esc_html__( 'Price list settings', 'cokama-price-lists' ) . '</h1>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="cokama_pl_settings" />';
		wp_nonce_field( 'cokama_pl_settings' );
		echo '<table class="form-table">';
		echo '<tr><th>' . esc_html__( 'Currency symbol', 'cokama-price-lists' ) . '</th><td><input type="text" name="currency_symbol" value="' . esc_attr( (string) $settings['currency_symbol'] ) . '" /></td></tr>';
		echo '<tr><th>' . esc_html__( 'Symbol position', 'cokama-price-lists' ) . '</th><td><select name="currency_position">';
		foreach ( array(
			''             => __( 'Site default', 'cokama-price-lists' ),
			'before'       => '€12.00',
			'after'        => '12.00€',
			'before_space' => '€ 12.00',
			'after_space'  => '12.00 €',
		) as $key => $label ) {
			echo '<option value="' . esc_attr( (string) $key ) . '"' . selected( (string) $settings['currency_position'], (string) $key, false ) . '>' . esc_html( (string) $label ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th>' . esc_html__( 'Decimals', 'cokama-price-lists' ) . '</th><td><input type="number" min="0" max="4" name="currency_decimals" value="' . esc_attr( (string) $settings['currency_decimals'] ) . '" /></td></tr>';
		echo '<tr><th>' . esc_html__( 'Thousands separator', 'cokama-price-lists' ) . '</th><td><input type="text" name="currency_thousands" value="' . esc_attr( (string) $settings['currency_thousands'] ) . '" maxlength="1" /></td></tr>';
		echo '<tr><th>' . esc_html__( 'Decimal separator', 'cokama-price-lists' ) . '</th><td><input type="text" name="currency_decimal" value="' . esc_attr( (string) $settings['currency_decimal'] ) . '" maxlength="1" /></td></tr>';
		echo '<tr><th>' . esc_html__( 'Remove data on uninstall', 'cokama-price-lists' ) . '</th><td><label><input type="checkbox" name="remove_on_uninstall" value="1"' . checked( ! empty( $settings['remove_on_uninstall'] ), true, false ) . ' /> ' . esc_html__( 'Delete price lists and settings when the plugin is uninstalled.', 'cokama-price-lists' ) . '</label></td></tr>';
		echo '</table>';
		submit_button();
		echo '</form>';
	}

	/**
	 * Save list.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You cannot manage price lists.', 'cokama-price-lists' ) );
		}
		check_admin_referer( 'cokama_pl_save' );
		$id    = isset( $_POST['list_id'] ) ? absint( wp_unslash( (string) $_POST['list_id'] ) ) : 0;
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['title'] ) ) : '';
		$data  = $this->posted_data();

		if ( $id ) {
			$this->lists->save( $id, $title, $data );
		} else {
			$id = $this->lists->create( $title ? $title : __( 'Price list', 'cokama-price-lists' ), $data );
		}

		wp_safe_redirect(
			$this->url(
				array(
					'action' => 'edit',
					'list'   => $id,
					'saved'  => 1,
				)
			)
		);
		exit;
	}

	/**
	 * Delete list, keeping an undo copy.
	 *
	 * @return void
	 */
	public function handle_delete() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You cannot manage price lists.', 'cokama-price-lists' ) );
		}
		check_admin_referer( 'cokama_pl_delete' );
		$id   = isset( $_GET['list'] ) ? absint( wp_unslash( (string) $_GET['list'] ) ) : 0;
		$post = $this->lists->get( $id );
		if ( $post ) {
			set_transient(
				Config::UNDO,
				array(
					'title' => $post->post_title,
					'data'  => $this->lists->data( $id ),
				),
				HOUR_IN_SECONDS
			);
			$this->lists->delete( $id );
		}
		wp_safe_redirect( $this->url( array( 'deleted' => 1 ) ) );
		exit;
	}

	/**
	 * Restore the last deleted list.
	 *
	 * @return void
	 */
	public function handle_restore() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You cannot manage price lists.', 'cokama-price-lists' ) );
		}
		check_admin_referer( 'cokama_pl_restore' );
		$undo = get_transient( Config::UNDO );
		if ( is_array( $undo ) && isset( $undo['title'], $undo['data'] ) && is_array( $undo['data'] ) ) {
			$this->lists->create( (string) $undo['title'], $undo['data'] );
			delete_transient( Config::UNDO );
		}
		wp_safe_redirect( $this->url() );
		exit;
	}

	/**
	 * Duplicate.
	 *
	 * @return void
	 */
	public function handle_duplicate() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You cannot manage price lists.', 'cokama-price-lists' ) );
		}
		check_admin_referer( 'cokama_pl_duplicate' );
		$id  = isset( $_GET['list'] ) ? absint( wp_unslash( (string) $_GET['list'] ) ) : 0;
		$new = $this->lists->duplicate( $id );
		wp_safe_redirect(
			$this->url(
				array(
					'action' => 'edit',
					'list'   => $new,
				)
			)
		);
		exit;
	}

	/**
	 * Settings save.
	 *
	 * @return void
	 */
	public function handle_settings() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You cannot manage price lists.', 'cokama-price-lists' ) );
		}
		check_admin_referer( 'cokama_pl_settings' );
		$settings = array(
			'currency_symbol'     => isset( $_POST['currency_symbol'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['currency_symbol'] ) ) : '',
			'currency_position'   => isset( $_POST['currency_position'] ) ? sanitize_key( wp_unslash( (string) $_POST['currency_position'] ) ) : '',
			'currency_decimals'   => isset( $_POST['currency_decimals'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['currency_decimals'] ) ) : '',
			'currency_thousands'  => isset( $_POST['currency_thousands'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['currency_thousands'] ) ) : '',
			'currency_decimal'    => isset( $_POST['currency_decimal'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['currency_decimal'] ) ) : '',
			'remove_on_uninstall' => ! empty( $_POST['remove_on_uninstall'] ),
		);
		update_option( Config::OPTION, $settings );
		wp_safe_redirect(
			$this->url(
				array(
					'action' => 'settings',
					'saved'  => 1,
				)
			)
		);
		exit;
	}

	/**
	 * CSV preview or save.
	 *
	 * @return void
	 */
	public function handle_import() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You cannot manage price lists.', 'cokama-price-lists' ) );
		}
		check_admin_referer( 'cokama_pl_import' );
		$id = isset( $_POST['list_id'] ) ? absint( wp_unslash( (string) $_POST['list_id'] ) ) : 0;
		if ( ! empty( $_POST['confirm'] ) ) {
			$preview = get_transient( 'cokama_pl_import_' . get_current_user_id() );
			if ( is_array( $preview ) && isset( $preview['data'] ) && is_array( $preview['data'] ) && $this->lists->get( $id ) ) {
				$current             = $this->lists->data( $id );
				$current['sections'] = $preview['data']['sections'];
				$this->lists->save_data( $id, $current );
				delete_transient( 'cokama_pl_import_' . get_current_user_id() );
			}
			wp_safe_redirect(
				$this->url(
					array(
						'action' => 'edit',
						'list'   => $id,
					)
				)
			);
			exit;
		}

		$tmp  = isset( $_FILES['csv']['tmp_name'] ) ? sanitize_text_field( wp_unslash( (string) $_FILES['csv']['tmp_name'] ) ) : '';
		$name = isset( $_FILES['csv']['name'] ) ? sanitize_file_name( wp_unslash( (string) $_FILES['csv']['name'] ) ) : 'menu.csv';
		$size = isset( $_FILES['csv']['size'] ) ? absint( wp_unslash( $_FILES['csv']['size'] ) ) : 0;
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) ) {
			wp_safe_redirect(
				$this->url(
					array(
						'action' => 'import',
						'list'   => $id,
					)
				)
			);
			exit;
		}
		$max_bytes = (int) apply_filters( 'cokama_pl_import_max_bytes', 1048576 );
		if ( $size <= 0 || $size > $max_bytes ) {
			wp_die( esc_html( sprintf( /* translators: %d: size in megabytes. */ __( 'Choose a file smaller than %d MB.', 'cokama-price-lists' ), max( 1, (int) ceil( $max_bytes / 1048576 ) ) ) ) );
		}
		$bytes = $this->read_upload( $tmp );
		/**
		 * Handle an uploaded import file before the built-in CSV reader.
		 *
		 * Return a preview array with keys ok, error, rows and data, or null to
		 * let the CSV reader handle the file.
		 *
		 * @param array<string,mixed>|null $result Preview result.
		 * @param string                   $bytes  Uploaded bytes.
		 * @param string                   $name   File name.
		 * @param int                      $id     List id.
		 */
		$result = apply_filters( 'cokama_pl_import_preview', null, $bytes, $name, $id );
		if ( ! is_array( $result ) ) {
			$result = ( new CsvImport() )->preview( $bytes, $name );
		}
		if ( empty( $result['ok'] ) ) {
			wp_die( esc_html( (string) $result['error'] ) );
		}
		set_transient( 'cokama_pl_import_' . get_current_user_id(), $result, HOUR_IN_SECONDS );
		wp_safe_redirect(
			$this->url(
				array(
					'action' => 'import',
					'list'   => $id,
				)
			)
		);
		exit;
	}

	/**
	 * Sample CSV download.
	 *
	 * @return void
	 */
	public function handle_sample() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You cannot manage price lists.', 'cokama-price-lists' ) );
		}
		check_admin_referer( 'cokama_pl_sample' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=cokama-price-list-sample.csv' );
		echo wp_kses( CsvImport::sample(), array() );
		exit;
	}

	/**
	 * Live preview.
	 *
	 * @return void
	 */
	public function handle_preview() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do that.', 'cokama-price-lists' ) ), 403 );
		}
		check_ajax_referer( 'cokama_pl_preview', 'nonce' );
		$id = isset( $_POST['list_id'] ) ? absint( wp_unslash( (string) $_POST['list_id'] ) ) : 0;
		wp_send_json_success(
			array(
				'html' => $this->renderer->render_data( $this->posted_data(), array(), $id ),
			)
		);
	}

	/**
	 * Dismiss the Pro link.
	 *
	 * @return void
	 */
	public function handle_dismiss_pro() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_send_json_error( null, 403 );
		}
		check_ajax_referer( 'cokama_pl_dismiss_pro', 'nonce' );
		update_user_meta( get_current_user_id(), 'cokama_pl_pro_dismissed', 1 );
		wp_send_json_success();
	}

	/**
	 * Undo notice after a delete.
	 *
	 * @return void
	 */
	public function undo_notice() {
		if ( ! current_user_can( Config::capability() ) ) {
			return;
		}
		$undo = get_transient( Config::UNDO );
		if ( ! is_array( $undo ) ) {
			return;
		}
		$url = $this->action_url( 'cokama_pl_restore', 0 );
		echo '<div class="notice notice-success cokama-notice"><p>' . esc_html__( 'Price list deleted.', 'cokama-price-lists' ) . ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Undo', 'cokama-price-lists' ) . '</a></p></div>';
	}

	/**
	 * Posted editor fields to schema data.
	 *
	 * @return array<string,mixed>
	 */
	private function posted_data() {
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			check_ajax_referer( 'cokama_pl_preview', 'nonce' );
		} else {
			check_admin_referer( 'cokama_pl_save' );
		}

		$raw      = array(
			'layout'            => isset( $_POST['layout'] ) ? sanitize_key( wp_unslash( (string) $_POST['layout'] ) ) : 'menu',
			'theme'             => isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( (string) $_POST['theme'] ) ) : 'clean',
			'accent'            => isset( $_POST['accent'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['accent'] ) ) : '',
			'columns'           => isset( $_POST['columns'] ) ? absint( wp_unslash( (string) $_POST['columns'] ) ) : 2,
			'show_legend'       => ! empty( $_POST['show_legend'] ),
			'show_allergens'    => ! empty( $_POST['show_allergens'] ),
			'currency_symbol'   => isset( $_POST['currency_symbol'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['currency_symbol'] ) ) : '',
			'currency_position' => isset( $_POST['currency_position'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['currency_position'] ) ) : '',
			'currency_decimals' => isset( $_POST['currency_decimals'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['currency_decimals'] ) ) : '',
			'sections'          => array(),
		);
		$sections = isset( $_POST['sections'] ) && is_array( $_POST['sections'] ) ? map_deep( wp_unslash( $_POST['sections'] ), 'sanitize_text_field' ) : array();
		foreach ( $sections as $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}
			$items = isset( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
			foreach ( $items as $i => $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$tags = isset( $item['tags'] ) && is_array( $item['tags'] ) ? $item['tags'] : array();
				if ( ! empty( $item['custom_tags'] ) ) {
					$tags[] = (string) $item['custom_tags'];
				}
				$items[ $i ]['tags'] = $tags;
			}
			$section['items']  = $items;
			$raw['sections'][] = $section;
		}

		return Schema::sanitize( $raw );
	}

	/**
	 * Read an uploaded CSV from the local temp file.
	 *
	 * @param string $tmp Temp path.
	 * @return string
	 */
	private function read_upload( $tmp ) {
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		WP_Filesystem();
		if ( $wp_filesystem ) {
			$contents = $wp_filesystem->get_contents( $tmp );
			if ( is_string( $contents ) ) {
				return $contents;
			}
		}

		return '';
	}

	/**
	 * Admin URL.
	 *
	 * @param array<string,mixed> $args Args.
	 * @return string
	 */
	private function url( array $args = array() ) {
		$url = add_query_arg( array_merge( array( 'page' => COKAMA_PL_SLUG ), $args ), admin_url( 'admin.php' ) );
		if ( ! empty( $args ) ) {
			// This site's wp_nonce_url() returns esc_html(), which turns a redirect into a broken query string.
			$url = add_query_arg( '_wpnonce', wp_create_nonce( 'cokama_pl_screen' ), $url );
		}

		return $url;
	}

	/**
	 * Nonced action URL.
	 *
	 * @param string $action Action.
	 * @param int    $id     List id.
	 * @return string
	 */
	private function action_url( $action, $id ) {
		return add_query_arg(
			'_wpnonce',
			wp_create_nonce( $action ),
			add_query_arg(
				array(
					'action' => $action,
					'list'   => (int) $id,
				),
				admin_url( 'admin-post.php' )
			)
		);
	}

	/**
	 * One dismissible Pro link.
	 *
	 * @return void
	 */
	private function pro_link() {
		if ( get_user_meta( get_current_user_id(), 'cokama_pl_pro_dismissed', true ) ) {
			return;
		}
		$url = 'https://cokama.com/plugins/cokama-price-lists/?utm_source=wp-plugin&utm_medium=link&utm_campaign=pl-free';
		echo '<p class="cokama-pl-pro">' . esc_html__( 'Want offers, supplier-feed prices and a printable menu?', 'cokama-price-lists' ) . ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Cokama All Access: every Cokama Pro plugin, $10/year + VAT, 30-day money-back', 'cokama-price-lists' ) . '</a> ';
		echo '<button type="button" class="button-link" id="cokama-pl-dismiss-pro" data-nonce="' . esc_attr( wp_create_nonce( 'cokama_pl_dismiss_pro' ) ) . '">' . esc_html__( 'Dismiss', 'cokama-price-lists' ) . '</button></p>';
	}
}
