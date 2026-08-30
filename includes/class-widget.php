<?php
/**
 * Classic (Appearance > Widgets) widget.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Widget_Loader
 *
 * Thin wrapper that registers the actual WP_Widget class — kept separate
 * so Ofnoa_Carousel::run() can treat every module the same way.
 */
class Ofnoa_Carousel_Widget_Loader {

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'widgets_init', array( $this, 'register_widget' ) );
	}

	/**
	 * Register the WP_Widget.
	 */
	public function register_widget() {
		register_widget( 'Ofnoa_Carousel_Widget' );
	}
}

/**
 * Class Ofnoa_Carousel_Widget
 */
class Ofnoa_Carousel_Widget extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'ofnoa_carousel_widget',
			__( 'Ofnoa — קרוסלת פוסטים', 'ofnoa-carousel' ),
			array(
				'description'                 => __( 'קרוסלה/גריד פוסטים מתקדם עם עשרות אפשרויות עיצוב.', 'ofnoa-carousel' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Saved widget values.
	 */
	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( $instance['title'] ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo Ofnoa_Carousel_Render::render( $this->instance_to_atts( $instance ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Map saved widget fields onto the shared carousel attribute schema.
	 *
	 * @param array $instance Saved widget values.
	 * @return array
	 */
	private function instance_to_atts( $instance ) {
		$map = array(
			'layout'         => 'slider',
			'post_type'      => 'post',
			'posts_per_page' => 6,
			'categories'     => '',
			'columns'        => 3,
			'hover_effect'   => 'lift',
			'show_excerpt'   => true,
			'show_author'    => false,
		);

		$atts = array();
		foreach ( $map as $key => $default ) {
			$atts[ $key ] = isset( $instance[ $key ] ) ? $instance[ $key ] : $default;
		}
		return $atts;
	}

	/**
	 * Admin form.
	 *
	 * @param array $instance Saved widget values.
	 */
	public function form( $instance ) {
		$title          = isset( $instance['title'] ) ? $instance['title'] : __( 'פוסטים אחרונים', 'ofnoa-carousel' );
		$layout         = isset( $instance['layout'] ) ? $instance['layout'] : 'slider';
		$post_type      = isset( $instance['post_type'] ) ? $instance['post_type'] : 'post';
		$posts_per_page = isset( $instance['posts_per_page'] ) ? $instance['posts_per_page'] : 6;
		$categories     = isset( $instance['categories'] ) ? $instance['categories'] : '';
		$columns        = isset( $instance['columns'] ) ? $instance['columns'] : 3;
		$hover_effect   = isset( $instance['hover_effect'] ) ? $instance['hover_effect'] : 'lift';
		$show_excerpt   = ! empty( $instance['show_excerpt'] );
		$show_author    = ! empty( $instance['show_author'] );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'כותרת:', 'ofnoa-carousel' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>"><?php esc_html_e( 'תצורת תצוגה:', 'ofnoa-carousel' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'layout' ) ); ?>">
				<option value="slider" <?php selected( $layout, 'slider' ); ?>><?php esc_html_e( 'סליידר', 'ofnoa-carousel' ); ?></option>
				<option value="grid" <?php selected( $layout, 'grid' ); ?>><?php esc_html_e( 'גריד', 'ofnoa-carousel' ); ?></option>
				<option value="single" <?php selected( $layout, 'single' ); ?>><?php esc_html_e( 'פוסט בודד', 'ofnoa-carousel' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'post_type' ) ); ?>"><?php esc_html_e( 'סוג תוכן:', 'ofnoa-carousel' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'post_type' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'post_type' ) ); ?>">
				<?php foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) : ?>
					<option value="<?php echo esc_attr( $pt->name ); ?>" <?php selected( $post_type, $pt->name ); ?>><?php echo esc_html( $pt->labels->singular_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'categories' ) ); ?>"><?php esc_html_e( 'קטגוריות (slug, מופרד בפסיקים):', 'ofnoa-carousel' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'categories' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'categories' ) ); ?>" type="text" value="<?php echo esc_attr( $categories ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'posts_per_page' ) ); ?>"><?php esc_html_e( 'מספר פוסטים:', 'ofnoa-carousel' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'posts_per_page' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'posts_per_page' ) ); ?>" type="number" min="1" max="24" value="<?php echo esc_attr( $posts_per_page ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'columns' ) ); ?>"><?php esc_html_e( 'עמודות (גריד/סליידר):', 'ofnoa-carousel' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'columns' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'columns' ) ); ?>" type="number" min="1" max="6" value="<?php echo esc_attr( $columns ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'hover_effect' ) ); ?>"><?php esc_html_e( 'אפקט Hover:', 'ofnoa-carousel' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'hover_effect' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'hover_effect' ) ); ?>">
				<?php foreach ( array( 'none', 'lift', 'zoom-image', 'overlay-fade', 'reveal-content', 'glow', 'underline' ) as $effect ) : ?>
					<option value="<?php echo esc_attr( $effect ); ?>" <?php selected( $hover_effect, $effect ); ?>><?php echo esc_html( $effect ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_excerpt' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_excerpt' ) ); ?>" <?php checked( $show_excerpt ); ?>>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_excerpt' ) ); ?>"><?php esc_html_e( 'הצג תקציר', 'ofnoa-carousel' ); ?></label>
		</p>
		<p>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_author' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_author' ) ); ?>" <?php checked( $show_author ); ?>>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_author' ) ); ?>"><?php esc_html_e( 'הצג כותב', 'ofnoa-carousel' ); ?></label>
		</p>
		<p class="description">
			<?php esc_html_e( 'לשליטה מלאה בעשרות אפשרויות עיצוב נוספות, מומלץ להשתמש בבלוק הגוטנברג או בשורטקוד עם פרמטרים.', 'ofnoa-carousel' ); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize widget form values before saving.
	 *
	 * @param array $new_instance New values.
	 * @param array $old_instance Previous values.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		unset( $old_instance );

		return array(
			'title'          => sanitize_text_field( $new_instance['title'] ?? '' ),
			'layout'         => sanitize_key( $new_instance['layout'] ?? 'slider' ),
			'post_type'      => sanitize_key( $new_instance['post_type'] ?? 'post' ),
			'categories'     => sanitize_text_field( $new_instance['categories'] ?? '' ),
			'posts_per_page' => max( 1, intval( $new_instance['posts_per_page'] ?? 6 ) ),
			'columns'        => max( 1, intval( $new_instance['columns'] ?? 3 ) ),
			'hover_effect'   => sanitize_key( $new_instance['hover_effect'] ?? 'lift' ),
			'show_excerpt'   => ! empty( $new_instance['show_excerpt'] ),
			'show_author'    => ! empty( $new_instance['show_author'] ),
		);
	}
}
