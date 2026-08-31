<?php
/**
 * Central rendering engine.
 *
 * Every entry point (shortcode, Gutenberg block, classic widget,
 * Elementor widget) funnels through Ofnoa_Carousel_Render::render(),
 * so behaviour and markup stay perfectly consistent no matter how the
 * carousel was placed on the page.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Render
 */
class Ofnoa_Carousel_Render {

	/**
	 * Instance counter, used to generate unique DOM ids.
	 *
	 * @var int
	 */
	private static $instance_count = 0;

	/**
	 * Full list of attributes with their default values.
	 *
	 * Kept as a single source of truth for shortcode atts, block
	 * attributes, widget fields and Elementor controls.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		$settings = get_option( 'ofnoa_carousel_settings', array() );

		$hardcoded = array(

			/* ---------------- Query ---------------- */
			'layout'            => 'slider',      // slider | grid | single
			'post_type'         => 'post',
			'posts_per_page'    => 6,
			'categories'        => '',
			'exclude_categories' => '',
			'tags'              => '',
			'post_ids'          => '',
			'exclude_ids'       => '',
			'orderby'           => 'date',
			'order'             => 'DESC',
			'offset'            => 0,
			'sticky'            => 'include',      // include | exclude | only
			'exclude_current'   => true,

			/* ---------------- Card content ---------------- */
			'show_image'        => true,
			'image_size'        => 'large',
			'image_ratio'       => '4:3',          // 16:9 | 4:3 | 1:1 | 3:4 | auto
			'image_fit'         => 'cover',        // cover | contain — how the image fills its (uniform) box
			'image_radius'      => 16,             // px — corner rounding for the image itself, independent of the card
			'show_category'     => true,
			'category_limit'    => 1,
			'show_title'        => true,
			'title_tag'         => 'h3',
			'title_length'      => 0,               // 0 = no trim
			'show_excerpt'      => true,
			'excerpt_length'    => 20,
			'show_author'       => false,
			'show_author_avatar' => true,
			'show_date'         => true,
			'date_format'       => '',              // '' = WP default
			'show_comments'     => false,
			'show_read_time'    => false,
			'words_per_minute'  => 200,
			'show_button'       => true,
			'button_text'       => __( 'קרא עוד', 'ofnoa-carousel' ),
			'button_icon'       => true,
			'content_position'  => 'below',         // below | overlay | overlay-hover

			/* ---------------- Style ---------------- */
			'color_bg'          => '#ffffff',
			'color_title'       => '#16181d',
			'color_excerpt'     => '#5b616e',
			'color_meta'        => '#8a8f98',
			'color_accent'      => '#e63946',
			'color_button_text' => '#ffffff',
			'color_overlay'     => 'rgba(10,12,16,0.55)',
			'font_family'       => 'inherit',
			'title_size'        => 20,
			'title_weight'      => 700,
			'excerpt_size'      => 15,
			'gap'               => 24,
			'card_padding'      => 20,
			'border_radius'     => 16,
			'card_border_width' => 0,
			'card_border_color' => '#e7e8ec',
			'card_border_style' => 'solid',
			'card_shadow'       => 'soft',          // none | soft | medium | strong
			'hover_effect'      => 'lift',          // none | lift | zoom-image | overlay-fade | reveal-content | glow | underline
			'animation_duration' => 550,
			'animation_easing'  => 'cubic-bezier(.33,1,.68,1)', // smooth ease-out, no overshoot/bounce

			/* ---------------- Slider ---------------- */
			'columns'           => 3,
			'columns_tablet'    => 2,
			'columns_mobile'    => 1,
			'autoplay'          => true,
			'autoplay_speed'    => 5000,
			'pause_on_hover'    => true,
			'loop'              => true,
			'effect'            => 'slide',         // slide | fade | coverflow | cards
			'center_mode'       => false,
			'free_drag'         => false,
			'navigation_arrows' => true,
			'arrows_position'   => 'inside',        // inside | outside
			'arrows_shape'      => 'circle',        // circle | square
			'pagination'        => 'dots',          // none | dots | fraction | progressbar

			/* ---------------- Grid ---------------- */
			'masonry'           => false,
			'filter_bar'        => false,
			'load_more'         => 'none',          // none | button | infinite
			'load_more_text'    => __( 'טען עוד', 'ofnoa-carousel' ),

			/* ---------------- Single / hero ---------------- */
			'single_style'      => 'split',         // card | banner | split
			'overlay_gradient'  => true,

			/* ---------------- Global ---------------- */
			'css_class'         => '',
			'custom_css'        => '',
		);

		// Global admin defaults (Settings screen) override the hard-coded
		// fallback, individual shortcode/block attributes override both.
		return array_merge( $hardcoded, is_array( $settings ) ? $settings : array() );
	}

	/**
	 * Boolean-type keys — used to correctly cast values coming from
	 * shortcode strings ("true"/"false"/"1"/"0") or REST/block JSON.
	 *
	 * @return array
	 */
	private static function boolean_keys() {
		return array(
			'exclude_current', 'show_image', 'show_category', 'show_title', 'show_excerpt',
			'show_author', 'show_author_avatar', 'show_date', 'show_comments', 'show_read_time',
			'show_button', 'button_icon', 'autoplay', 'pause_on_hover', 'loop', 'center_mode',
			'free_drag', 'navigation_arrows', 'masonry', 'filter_bar', 'overlay_gradient',
		);
	}

	/**
	 * Normalise raw attributes (from shortcode/block/widget) against the
	 * defaults, casting booleans/ints and stripping unknown keys.
	 *
	 * @param array $atts Raw attributes.
	 * @return array
	 */
	public static function normalize_atts( $atts ) {
		$defaults = self::get_defaults();
		$atts     = shortcode_atts( $defaults, $atts );

		foreach ( self::boolean_keys() as $key ) {
			$atts[ $key ] = self::to_bool( $atts[ $key ] );
		}

		if ( ! in_array( $atts['image_fit'], array( 'cover', 'contain' ), true ) ) {
			$atts['image_fit'] = 'cover';
		}

		foreach ( array( 'posts_per_page', 'category_limit', 'title_length', 'excerpt_length', 'words_per_minute', 'offset', 'columns', 'columns_tablet', 'columns_mobile', 'autoplay_speed', 'title_size', 'title_weight', 'excerpt_size', 'gap', 'card_padding', 'border_radius', 'card_border_width', 'animation_duration', 'image_radius' ) as $key ) {
			$atts[ $key ] = intval( $atts[ $key ] );
		}

		return $atts;
	}

	/**
	 * Loose boolean caster that understands shortcode strings.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	private static function to_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		return in_array( strtolower( (string) $value ), array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * Main render entry point.
	 *
	 * @param array $atts Raw attributes (any subset — merged with defaults).
	 * @return string HTML.
	 */
	public static function render( $atts = array() ) {
		$atts = self::normalize_atts( $atts );

		$posts = Ofnoa_Carousel_Query::get_posts( $atts );

		if ( empty( $posts ) ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<p class="ofnoa-carousel-empty">' . esc_html__( 'לא נמצאו פוסטים להצגה בקרוסלה — בדוק את הגדרות המקור (קטגוריות/תגיות/מספר פוסטים).', 'ofnoa-carousel' ) . '</p>';
			}
			return '';
		}

		self::$instance_count++;
		$uid = 'ofnoa-carousel-' . self::$instance_count . '-' . substr( md5( wp_json_encode( $atts ) . microtime() ), 0, 6 );

		Ofnoa_Carousel_Assets::mark_used( $atts );

		ob_start();
		?>
		<div
			id="<?php echo esc_attr( $uid ); ?>"
			class="ofnoa-carousel ofnoa-carousel--<?php echo esc_attr( $atts['layout'] ); ?> ofnoa-hover--<?php echo esc_attr( $atts['hover_effect'] ); ?> <?php echo esc_attr( $atts['css_class'] ); ?>"
			style="<?php echo esc_attr( self::build_css_vars( $atts ) ); ?>"
			data-ofnoa-carousel="<?php echo esc_attr( wp_json_encode( self::js_settings( $atts, $uid ) ) ); ?>"
		>
			<?php if ( $atts['filter_bar'] && 'grid' === $atts['layout'] ) : ?>
				<?php echo self::render_filter_bar( $posts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>

			<?php if ( 'single' === $atts['layout'] ) : ?>
				<?php echo self::render_single( $posts, $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php elseif ( 'slider' === $atts['layout'] ) : ?>
				<?php echo self::render_slider( $posts, $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php else : ?>
				<?php echo self::render_grid( $posts, $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>

			<?php if ( 'grid' === $atts['layout'] && 'button' === $atts['load_more'] ) : ?>
				<div class="ofnoa-carousel__load-more-wrap">
					<button type="button" class="ofnoa-carousel__load-more" data-page="1">
						<?php echo esc_html( $atts['load_more_text'] ); ?>
					</button>
				</div>
			<?php endif; ?>

			<?php if ( 'grid' === $atts['layout'] && 'infinite' === $atts['load_more'] ) : ?>
				<div class="ofnoa-carousel__infinite-sentinel" aria-hidden="true"></div>
			<?php endif; ?>

			<?php if ( ! empty( $atts['custom_css'] ) ) : ?>
				<style><?php echo '#' . esc_attr( $uid ) . ' {' . wp_strip_all_tags( $atts['custom_css'] ) . '}'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></style>
			<?php endif; ?>
		</div>
		<?php
		return trim( ob_get_clean() );
	}

	/**
	 * Build the `style="--var:value;..."` attribute value that drives
	 * every visual option through CSS custom properties.
	 *
	 * @param array $atts Normalised attributes.
	 * @return string
	 */
	private static function build_css_vars( $atts ) {
		$vars = array(
			'--ofnoa-bg'          => $atts['color_bg'],
			'--ofnoa-title'       => $atts['color_title'],
			'--ofnoa-excerpt'     => $atts['color_excerpt'],
			'--ofnoa-meta'        => $atts['color_meta'],
			'--ofnoa-accent'      => $atts['color_accent'],
			'--ofnoa-btn-text'    => $atts['color_button_text'],
			'--ofnoa-overlay'     => $atts['color_overlay'],
			'--ofnoa-font'        => 'inherit' === $atts['font_family'] ? 'inherit' : "'" . $atts['font_family'] . "', inherit",
			'--ofnoa-title-size'  => $atts['title_size'] . 'px',
			'--ofnoa-title-weight' => $atts['title_weight'],
			'--ofnoa-excerpt-size' => $atts['excerpt_size'] . 'px',
			'--ofnoa-gap'         => $atts['gap'] . 'px',
			'--ofnoa-padding'     => $atts['card_padding'] . 'px',
			'--ofnoa-radius'      => $atts['border_radius'] . 'px',
			'--ofnoa-border-w'    => $atts['card_border_width'] . 'px',
			'--ofnoa-border-c'    => $atts['card_border_color'],
			'--ofnoa-border-s'    => $atts['card_border_style'],
			'--ofnoa-duration'    => $atts['animation_duration'] . 'ms',
			'--ofnoa-easing'      => $atts['animation_easing'],
			'--ofnoa-cols'        => intval( $atts['columns'] ),
			'--ofnoa-cols-tablet' => intval( $atts['columns_tablet'] ),
			'--ofnoa-cols-mobile' => intval( $atts['columns_mobile'] ),
			'--ofnoa-shadow'      => self::shadow_value( $atts['card_shadow'] ),
			'--ofnoa-ratio'       => self::ratio_value( $atts['image_ratio'] ),
			'--ofnoa-image-fit'    => $atts['image_fit'],
			'--ofnoa-image-radius' => $atts['image_radius'] . 'px',
		);

		$pairs = array();
		foreach ( $vars as $key => $value ) {
			$pairs[] = $key . ':' . $value;
		}

		return implode( ';', $pairs ) . ';';
	}

	/**
	 * Map a named shadow preset to a real box-shadow value.
	 *
	 * @param string $preset Preset key.
	 * @return string
	 */
	private static function shadow_value( $preset ) {
		$map = array(
			'none'   => 'none',
			'soft'   => '0 2px 10px rgba(20,20,30,.06)',
			'medium' => '0 10px 30px rgba(20,20,30,.12)',
			'strong' => '0 20px 45px rgba(20,20,30,.20)',
		);
		return isset( $map[ $preset ] ) ? $map[ $preset ] : $map['soft'];
	}

	/**
	 * Map a named aspect ratio to a CSS aspect-ratio value.
	 *
	 * @param string $preset Preset key.
	 * @return string
	 */
	private static function ratio_value( $preset ) {
		$map = array(
			'16:9' => '16/9',
			'4:3'  => '4/3',
			'1:1'  => '1/1',
			'3:4'  => '3/4',
			'auto' => 'auto',
		);
		return isset( $map[ $preset ] ) ? $map[ $preset ] : '4/3';
	}

	/**
	 * Settings object handed to the front-end JS engine via a data
	 * attribute (slider behaviour only — pure styling stays in CSS vars).
	 *
	 * @param array $atts Normalised attributes.
	 * @return array
	 */
	private static function js_settings( $atts, $uid ) {
		return array(
			'id'    => $uid,
			'rtl'   => is_rtl(),
			'nonce' => wp_create_nonce( 'ofnoa_carousel_nonce' ),
			'atts'  => $atts,
		);
	}

	/**
	 * Render the "slider" layout: a track of cards plus arrows/pagination.
	 *
	 * @param WP_Post[] $posts Posts to render.
	 * @param array     $atts  Normalised attributes.
	 * @return string
	 */
	private static function render_slider( $posts, $atts ) {
		ob_start();
		?>
		<div class="ofnoa-carousel__viewport">
			<div class="ofnoa-carousel__track">
				<?php foreach ( $posts as $post ) : ?>
					<div class="ofnoa-carousel__slide">
						<?php echo self::render_card( $post, $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<?php if ( $atts['navigation_arrows'] ) : ?>
			<button type="button" class="ofnoa-carousel__arrow ofnoa-carousel__arrow--prev" aria-label="<?php esc_attr_e( 'קודם', 'ofnoa-carousel' ); ?>">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
			<button type="button" class="ofnoa-carousel__arrow ofnoa-carousel__arrow--next" aria-label="<?php esc_attr_e( 'הבא', 'ofnoa-carousel' ); ?>">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
		<?php endif; ?>

		<?php if ( 'none' !== $atts['pagination'] ) : ?>
			<div class="ofnoa-carousel__pagination ofnoa-carousel__pagination--<?php echo esc_attr( $atts['pagination'] ); ?>"></div>
		<?php endif; ?>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render the "grid" layout.
	 *
	 * @param WP_Post[] $posts Posts to render.
	 * @param array     $atts  Normalised attributes.
	 * @return string
	 */
	private static function render_grid( $posts, $atts ) {
		$classes = array( 'ofnoa-carousel__grid' );
		if ( $atts['masonry'] ) {
			$classes[] = 'ofnoa-carousel__grid--masonry';
		}
		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-ofnoa-grid>
			<?php foreach ( $posts as $post ) : ?>
				<?php echo self::render_cell( $post, $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render a single `.ofnoa-carousel__cell` (grid item wrapper + card).
	 * Also used by the "load more" AJAX handler so newly fetched posts
	 * come back with identical markup.
	 *
	 * @param WP_Post $post Post object.
	 * @param array   $atts Normalised attributes.
	 * @return string
	 */
	public static function render_cell( $post, $atts ) {
		ob_start();
		?>
		<div class="ofnoa-carousel__cell is-entering" data-categories="<?php echo esc_attr( self::post_category_slugs( $post ) ); ?>">
			<?php echo self::render_card( $post, $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Fetch and render the next "page" of posts for grid "load more".
	 * Requests one extra post to cheaply determine whether more remain,
	 * without a second `found_posts` query.
	 *
	 * @param array $atts Normalised attributes (posts_per_page = page size).
	 * @param int   $page Zero-based page index already shown to the visitor.
	 * @return array{html:string,has_more:bool}
	 */
	public static function get_more_posts( $atts, $page ) {
		$page_size          = max( 1, intval( $atts['posts_per_page'] ) );
		$probe_atts         = $atts;
		$probe_atts['offset'] = intval( $atts['offset'] ) + ( $page_size * max( 0, intval( $page ) ) );
		$probe_atts['posts_per_page'] = $page_size + 1;

		$posts    = Ofnoa_Carousel_Query::get_posts( $probe_atts );
		$has_more = count( $posts ) > $page_size;

		if ( $has_more ) {
			$posts = array_slice( $posts, 0, $page_size );
		}

		$html = '';
		foreach ( $posts as $post ) {
			$html .= self::render_cell( $post, $atts );
		}

		return array(
			'html'     => $html,
			'has_more' => $has_more,
		);
	}

	/**
	 * Render the "single/hero" layout — one or a few large feature posts.
	 *
	 * @param WP_Post[] $posts Posts to render.
	 * @param array     $atts  Normalised attributes.
	 * @return string
	 */
	private static function render_single( $posts, $atts ) {
		ob_start();
		if ( count( $posts ) > 1 ) {
			// More than one post in "single" mode → treat it as a hero slider.
			echo self::render_slider( $posts, $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			$post = $posts[0];
			?>
			<div class="ofnoa-carousel__hero ofnoa-carousel__hero--<?php echo esc_attr( $atts['single_style'] ); ?>">
				<?php echo self::render_card( $post, $atts, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<?php
		}
		return ob_get_clean();
	}

	/**
	 * Comma separated category slugs for a post (used for the grid filter).
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	private static function post_category_slugs( $post ) {
		$terms = get_the_terms( $post, 'category' );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return '';
		}
		return implode( ' ', wp_list_pluck( $terms, 'slug' ) );
	}

	/**
	 * Render the category filter bar shown above grid layouts.
	 *
	 * @param WP_Post[] $posts Posts currently in the query.
	 * @return string
	 */
	private static function render_filter_bar( $posts ) {
		$terms = array();
		foreach ( $posts as $post ) {
			$post_terms = get_the_terms( $post, 'category' );
			if ( empty( $post_terms ) || is_wp_error( $post_terms ) ) {
				continue;
			}
			foreach ( $post_terms as $term ) {
				$terms[ $term->slug ] = $term->name;
			}
		}

		if ( empty( $terms ) ) {
			return '';
		}

		ob_start();
		?>
		<div class="ofnoa-carousel__filters" role="tablist">
			<button type="button" class="ofnoa-carousel__filter is-active" data-filter="*"><?php esc_html_e( 'הכל', 'ofnoa-carousel' ); ?></button>
			<?php foreach ( $terms as $slug => $name ) : ?>
				<button type="button" class="ofnoa-carousel__filter" data-filter="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render a single post card.
	 *
	 * @param WP_Post $post   Post object.
	 * @param array   $atts   Normalised attributes.
	 * @param bool    $is_hero Whether this card is the "single/hero" variant.
	 * @return string
	 */
	public static function render_card( $post, $atts, $is_hero = false ) {
		$permalink     = get_permalink( $post );
		$overlay_mode  = in_array( $atts['content_position'], array( 'overlay', 'overlay-hover' ), true );
		$card_classes  = array( 'ofnoa-card' );
		$card_classes[] = 'ofnoa-card--' . $atts['content_position'];
		if ( $is_hero ) {
			$card_classes[] = 'ofnoa-card--hero';
		}

		ob_start();
		?>
		<article class="<?php echo esc_attr( implode( ' ', $card_classes ) ); ?>">
			<a class="ofnoa-card__link" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( get_the_title( $post ) ); ?>">

				<?php if ( $atts['show_image'] ) : ?>
					<div class="ofnoa-card__media">
						<?php echo self::post_thumbnail( $post, $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php if ( $overlay_mode && $atts['overlay_gradient'] ) : ?>
							<span class="ofnoa-card__overlay" aria-hidden="true"></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="ofnoa-card__content">
					<?php if ( $atts['show_category'] ) : ?>
						<?php echo self::category_badges( $post, $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>

					<?php if ( $atts['show_title'] ) : ?>
						<?php
						$title_tag = in_array( $atts['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $atts['title_tag'] : 'h3';
						$title     = get_the_title( $post );
						if ( $atts['title_length'] > 0 ) {
							$title = wp_trim_words( $title, $atts['title_length'], '…' );
						}
						?>
						<<?php echo esc_html( $title_tag ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="ofnoa-card__title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $title_tag ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<?php endif; ?>

					<?php if ( $atts['show_excerpt'] ) : ?>
						<p class="ofnoa-card__excerpt"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post ) ), $atts['excerpt_length'], '…' ) ); ?></p>
					<?php endif; ?>

					<?php if ( $atts['show_author'] || $atts['show_date'] || $atts['show_comments'] || $atts['show_read_time'] ) : ?>
						<div class="ofnoa-card__meta">
							<?php if ( $atts['show_author'] ) : ?>
								<span class="ofnoa-card__author">
									<?php if ( $atts['show_author_avatar'] ) : ?>
										<?php echo get_avatar( $post->post_author, 24, '', '', array( 'class' => 'ofnoa-card__avatar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<?php endif; ?>
									<?php echo esc_html( get_the_author_meta( 'display_name', $post->post_author ) ); ?>
								</span>
							<?php endif; ?>

							<?php if ( $atts['show_date'] ) : ?>
								<span class="ofnoa-card__date"><?php echo esc_html( get_the_date( $atts['date_format'], $post ) ); ?></span>
							<?php endif; ?>

							<?php if ( $atts['show_comments'] ) : ?>
								<span class="ofnoa-card__comments"><?php echo esc_html( get_comments_number( $post ) ); ?> <?php esc_html_e( 'תגובות', 'ofnoa-carousel' ); ?></span>
							<?php endif; ?>

							<?php if ( $atts['show_read_time'] ) : ?>
								<span class="ofnoa-card__read-time"><?php echo esc_html( self::reading_time( $post, $atts['words_per_minute'] ) ); ?></span>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( $atts['show_button'] ) : ?>
						<span class="ofnoa-card__button">
							<?php echo esc_html( $atts['button_text'] ); ?>
							<?php if ( $atts['button_icon'] ) : ?>
								<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<?php endif; ?>
						</span>
					<?php endif; ?>
				</div>
			</a>
		</article>
		<?php
		return ob_get_clean();
	}

	/**
	 * Post thumbnail markup with graceful fallback + lazy loading.
	 *
	 * @param WP_Post $post Post object.
	 * @param array   $atts Normalised attributes.
	 * @return string
	 */
	private static function post_thumbnail( $post, $atts ) {
		if ( has_post_thumbnail( $post ) ) {
			return get_the_post_thumbnail(
				$post,
				$atts['image_size'],
				array(
					'class'   => 'ofnoa-card__image',
					'loading' => 'lazy',
					'alt'     => get_the_title( $post ),
				)
			);
		}

		return '<span class="ofnoa-card__image ofnoa-card__image--placeholder" aria-hidden="true"></span>';
	}

	/**
	 * Category badge(s) for a post.
	 *
	 * @param WP_Post $post Post object.
	 * @param array   $atts Normalised attributes.
	 * @return string
	 */
	private static function category_badges( $post, $atts ) {
		$terms = get_the_terms( $post, 'category' );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return '';
		}

		$terms = array_slice( $terms, 0, max( 1, $atts['category_limit'] ) );

		$html = '<span class="ofnoa-card__categories">';
		foreach ( $terms as $term ) {
			$html .= '<span class="ofnoa-card__category">' . esc_html( $term->name ) . '</span>';
		}
		$html .= '</span>';

		return $html;
	}

	/**
	 * Estimate reading time for a post.
	 *
	 * @param WP_Post $post              Post object.
	 * @param int     $words_per_minute  Reading speed.
	 * @return string
	 */
	private static function reading_time( $post, $words_per_minute ) {
		$words_per_minute = max( 50, intval( $words_per_minute ) );
		$word_count       = str_word_count( wp_strip_all_tags( $post->post_content ) );
		$minutes          = max( 1, (int) ceil( $word_count / $words_per_minute ) );

		/* translators: %d: estimated number of minutes to read the post. */
		return sprintf( _n( '%d דקת קריאה', '%d דקות קריאה', $minutes, 'ofnoa-carousel' ), $minutes );
	}
}
