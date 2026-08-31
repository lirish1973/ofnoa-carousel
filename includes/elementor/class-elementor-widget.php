<?php
/**
 * Elementor widget: "Ofnoa Carousel".
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Class Ofnoa_Carousel_Elementor_Widget
 */
class Ofnoa_Carousel_Elementor_Widget extends Widget_Base {

	/**
	 * Widget name (internal).
	 *
	 * @return string
	 */
	public function get_name() {
		return 'ofnoa_carousel';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Ofnoa Carousel', 'ofnoa-carousel' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-post-slider';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'ofnoa', 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'carousel', 'slider', 'posts', 'grid', 'blog' );
	}

	/**
	 * Register Elementor controls. Every control name matches an
	 * Ofnoa_Carousel_Render attribute key one-to-one so settings can be
	 * handed to the renderer without any translation layer.
	 */
	protected function register_controls() {
		$this->register_query_controls();
		$this->register_content_controls();
		$this->register_layout_controls();
		$this->register_style_controls();
		$this->register_advanced_controls();
	}

	/**
	 * Content tab — where the posts come from.
	 */
	private function register_query_controls() {
		$this->start_controls_section(
			'section_query',
			array(
				'label' => __( 'מקור הפוסטים', 'ofnoa-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'תצורת תצוגה', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slider',
				'options' => array(
					'slider' => __( 'סליידר', 'ofnoa-carousel' ),
					'grid'   => __( 'גריד', 'ofnoa-carousel' ),
					'single' => __( 'פוסט בודד / Hero', 'ofnoa-carousel' ),
				),
			)
		);

		$this->add_control(
			'post_type',
			array(
				'label'   => __( 'סוג תוכן', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post',
				'options' => $this->public_post_types(),
			)
		);

		$this->add_control(
			'categories',
			array(
				'label'       => __( 'קטגוריות (slug/ID, פסיקים)', 'ofnoa-carousel' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => 'news, updates',
			)
		);

		$this->add_control(
			'exclude_categories',
			array(
				'label'   => __( 'החרג קטגוריות', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'tags',
			array(
				'label'   => __( 'תגיות (slug, פסיקים)', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'post_ids',
			array(
				'label'   => __( 'IDs ספציפיים (פסיקים)', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'posts_per_page',
			array(
				'label'   => __( 'מספר פוסטים', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 6,
				'min'     => 1,
				'max'     => 24,
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'מיון לפי', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'          => __( 'תאריך', 'ofnoa-carousel' ),
					'title'         => __( 'כותרת', 'ofnoa-carousel' ),
					'rand'          => __( 'אקראי', 'ofnoa-carousel' ),
					'modified'      => __( 'עודכן לאחרונה', 'ofnoa-carousel' ),
					'comment_count' => __( 'מספר תגובות', 'ofnoa-carousel' ),
					'post__in'      => __( 'לפי סדר ה-IDs', 'ofnoa-carousel' ),
				),
			)
		);

		$this->add_control(
			'order',
			array(
				'label'   => __( 'כיוון', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'DESC',
				'options' => array(
					'DESC' => __( 'יורד', 'ofnoa-carousel' ),
					'ASC'  => __( 'עולה', 'ofnoa-carousel' ),
				),
			)
		);

		$this->add_control(
			'exclude_current',
			array(
				'label'        => __( 'הסתר את הפוסט הנוכחי', 'ofnoa-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'true',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Content tab — what each card shows.
	 */
	private function register_content_controls() {
		$this->start_controls_section(
			'section_card_content',
			array(
				'label' => __( 'תוכן הכרטיס', 'ofnoa-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$toggles = array(
			'show_image'     => __( 'הצג תמונה', 'ofnoa-carousel' ),
			'show_category'  => __( 'הצג קטגוריה', 'ofnoa-carousel' ),
			'show_title'     => __( 'הצג כותרת', 'ofnoa-carousel' ),
			'show_excerpt'   => __( 'הצג תקציר', 'ofnoa-carousel' ),
			'show_author'    => __( 'הצג מחבר', 'ofnoa-carousel' ),
			'show_date'      => __( 'הצג תאריך', 'ofnoa-carousel' ),
			'show_comments'  => __( 'הצג תגובות', 'ofnoa-carousel' ),
			'show_read_time' => __( 'הצג זמן קריאה', 'ofnoa-carousel' ),
			'show_button'    => __( 'הצג כפתור', 'ofnoa-carousel' ),
		);

		foreach ( $toggles as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'default'      => in_array( $key, array( 'show_author', 'show_comments', 'show_read_time' ), true ) ? '' : 'yes',
					'return_value' => 'true',
				)
			);
		}

		$this->add_control(
			'image_ratio',
			array(
				'label'   => __( 'יחס תמונה', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '4:3',
				'options' => array(
					'16:9' => '16:9',
					'4:3'  => '4:3',
					'1:1'  => '1:1',
					'3:4'  => '3:4',
					'auto' => __( 'אוטומטי', 'ofnoa-carousel' ),
				),
				'condition' => array( 'show_image' => 'true' ),
			)
		);

		$this->add_control(
			'image_fit',
			array(
				'label'     => __( 'מילוי תמונה', 'ofnoa-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'חיתוך למילוי מלא (אותו גודל לכולן)', 'ofnoa-carousel' ),
					'contain' => __( 'הכלה (ללא חיתוך)', 'ofnoa-carousel' ),
				),
				'condition' => array( 'show_image' => 'true' ),
			)
		);

		$this->add_control(
			'image_radius',
			array(
				'label'     => __( 'עיגול פינות לתמונה (px)', 'ofnoa-carousel' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 16,
				'min'       => 0,
				'max'       => 200,
				'condition' => array( 'show_image' => 'true' ),
			)
		);

		$this->add_control(
			'excerpt_length',
			array(
				'label'     => __( 'אורך תקציר (מילים)', 'ofnoa-carousel' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 20,
				'condition' => array( 'show_excerpt' => 'true' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'טקסט הכפתור', 'ofnoa-carousel' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'קרא עוד', 'ofnoa-carousel' ),
				'condition' => array( 'show_button' => 'true' ),
			)
		);

		$this->add_control(
			'content_position',
			array(
				'label'   => __( 'מיקום תוכן', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'below',
				'options' => array(
					'below'         => __( 'מתחת לתמונה', 'ofnoa-carousel' ),
					'overlay'       => __( 'שכבה על התמונה', 'ofnoa-carousel' ),
					'overlay-hover' => __( 'שכבה בהצפה (Hover)', 'ofnoa-carousel' ),
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Content tab — layout-specific behaviour (slider / grid / single).
	 */
	private function register_layout_controls() {
		$this->start_controls_section(
			'section_slider',
			array(
				'label'     => __( 'הגדרות סליידר', 'ofnoa-carousel' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'layout' => array( 'slider', 'single' ) ),
			)
		);

		$this->add_control( 'autoplay', array( 'label' => __( 'הפעלה אוטומטית', 'ofnoa-carousel' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'true' ) );
		$this->add_control( 'autoplay_speed', array( 'label' => __( 'מהירות (ms)', 'ofnoa-carousel' ), 'type' => Controls_Manager::NUMBER, 'default' => 5000, 'condition' => array( 'autoplay' => 'true' ) ) );
		$this->add_control( 'loop', array( 'label' => __( 'לולאה אינסופית', 'ofnoa-carousel' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'true' ) );
		$this->add_control( 'effect', array(
			'label'   => __( 'אפקט מעבר', 'ofnoa-carousel' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'slide',
			'options' => array( 'slide' => __( 'החלקה', 'ofnoa-carousel' ), 'fade' => __( 'דעיכה', 'ofnoa-carousel' ), 'coverflow' => 'Coverflow', 'cards' => 'Cards' ),
		) );
		$this->add_control( 'navigation_arrows', array( 'label' => __( 'חצי ניווט', 'ofnoa-carousel' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'true' ) );
		$this->add_control( 'arrows_position', array(
			'label' => __( 'מיקום חצים', 'ofnoa-carousel' ), 'type' => Controls_Manager::SELECT, 'default' => 'inside',
			'options' => array( 'inside' => __( 'פנימי', 'ofnoa-carousel' ), 'outside' => __( 'חיצוני', 'ofnoa-carousel' ) ),
			'condition' => array( 'navigation_arrows' => 'true' ),
		) );
		$this->add_control( 'pagination', array(
			'label' => __( 'פאג\'ינציה', 'ofnoa-carousel' ), 'type' => Controls_Manager::SELECT, 'default' => 'dots',
			'options' => array( 'none' => __( 'ללא', 'ofnoa-carousel' ), 'dots' => __( 'נקודות', 'ofnoa-carousel' ), 'fraction' => __( 'שבר', 'ofnoa-carousel' ), 'progressbar' => __( 'פס התקדמות', 'ofnoa-carousel' ) ),
		) );

		$this->end_controls_section();

		$this->start_controls_section(
			'section_grid',
			array(
				'label'     => __( 'הגדרות גריד', 'ofnoa-carousel' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'layout' => 'grid' ),
			)
		);

		$this->add_control( 'masonry', array( 'label' => __( 'פריסת Masonry', 'ofnoa-carousel' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'true' ) );
		$this->add_control( 'filter_bar', array( 'label' => __( 'סרגל סינון קטגוריות', 'ofnoa-carousel' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'true' ) );
		$this->add_control( 'load_more', array(
			'label' => __( 'טעינה נוספת', 'ofnoa-carousel' ), 'type' => Controls_Manager::SELECT, 'default' => 'none',
			'options' => array( 'none' => __( 'ללא', 'ofnoa-carousel' ), 'button' => __( 'כפתור', 'ofnoa-carousel' ), 'infinite' => __( 'גלילה אינסופית', 'ofnoa-carousel' ) ),
		) );

		$this->end_controls_section();

		$this->start_controls_section(
			'section_single',
			array(
				'label'     => __( 'הגדרות Hero', 'ofnoa-carousel' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'layout' => 'single' ),
			)
		);

		$this->add_control( 'single_style', array(
			'label' => __( 'סגנון', 'ofnoa-carousel' ), 'type' => Controls_Manager::SELECT, 'default' => 'split',
			'options' => array( 'card' => __( 'כרטיס', 'ofnoa-carousel' ), 'banner' => __( 'באנר', 'ofnoa-carousel' ), 'split' => __( 'מפוצל', 'ofnoa-carousel' ) ),
		) );
		$this->add_control( 'overlay_gradient', array( 'label' => __( 'שכבת גרדיאנט', 'ofnoa-carousel' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'true' ) );

		$this->end_controls_section();
	}

	/**
	 * Style tab.
	 */
	private function register_style_controls() {
		$this->start_controls_section(
			'section_style_columns',
			array( 'label' => __( 'עמודות ורווחים', 'ofnoa-carousel' ), 'tab' => Controls_Manager::TAB_STYLE )
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'           => __( 'עמודות', 'ofnoa-carousel' ),
				'type'            => Controls_Manager::NUMBER,
				'default'         => 3,
				'tablet_default'  => 2,
				'mobile_default'  => 1,
				'min'             => 1,
				'max'             => 6,
			)
		);

		$this->add_control(
			'gap',
			array(
				'label'   => __( 'רווח בין כרטיסים (px)', 'ofnoa-carousel' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 24,
				'min'     => 0,
				'max'     => 80,
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_card',
			array( 'label' => __( 'עיצוב כרטיס', 'ofnoa-carousel' ), 'tab' => Controls_Manager::TAB_STYLE )
		);

		$this->add_control( 'color_bg', array( 'label' => __( 'רקע', 'ofnoa-carousel' ), 'type' => Controls_Manager::COLOR, 'default' => '#ffffff' ) );
		$this->add_control( 'color_title', array( 'label' => __( 'כותרת', 'ofnoa-carousel' ), 'type' => Controls_Manager::COLOR, 'default' => '#16181d' ) );
		$this->add_control( 'color_excerpt', array( 'label' => __( 'תקציר', 'ofnoa-carousel' ), 'type' => Controls_Manager::COLOR, 'default' => '#5b616e' ) );
		$this->add_control( 'color_meta', array( 'label' => __( 'מטא', 'ofnoa-carousel' ), 'type' => Controls_Manager::COLOR, 'default' => '#8a8f98' ) );
		$this->add_control( 'color_accent', array( 'label' => __( 'צבע הדגשה / כפתור', 'ofnoa-carousel' ), 'type' => Controls_Manager::COLOR, 'default' => '#e63946' ) );
		$this->add_control( 'color_button_text', array( 'label' => __( 'טקסט כפתור', 'ofnoa-carousel' ), 'type' => Controls_Manager::COLOR, 'default' => '#ffffff' ) );

		$this->add_control( 'title_size', array( 'label' => __( 'גודל כותרת (px)', 'ofnoa-carousel' ), 'type' => Controls_Manager::NUMBER, 'default' => 20 ) );
		$this->add_control( 'title_weight', array( 'label' => __( 'עובי כותרת', 'ofnoa-carousel' ), 'type' => Controls_Manager::NUMBER, 'default' => 700, 'min' => 300, 'max' => 900, 'step' => 100 ) );
		$this->add_control( 'excerpt_size', array( 'label' => __( 'גודל תקציר (px)', 'ofnoa-carousel' ), 'type' => Controls_Manager::NUMBER, 'default' => 15 ) );
		$this->add_control( 'card_padding', array( 'label' => __( 'ריפוד (px)', 'ofnoa-carousel' ), 'type' => Controls_Manager::NUMBER, 'default' => 20 ) );
		$this->add_control( 'border_radius', array( 'label' => __( 'עיגול פינות (px)', 'ofnoa-carousel' ), 'type' => Controls_Manager::NUMBER, 'default' => 16 ) );
		$this->add_control( 'card_border_width', array( 'label' => __( 'עובי מסגרת (px)', 'ofnoa-carousel' ), 'type' => Controls_Manager::NUMBER, 'default' => 0 ) );
		$this->add_control( 'card_border_color', array( 'label' => __( 'צבע מסגרת', 'ofnoa-carousel' ), 'type' => Controls_Manager::COLOR, 'default' => '#e7e8ec' ) );
		$this->add_control( 'card_shadow', array(
			'label' => __( 'צל', 'ofnoa-carousel' ), 'type' => Controls_Manager::SELECT, 'default' => 'soft',
			'options' => array( 'none' => __( 'ללא', 'ofnoa-carousel' ), 'soft' => __( 'עדין', 'ofnoa-carousel' ), 'medium' => __( 'בינוני', 'ofnoa-carousel' ), 'strong' => __( 'חזק', 'ofnoa-carousel' ) ),
		) );

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_hover',
			array( 'label' => __( 'אפקטים ואנימציה', 'ofnoa-carousel' ), 'tab' => Controls_Manager::TAB_STYLE )
		);

		$this->add_control( 'hover_effect', array(
			'label' => __( 'אפקט Hover', 'ofnoa-carousel' ), 'type' => Controls_Manager::SELECT, 'default' => 'lift',
			'options' => array(
				'none' => __( 'ללא', 'ofnoa-carousel' ),
				'lift' => __( 'הרמה', 'ofnoa-carousel' ),
				'zoom-image' => __( 'זום תמונה', 'ofnoa-carousel' ),
				'overlay-fade' => __( 'שכבה כהה', 'ofnoa-carousel' ),
				'reveal-content' => __( 'חשיפת תוכן', 'ofnoa-carousel' ),
				'glow' => __( 'זוהר', 'ofnoa-carousel' ),
				'underline' => __( 'קו מתחת לכותרת', 'ofnoa-carousel' ),
			),
		) );
		$this->add_control( 'animation_duration', array( 'label' => __( 'משך אנימציה (ms)', 'ofnoa-carousel' ), 'type' => Controls_Manager::NUMBER, 'default' => 550, 'min' => 100, 'max' => 1200 ) );

		$this->end_controls_section();
	}

	/**
	 * Advanced tab — CSS class + free-form CSS, matching every other
	 * entry point's "advanced" options.
	 */
	private function register_advanced_controls() {
		$this->start_controls_section(
			'section_advanced_ofnoa',
			array( 'label' => __( 'מתקדם (Ofnoa)', 'ofnoa-carousel' ), 'tab' => Controls_Manager::TAB_ADVANCED )
		);

		$this->add_control( 'css_class', array( 'label' => __( 'מחלקת CSS מותאמת', 'ofnoa-carousel' ), 'type' => Controls_Manager::TEXT ) );
		$this->add_control( 'custom_css', array( 'label' => __( 'CSS מותאם אישית', 'ofnoa-carousel' ), 'type' => Controls_Manager::TEXTAREA ) );

		$this->end_controls_section();
	}

	/**
	 * Public, publicly-queryable post types for the "post type" dropdown.
	 *
	 * @return array
	 */
	private function public_post_types() {
		$types  = get_post_types( array( 'public' => true ), 'objects' );
		$output = array();
		foreach ( $types as $type ) {
			$output[ $type->name ] = $type->labels->singular_name;
		}
		return $output;
	}

	/**
	 * Render the widget on the front-end (and inside the Elementor editor
	 * preview) — delegates entirely to the shared render engine so the
	 * markup is identical to every other entry point.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		// Elementor SWITCHER controls that weren't toggled on are simply
		// absent from $settings rather than "false" — normalize those so
		// Ofnoa_Carousel_Render::normalize_atts() sees an explicit value.
		$switchers = array(
			'exclude_current', 'show_image', 'show_category', 'show_title', 'show_excerpt',
			'show_author', 'show_comments', 'show_read_time', 'show_button', 'autoplay', 'loop',
			'navigation_arrows', 'masonry', 'filter_bar', 'overlay_gradient',
		);
		foreach ( $switchers as $key ) {
			if ( ! isset( $settings[ $key ] ) || '' === $settings[ $key ] ) {
				$settings[ $key ] = 'false';
			}
		}

		echo Ofnoa_Carousel_Render::render( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
