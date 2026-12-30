<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its
 * settings and data, unless "Keep data when the plugin is deleted" is ticked
 * in its settings. On multisite every site is cleaned up.
 *
 * This removes the plugin posts synced from GitHub, their categories, and the GitHub token.
 *
 * @package Plugins_Showcase
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's data from the current site.
 */
function plugins_showcase_uninstall_site() {
	global $wpdb;

	if ( 'yes' === get_option( 'plugins_showcase_keep_data' ) ) {
		return;
	}

	$post_ids = get_posts(
		array(
			'post_type'      => array( 'showcase_plugin' ),
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $post_ids as $post_id ) {
		wp_delete_post( $post_id, true );
	}

	// The taxonomy is not registered while uninstalling: register it for wp_delete_term().
	register_taxonomy( 'plugin_category', 'showcase_plugin' );
	$term_ids = get_terms(
		array(
			'taxonomy'   => 'plugin_category',
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	foreach ( is_array( $term_ids ) ? $term_ids : array() as $term_id ) {
		wp_delete_term( $term_id, 'plugin_category' );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'plugins_showcase_' ) . '%' ) );
	wp_clear_scheduled_hook( 'plugins_showcase_scheduled_sync' );

	delete_option( 'plugins_showcase_keep_data' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $plugins_showcase_site_id ) {
		switch_to_blog( $plugins_showcase_site_id );
		plugins_showcase_uninstall_site();
		restore_current_blog();
	}
} else {
	plugins_showcase_uninstall_site();
}
