<?php
/**
 * Admin settings screen: global style defaults, shortcode builder & docs.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Settings
 */
class Ofnoa_Carousel_Settings {

	const OPTION_KEY = 'ofnoa_carousel_settings';
	const PAGE_SLUG  = 'ofnoa-carousel';

	/**
	 * Site-wide style defaults that make sense to expose on the settings
	 * screen (the full attribute list lives in Ofnoa_Carousel_Render and
	 * is fully controllable per-instance from the block/shortcode).
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'smart_asset_loading' => false,
			'color_bg'            => '#ffffff',
			'color_title'         => '#16181d',
			'color_excerpt'       => '#5b616e',
			'color_meta'          => '#8a8f98',
			'color_accent'        => '#e63946',
			'color_button_text'   => '#ffffff',
			'font_family'         => 'inherit',
			'image_fit'           => 'cover',
			'image_radius'        => 16,
			'border_radius'       => 16,
			'card_shadow'         => 'soft',
			'hover_effect'        => 'lift',
			'columns'             => 3,
			'columns_tablet'      => 2,
			'columns_mobile'      => 1,
			'gap'                 => 24,
			'button_text'         => __( 'קרא עוד', 'ofnoa-carousel' ),
		);
	}

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . OFNOA_CAROUSEL_BASENAME, array( $this, 'plugin_action_links' ) );
	}

	/**
	 * Add "Ofnoa Carousel" to the WordPress admin menu.
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Ofnoa Carousel', 'ofnoa-carousel' ),
			__( 'Ofnoa Carousel', 'ofnoa-carousel' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-slides',
			58
		);
	}

	/**
	 * Add a "Settings" link on the Plugins list screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) . '">' . esc_html__( 'הגדרות', 'ofnoa-carousel' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Register the settings option (validated as a whole array).
	 */
	public function register_settings() {
		register_setting(
			'ofnoa_carousel_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize the settings form submission.
	 *
	 * @param array $input Raw POSTed values.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$clean    = array();

		$clean['smart_asset_loading'] = ! empty( $input['smart_asset_loading'] );

		foreach ( array( 'color_bg', 'color_title', 'color_excerpt', 'color_meta', 'color_accent', 'color_button_text' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : $defaults[ $key ];
			if ( empty( $clean[ $key ] ) ) {
				$clean[ $key ] = $defaults[ $key ];
			}
		}

		$clean['font_family']   = isset( $input['font_family'] ) ? sanitize_text_field( $input['font_family'] ) : $defaults['font_family'];
		$clean['image_fit']     = isset( $input['image_fit'] ) && in_array( $input['image_fit'], array( 'cover', 'contain' ), true ) ? $input['image_fit'] : $defaults['image_fit'];
		$clean['image_radius']  = isset( $input['image_radius'] ) ? max( 0, intval( $input['image_radius'] ) ) : $defaults['image_radius'];
		$clean['border_radius'] = isset( $input['border_radius'] ) ? max( 0, intval( $input['border_radius'] ) ) : $defaults['border_radius'];
		$clean['gap']           = isset( $input['gap'] ) ? max( 0, intval( $input['gap'] ) ) : $defaults['gap'];

		foreach ( array( 'columns', 'columns_tablet', 'columns_mobile' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? max( 1, intval( $input[ $key ] ) ) : $defaults[ $key ];
		}

		$clean['card_shadow']  = isset( $input['card_shadow'] ) && in_array( $input['card_shadow'], array( 'none', 'soft', 'medium', 'strong' ), true ) ? $input['card_shadow'] : $defaults['card_shadow'];
		$clean['hover_effect'] = isset( $input['hover_effect'] ) && in_array( $input['hover_effect'], array( 'none', 'lift', 'zoom-image', 'overlay-fade', 'reveal-content', 'glow', 'underline' ), true ) ? $input['hover_effect'] : $defaults['hover_effect'];
		$clean['button_text']  = isset( $input['button_text'] ) ? sanitize_text_field( $input['button_text'] ) : $defaults['button_text'];

		return $clean;
	}

	/**
	 * Enqueue the small admin script/style used by the settings screen.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( strpos( $hook, self::PAGE_SLUG ) === false ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		wp_enqueue_style(
			'ofnoa-carousel-admin',
			OFNOA_CAROUSEL_URL . 'assets/css/ofnoa-carousel-admin.css',
			array( 'wp-color-picker' ),
			OFNOA_CAROUSEL_VERSION
		);

		wp_enqueue_script(
			'ofnoa-carousel-admin',
			OFNOA_CAROUSEL_URL . 'assets/js/ofnoa-carousel-admin.js',
			array( 'jquery', 'wp-color-picker' ),
			OFNOA_CAROUSEL_VERSION,
			true
		);
	}

	/**
	 * Render the settings screen (tabs: general / shortcode builder / help).
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = wp_parse_args( get_option( self::OPTION_KEY, array() ), self::defaults() );
		$tab      = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap ofnoa-carousel-admin">
			<h1><span class="dashicons dashicons-slides"></span> <?php esc_html_e( 'Ofnoa Carousel', 'ofnoa-carousel' ); ?></h1>
			<p class="description"><?php esc_html_e( 'קרוסלת/גריד פוסטים מקצועית — הגדרות ברירת מחדל, בונה שורטקוד ומדריך שימוש.', 'ofnoa-carousel' ); ?></p>

			<h2 class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=general' ) ); ?>" class="nav-tab <?php echo 'general' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'הגדרות ברירת מחדל', 'ofnoa-carousel' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=builder' ) ); ?>" class="nav-tab <?php echo 'builder' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'בונה שורטקוד', 'ofnoa-carousel' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=help' ) ); ?>" class="nav-tab <?php echo 'help' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'מדריך שימוש', 'ofnoa-carousel' ); ?></a>
			</h2>

			<?php if ( 'builder' === $tab ) : ?>
				<?php $this->render_builder_tab( $settings ); ?>
			<?php elseif ( 'help' === $tab ) : ?>
				<?php $this->render_help_tab(); ?>
			<?php else : ?>
				<?php $this->render_general_tab( $settings ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * "General" tab — site-wide visual defaults.
	 *
	 * @param array $settings Current settings.
	 */
	private function render_general_tab( $settings ) {
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'ofnoa_carousel_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'טעינת קבצים חכמה', 'ofnoa-carousel' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[smart_asset_loading]" value="1" <?php checked( ! empty( $settings['smart_asset_loading'] ) ); ?>>
							<?php esc_html_e( 'טען CSS/JS רק בעמודים שבהם קיימים שורטקוד/בלוק (מומלץ לכבות אם משתמשים בעיקר בווידג\'טים/אלמנטור, שם הזיהוי האוטומטי מוגבל)', 'ofnoa-carousel' ); ?>
						</label>
					</td>
				</tr>
				<tr><th colspan="2"><h2><?php esc_html_e( 'צבעים', 'ofnoa-carousel' ); ?></h2></th></tr>
				<?php
				$colors = array(
					'color_bg'          => __( 'רקע כרטיס', 'ofnoa-carousel' ),
					'color_title'       => __( 'כותרת', 'ofnoa-carousel' ),
					'color_excerpt'     => __( 'תקציר', 'ofnoa-carousel' ),
					'color_meta'        => __( 'מטא (תאריך/מחבר)', 'ofnoa-carousel' ),
					'color_accent'      => __( 'צבע הדגשה / כפתור', 'ofnoa-carousel' ),
					'color_button_text' => __( 'טקסט כפתור', 'ofnoa-carousel' ),
				);
				foreach ( $colors as $key => $label ) :
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td><input type="text" class="ofnoa-color-field" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[ $key ] ); ?>"></td>
					</tr>
				<?php endforeach; ?>

				<tr><th colspan="2"><h2><?php esc_html_e( 'פריסה וטיפוגרפיה', 'ofnoa-carousel' ); ?></h2></th></tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'פונט מותאם', 'ofnoa-carousel' ); ?></th>
					<td>
						<input type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[font_family]" value="<?php echo esc_attr( 'inherit' === $settings['font_family'] ? '' : $settings['font_family'] ); ?>" placeholder="<?php esc_attr_e( 'ריק = פונט התבנית', 'ofnoa-carousel' ); ?>" class="regular-text">
					</td>
				</tr>
				<tr><th colspan="2"><h2><?php esc_html_e( 'תמונות', 'ofnoa-carousel' ); ?></h2></th></tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'עיגול פינות לתמונה (px)', 'ofnoa-carousel' ); ?></th>
					<td>
						<input type="number" min="0" max="200" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[image_radius]" value="<?php echo esc_attr( $settings['image_radius'] ); ?>">
						<p class="description"><?php esc_html_e( 'עיגול עצמאי לתמונה, בנפרד מעיגול הפינות של הכרטיס. ערך גבוה מספיק (למשל מחצית מגובה התמונה) ייצור תמונה עגולה לגמרי.', 'ofnoa-carousel' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'מילוי תמונה', 'ofnoa-carousel' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[image_fit]">
							<option value="cover" <?php selected( $settings['image_fit'], 'cover' ); ?>><?php esc_html_e( 'חיתוך למילוי מלא (כל התמונות באותו גודל בדיוק)', 'ofnoa-carousel' ); ?></option>
							<option value="contain" <?php selected( $settings['image_fit'], 'contain' ); ?>><?php esc_html_e( 'הכלה (התמונה כולה מוצגת, ללא חיתוך)', 'ofnoa-carousel' ); ?></option>
						</select>
					</td>
				</tr>
				<tr><th colspan="2"><h2><?php esc_html_e( 'כרטיס', 'ofnoa-carousel' ); ?></h2></th></tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'עיגול פינות (px)', 'ofnoa-carousel' ); ?></th>
					<td><input type="number" min="0" max="60" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[border_radius]" value="<?php echo esc_attr( $settings['border_radius'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'רווח בין כרטיסים (px)', 'ofnoa-carousel' ); ?></th>
					<td><input type="number" min="0" max="80" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[gap]" value="<?php echo esc_attr( $settings['gap'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'עמודות: דסקטופ / טאבלט / מובייל', 'ofnoa-carousel' ); ?></th>
					<td>
						<input type="number" min="1" max="6" style="width:70px" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[columns]" value="<?php echo esc_attr( $settings['columns'] ); ?>">
						<input type="number" min="1" max="4" style="width:70px" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[columns_tablet]" value="<?php echo esc_attr( $settings['columns_tablet'] ); ?>">
						<input type="number" min="1" max="2" style="width:70px" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[columns_mobile]" value="<?php echo esc_attr( $settings['columns_mobile'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'צל כרטיס', 'ofnoa-carousel' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[card_shadow]">
							<?php foreach ( array( 'none' => __( 'ללא', 'ofnoa-carousel' ), 'soft' => __( 'עדין', 'ofnoa-carousel' ), 'medium' => __( 'בינוני', 'ofnoa-carousel' ), 'strong' => __( 'חזק', 'ofnoa-carousel' ) ) as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['card_shadow'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'אפקט Hover ברירת מחדל', 'ofnoa-carousel' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[hover_effect]">
							<?php foreach ( array( 'none', 'lift', 'zoom-image', 'overlay-fade', 'reveal-content', 'glow', 'underline' ) as $value ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['hover_effect'], $value ); ?>><?php echo esc_html( $value ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'טקסט כפתור ברירת מחדל', 'ofnoa-carousel' ); ?></th>
					<td><input type="text" class="regular-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_text]" value="<?php echo esc_attr( $settings['button_text'] ); ?>"></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * "Shortcode builder" tab — a small client-side generator.
	 *
	 * @param array $settings Current settings (used as sensible starting values).
	 */
	private function render_builder_tab( $settings ) {
		?>
		<div class="ofnoa-carousel-builder">
			<div class="ofnoa-carousel-builder__presets">
				<h2><?php esc_html_e( 'תבניות מוכנות', 'ofnoa-carousel' ); ?></h2>
				<button type="button" class="button ofnoa-preset" data-preset="slider"><?php esc_html_e( 'סליידר קלאסי', 'ofnoa-carousel' ); ?></button>
				<button type="button" class="button ofnoa-preset" data-preset="grid"><?php esc_html_e( 'גריד עם סינון', 'ofnoa-carousel' ); ?></button>
				<button type="button" class="button ofnoa-preset" data-preset="single"><?php esc_html_e( 'פוסט Hero בודד', 'ofnoa-carousel' ); ?></button>
			</div>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'תצורה', 'ofnoa-carousel' ); ?></th>
					<td>
						<select id="ofnoa-b-layout">
							<option value="slider"><?php esc_html_e( 'סליידר', 'ofnoa-carousel' ); ?></option>
							<option value="grid"><?php esc_html_e( 'גריד', 'ofnoa-carousel' ); ?></option>
							<option value="single"><?php esc_html_e( 'פוסט בודד / Hero', 'ofnoa-carousel' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'סוג תוכן', 'ofnoa-carousel' ); ?></th>
					<td><input type="text" id="ofnoa-b-post_type" value="post"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'קטגוריות (slug, מופרד בפסיקים)', 'ofnoa-carousel' ); ?></th>
					<td><input type="text" id="ofnoa-b-categories" value=""></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'מספר פוסטים', 'ofnoa-carousel' ); ?></th>
					<td><input type="number" id="ofnoa-b-posts_per_page" min="1" max="24" value="6"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'עמודות', 'ofnoa-carousel' ); ?></th>
					<td><input type="number" id="ofnoa-b-columns" min="1" max="6" value="<?php echo esc_attr( $settings['columns'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'אפקט Hover', 'ofnoa-carousel' ); ?></th>
					<td>
						<select id="ofnoa-b-hover_effect">
							<?php foreach ( array( 'none', 'lift', 'zoom-image', 'overlay-fade', 'reveal-content', 'glow', 'underline' ) as $value ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['hover_effect'], $value ); ?>><?php echo esc_html( $value ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'הצג תקציר / מחבר / תאריך', 'ofnoa-carousel' ); ?></th>
					<td>
						<label><input type="checkbox" id="ofnoa-b-show_excerpt" checked> <?php esc_html_e( 'תקציר', 'ofnoa-carousel' ); ?></label>
						&nbsp;
						<label><input type="checkbox" id="ofnoa-b-show_author"> <?php esc_html_e( 'מחבר', 'ofnoa-carousel' ); ?></label>
						&nbsp;
						<label><input type="checkbox" id="ofnoa-b-show_date" checked> <?php esc_html_e( 'תאריך', 'ofnoa-carousel' ); ?></label>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'השורטקוד שלך', 'ofnoa-carousel' ); ?></h2>
			<textarea id="ofnoa-shortcode-output" class="large-text code" rows="3" readonly></textarea>
			<p><button type="button" class="button button-primary" id="ofnoa-copy-shortcode"><?php esc_html_e( 'העתק שורטקוד', 'ofnoa-carousel' ); ?></button> <span id="ofnoa-copy-feedback"></span></p>
		</div>
		<?php
	}

	/**
	 * "Help" tab — quick reference for every entry point.
	 */
	private function render_help_tab() {
		?>
		<div class="ofnoa-carousel-help">
			<h2><?php esc_html_e( 'שורטקוד', 'ofnoa-carousel' ); ?></h2>
			<p><?php esc_html_e( 'הכניסו לכל עמוד/פוסט/וידג\'ט טקסט:', 'ofnoa-carousel' ); ?></p>
			<pre>[ofnoa_carousel layout="slider" post_type="post" posts_per_page="6" columns="3" hover_effect="lift"]</pre>

			<h2><?php esc_html_e( 'בלוק גוטנברג', 'ofnoa-carousel' ); ?></h2>
			<p><?php esc_html_e( 'בעורך הבלוקים, חפשו "Ofnoa Carousel" והוסיפו את הבלוק. כל האפשרויות זמינות בפאנל ההגדרות בצד.', 'ofnoa-carousel' ); ?></p>

			<h2><?php esc_html_e( 'ווידג\'ט קלאסי', 'ofnoa-carousel' ); ?></h2>
			<p><?php esc_html_e( 'מראה › ווידג\'טים › "Ofnoa — קרוסלת פוסטים".', 'ofnoa-carousel' ); ?></p>

			<h2><?php esc_html_e( 'אלמנטור', 'ofnoa-carousel' ); ?></h2>
			<p><?php esc_html_e( 'אם אלמנטור פעיל באתר, הווידג\'ט "Ofnoa Carousel" מופיע בקטגוריית "Ofnoa" בפאנל האלמנטים, עם כל בקרות העיצוב זמינות ישירות בעורך.', 'ofnoa-carousel' ); ?></p>

			<h2><?php esc_html_e( 'פרמטרים עיקריים לשורטקוד', 'ofnoa-carousel' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr><th><?php esc_html_e( 'פרמטר', 'ofnoa-carousel' ); ?></th><th><?php esc_html_e( 'ערכים', 'ofnoa-carousel' ); ?></th><th><?php esc_html_e( 'ברירת מחדל', 'ofnoa-carousel' ); ?></th></tr>
				</thead>
				<tbody>
					<tr><td><code>layout</code></td><td>slider / grid / single</td><td>slider</td></tr>
					<tr><td><code>post_type</code></td><td><?php esc_html_e( 'כל סוג תוכן ציבורי', 'ofnoa-carousel' ); ?></td><td>post</td></tr>
					<tr><td><code>categories</code> / <code>exclude_categories</code></td><td><?php esc_html_e( 'slug או ID, מופרד בפסיקים', 'ofnoa-carousel' ); ?></td><td>—</td></tr>
					<tr><td><code>posts_per_page</code></td><td><?php esc_html_e( 'מספר', 'ofnoa-carousel' ); ?></td><td>6</td></tr>
					<tr><td><code>columns</code> / <code>columns_tablet</code> / <code>columns_mobile</code></td><td>1-6</td><td>3 / 2 / 1</td></tr>
					<tr><td><code>content_position</code></td><td>below / overlay / overlay-hover</td><td>below</td></tr>
					<tr><td><code>hover_effect</code></td><td>none / lift / zoom-image / overlay-fade / reveal-content / glow / underline</td><td>lift</td></tr>
					<tr><td><code>effect</code> (סליידר)</td><td>slide / fade / coverflow / cards</td><td>slide</td></tr>
					<tr><td><code>pagination</code></td><td>none / dots / fraction / progressbar</td><td>dots</td></tr>
					<tr><td><code>load_more</code> (גריד)</td><td>none / button / infinite</td><td>none</td></tr>
					<tr><td><code>custom_css</code></td><td><?php esc_html_e( 'CSS חופשי, מוחל על המופע הזה בלבד', 'ofnoa-carousel' ); ?></td><td>—</td></tr>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'הרשימה המלאה (כ-60 אפשרויות) זמינה דרך פאנל הבלוק בעורך התוכן.', 'ofnoa-carousel' ); ?></p>
		</div>
		<?php
	}
}
