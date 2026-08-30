<?php
/**
 * Optional Elementor integration.
 *
 * Registers a native Elementor widget that renders through the exact
 * same Ofnoa_Carousel_Render engine as the shortcode/block/widget, so
 * behaviour is identical everywhere. Silently does nothing when
 * Elementor isn't active.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Elementor
 */
class Ofnoa_Carousel_Elementor {

	/**
	 * Guards against double-registration when both the modern and legacy
	 * Elementor hooks fire on the same request.
	 *
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Register hooks (only if Elementor is present).
	 */
	public function register() {
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
		add_action( 'elementor/widgets/widgets_registered', array( $this, 'register_widget_legacy' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
	}

	/**
	 * Register the "Ofnoa" widget category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'ofnoa',
			array(
				'title' => __( 'Ofnoa', 'ofnoa-carousel' ),
				'icon'  => 'fa fa-plug',
			)
		);
	}

	/**
	 * Elementor >= 3.5 registration hook.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public function register_widget( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || self::$registered ) {
			return;
		}
		require_once OFNOA_CAROUSEL_PATH . 'includes/elementor/class-elementor-widget.php';
		$widgets_manager->register( new Ofnoa_Carousel_Elementor_Widget() );
		self::$registered = true;
	}

	/**
	 * Elementor < 3.5 registration hook (kept for backwards compatibility).
	 */
	public function register_widget_legacy() {
		if ( ! class_exists( '\Elementor\Plugin' ) || self::$registered ) {
			return;
		}
		if ( ! method_exists( \Elementor\Plugin::instance()->widgets_manager, 'register_widget_type' ) ) {
			return; // Modern Elementor already handled it via register_widget() above.
		}
		require_once OFNOA_CAROUSEL_PATH . 'includes/elementor/class-elementor-widget.php';
		\Elementor\Plugin::instance()->widgets_manager->register_widget_type( new Ofnoa_Carousel_Elementor_Widget() );
		self::$registered = true;
	}
}
