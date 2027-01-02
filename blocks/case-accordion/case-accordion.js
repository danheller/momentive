/**
 * momentive/case-accordion — front-end behaviour.
 * Exactly one panel open on desktop (click, keyboard, or hover with a short
 * delay on hover-capable screens); on phones a tapped open panel can close.
 */
( function () {
	'use strict';

	var wide  = window.matchMedia( '(min-width: 782px)' );
	var hover = window.matchMedia( '(hover: hover) and (pointer: fine)' );

	function init( root ) {
		var panels = Array.prototype.slice.call( root.querySelectorAll( '.case-panel' ) );
		if ( panels.length < 2 ) {
			return;
		}
		root.classList.add( 'ca--js' );

		function set( panel, open ) {
			var tab  = panel.querySelector( '.ca-tab' );
			var body = panel.querySelector( '.ca-body' );
			panel.classList.toggle( 'is-open', open );
			tab.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open ) {
				body.removeAttribute( 'inert' );
			} else {
				body.setAttribute( 'inert', '' );
			}
		}

		function openOnly( target ) {
			panels.forEach( function ( p ) {
				set( p, p === target );
			} );
		}

		// Initial state: first panel open (matches the server markup).
		openOnly( panels[ 0 ] );

		var timer = null;

		panels.forEach( function ( panel ) {
			var tab = panel.querySelector( '.ca-tab' );

			tab.addEventListener( 'click', function () {
				var isOpen = panel.classList.contains( 'is-open' );
				if ( isOpen && ! wide.matches ) {
					set( panel, false ); // phones: allow closing the open row
				} else if ( ! isOpen ) {
					openOnly( panel );
				}
			} );

			panel.addEventListener( 'mouseenter', function () {
				if ( ! wide.matches || ! hover.matches || panel.classList.contains( 'is-open' ) ) {
					return;
				}
				clearTimeout( timer );
				timer = setTimeout( function () {
					openOnly( panel );
				}, 140 );
			} );
			panel.addEventListener( 'mouseleave', function () {
				clearTimeout( timer );
			} );
		} );
	}

	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.case-accordion' ), init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
