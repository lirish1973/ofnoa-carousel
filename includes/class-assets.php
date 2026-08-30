<?php
/**
 * Front-end and admin asset registration.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Assets
 */
class Ofnoa_Carousel_Assets {

	const STYLE_HANDLE  = 'ofnoa-carousel';
	const SCRIPT_HANDLE = 'ofnoa-carousel';

	/**
	 * Whether assets have already been guaranteed printed on this request.
	 *
	 * @var bool
	 */
	private static $printed = false;

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_eagerly' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Register (but do not necessarily enqueue) the plugin's CSS/JS.
	 */
	public function register_assets() {
		wp_register_style(
			self::STYLE_HANDLE,
			OFNOA_CAROUSEL_URL . 'assets/css/ofnoa-carousel.css',
			array(),
			OFNOA_CAROUSEL_VERSION
		);

		wp_register_script(
			self::SCRIPT_HANDLE,
			OFNOA_CAROUSEL_URL . 'assets/js/ofnoa-carousel.js',
			array(),
			OFNOA_CAROUSEL_VERSION,
			true
		);

		wp_localize_script(
			self::SCRIPT_HANDLE,
			'ofnoaCarouselConfig',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ofnoa_carousel_nonce' ),
			)
		);
	}

	/**
	 * When "always load" mode is active (the default — most robust for
	 * carousels placed via widgets/Elementor where content scanning can't
	 * reach), enqueue the assets on every front-end request. Site owners
	 * who prefer manual/smart loading can opt out from the settings screen,
	 * in which case only shortcode/block detection (plus the render-time
	 * safety net in mark_used()) will load them.
	 */
	public function maybe_enqueue_eagerly( ) {
		if ( is_admin() ) {
			return;
		}

		$settings = get_option( 'ofnoa_carousel_settings', array() );
		$smart    = ! empty( $settings['smart_asset_loading'] );

		if ( ! $smart ) {
			wp_enqueue_style( self::STYLE_HANDLE );
			wp_enqueue_script( self::SCRIPT_HANDLE );
			return;
		}

		global $post;
		$has_shortcode = ( $post instanceof WP_Post ) && has_shortcode( $post->post_content, 'ofnoa_carousel' );
		$has_block     = ( $post instanceof WP_Post ) && has_block( 'ofnoa/carousel', $post );

		if ( $has_shortcode || $has_block ) {
			wp_enqueue_style( self::STYLE_HANDLE );
			wp_enqueue_script( self::SCRIPT_HANDLE );
		}
	}

	/**
	 * Guarantee the CSS/JS are on the page, no matter when or from where
	 * render() was called (shortcode inside content, a text widget, an
	 * Elementor widget, a theme template, admin-ajax "load more", …).
	 *
	 * @param array $atts Normalised render attributes (unused, kept for
	 *                    forward-compatibility / future conditional assets).
	 */
	public static function mark_used( $atts = array() ) {
		unset( $atts );

		if ( ! wp_style_is( self::STYLE_HANDLE, 'enqueued' ) && ! wp_style_is( self::STYLE_HANDLE, 'done' ) ) {
			wp_enqueue_style( self::STYLE_HANDLE );
		}
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'enqueued' ) && ! wp_script_is( self::SCRIPT_HANDLE, 'done' ) ) {
			wp_enqueue_script( self::SCRIPT_HANDLE );
		}

		// If `wp_head` (styles) or the header script hook has already fired
		// — e.g. the carousel is being rendered from admin-ajax "load more",
		// or the theme prints its sidebar after wp_head — force the tags
		// out right where render() runs, rather than losing them entirely.
		if ( did_action( 'wp_head' ) && ! wp_style_is( self::STYLE_HANDLE, 'done' ) ) {
			wp_styles()->do_item( self::STYLE_HANDLE );
		}
		if ( did_action( 'wp_footer' ) && ! wp_script_is( self::SCRIPT_HANDLE, 'done' ) ) {
			wp_scripts()->do_item( self::SCRIPT_HANDLE );
		}
	}
}
