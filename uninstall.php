<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Data is kept unless "delete data on uninstall" was ticked on the access page.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( get_option( 'ilux_inv_delete_on_uninstall' ) ) {
	global $wpdb;
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ilux_docs" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( array( 'ilux_inv_db_version', 'ilux_inv_seeded', 'ilux_inv_delete_on_uninstall', 'ilux_inv_rewrite_ver', 'ilux_inv_layout' ) as $opt ) {
		delete_option( $opt );
	}
	remove_role( 'ilux_finance' );
	delete_option( 'ilux_inv_role_ver' );
	foreach ( array_keys( wp_roles()->roles ) as $slug ) {
		$role = get_role( $slug );
		if ( $role ) {
			$role->remove_cap( 'ilux_invoice_manage' );
		}
	}
}
