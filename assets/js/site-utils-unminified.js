( function ( window ) {
	'use strict';

	const Utils = window.SiteUtils = window.SiteUtils || {};

	Utils.esc = function ( str ) {
		return String( str ?? '' )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	};

	// Build a category <a> with the --solution style, if available.
	Utils.renderCategoryLink = function ( cat ) {
		const style = cat.tag_color
			? ` style="--solution:${ Utils.esc( cat.tag_color ) }"`
			: '';
		return `<a href="${ Utils.esc( cat.link ) }" rel="tag"${ style }>${ Utils.esc( cat.name ) }</a>`;
	};

	// Expand/collapse for overflowing .lower-label term lists inside .story-card.
	// Idempotent: safe to call repeatedly on the same root (re-binds via clone).
	Utils.initLowerLabels = function ( container ) {
		const root = container ?? document;

		root.querySelectorAll( '.story-card .lower-label' ).forEach( el => {
			// Drop any prior listeners by replacing the node.
			const fresh = el.cloneNode( true );
			el.replaceWith( fresh );
		} );

		root.querySelectorAll( '.story-card .lower-label' ).forEach( el => {
			if ( el.scrollHeight <= el.clientHeight + 2 ) return;

			el.style.cursor = 'pointer';
			el.setAttribute( 'title', 'Show all categories' );
			el.setAttribute( 'role', 'button' );
			el.setAttribute( 'tabindex', '0' );

			function toggle( e ) {
				// Uncomment if you want clicks on category links to skip the toggle:
				// if ( e.target.tagName === 'A' ) return;
				el.classList.toggle( 'is-expanded' );
				el.setAttribute( 'title',
					el.classList.contains( 'is-expanded' )
						? 'Show fewer categories'
						: 'Show all categories'
				);
			}

			el.addEventListener( 'click', toggle );
			el.addEventListener( 'keydown', e => {
				if ( e.key === 'Enter' || e.key === ' ' ) {
					e.preventDefault();
					toggle( e );
				}
			} );
		} );
	};
	
	Utils.debounce = function ( fn, ms ) {
		let timer;
		return ( ...args ) => {
			clearTimeout( timer );
			timer = setTimeout( () => fn( ...args ), ms );
		};
	};

	// ── Sticky-header scroll helpers ──────────────────────────────────────────
	// Used by the TOC block and the global anchor handler below.
	// getStickyOffset() reads live DOM values so it's always accurate after
	// font-load / resize / announcement-bar dismiss.

	Utils.getStickyOffset = function () {
		var headerHeight = document.querySelector( '.site-header' )?.offsetHeight ?? 64;
		var barHeight    = parseFloat(
			getComputedStyle( document.documentElement )
				.getPropertyValue( '--announcement-bar-height' )
		) || 0;
		return headerHeight + barHeight;
	};

	// Smoothly scrolls `target` (an Element) into view below the sticky header.
	// The extra 48 px (3 rem) gives a comfortable visual gap.
	Utils.scrollToAnchor = function ( target ) {
		var top = target.getBoundingClientRect().top + window.scrollY - Utils.getStickyOffset() - 48;
		window.scrollTo( { top: top, behavior: 'smooth' } );
	};

	// ── Global same-page anchor handler ───────────────────────────────────────
	// Intercepts every <a href="#…"> click on the page, replacing the browser's
	// default instant-jump with the smooth, header-aware scroll above.
	// .toc-link elements are excluded: toc.js wires its own handler that also
	// manages history.pushState, and double-handling would cause a conflict.

	Utils.initAnchorScroll = function () {
		document.addEventListener( 'click', function ( e ) {
			var link = e.target.closest( 'a[href^="#"]' );
			if ( ! link ) return;
			if ( link.classList.contains( 'toc-link' ) ) return;

			var href = link.getAttribute( 'href' );
			if ( ! href || href === '#' ) return;

			var target;
			try {
				target = document.querySelector( href );
			} catch ( _ ) {
				return; // malformed selector — let browser handle it
			}
			if ( ! target ) return;

			e.preventDefault();
			Utils.scrollToAnchor( target );
			history.pushState( null, null, href );
		} );
	};

	// Subtle parallax for the "Glow Lights" dark-mode hero background
	// (assets/sass/solutions-dark.scss, .is-style-bg-glow-lights) — nudges
	// each glow blob vertically by a fraction of scroll distance via the
	// --glow-parallax custom property the SCSS already reads (defaults to
	// 0px, so the glow is simply static if this never runs). Skipped
	// entirely under prefers-reduced-motion.
	Utils.initGlowParallax = function ( container ) {
		const root = container ?? document;
		const els = root.querySelectorAll( '.is-style-bg-glow-lights' );
		if ( ! els.length ) return;
		if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) return;

		const SPEED = 0.15; // fraction of scroll distance the glow travels
		let ticking = false;

		function update() {
			els.forEach( el => {
				const offset = -el.getBoundingClientRect().top * SPEED;
				el.style.setProperty( '--glow-parallax', `${ offset }px` );
			} );
			ticking = false;
		}

		window.addEventListener( 'scroll', () => {
			if ( ticking ) return;
			ticking = true;
			requestAnimationFrame( update );
		}, { passive: true } );

		update(); // set initial position without waiting for the first scroll
	};

	// Scroll-reveal: observes .animate-on-scroll elements and direct children of
	// .animate-on-scroll--stagger wrappers, adding .is-visible when they enter
	// the viewport. Staggered children receive an incremental --reveal-delay so
	// they cascade in. Each element is unobserved after its first reveal.
	Utils.initScrollReveal = function () {
		const STAGGER_MS = 80;
		const observer = new IntersectionObserver( ( entries ) => {
			entries.forEach( ( entry ) => {
				if ( ! entry.isIntersecting ) return;
				entry.target.classList.add( 'is-visible' );
				observer.unobserve( entry.target );
			} );
		}, { threshold: 0.1 } );

		// Plain .animate-on-scroll elements
		document.querySelectorAll( '.animate-on-scroll' ).forEach( ( el ) => {
			observer.observe( el );
		} );

		// Stagger wrappers: observe each direct child with a cascading delay
		document.querySelectorAll( '.animate-on-scroll--stagger' ).forEach( ( wrapper ) => {
			Array.from( wrapper.children ).forEach( ( child, i ) => {
				child.style.setProperty( '--reveal-delay', `${ i * STAGGER_MS }ms` );
				observer.observe( child );
			} );
		} );
	};

	// Mobile slider: adds pagination dots to every .mobile-slider (the CSS in
	// momentive.scss, "2.5 Mobile Slider", does the actual scroll-snap layout
	// below 782px). Dots are always built but only displayed on mobile, and
	// are hidden whenever the track doesn't actually overflow. The markup is
	// never restructured, so nothing needs reverting at the breakpoint.
	Utils.initMobileSliders = function ( container ) {
		const root = container ?? document;
		const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		root.querySelectorAll( '.mobile-slider' ).forEach( ( track ) => {
			if ( track.dataset.mobileSliderReady ) return;
			const slides = Array.from( track.children );
			if ( slides.length < 2 ) return;
			track.dataset.mobileSliderReady = '1';

			const dots = document.createElement( 'div' );
			dots.className = 'mobile-slider__dots';
			const buttons = slides.map( ( slide, i ) => {
				const btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.setAttribute( 'aria-label', `Go to slide ${ i + 1 } of ${ slides.length }` );
				btn.addEventListener( 'click', () => {
					slide.scrollIntoView( {
						behavior: reduceMotion ? 'auto' : 'smooth',
						inline: 'start',
						block: 'nearest',
					} );
				} );
				dots.appendChild( btn );
				return btn;
			} );

			// Opt-in `has-arrows`: prev/next buttons flank the dots in a shared
			// nav row. Without the class the dots are inserted bare, as before.
			let prev, next;
			if ( track.classList.contains( 'has-arrows' ) ) {
				const nav = document.createElement( 'div' );
				nav.className = 'mobile-slider__nav';
				const makeArrow = ( dir ) => {
					const btn = document.createElement( 'button' );
					btn.type = 'button';
					btn.className = `mobile-slider__arrow mobile-slider__arrow--${ dir }`;
					btn.setAttribute( 'aria-label', dir === 'prev' ? 'Previous slide' : 'Next slide' );
					btn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
					btn.addEventListener( 'click', () => {
						const target = Math.min( slides.length - 1, Math.max( 0, activeIndex() + ( dir === 'prev' ? -1 : 1 ) ) );
						slides[ target ].scrollIntoView( {
							behavior: reduceMotion ? 'auto' : 'smooth',
							inline: 'start',
							block: 'nearest',
						} );
					} );
					return btn;
				};
				prev = makeArrow( 'prev' );
				next = makeArrow( 'next' );
				track.after( nav );
				nav.append( prev, dots, next );
			} else {
				track.after( dots );
			}

			function activeIndex() {
				const max = track.scrollWidth - track.clientWidth;
				if ( max <= 1 ) return 0;
				// Pinned to the end: the last slide may never reach the
				// start edge, so snap the highlight to it explicitly.
				if ( track.scrollLeft >= max - 2 ) return slides.length - 1;
				const step = slides[ 1 ].offsetLeft - slides[ 0 ].offsetLeft;
				return Math.min( slides.length - 1, Math.max( 0, Math.round( track.scrollLeft / step ) ) );
			}

			let ticking = false;
			function update() {
				const active = activeIndex();
				buttons.forEach( ( btn, i ) => {
					if ( i === active ) {
						btn.setAttribute( 'aria-current', 'true' );
					} else {
						btn.removeAttribute( 'aria-current' );
					}
				} );
				if ( prev ) {
					prev.disabled = active === 0;
					next.disabled = active === slides.length - 1;
				}
				ticking = false;
			}

			track.addEventListener( 'scroll', () => {
				if ( ticking ) return;
				ticking = true;
				requestAnimationFrame( update );
			}, { passive: true } );

			// Hide the dots whenever everything already fits (e.g. desktop
			// or a wide tablet), and refresh the active dot after resizes.
			const sync = () => {
				const fits = track.scrollWidth <= track.clientWidth + 1;
				dots.hidden = fits;
				if ( prev ) dots.parentElement.hidden = fits;
				update();
			};
			if ( 'ResizeObserver' in window ) {
				new ResizeObserver( sync ).observe( track );
			}
			sync();
		} );
	};

	document.addEventListener( 'DOMContentLoaded', () => {
		Utils.initLowerLabels( document );
		Utils.initMobileSliders( document );
		Utils.initGlowParallax( document );
		Utils.initScrollReveal();
		Utils.initAnchorScroll();
	} );

} )( window );