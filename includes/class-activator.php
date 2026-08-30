<?php
/**
 * Activation / deactivation routines.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Activator
 */
class Ofnoa_Carousel_Activator {

	/**
	 * Runs on plugin activation.
	 */
	public static function activate() {
		if ( false === get_option( 'ofnoa_carousel_settings' ) ) {
			add_option( 'ofnoa_carousel_settings', Ofnoa_Carousel_Settings::defaults() );
		}

		// Used to gently nudge admins toward the settings screen once.
		set_transient( 'ofnoa_carousel_activation_redirect', true, 30 );

		flush_rewrite_rules();
	}

	/**
	 * Runs on plugin deactivation.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'ofnoa_carousel_updater_check' );
		flush_rewrite_rules();
	}
}
