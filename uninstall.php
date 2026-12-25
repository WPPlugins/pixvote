<?php
/**
 * Removes all Pixvote data when the plugin is deleted from the Plugins screen.
 *
 * @package Pixvote
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/** Removes the polls, votes and settings of the current site. */
function pickpoll_uninstall_site() {
	global $wpdb;

	// Read directly: a normal query leaves out polls in the trash and unsaved drafts.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type = %s', $wpdb->posts, 'pickpoll' ) );
	foreach ( $ids as $id ) {
		wp_delete_post( (int) $id, true );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'pickpoll_votes' ) );

	delete_option( 'pickpoll_db_version' );
	delete_option( 'pickpoll_site_defaults' );

	// Results kept for a few seconds.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( $wpdb->prepare(
		'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
		$wpdb->options,
		$wpdb->esc_like( '_transient_pickpoll_results_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_pickpoll_results_' ) . '%'
	) );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $pickpoll_site ) {
		switch_to_blog( $pickpoll_site );
		pickpoll_uninstall_site();
		restore_current_blog();
	}
} else {
	pickpoll_uninstall_site();
}
delete_metadata( 'user', 0, 'pickpoll_list_view', '', true );
delete_metadata( 'user', 0, 'pickpoll_pro_box_hidden', '', true );
