/**
 * Admin screen behaviour: colour pickers + the shortcode builder tab.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '.ofnoa-color-field' ).wpColorPicker();

		var $output = $( '#ofnoa-shortcode-output' );

		var fieldIds = [
			'layout', 'post_type', 'categories', 'posts_per_page', 'columns',
			'hover_effect',
		];

		var presets = {
			slider: {
				layout: 'slider', post_type: 'post', categories: '', posts_per_page: 8,
				columns: 3, hover_effect: 'lift', show_excerpt: true, show_author: false, show_date: true,
			},
			grid: {
				layout: 'grid', post_type: 'post', categories: '', posts_per_page: 9,
				columns: 3, hover_effect: 'zoom-image', show_excerpt: true, show_author: true, show_date: true,
			},
			single: {
				layout: 'single', post_type: 'post', categories: '', posts_per_page: 1,
				columns: 1, hover_effect: 'none', show_excerpt: true, show_author: true, show_date: true,
			},
		};

		function readField( id ) {
			var $el = $( '#ofnoa-b-' + id );
			if ( ! $el.length ) {
				return '';
			}
			if ( 'checkbox' === $el.attr( 'type' ) ) {
				return $el.is( ':checked' );
			}
			return $el.val();
		}

		function build() {
			var parts = [ '[ofnoa_carousel' ];

			fieldIds.forEach( function ( id ) {
				var value = readField( id );
				if ( '' !== value && undefined !== value && null !== value ) {
					parts.push( id + '="' + String( value ).replace( /"/g, '&quot;' ) + '"' );
				}
			} );

			[ 'show_excerpt', 'show_author', 'show_date' ].forEach( function ( id ) {
				parts.push( id + '="' + ( readField( id ) ? 'true' : 'false' ) + '"' );
			} );

			parts.push( ']' );

			$output.val( parts.join( ' ' ).replace( ' ]', ']' ) );
		}

		$( document ).on( 'input change', '[id^="ofnoa-b-"]', build );

		$( '.ofnoa-preset' ).on( 'click', function () {
			var preset = presets[ $( this ).data( 'preset' ) ];
			if ( ! preset ) {
				return;
			}
			Object.keys( preset ).forEach( function ( key ) {
				var $el = $( '#ofnoa-b-' + key );
				if ( ! $el.length ) {
					return;
				}
				if ( 'checkbox' === $el.attr( 'type' ) ) {
					$el.prop( 'checked', !! preset[ key ] );
				} else {
					$el.val( preset[ key ] );
				}
			} );
			build();
		} );

		$( '#ofnoa-copy-shortcode' ).on( 'click', function () {
			$output.select();
			try {
				document.execCommand( 'copy' );
				$( '#ofnoa-copy-feedback' ).text( ( window.ofnoaCarouselAdminL10n && ofnoaCarouselAdminL10n.copied ) || 'הועתק!' );
				setTimeout( function () {
					$( '#ofnoa-copy-feedback' ).text( '' );
				}, 2000 );
			} catch ( e ) {
				// Clipboard API unsupported — the text is already selected for manual copy.
			}
		} );

		build();
	} );
} )( jQuery );
