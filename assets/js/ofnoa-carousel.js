/**
 * Ofnoa Carousel — front-end engine.
 *
 * A small, dependency-free carousel + grid controller. Every instance on
 * the page reads its own configuration from a `data-ofnoa-carousel`
 * JSON attribute (see includes/class-render.php), so no global options
 * object is required and multiple, independently configured carousels
 * can coexist safely.
 */
( function () {
	'use strict';

	/* ----------------------------------------------------------------
	 * Bootstrapping
	 * ------------------------------------------------------------- */

	function ready( fn ) {
		if ( 'loading' !== document.readyState ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	function bootAll( context ) {
		var scope = context || document;
		var nodes = scope.querySelectorAll( '[data-ofnoa-carousel]:not([data-ofnoa-ready])' );
		Array.prototype.forEach.call( nodes, function ( node ) {
			node.setAttribute( 'data-ofnoa-ready', '1' );
			boot( node );
		} );
	}

	function boot( root ) {
		var raw;
		try {
			raw = JSON.parse( root.getAttribute( 'data-ofnoa-carousel' ) || '{}' );
		} catch ( e ) {
			raw = {};
		}

		var atts = raw.atts || {};

		if ( raw.rtl ) {
			root.setAttribute( 'dir', 'rtl' );
		}

		if ( 'grid' === atts.layout ) {
			new OfnoaGrid( root, raw ); // eslint-disable-line no-new
		} else if ( root.querySelector( '.ofnoa-carousel__viewport' ) ) {
			new OfnoaSlider( root, raw ); // eslint-disable-line no-new
		}
	}

	ready( function () {
		bootAll( document );
	} );

	// Re-scan when content is injected later (Elementor editor preview,
	// AJAX-loaded content, page builders that swap sections in place).
	document.addEventListener( 'ofnoaCarousel:rescan', function ( event ) {
		bootAll( ( event && event.detail && event.detail.context ) || document );
	} );

	/* ----------------------------------------------------------------
	 * Slider (and single/hero-with-multiple-posts) engine
	 * ------------------------------------------------------------- */

	function OfnoaSlider( root, config ) {
		var atts = config.atts || {};
		var viewport = root.querySelector( '.ofnoa-carousel__viewport' );
		var track = viewport && viewport.querySelector( '.ofnoa-carousel__track' );

		if ( ! track || ! track.children.length ) {
			return;
		}

		var self = this;
		var realSlides = Array.prototype.slice.call( track.children );
		var realCount = realSlides.length;

		if ( realCount < 2 ) {
			// Nothing to slide — just a single card. Skip all slider wiring.
			return;
		}

		var effect = atts.effect || 'slide';
		var loop = !! atts.loop && realCount > 1;
		var autoplayOn = !! atts.autoplay;
		var autoplaySpeed = Math.max( 1500, parseInt( atts.autoplay_speed, 10 ) || 5000 );
		var pauseOnHover = atts.pause_on_hover !== false;
		var freeDrag = !! atts.free_drag;

		var cloneCount = 0;
		var slides = realSlides;
		var currentIndex = 0;
		var autoplayTimer = null;
		var isDragging = false;
		var dragStartX = 0;
		var dragDeltaX = 0;
		var baseOffset = 0;

		if ( 'fade' === effect ) {
			root.classList.add( 'ofnoa-carousel--effect-fade' );
		}
		if ( 'square' === atts.arrows_shape ) {
			root.classList.add( 'ofnoa-carousel--arrows-square' );
		}
		root.classList.add( 'ofnoa-carousel--arrows-' + ( atts.arrows_position || 'inside' ) );

		var prevBtn = root.querySelector( '.ofnoa-carousel__arrow--prev' );
		var nextBtn = root.querySelector( '.ofnoa-carousel__arrow--next' );
		var pagination = root.querySelector( '.ofnoa-carousel__pagination' );

		/* ---------------- Loop clones ---------------- */

		function visibleCount() {
			if ( realCount < 2 ) {
				return 1;
			}
			var firstLeft = realSlides[ 0 ].getBoundingClientRect().left;
			var vw = viewport.clientWidth;
			var count = 0;
			for ( var i = 0; i < realSlides.length; i++ ) {
				var r = realSlides[ i ].getBoundingClientRect();
				if ( Math.abs( r.left - firstLeft ) < vw - 1 ) {
					count++;
				} else {
					break;
				}
			}
			return Math.max( 1, count );
		}

		function clearClones() {
			Array.prototype.slice.call( track.querySelectorAll( '.is-cloned' ) ).forEach( function ( el ) {
				el.parentNode.removeChild( el );
			} );
		}

		function buildClones() {
			clearClones();
			cloneCount = 0;

			if ( ! loop || 'fade' === effect ) {
				slides = realSlides;
				return;
			}

			cloneCount = Math.min( visibleCount(), realCount );

			var headClones = realSlides.slice( 0, cloneCount ).map( function ( el ) {
				var clone = el.cloneNode( true );
				clone.classList.add( 'is-cloned' );
				clone.setAttribute( 'aria-hidden', 'true' );
				clone.setAttribute( 'tabindex', '-1' );
				return clone;
			} );

			var tailClones = realSlides.slice( -cloneCount ).map( function ( el ) {
				var clone = el.cloneNode( true );
				clone.classList.add( 'is-cloned' );
				clone.setAttribute( 'aria-hidden', 'true' );
				clone.setAttribute( 'tabindex', '-1' );
				return clone;
			} );

			tailClones.forEach( function ( clone ) {
				track.insertBefore( clone, track.firstChild );
			} );
			headClones.forEach( function ( clone ) {
				track.appendChild( clone );
			} );

			slides = Array.prototype.slice.call( track.children );
		}

		/* ---------------- Positioning ---------------- */

		function realIndexOf( index ) {
			var i = ( index - cloneCount ) % realCount;
			if ( i < 0 ) {
				i += realCount;
			}
			return i;
		}

		function setTransition( on ) {
			var duration = getComputedStyle( root ).getPropertyValue( '--ofnoa-duration' ).trim() || '550ms';
			var easing = getComputedStyle( root ).getPropertyValue( '--ofnoa-easing' ).trim() || 'cubic-bezier(.33,1,.68,1)';
			track.style.transition = on ? ( 'transform ' + duration + ' ' + easing ) : 'none';
		}

		function applyFadeState() {
			slides.forEach( function ( slide, i ) {
				slide.classList.toggle( 'is-active', i === currentIndex );
			} );
		}

		function applyDepthEffect() {
			if ( 'coverflow' !== effect && 'cards' !== effect ) {
				return;
			}
			slides.forEach( function ( slide, i ) {
				var distance = i - currentIndex;
				var abs = Math.min( 3, Math.abs( distance ) );
				if ( 'coverflow' === effect ) {
					slide.style.transform = 'scale(' + ( 1 - abs * 0.08 ) + ') translateY(' + ( abs * 10 ) + 'px)';
					slide.style.opacity = String( 1 - abs * 0.18 );
				} else {
					slide.style.transform = distance === 0 ? 'scale(1)' : 'scale(' + ( 1 - abs * 0.05 ) + ') translateY(' + ( abs * 8 ) + 'px)';
					slide.style.zIndex = String( 100 - abs );
				}
			} );
		}

		function clearDepthEffect() {
			slides.forEach( function ( slide ) {
				slide.style.transform = '';
				slide.style.opacity = '';
				slide.style.zIndex = '';
			} );
		}

		function updateArrowsState() {
			if ( loop || ! prevBtn ) {
				return;
			}
			var real = realIndexOf( currentIndex );
			prevBtn.disabled = 0 === real;
			nextBtn.disabled = real === realCount - 1;
		}

		function updatePagination() {
			if ( ! pagination ) {
				return;
			}
			var real = realIndexOf( currentIndex );

			if ( pagination.classList.contains( 'ofnoa-carousel__pagination--dots' ) ) {
				if ( ! pagination.children.length ) {
					for ( var d = 0; d < realCount; d++ ) {
						var dot = document.createElement( 'span' );
						dot.className = 'ofnoa-carousel__dot';
						dot.setAttribute( 'role', 'button' );
						dot.setAttribute( 'tabindex', '0' );
						( function ( idx ) {
							dot.addEventListener( 'click', function () {
								goTo( cloneCount + idx, true );
							} );
						} )( d );
						pagination.appendChild( dot );
					}
				}
				Array.prototype.forEach.call( pagination.children, function ( dot, i ) {
					dot.classList.toggle( 'is-active', i === real );
				} );
			} else if ( pagination.classList.contains( 'ofnoa-carousel__pagination--fraction' ) ) {
				pagination.textContent = ( real + 1 ) + ' / ' + realCount;
			} else if ( pagination.classList.contains( 'ofnoa-carousel__pagination--progressbar' ) ) {
				if ( ! pagination.querySelector( '.ofnoa-carousel__progress' ) ) {
					var bar = document.createElement( 'span' );
					bar.className = 'ofnoa-carousel__progress';
					pagination.appendChild( bar );
				}
				pagination.querySelector( '.ofnoa-carousel__progress' ).style.width = ( ( ( real + 1 ) / realCount ) * 100 ) + '%';
			}
		}

		function goTo( index, animate ) {
			if ( 'fade' === effect ) {
				index = ( ( index % realCount ) + realCount ) % realCount;
			}
			currentIndex = index;

			if ( 'fade' === effect ) {
				setTransition( false );
				applyFadeState();
			} else {
				setTransition( animate !== false );
				var target = slides[ currentIndex ];
				var offset = target ? target.offsetLeft : 0;
				track.style.transform = 'translateX(' + ( -1 * offset ) + 'px)';
				applyDepthEffect();
			}

			updateArrowsState();
			updatePagination();
		}

		function onTrackTransitionEnd() {
			if ( ! loop || 'fade' === effect ) {
				return;
			}
			if ( currentIndex >= cloneCount + realCount ) {
				goTo( currentIndex - realCount, false );
			} else if ( currentIndex < cloneCount ) {
				goTo( currentIndex + realCount, false );
			}
		}

		function next() {
			if ( ! loop && realIndexOf( currentIndex ) >= realCount - 1 ) {
				return false;
			}
			goTo( currentIndex + 1, true );
			return true;
		}

		function prev() {
			if ( ! loop && realIndexOf( currentIndex ) <= 0 ) {
				return false;
			}
			goTo( currentIndex - 1, true );
			return true;
		}

		/* ---------------- Autoplay ---------------- */

		function stopAutoplay() {
			if ( autoplayTimer ) {
				clearInterval( autoplayTimer );
				autoplayTimer = null;
			}
		}

		function startAutoplay() {
			if ( ! autoplayOn || realCount < 2 ) {
				return;
			}
			stopAutoplay();
			autoplayTimer = setInterval( function () {
				if ( isDragging ) {
					return;
				}
				if ( ! next() ) {
					stopAutoplay();
				}
			}, autoplaySpeed );
		}

		if ( pauseOnHover ) {
			root.addEventListener( 'mouseenter', stopAutoplay );
			root.addEventListener( 'mouseleave', startAutoplay );
			root.addEventListener( 'focusin', stopAutoplay );
			root.addEventListener( 'focusout', startAutoplay );
		}

		/* ---------------- Arrows / keyboard ---------------- */

		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', function () {
				prev();
			} );
		}
		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', function () {
				next();
			} );
		}

		root.setAttribute( 'tabindex', '0' );
		root.addEventListener( 'keydown', function ( event ) {
			if ( 'ArrowLeft' === event.key ) {
				config.rtl ? next() : prev();
			} else if ( 'ArrowRight' === event.key ) {
				config.rtl ? prev() : next();
			}
		} );

		/* ---------------- Drag / swipe ---------------- */

		function onPointerDown( event ) {
			if ( 'fade' === effect || realCount < 2 ) {
				return;
			}
			isDragging = true;
			dragStartX = event.touches ? event.touches[ 0 ].clientX : event.clientX;
			dragDeltaX = 0;
			baseOffset = slides[ currentIndex ] ? -slides[ currentIndex ].offsetLeft : 0;
			track.classList.add( 'is-dragging' );
			setTransition( false );
			document.addEventListener( 'mousemove', onPointerMove );
			document.addEventListener( 'mouseup', onPointerUp );
			document.addEventListener( 'touchmove', onPointerMove, { passive: true } );
			document.addEventListener( 'touchend', onPointerUp );
		}

		function onPointerMove( event ) {
			if ( ! isDragging ) {
				return;
			}
			var x = event.touches ? event.touches[ 0 ].clientX : event.clientX;
			dragDeltaX = x - dragStartX;

			var visual = baseOffset + dragDeltaX;

			// Non-looping sliders: add rubber-band resistance past the first/
			// last slide instead of a hard 1:1 drag, so hitting the edge
			// feels smooth rather than an abrupt stop-and-snap-back.
			if ( ! loop ) {
				var maxOffset = 0;
				var minOffset = -( track.scrollWidth - viewport.clientWidth );
				if ( visual > maxOffset ) {
					visual = maxOffset + ( visual - maxOffset ) * 0.35;
				} else if ( visual < minOffset ) {
					visual = minOffset + ( visual - minOffset ) * 0.35;
				}
			}

			track.style.transform = 'translateX(' + visual + 'px)';
		}

		function onPointerUp() {
			if ( ! isDragging ) {
				return;
			}
			isDragging = false;
			track.classList.remove( 'is-dragging' );

			var slideWidth = slides[ currentIndex ] && slides[ currentIndex ].offsetWidth ? slides[ currentIndex ].offsetWidth : 100;
			var threshold = freeDrag ? slideWidth * 0.15 : slideWidth * 0.25;

			if ( dragDeltaX <= -threshold ) {
				next();
			} else if ( dragDeltaX >= threshold ) {
				prev();
			} else {
				goTo( currentIndex, true );
			}

			document.removeEventListener( 'mousemove', onPointerMove );
			document.removeEventListener( 'mouseup', onPointerUp );
			document.removeEventListener( 'touchmove', onPointerMove );
			document.removeEventListener( 'touchend', onPointerUp );
		}

		track.addEventListener( 'mousedown', onPointerDown );
		track.addEventListener( 'touchstart', onPointerDown, { passive: true } );
		track.addEventListener( 'transitionend', onTrackTransitionEnd );
		track.addEventListener( 'dragstart', function ( e ) {
			e.preventDefault();
		} );

		/* ---------------- Resize ---------------- */

		var resizeTimer = null;
		window.addEventListener( 'resize', function () {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( function () {
				var wasReal = realIndexOf( currentIndex );
				buildClones();
				goTo( cloneCount + wasReal, false );
			}, 200 );
		} );

		/* ---------------- Init ---------------- */

		buildClones();
		goTo( cloneCount, false );
		startAutoplay();

		this.destroy = function () {
			stopAutoplay();
			clearDepthEffect();
		};
	}

	/* ----------------------------------------------------------------
	 * Grid engine — category filter + "load more" / infinite scroll
	 * ------------------------------------------------------------- */

	function OfnoaGrid( root, config ) {
		var atts = config.atts || {};
		var grid = root.querySelector( '[data-ofnoa-grid]' );
		if ( ! grid ) {
			return;
		}

		var filters = root.querySelectorAll( '.ofnoa-carousel__filter' );
		var currentFilter = '*';
		var page = 0;
		var loading = false;
		var globalConfig = window.ofnoaCarouselConfig || {};

		function cells() {
			return Array.prototype.slice.call( grid.querySelectorAll( '.ofnoa-carousel__cell' ) );
		}

		function applyFilter( filter ) {
			currentFilter = filter;
			cells().forEach( function ( cell ) {
				var cats = ( cell.getAttribute( 'data-categories' ) || '' ).split( ' ' );
				var show = '*' === filter || cats.indexOf( filter ) !== -1;
				cell.classList.toggle( 'is-hidden', ! show );
			} );
		}

		Array.prototype.forEach.call( filters, function ( button ) {
			button.addEventListener( 'click', function () {
				Array.prototype.forEach.call( filters, function ( b ) {
					b.classList.remove( 'is-active' );
				} );
				button.classList.add( 'is-active' );
				applyFilter( button.getAttribute( 'data-filter' ) || '*' );
			} );
		} );

		function fetchMore( onDone ) {
			if ( loading || ! globalConfig.ajaxUrl ) {
				return;
			}
			loading = true;

			var body = new window.URLSearchParams();
			body.append( 'action', 'ofnoa_carousel_load_more' );
			body.append( 'nonce', config.nonce || globalConfig.nonce || '' );
			body.append( 'page', String( page ) );
			body.append( 'atts', JSON.stringify( atts ) );

			window.fetch( globalConfig.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: body,
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( response ) {
					loading = false;
					if ( response && response.success && response.data ) {
						page++;
						grid.insertAdjacentHTML( 'beforeend', response.data.html );
						applyFilter( currentFilter );
						if ( onDone ) {
							onDone( !! response.data.has_more );
						}
					} else if ( onDone ) {
						onDone( false );
					}
				} )
				.catch( function () {
					loading = false;
					if ( onDone ) {
						onDone( false );
					}
				} );
		}

		if ( 'button' === atts.load_more ) {
			var button = root.querySelector( '.ofnoa-carousel__load-more' );
			if ( button ) {
				button.addEventListener( 'click', function () {
					button.classList.add( 'is-loading' );
					button.disabled = true;
					fetchMore( function ( hasMore ) {
						button.classList.remove( 'is-loading' );
						button.disabled = false;
						if ( ! hasMore ) {
							button.parentNode.removeChild( button );
						}
					} );
				} );
			}
		}

		if ( 'infinite' === atts.load_more && window.IntersectionObserver ) {
			var sentinel = root.querySelector( '.ofnoa-carousel__infinite-sentinel' );
			if ( sentinel ) {
				var observer = new window.IntersectionObserver( function ( entries ) {
					entries.forEach( function ( entry ) {
						if ( entry.isIntersecting ) {
							fetchMore( function ( hasMore ) {
								if ( ! hasMore ) {
									observer.disconnect();
									sentinel.parentNode.removeChild( sentinel );
								}
							} );
						}
					} );
				}, { rootMargin: '200px' } );
				observer.observe( sentinel );
			}
		}
	}
} )();
