<?php
/**
 * Uninstall. Never boots the plugin: only constants, the database and the
 * option that says whether the owner asked for removal.
 *
 * @package Cokama\PriceLists
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$cokama_pl_settings = get_option( 'cokama_pl_settings', array() );
$cokama_pl_remove   = is_array( $cokama_pl_settings ) && ! empty( $cokama_pl_settings['remove_on_uninstall'] );

if ( ! $cokama_pl_remove ) {
	return;
}

delete_option( 'cokama_pl_settings' );

$cokama_pl_posts = get_posts(
	array(
		'post_type'        => 'cokama_price_list',
		'post_status'      => 'any',
		'posts_per_page'   => -1,
		'fields'           => 'ids',
		'suppress_filters' => false,
	)
);

if ( is_array( $cokama_pl_posts ) ) {
	foreach ( $cokama_pl_posts as $cokama_pl_post_id ) {
		wp_delete_post( (int) $cokama_pl_post_id, true );
	}
}

$cokama_pl_users = get_users( array( 'fields' => 'ID' ) );
foreach ( $cokama_pl_users as $cokama_pl_user_id ) {
	delete_user_meta( (int) $cokama_pl_user_id, 'cokama_pl_pro_dismissed' );
}

delete_transient( 'cokama_pl_undo' );
