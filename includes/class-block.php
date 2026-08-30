<?php
/**
 * Gutenberg block registration (dynamic block, server-side render).
 *
 * The block is registered directly through PHP (no block.json / build
 * step required) so the plugin stays a plain drop-in folder — the editor
 * script is hand-written vanilla JS using wp.element instead of JSX.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Block
 */
class Ofnoa_Carousel_Block {

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Register the `ofnoa/carousel` block type.
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'ofnoa-carousel-block-editor',
			OFNOA_CAROUSEL_URL . 'blocks/carousel/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			OFNOA_CAROUSEL_VERSION,
			true
		);

		wp_set_script_translations( 'ofnoa-carousel-block-editor', 'ofnoa-carousel', OFNOA_CAROUSEL_PATH . 'languages' );

		wp_register_style(
			'ofnoa-carousel-block-editor',
			OFNOA_CAROUSEL_URL . 'blocks/carousel/editor.css',
			array(),
			OFNOA_CAROUSEL_VERSION
		);

		register_block_type(
			'ofnoa/carousel',
			array(
				'attributes'      => $this->build_attribute_schema(),
				'editor_script'   => 'ofnoa-carousel-block-editor',
				'editor_style'    => 'ofnoa-carousel-block-editor',
				'render_callback' => array( $this, 'render_block' ),
				'category'        => 'widgets',
				'icon'            => 'slides',
				'title'           => __( 'Ofnoa Carousel', 'ofnoa-carousel' ),
				'description'     => __( 'קרוסלת/גריד פוסטים מתקדמת עם עיצוב מלא ואפקטי Hover.', 'ofnoa-carousel' ),
				'keywords'        => array( 'carousel', 'slider', 'posts', 'grid', 'קרוסלה', 'פוסטים', 'גריד' ),
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
			)
		);
	}

	/**
	 * Turn the shared defaults array into a block.json-style attribute
	 * schema, inferring `type` from each default's native PHP type.
	 *
	 * @return array
	 */
	private function build_attribute_schema() {
		$defaults = Ofnoa_Carousel_Render::get_defaults();
		$schema   = array();

		foreach ( $defaults as $key => $default ) {
			if ( is_bool( $default ) ) {
				$type = 'boolean';
			} elseif ( is_int( $default ) ) {
				$type = 'number';
			} else {
				$type = 'string';
			}

			$schema[ $key ] = array(
				'type'    => $type,
				'default' => $default,
			);
		}

		return $schema;
	}

	/**
	 * Server-side render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		return Ofnoa_Carousel_Render::render( is_array( $attributes ) ? $attributes : array() );
	}
}
