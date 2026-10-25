<?php
/**
 * Uninstall: remove the plugin options, caches and (unless kept) the menu item options.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove the data of the current site.
 *
 * @return void
 */
function dadm_uninstall_site() {
	global $wpdb;

	$settings = get_option( 'dadm_settings', array() );
	$keep     = is_array( $settings ) && ! empty( $settings['keep_data'] );

	// Caches and one-off flags go in every case; they are not user data.
	foreach ( (array) get_option( 'dadm_pc_keys', array() ) as $dadm_key ) {
		if ( is_string( $dadm_key ) && 0 === strpos( $dadm_key, 'dadm_pc_' ) ) {
			delete_transient( $dadm_key );
		}
	}
	delete_option( 'dadm_pc_ver' );
	delete_option( 'dadm_pc_keys' );
	delete_option( 'dadm_show_welcome' );

	if ( ! $keep ) {
		delete_option( 'dadm_settings' );
		delete_option( 'dadm_style' );
		delete_option( 'dadm_version' );
		delete_option( 'widget_dadm_menu' );
		delete_metadata( 'post', 0, '_dadm', '', true );
	}

	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_dadm_pc_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_dadm_pc_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$dadm_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $dadm_sites as $dadm_site_id ) {
		switch_to_blog( $dadm_site_id );
		dadm_uninstall_site();
		restore_current_blog();
	}
} else {
	dadm_uninstall_site();
}
