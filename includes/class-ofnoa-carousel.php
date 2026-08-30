<?php
/**
 * Main plugin bootstrap / loader.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel
 *
 * Singleton responsible for wiring up every module of the plugin:
 * query engine, renderer, shortcode, widget, Gutenberg block,
 * Elementor integration and the admin settings screen.
 */
final class Ofnoa_Carousel {

	/**
	 * Singleton instance.
	 *
	 * @var Ofnoa_Carousel|null
	 */
	private static $instance = null;

	/**
	 * Sub-modules.
	 *
	 * @var array
	 */
	private $modules = array();

	/**
	 * Get singleton instance.
	 *
	 * @return Ofnoa_Carousel
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor — load dependencies.
	 */
	private function __construct() {
		$this->includes();
	}

	/**
	 * Require all class files.
	 */
	private function includes() {
		$path = OFNOA_CAROUSEL_PATH . 'includes/';

		require_once $path . 'class-i18n.php';
		require_once $path . 'class-settings.php';
		require_once $path . 'class-query.php';
		require_once $path . 'class-render.php';
		require_once $path . 'class-assets.php';
		require_once $path . 'class-shortcode.php';
		require_once $path . 'class-widget.php';
		require_once $path . 'class-block.php';
		require_once $path . 'class-ajax.php';

		// Elementor is optional — loaded only if the builder is active.
		require_once $path . 'class-elementor.php';
	}

	/**
	 * Wire up every module. Called on `plugins_loaded`.
	 */
	public function run() {
		$this->modules['i18n']     = new Ofnoa_Carousel_I18n();
		$this->modules['settings'] = new Ofnoa_Carousel_Settings();
		$this->modules['assets']   = new Ofnoa_Carousel_Assets();
		$this->modules['shortcode'] = new Ofnoa_Carousel_Shortcode();
		$this->modules['widget']   = new Ofnoa_Carousel_Widget_Loader();
		$this->modules['block']    = new Ofnoa_Carousel_Block();
		$this->modules['ajax']     = new Ofnoa_Carousel_Ajax();
		$this->modules['elementor'] = new Ofnoa_Carousel_Elementor();

		foreach ( $this->modules as $module ) {
			if ( method_exists( $module, 'register' ) ) {
				$module->register();
			}
		}
	}

	/**
	 * Access a registered module by key.
	 *
	 * @param string $key Module key.
	 * @return mixed|null
	 */
	public function get_module( $key ) {
		return isset( $this->modules[ $key ] ) ? $this->modules[ $key ] : null;
	}

	/**
	 * Prevent cloning.
	 */
	private function __clone() {}

	/**
	 * Prevent unserialize.
	 */
	public function __wakeup() {
		throw new \Exception( 'Cannot unserialize singleton ' . esc_html( get_class( $this ) ) );
	}
}
