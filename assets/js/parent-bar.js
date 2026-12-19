/**
 * Parent bar: opens/closes the Momentive Software product panel.
 * Markup comes from inc/parent-bar.php. No dependencies.
 */
( function () {
	'use strict';

	var bar = document.querySelector( '.header-topbar.parent-bar' );
	var toggle = bar && bar.querySelector( '.parent-bar__toggle' );
	var panel = document.getElementById( 'parent-panel' );
	var scrim = document.querySelector( '[data-parent-scrim]' );
	if ( ! bar || ! toggle || ! panel ) {
		return;
	}

	var root = document.documentElement;
	var body = document.body;
	var lastFocus = null;

	function isOpen() {
		return body.classList.contains( 'parent-panel-open' );
	}

	// Bottom edge of whatever sits above the panel: the bar, or the WP admin bar.
	function barBottom() {
		var admin = document.getElementById( 'wpadminbar' );
		var adminH = admin && getComputedStyle( admin ).position === 'fixed' ? admin.getBoundingClientRect().bottom : 0;
		return Math.max( 0, bar.getBoundingClientRect().bottom, adminH );
	}

	function open() {
		lastFocus = document.activeElement;
		root.style.setProperty( '--parent-bar-bottom', barBottom() + 'px' );
		if ( scrim ) {
			scrim.hidden = false;
		}
		panel.removeAttribute( 'inert' );
		// Lock page scroll without shifting layout when the scrollbar disappears.
		var sw = window.innerWidth - root.clientWidth;
		root.style.overflow = 'hidden';
		if ( sw > 0 ) {
			root.style.paddingRight = sw + 'px';
		}
		// Next frame so the transition runs from the closed state.
		requestAnimationFrame( function () {
			body.classList.add( 'parent-panel-open' );
		} );
		toggle.setAttribute( 'aria-expanded', 'true' );

		var first = panel.querySelector( 'a:not([aria-current])' );
		if ( first ) {
			setTimeout( function () {
				first.focus( { preventScroll: true } );
			}, 60 );
		}
	}

	function close( restoreFocus ) {
		body.classList.remove( 'parent-panel-open' );
		toggle.setAttribute( 'aria-expanded', 'false' );
		panel.setAttribute( 'inert', '' );
		root.style.overflow = '';
		root.style.paddingRight = '';
		if ( scrim ) {
			// Let the fade finish before it stops being hit-testable.
			setTimeout( function () {
				if ( ! isOpen() ) {
					scrim.hidden = true;
				}
			}, 320 );
		}
		if ( restoreFocus && lastFocus && lastFocus.focus ) {
			lastFocus.focus( { preventScroll: true } );
		}
	}

	toggle.addEventListener( 'click', function () {
		if ( isOpen() ) {
			close( true );
		} else {
			open();
		}
	} );

	if ( scrim ) {
		scrim.addEventListener( 'click', function () {
			close( true );
		} );
	}

	var closeBtn = panel.querySelector( '.parent-panel__close' );
	if ( closeBtn ) {
		closeBtn.addEventListener( 'click', function () {
			close( false );
			toggle.focus();
		} );
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && isOpen() ) {
			close( false );
			toggle.focus();
		}
	} );

	window.addEventListener( 'resize', function () {
		if ( isOpen() ) {
			root.style.setProperty( '--parent-bar-bottom', barBottom() + 'px' );
		}
	} );

	// Back/forward cache can restore the page with the panel open.
	window.addEventListener( 'pageshow', function ( e ) {
		if ( e.persisted && isOpen() ) {
			close( false );
		}
	} );

	panel.setAttribute( 'inert', '' );
	bar.classList.add( 'js-ready' );
}() );
