/**
 * Ofnoa Carousel — Gutenberg block editor UI.
 *
 * Written in plain ES5/ES6 with wp.element (no JSX, no build step) so the
 * plugin can be dropped straight into wp-content/plugins without running
 * a bundler.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var BlockControls = wp.blockEditor.BlockControls;
	var PanelColorSettings = wp.blockEditor.PanelColorSettings;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var ServerSideRender = wp.serverSideRender || wp.components.ServerSideRender;
	var Fragment = wp.element.Fragment;

	var c = wp.components;

	/**
	 * Small helper to build a <PanelBody> full of controls.
	 */
	function panel( title, initialOpen, children ) {
		return el( c.PanelBody, { title: title, initialOpen: !! initialOpen }, children );
	}

	function toggle( label, checked, onChange ) {
		return el( c.ToggleControl, { label: label, checked: !! checked, onChange: onChange } );
	}

	function text( label, value, onChange, help ) {
		return el( c.TextControl, { label: label, value: value || '', onChange: onChange, help: help } );
	}

	function number( label, value, onChange, min, max, step ) {
		return el( c.RangeControl, { label: label, value: value, onChange: onChange, min: min, max: max, step: step || 1 } );
	}

	function select( label, value, options, onChange ) {
		return el( c.SelectControl, { label: label, value: value, options: options, onChange: onChange } );
	}

	registerBlockType( 'ofnoa/carousel', {
		icon: 'slides',

		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps ? useBlockProps() : {};

			function set( key ) {
				return function ( value ) {
					var patch = {};
					patch[ key ] = value;
					setAttributes( patch );
				};
			}

			var layout = attributes.layout;

			var queryPanel = panel( __( 'מקור הפוסטים', 'ofnoa-carousel' ), true, [
				select( __( 'תצורת תצוגה', 'ofnoa-carousel' ), layout, [
					{ label: __( 'סליידר', 'ofnoa-carousel' ), value: 'slider' },
					{ label: __( 'גריד', 'ofnoa-carousel' ), value: 'grid' },
					{ label: __( 'פוסט בודד / Hero', 'ofnoa-carousel' ), value: 'single' },
				], set( 'layout' ) ),
				text( __( 'סוג תוכן (post, page, custom-type)', 'ofnoa-carousel' ), attributes.post_type, set( 'post_type' ) ),
				number( __( 'מספר פוסטים', 'ofnoa-carousel' ), attributes.posts_per_page, set( 'posts_per_page' ), 1, 24 ),
				text( __( 'קטגוריות (slug/ID, מופרד בפסיקים)', 'ofnoa-carousel' ), attributes.categories, set( 'categories' ) ),
				text( __( 'החרג קטגוריות', 'ofnoa-carousel' ), attributes.exclude_categories, set( 'exclude_categories' ) ),
				text( __( 'תגיות (slug, מופרד בפסיקים)', 'ofnoa-carousel' ), attributes.tags, set( 'tags' ) ),
				text( __( 'IDs ספציפיים (מופרד בפסיקים)', 'ofnoa-carousel' ), attributes.post_ids, set( 'post_ids' ) ),
				text( __( 'החרג IDs', 'ofnoa-carousel' ), attributes.exclude_ids, set( 'exclude_ids' ) ),
				select( __( 'מיון לפי', 'ofnoa-carousel' ), attributes.orderby, [
					{ label: __( 'תאריך', 'ofnoa-carousel' ), value: 'date' },
					{ label: __( 'כותרת', 'ofnoa-carousel' ), value: 'title' },
					{ label: __( 'אקראי', 'ofnoa-carousel' ), value: 'rand' },
					{ label: __( 'עודכן לאחרונה', 'ofnoa-carousel' ), value: 'modified' },
					{ label: __( 'מספר תגובות', 'ofnoa-carousel' ), value: 'comment_count' },
					{ label: __( 'לפי סדר ה-IDs שהוזנו', 'ofnoa-carousel' ), value: 'post__in' },
				], set( 'orderby' ) ),
				select( __( 'כיוון מיון', 'ofnoa-carousel' ), attributes.order, [
					{ label: __( 'יורד', 'ofnoa-carousel' ), value: 'DESC' },
					{ label: __( 'עולה', 'ofnoa-carousel' ), value: 'ASC' },
				], set( 'order' ) ),
				toggle( __( 'הסתר את הפוסט הנוכחי', 'ofnoa-carousel' ), attributes.exclude_current, set( 'exclude_current' ) ),
			] );

			var contentPanel = panel( __( 'תוכן הכרטיס', 'ofnoa-carousel' ), false, [
				toggle( __( 'הצג תמונה', 'ofnoa-carousel' ), attributes.show_image, set( 'show_image' ) ),
				select( __( 'יחס תמונה', 'ofnoa-carousel' ), attributes.image_ratio, [
					{ label: '16:9', value: '16:9' },
					{ label: '4:3', value: '4:3' },
					{ label: '1:1', value: '1:1' },
					{ label: '3:4', value: '3:4' },
					{ label: __( 'אוטומטי', 'ofnoa-carousel' ), value: 'auto' },
				], set( 'image_ratio' ) ),
				select( __( 'מילוי תמונה', 'ofnoa-carousel' ), attributes.image_fit, [
					{ label: __( 'חיתוך למילוי מלא (אותו גודל לכולן)', 'ofnoa-carousel' ), value: 'cover' },
					{ label: __( 'הכלה (ללא חיתוך)', 'ofnoa-carousel' ), value: 'contain' },
				], set( 'image_fit' ) ),
				number( __( 'עיגול פינות לתמונה (px)', 'ofnoa-carousel' ), attributes.image_radius, set( 'image_radius' ), 0, 200 ),
				toggle( __( 'הצג קטגוריה', 'ofnoa-carousel' ), attributes.show_category, set( 'show_category' ) ),
				toggle( __( 'הצג כותרת', 'ofnoa-carousel' ), attributes.show_title, set( 'show_title' ) ),
				select( __( 'תגית כותרת', 'ofnoa-carousel' ), attributes.title_tag, [ 'h2', 'h3', 'h4', 'h5', 'h6' ].map( function ( t ) {
					return { label: t.toUpperCase(), value: t };
				} ), set( 'title_tag' ) ),
				toggle( __( 'הצג תקציר', 'ofnoa-carousel' ), attributes.show_excerpt, set( 'show_excerpt' ) ),
				number( __( 'אורך תקציר (מילים)', 'ofnoa-carousel' ), attributes.excerpt_length, set( 'excerpt_length' ), 0, 80 ),
				toggle( __( 'הצג מחבר', 'ofnoa-carousel' ), attributes.show_author, set( 'show_author' ) ),
				toggle( __( 'הצג תאריך', 'ofnoa-carousel' ), attributes.show_date, set( 'show_date' ) ),
				toggle( __( 'הצג תגובות', 'ofnoa-carousel' ), attributes.show_comments, set( 'show_comments' ) ),
				toggle( __( 'הצג זמן קריאה משוער', 'ofnoa-carousel' ), attributes.show_read_time, set( 'show_read_time' ) ),
				toggle( __( 'הצג כפתור', 'ofnoa-carousel' ), attributes.show_button, set( 'show_button' ) ),
				text( __( 'טקסט הכפתור', 'ofnoa-carousel' ), attributes.button_text, set( 'button_text' ) ),
				select( __( 'מיקום תוכן', 'ofnoa-carousel' ), attributes.content_position, [
					{ label: __( 'מתחת לתמונה', 'ofnoa-carousel' ), value: 'below' },
					{ label: __( 'שכבה על התמונה', 'ofnoa-carousel' ), value: 'overlay' },
					{ label: __( 'שכבה בהצפה בלבד (Hover)', 'ofnoa-carousel' ), value: 'overlay-hover' },
				], set( 'content_position' ) ),
			] );

			var layoutFields = [];
			if ( 'slider' === layout || ( 'single' === layout ) ) {
				layoutFields = layoutFields.concat( [
					toggle( __( 'הפעלה אוטומטית', 'ofnoa-carousel' ), attributes.autoplay, set( 'autoplay' ) ),
					number( __( 'מהירות החלפה (ms)', 'ofnoa-carousel' ), attributes.autoplay_speed, set( 'autoplay_speed' ), 1500, 10000, 250 ),
					toggle( __( 'עצור בהעברת עכבר', 'ofnoa-carousel' ), attributes.pause_on_hover, set( 'pause_on_hover' ) ),
					toggle( __( 'לולאה אינסופית', 'ofnoa-carousel' ), attributes.loop, set( 'loop' ) ),
					select( __( 'אפקט מעבר', 'ofnoa-carousel' ), attributes.effect, [
						{ label: __( 'החלקה', 'ofnoa-carousel' ), value: 'slide' },
						{ label: __( 'דעיכה (Fade)', 'ofnoa-carousel' ), value: 'fade' },
						{ label: 'Coverflow', value: 'coverflow' },
						{ label: 'Cards', value: 'cards' },
					], set( 'effect' ) ),
					toggle( __( 'מצב ממורכז', 'ofnoa-carousel' ), attributes.center_mode, set( 'center_mode' ) ),
					toggle( __( 'גרירה חופשית', 'ofnoa-carousel' ), attributes.free_drag, set( 'free_drag' ) ),
					toggle( __( 'חצי ניווט', 'ofnoa-carousel' ), attributes.navigation_arrows, set( 'navigation_arrows' ) ),
					select( __( 'מיקום חצים', 'ofnoa-carousel' ), attributes.arrows_position, [
						{ label: __( 'בתוך הקרוסלה', 'ofnoa-carousel' ), value: 'inside' },
						{ label: __( 'מחוץ לקרוסלה', 'ofnoa-carousel' ), value: 'outside' },
					], set( 'arrows_position' ) ),
					select( __( 'עיצוב חצים', 'ofnoa-carousel' ), attributes.arrows_shape, [
						{ label: __( 'עיגול', 'ofnoa-carousel' ), value: 'circle' },
						{ label: __( 'מרובע', 'ofnoa-carousel' ), value: 'square' },
					], set( 'arrows_shape' ) ),
					select( __( 'פאג\'ינציה', 'ofnoa-carousel' ), attributes.pagination, [
						{ label: __( 'ללא', 'ofnoa-carousel' ), value: 'none' },
						{ label: __( 'נקודות', 'ofnoa-carousel' ), value: 'dots' },
						{ label: __( 'שבר (1/5)', 'ofnoa-carousel' ), value: 'fraction' },
						{ label: __( 'פס התקדמות', 'ofnoa-carousel' ), value: 'progressbar' },
					], set( 'pagination' ) ),
				] );
			}

			if ( 'grid' === layout ) {
				layoutFields = layoutFields.concat( [
					toggle( __( 'פריסת Masonry', 'ofnoa-carousel' ), attributes.masonry, set( 'masonry' ) ),
					toggle( __( 'סרגל סינון לפי קטגוריה', 'ofnoa-carousel' ), attributes.filter_bar, set( 'filter_bar' ) ),
					select( __( 'טעינה נוספת', 'ofnoa-carousel' ), attributes.load_more, [
						{ label: __( 'ללא', 'ofnoa-carousel' ), value: 'none' },
						{ label: __( 'כפתור "טען עוד"', 'ofnoa-carousel' ), value: 'button' },
						{ label: __( 'גלילה אינסופית', 'ofnoa-carousel' ), value: 'infinite' },
					], set( 'load_more' ) ),
				] );
			}

			if ( 'single' === layout ) {
				layoutFields = layoutFields.concat( [
					select( __( 'סגנון Hero', 'ofnoa-carousel' ), attributes.single_style, [
						{ label: __( 'כרטיס', 'ofnoa-carousel' ), value: 'card' },
						{ label: __( 'באנר רחב', 'ofnoa-carousel' ), value: 'banner' },
						{ label: __( 'מפוצל (תמונה/טקסט)', 'ofnoa-carousel' ), value: 'split' },
					], set( 'single_style' ) ),
					toggle( __( 'שכבת גרדיאנט על התמונה', 'ofnoa-carousel' ), attributes.overlay_gradient, set( 'overlay_gradient' ) ),
				] );
			}

			var layoutPanel = layoutFields.length ? panel( __( 'הגדרות תצורה', 'ofnoa-carousel' ), false, layoutFields ) : null;

			var columnsPanel = panel( __( 'עמודות ורווחים', 'ofnoa-carousel' ), false, [
				number( __( 'עמודות (דסקטופ)', 'ofnoa-carousel' ), attributes.columns, set( 'columns' ), 1, 6 ),
				number( __( 'עמודות (טאבלט)', 'ofnoa-carousel' ), attributes.columns_tablet, set( 'columns_tablet' ), 1, 4 ),
				number( __( 'עמודות (מובייל)', 'ofnoa-carousel' ), attributes.columns_mobile, set( 'columns_mobile' ), 1, 2 ),
				number( __( 'רווח בין כרטיסים (px)', 'ofnoa-carousel' ), attributes.gap, set( 'gap' ), 0, 80 ),
			] );

			var stylePanel = panel( __( 'עיצוב הכרטיס', 'ofnoa-carousel' ), false, [
				select( __( 'אפקט Hover', 'ofnoa-carousel' ), attributes.hover_effect, [
					{ label: __( 'ללא', 'ofnoa-carousel' ), value: 'none' },
					{ label: __( 'הרמה (Lift)', 'ofnoa-carousel' ), value: 'lift' },
					{ label: __( 'זום תמונה', 'ofnoa-carousel' ), value: 'zoom-image' },
					{ label: __( 'שכבה כהה נכנסת', 'ofnoa-carousel' ), value: 'overlay-fade' },
					{ label: __( 'חשיפת תוכן', 'ofnoa-carousel' ), value: 'reveal-content' },
					{ label: __( 'זוהר (Glow)', 'ofnoa-carousel' ), value: 'glow' },
					{ label: __( 'קו מתחת לכותרת', 'ofnoa-carousel' ), value: 'underline' },
				], set( 'hover_effect' ) ),
				number( __( 'משך אנימציה (ms)', 'ofnoa-carousel' ), attributes.animation_duration, set( 'animation_duration' ), 100, 1200, 50 ),
				number( __( 'גודל כותרת (px)', 'ofnoa-carousel' ), attributes.title_size, set( 'title_size' ), 12, 42 ),
				number( __( 'עובי כותרת', 'ofnoa-carousel' ), attributes.title_weight, set( 'title_weight' ), 300, 900, 100 ),
				number( __( 'גודל תקציר (px)', 'ofnoa-carousel' ), attributes.excerpt_size, set( 'excerpt_size' ), 11, 22 ),
				number( __( 'ריפוד כרטיס (px)', 'ofnoa-carousel' ), attributes.card_padding, set( 'card_padding' ), 0, 60 ),
				number( __( 'עיגול פינות (px)', 'ofnoa-carousel' ), attributes.border_radius, set( 'border_radius' ), 0, 40 ),
				number( __( 'עובי מסגרת (px)', 'ofnoa-carousel' ), attributes.card_border_width, set( 'card_border_width' ), 0, 6 ),
				select( __( 'צל כרטיס', 'ofnoa-carousel' ), attributes.card_shadow, [
					{ label: __( 'ללא', 'ofnoa-carousel' ), value: 'none' },
					{ label: __( 'עדין', 'ofnoa-carousel' ), value: 'soft' },
					{ label: __( 'בינוני', 'ofnoa-carousel' ), value: 'medium' },
					{ label: __( 'חזק', 'ofnoa-carousel' ), value: 'strong' },
				], set( 'card_shadow' ) ),
				text( __( 'פונט מותאם (שם Google Font, ריק = פונט התבנית)', 'ofnoa-carousel' ), 'inherit' === attributes.font_family ? '' : attributes.font_family, function ( v ) {
					set( 'font_family' )( v ? v : 'inherit' );
				} ),
			] );

			var colorsPanel = el( PanelColorSettings, {
				title: __( 'צבעים', 'ofnoa-carousel' ),
				initialOpen: false,
				colorSettings: [
					{ value: attributes.color_bg, onChange: set( 'color_bg' ), label: __( 'רקע כרטיס', 'ofnoa-carousel' ) },
					{ value: attributes.color_title, onChange: set( 'color_title' ), label: __( 'כותרת', 'ofnoa-carousel' ) },
					{ value: attributes.color_excerpt, onChange: set( 'color_excerpt' ), label: __( 'תקציר', 'ofnoa-carousel' ) },
					{ value: attributes.color_meta, onChange: set( 'color_meta' ), label: __( 'מטא (תאריך/מחבר)', 'ofnoa-carousel' ) },
					{ value: attributes.color_accent, onChange: set( 'color_accent' ), label: __( 'צבע הדגשה / כפתור', 'ofnoa-carousel' ) },
					{ value: attributes.color_button_text, onChange: set( 'color_button_text' ), label: __( 'טקסט כפתור', 'ofnoa-carousel' ) },
					{ value: attributes.card_border_color, onChange: set( 'card_border_color' ), label: __( 'מסגרת', 'ofnoa-carousel' ) },
				],
			} );

			var advancedPanel = panel( __( 'מתקדם', 'ofnoa-carousel' ), false, [
				text( __( 'מחלקת CSS מותאמת', 'ofnoa-carousel' ), attributes.css_class, set( 'css_class' ) ),
				el( c.TextareaControl, {
					label: __( 'CSS מותאם אישית (לאלמנט זה בלבד)', 'ofnoa-carousel' ),
					value: attributes.custom_css,
					onChange: set( 'custom_css' ),
					help: __( 'לדוגמה: max-width: 900px; margin: 0 auto;', 'ofnoa-carousel' ),
				} ),
			] );

			var inspector = el( InspectorControls, {}, [
				queryPanel, contentPanel, layoutPanel, columnsPanel, stylePanel, colorsPanel, advancedPanel,
			] );

			var toolbar = el( BlockControls, {}, el( c.ToolbarGroup, {}, [
				el( c.ToolbarButton, {
					icon: 'update',
					label: __( 'רענן תצוגה מקדימה', 'ofnoa-carousel' ),
					onClick: function () {
						setAttributes( { layout: attributes.layout } );
					},
				} ),
			] ) );

			var preview = ServerSideRender
				? el( ServerSideRender, { block: 'ofnoa/carousel', attributes: attributes } )
				: el( 'p', {}, __( 'תצוגה מקדימה זמינה בעמוד עצמו.', 'ofnoa-carousel' ) );

			return el( Fragment, {}, [
				inspector,
				toolbar,
				el( 'div', Object.assign( {}, blockProps, { key: 'preview' } ), preview ),
			] );
		},

		save: function () {
			// Server-side rendered block — nothing to save on the client.
			return null;
		},
	} );
} )( window.wp );
