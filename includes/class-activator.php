<?php
/**
 * Activation / deactivation routines.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Activation runs via register_activation_hook(), which fires BEFORE
// `plugins_loaded` on a fresh activation request — so the normal
// `Ofnoa_Carousel::includes()` pass (triggered from `plugins_loaded`)
// has not happened yet and Ofnoa_Carousel_Settings would not be defined.
// Load it explicitly so activate() can safely call it.
require_once dirname( __FILE__ ) . '/class-settings.php';

/**
 * Class Ofnoa_Carousel_Activator
 */
class Ofnoa_Carousel_Activator {

	/**
	 * Runs on plugin activation.
	 */
	public static function activate() {
		if ( false === get_option( 'ofnoa_carousel_settings' ) ) {
			$defaults = class_exists( 'Ofnoa_Carousel_Settings' )
				? Ofnoa_Carousel_Settings::defaults()
				: array();
			add_option( 'ofnoa_carousel_settings', $defaults );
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
