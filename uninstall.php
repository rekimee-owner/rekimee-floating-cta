<?php
/**
 * Removes the plugin's only option when the plugin is deleted.
 * On multisite, the option is removed from every site.
 *
 * @package RekimeeFloatingCTA
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $rkfc_site_id ) {
		switch_to_blog( (int) $rkfc_site_id );
		delete_option( 'rkfc_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'rkfc_settings' );
}
