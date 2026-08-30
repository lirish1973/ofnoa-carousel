<?php
/**
 * AJAX endpoints (currently: grid "load more" / infinite scroll).
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Ajax
 */
class Ofnoa_Carousel_Ajax {

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'wp_ajax_ofnoa_carousel_load_more', array( $this, 'load_more' ) );
		add_action( 'wp_ajax_nopriv_ofnoa_carousel_load_more', array( $this, 'load_more' ) );
	}

	/**
	 * Return the next page of grid cards as HTML.
	 */
	public function load_more() {
		check_ajax_referer( 'ofnoa_carousel_nonce', 'nonce' );

		$raw_atts = isset( $_POST['atts'] ) ? wp_unslash( $_POST['atts'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( is_string( $raw_atts ) ) {
			$decoded  = json_decode( $raw_atts, true );
			$raw_atts = is_array( $decoded ) ? $decoded : array();
		}

		if ( ! is_array( $raw_atts ) ) {
			$raw_atts = array();
		}

		$raw_atts = self::sanitize_recursive( $raw_atts );
		$page     = isset( $_POST['page'] ) ? max( 0, intval( $_POST['page'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$atts   = Ofnoa_Carousel_Render::normalize_atts( $raw_atts );
		$result = Ofnoa_Carousel_Render::get_more_posts( $atts, $page );

		wp_send_json_success( $result );
	}

	/**
	 * Recursively sanitize a value coming from $_POST (text fields only —
	 * the resulting array is immediately re-validated against the strict
	 * attribute whitelist in Ofnoa_Carousel_Render::normalize_atts()).
	 *
	 * @param mixed $value Raw value.
	 * @return mixed
	 */
	private static function sanitize_recursive( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( __CLASS__, 'sanitize_recursive' ), $value );
		}
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}
}
