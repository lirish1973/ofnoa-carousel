<?php
/**
 * Internationalisation.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_I18n
 */
class Ofnoa_Carousel_I18n {

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Load the plugin translation files.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'ofnoa-carousel',
			false,
			dirname( OFNOA_CAROUSEL_BASENAME ) . '/languages'
		);
	}
}
