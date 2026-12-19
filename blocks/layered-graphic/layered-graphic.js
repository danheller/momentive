/**
 * Layered Graphic — front-end behaviour (momentive/layered-graphic).
 *
 *  1. Entrance: adds .is-armed (hides overlays that have data-enter) then
 *     .in-view when the graphic is ~35% visible, which CSS uses to play the
 *     entrance, meter fills and button shine.
 *  2. Count-up: `.is-style-graphic-stat` and `[data-count-up]` animate their
 *     first number from 0. The final text is always present for assistive tech.
 *  3. Parallax: sets --p (-1…1) on graphics currently in the viewport; the CSS
 *     moves each layer by its own depth.
 *  4. Stagger: inside a `.lg-stagger` container, each `.lg-pop` item (or, if
 *     none are marked, each direct child) gets an index in --i; the CSS pops
 *     them in one after another. Optional `data-stagger="90"` sets the step in
 *     ms (default 70).
 *  5. Replay in tabs: a graphic inside a hidden container (e.g. an inactive
 *     momentive/tabs panel) is reset when it is hidden, so the entrance, meter
 *     fills, count-up and stagger play again each time its tab is opened.
 *     Ordinary scrolling out of view does not replay.
 *
 * Skipped entirely under prefers-reduced-motion (everything shows its final
 * state). Without JS the page is already in the final state.
 */
( function () {
	'use strict';

	var graphics = [].slice.call( document.querySelectorAll( '.layered-graphic' ) );
	if ( ! graphics.length ) {
		return;
	}

	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	if ( reduce || ! ( 'IntersectionObserver' in window ) ) {
		return;
	}

	/* ---------- count-up ---------- */
	// The count-up itself lives in assets/js/site-utils.js (SiteUtils.createCountUp,
	// shared with the Stat block styles); this script only decides WHEN it plays.
	// 'site-utils' is a registered dependency of this script (block.php).
	function countUp( el ) {
		var counter = window.SiteUtils && window.SiteUtils.createCountUp( el, { srClass: 'lg-sr-only' } );
		if ( counter ) {
			counter.run();
		}
	}

	var COUNT_SEL = '.is-style-graphic-stat, [data-count-up]';

	/* ---------- entrance + count-up trigger ---------- */
	// Marks stagger items and numbers them. Runs once per graphic, before it
	// is first observed.
	function prepStagger( g ) {
		[].forEach.call( g.querySelectorAll( '.lg-stagger' ), function ( box ) {
			var items = [].slice.call( box.querySelectorAll( '.lg-pop' ) );
			if ( ! items.length ) {
				items = [].slice.call( box.children );
				items.forEach( function ( el ) {
					el.classList.add( 'lg-pop' );
				} );
			}
			items.forEach( function ( el, i ) {
				el.style.setProperty( '--i', i );
			} );
			var step = parseInt( box.getAttribute( 'data-stagger' ), 10 );
			if ( step > 0 ) {
				box.style.setProperty( '--lg-step', step + 'ms' );
			}
		} );
	}

	// The observer stays attached (no unobserve) so a graphic in a tab panel
	// can be reset when the panel is hidden and played again when it returns.
	// A graphic that merely scrolls off-screen is left in its played state.
	var seen = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			var g = entry.target;
			if ( entry.isIntersecting ) {
				g.classList.add( 'in-view' );
				[].forEach.call( g.querySelectorAll( COUNT_SEL ), countUp );
			} else if ( g.classList.contains( 'in-view' ) && g.closest( '[hidden]' ) ) {
				g.classList.remove( 'in-view' );
				[].forEach.call( g.querySelectorAll( COUNT_SEL ), function ( el ) {
					if ( el._countUp ) {
						el._countUp.reset();
					}
				} );
			}
		} );
	}, { threshold: 0.35 } );

	graphics.forEach( function ( g ) {
		prepStagger( g );
		g.classList.add( 'is-armed' );
		seen.observe( g );
	} );

	/* ---------- parallax ---------- */
	var visible = new Set();
	var ticking = false;

	var watcher = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			if ( entry.isIntersecting ) {
				visible.add( entry.target );
			} else {
				visible.delete( entry.target );
			}
		} );
		schedule();
	}, { rootMargin: '10% 0px' } );

	graphics.forEach( function ( g ) {
		if ( g.getAttribute( 'data-parallax' ) === '1' ) {
			watcher.observe( g );
		}
	} );

	function update() {
		ticking = false;
		var vh = window.innerHeight;
		visible.forEach( function ( g ) {
			var r = g.getBoundingClientRect();
			var p = ( ( r.top + r.height / 2 ) - vh / 2 ) / ( vh / 2 + r.height / 2 );
			g.style.setProperty( '--p', Math.max( -1, Math.min( 1, p ) ).toFixed( 3 ) );
		} );
	}

	function schedule() {
		if ( ! ticking ) {
			ticking = true;
			requestAnimationFrame( update );
		}
	}

	window.addEventListener( 'scroll', schedule, { passive: true } );
	window.addEventListener( 'resize', schedule );
} )();
