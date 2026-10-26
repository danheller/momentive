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
	function firstNumberNode( root ) {
		var walker = document.createTreeWalker( root, NodeFilter.SHOW_TEXT );
		var node;
		while ( ( node = walker.nextNode() ) ) {
			if ( /\d/.test( node.nodeValue ) ) {
				return node;
			}
		}
		return null;
	}

	function countUp( el ) {
		if ( el.dataset.lgCounted ) {
			return;
		}
		el.dataset.lgCounted = '1';

		var node = firstNumberNode( el );
		if ( ! node ) {
			return;
		}
		var match = node.nodeValue.match( /(\d[\d,]*)(\.(\d+))?/ );
		if ( ! match ) {
			return;
		}

		var original = node.nodeValue;
		var end      = parseFloat( ( match[ 1 ] + ( match[ 2 ] || '' ) ).replace( /,/g, '' ) );
		var decimals = match[ 3 ] ? match[ 3 ].length : 0;
		var grouped  = match[ 1 ].indexOf( ',' ) !== -1;
		var before   = original.slice( 0, match.index );
		var after    = original.slice( match.index + match[ 0 ].length );

		// Screen readers get the final text once; the animating copy is hidden.
		var sr = document.createElement( 'span' );
		sr.className = 'lg-sr-only';
		sr.textContent = original;
		var live = document.createElement( 'span' );
		live.setAttribute( 'aria-hidden', 'true' );
		node.parentNode.replaceChild( live, node );
		live.parentNode.insertBefore( sr, live );

		function format( n ) {
			return n.toLocaleString( 'en-US', {
				minimumFractionDigits: decimals,
				maximumFractionDigits: decimals,
				useGrouping: grouped,
			} );
		}

		var start = performance.now();
		var duration = 1800;
		( function tick( now ) {
			var k = Math.min( ( now - start ) / duration, 1 );
			var eased = 1 - Math.pow( 1 - k, 3 );
			live.textContent = before + format( end * eased ) + after;
			if ( k < 1 ) {
				requestAnimationFrame( tick );
			} else {
				live.textContent = original;
			}
		} )( start );
	}

	/* ---------- entrance + count-up trigger ---------- */
	var seen = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			if ( ! entry.isIntersecting ) {
				return;
			}
			var g = entry.target;
			g.classList.add( 'in-view' );
			[].forEach.call( g.querySelectorAll( '.is-style-graphic-stat, [data-count-up]' ), countUp );
			seen.unobserve( g );
		} );
	}, { threshold: 0.35 } );

	graphics.forEach( function ( g ) {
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
