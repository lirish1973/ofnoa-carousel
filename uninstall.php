<?php
/**
 * Uninstall routine — removes plugin options when deleted from
 * Plugins > Installed Plugins (never runs on simple deactivation).
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'ofnoa_carousel_settings' );
delete_transient( 'ofnoa_carousel_update_manifest' );
delete_transient( 'ofnoa_carousel_activation_redirect' );

// Multisite: clean up every site in the network.
if ( is_multisite() ) {
	$site_ids = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		delete_option( 'ofnoa_carousel_settings' );
		delete_transient( 'ofnoa_carousel_update_manifest' );
		delete_transient( 'ofnoa_carousel_activation_redirect' );
		restore_current_blog();
	}
}
