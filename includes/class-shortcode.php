<?php
/**
 * [ofnoa_carousel] shortcode.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Shortcode
 */
class Ofnoa_Carousel_Shortcode {

	/**
	 * Register hooks.
	 */
	public function register() {
		add_shortcode( 'ofnoa_carousel', array( $this, 'render' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts ) {
		$atts = is_array( $atts ) ? $atts : array();
		return Ofnoa_Carousel_Render::render( $atts );
	}
}
