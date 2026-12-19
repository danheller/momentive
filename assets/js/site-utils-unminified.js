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
	// Idempotent: safe to call repeatedly on the same root (already-bound labels are skipped).
	Utils.initLowerLabels = function ( container ) {
		const root = container ?? document;

		// Shared registry so one debounced resize listener re-measures every label.
		if ( ! Utils.lowerLabelRefreshers ) {
			Utils.lowerLabelRefreshers = [];
			window.addEventListener( 'resize', Utils.debounce( () => {
				Utils.lowerLabelRefreshers.forEach( fn => fn() );
			}, 150 ) );
		}

		// Already-bound labels keep their listeners, so they're skipped rather than
		// cloned/replaced (the old clone approach mutated the DOM for every card and
		// then measured, forcing a synchronous reflow on load).
		// Reads are batched first and all writes happen afterwards, so layout is
		// computed at most once no matter how many cards there are.
		const pending = Array.from( root.querySelectorAll( '.story-card .lower-label' ) )
			.filter( el => ! el.dataset.lowerLabelBound );
		const overflowing = pending.filter( el => el.scrollHeight > el.clientHeight + 2 );

		overflowing.forEach( el => {
			el.dataset.lowerLabelBound = '1';
			el.classList.add( 'has-toggle' );

			// A real <button> sibling of the links. The container itself must not be
			// role="button": it holds focusable <a> tags, and nested interactive
			// controls fail axe's nested-interactive rule.
			const btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'lower-label__toggle';
			btn.textContent = 'More tags';
			btn.setAttribute( 'aria-expanded', 'false' );
			btn.setAttribute( 'aria-label', 'Show all categories' );
			el.appendChild( btn );

			// Tags clipped by overflow:hidden must not be tabbable (focus would land on
			// something invisible). While collapsed, links below the visible height get
			// tabindex="-1"; expanding restores them. collapsedH is measured only when
			// collapsed and settled (init / resize), never mid-transition.
			const links = Array.from( el.querySelectorAll( 'a' ) );
			let collapsedH = el.clientHeight;
			const applyClipped = () => {
				const expanded = el.classList.contains( 'is-expanded' );
				links.forEach( a => {
					const clipped = ! expanded && a.offsetTop + a.offsetHeight > collapsedH + 2;
					if ( clipped ) {
						a.setAttribute( 'tabindex', '-1' );
						a.dataset.clipped = '1';
					} else if ( a.dataset.clipped ) {
						a.removeAttribute( 'tabindex' );
						delete a.dataset.clipped;
					}
				} );
			};
			Utils.lowerLabelRefreshers.push( () => {
				if ( ! el.classList.contains( 'is-expanded' ) ) collapsedH = el.clientHeight;
				applyClipped();
			} );
			applyClipped();

			btn.addEventListener( 'click', () => {
				const open = el.classList.toggle( 'is-expanded' );
				btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				btn.setAttribute( 'aria-label', open ? 'Show fewer categories' : 'Show all categories' );
				btn.textContent = open ? 'Less tags' : 'More tags';
				applyClipped();
				// If focus was on a link that just got clipped, hand it to the toggle.
				if ( ! open && document.activeElement?.dataset?.clipped ) btn.focus();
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

		// Set the initial position without waiting for the first scroll, but not
		// synchronously during DOMContentLoaded (the rect read would force layout).
		requestAnimationFrame( update );
	};

	// Count-up controller for one element. Animates the FIRST number found in the
	// element's text from 0 to its final value, keeping whatever surrounds it
	// ("$14+" → prefix "$", suffix "+"; "8,000+" keeps its thousands grouping;
	// "2X", "98.6%" and so on all work). Returns { run, reset } (cached on
	// el._countUp), or null when the element has no number.
	//
	// Accessibility: the final text is kept once in a visually hidden copy and
	// the animating copy is aria-hidden, so screen readers never hear the count.
	// Layout: the final text is also written to data-final, which CSS can use to
	// reserve the final width (see .is-style-stat-number::before) so neighbours
	// don't reflow while the digits change.
	//
	// opts.srClass  class for the hidden copy (default 'sr-only')
	// opts.duration ms (default: data-count-duration, else 1800)
	Utils.createCountUp = function ( el, opts ) {
		if ( el._countUp ) return el._countUp;
		opts = opts || {};

		const walker = document.createTreeWalker( el, NodeFilter.SHOW_TEXT );
		let node;
		while ( ( node = walker.nextNode() ) ) {
			if ( /\d/.test( node.nodeValue ) ) break;
		}
		if ( ! node ) return null;

		const match = node.nodeValue.match( /(\d[\d,]*)(\.(\d+))?/ );
		if ( ! match ) return null;

		const original = node.nodeValue;
		const end      = parseFloat( ( match[ 1 ] + ( match[ 2 ] || '' ) ).replace( /,/g, '' ) );
		const decimals = match[ 3 ] ? match[ 3 ].length : 0;
		const grouped  = match[ 1 ].indexOf( ',' ) !== -1;
		const before   = original.slice( 0, match.index );
		const after    = original.slice( match.index + match[ 0 ].length );
		const duration = opts.duration || parseInt( el.dataset.countDuration, 10 ) || 1800;

		const sr = document.createElement( 'span' );
		sr.className = opts.srClass || 'sr-only';
		sr.textContent = original;
		const live = document.createElement( 'span' );
		live.setAttribute( 'aria-hidden', 'true' );
		node.parentNode.replaceChild( live, node );
		live.parentNode.insertBefore( sr, live );
		live.textContent = original;
		el.dataset.final = original.trim();

		const format = ( n ) => n.toLocaleString( 'en-US', {
			minimumFractionDigits: decimals,
			maximumFractionDigits: decimals,
			useGrouping: grouped,
		} );

		let frame = 0;

		function run() {
			cancelAnimationFrame( frame );
			const start = performance.now();
			( function tick( now ) {
				const k = Math.min( ( now - start ) / duration, 1 );
				const eased = 1 - Math.pow( 1 - k, 3 );
				live.textContent = before + format( end * eased ) + after;
				if ( k < 1 ) {
					frame = requestAnimationFrame( tick );
				} else {
					live.textContent = original;
				}
			} )( start );
		}

		// Back to the starting value, so the final number doesn't show before
		// the count-up plays (also used to replay when a hidden tab panel closes).
		function reset() {
			cancelAnimationFrame( frame );
			live.textContent = before + format( 0 ) + after;
		}

		el._countUp = { run, reset };
		return el._countUp;
	};

	// Count-up for stat numbers: `.is-style-stat-number` paragraphs (the "Stat"
	// block styles, momentive.scss 4.10) and anything with [data-count-up]. Each
	// number starts from 0 and counts once, the first time it is ~60% visible.
	// Numbers inside a layered graphic are left to layered-graphic.js, which
	// owns their entrance/replay timing. Skipped under prefers-reduced-motion
	// (the final text simply stays), and without IntersectionObserver.
	Utils.initCountUp = function ( container ) {
		const root = container ?? document;
		if ( ! ( 'IntersectionObserver' in window ) ) return;
		if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) return;

		const els = Array.from( root.querySelectorAll( '.is-style-stat-number, [data-count-up]' ) )
			.filter( ( el ) => ! el._countUp && ! el.closest( '.layered-graphic' ) );
		if ( ! els.length ) return;

		const observer = new IntersectionObserver( ( entries ) => {
			entries.forEach( ( entry ) => {
				if ( ! entry.isIntersecting ) return;
				observer.unobserve( entry.target );
				entry.target._countUp.run();
			} );
		}, { threshold: 0.6 } );

		els.forEach( ( el ) => {
			const counter = Utils.createCountUp( el );
			if ( ! counter ) return;
			counter.reset();
			observer.observe( el );
		} );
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
			// ResizeObserver fires once right after observe(), after layout has
			// already happened, so it doubles as the initial measurement without
			// forcing a reflow here (reading scrollWidth right after inserting the
			// dots forced one per slider).
			if ( 'ResizeObserver' in window ) {
				new ResizeObserver( sync ).observe( track );
			} else {
				sync();
			}
		} );
	};

	document.addEventListener( 'DOMContentLoaded', () => {
		// Measuring card overflow needs layout; do it once the page is idle
		// instead of during DOMContentLoaded.
		( window.requestIdleCallback || ( ( fn ) => setTimeout( fn, 200 ) ) )(
			() => Utils.initLowerLabels( document ),
			{ timeout: 2000 }
		);
		Utils.initMobileSliders( document );
		Utils.initGlowParallax( document );
		Utils.initScrollReveal();
		Utils.initCountUp( document );
		Utils.initAnchorScroll();
	} );

} )( window );