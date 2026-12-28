( function () {
	'use strict';

	/**
	 * Modal card — one shared <dialog> for every .mc-card on the page.
	 *
	 * Desktop: a centred modal. Phones (<= 781px): a bottom sheet with a drag
	 * handle that can be swiped down to dismiss (from the handle at any time, or
	 * from anywhere once the sheet is scrolled to the top). The card's inner
	 * blocks live in a hidden .mc-detail and are cloned into the dialog on open.
	 * Deep link: give a card an HTML anchor and #anchor opens it on load.
	 */

	var dialog, sheet, eyebrowEl, titleEl, bodyEl, visualEl, lastTrigger, closing = false;
	var mobile = window.matchMedia( '(max-width: 781px)' );
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var CLOSE_MS = 230;

	function build() {
		if ( dialog ) return;

		dialog = document.createElement( 'dialog' );
		dialog.className = 'mc-dialog';
		dialog.setAttribute( 'aria-labelledby', 'mc-dialog-title' );
		dialog.innerHTML =
			'<button type="button" class="mc-close" aria-label="Close">' +
				'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>' +
			'</button>' +
			'<div class="mc-sheet">' +
				'<div class="mc-handle" aria-hidden="true"><span></span></div>' +
				'<div class="mc-copy">' +
					'<p class="mc-eyebrow"></p>' +
					'<h2 class="mc-dialog-title" id="mc-dialog-title"></h2>' +
					'<div class="mc-body"></div>' +
				'</div>' +
				'<div class="mc-visual"></div>' +
			'</div>';
		document.body.appendChild( dialog );

		sheet = dialog.querySelector( '.mc-sheet' );
		eyebrowEl = dialog.querySelector( '.mc-eyebrow' );
		titleEl = dialog.querySelector( '.mc-dialog-title' );
		bodyEl = dialog.querySelector( '.mc-body' );
		visualEl = dialog.querySelector( '.mc-visual' );

		dialog.querySelector( '.mc-close' ).addEventListener( 'click', function () {
			requestClose( false );
		} );
		// A click on the backdrop lands on the <dialog> itself.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) requestClose( false );
		} );
		// Esc: play the closing animation instead of vanishing.
		dialog.addEventListener( 'cancel', function ( e ) {
			e.preventDefault();
			requestClose( false );
		} );
		dialog.addEventListener( 'close', onClosed );

		wireSwipe();
	}

	function open( card, trigger ) {
		build();
		if ( dialog.open ) return;
		lastTrigger = trigger || null;

		var accent = card.style.getPropertyValue( '--mc-accent' );
		if ( accent ) dialog.style.setProperty( '--mc-accent', accent );
		else dialog.style.removeProperty( '--mc-accent' );

		// The dialog is shared and lives on <body>, so card classes don't reach it:
		// carry the "no-shadow" choice (laptop frames, screens with their own edge) over.
		dialog.classList.toggle( 'mc-no-image-shadow', card.classList.contains( 'no-shadow' ) );

		var eb = card.querySelector( '.mc-eyebrow' );
		eyebrowEl.textContent = eb ? eb.textContent : '';
		eyebrowEl.hidden = ! eb;

		titleEl.textContent = '';
		var lead = card.querySelector( '.mc-lead' );
		var emph = card.querySelector( '.mc-emph' );
		if ( lead ) titleEl.appendChild( document.createTextNode( lead.textContent + ( emph ? ' ' : '' ) ) );
		if ( emph ) {
			var s = document.createElement( 'strong' );
			s.textContent = emph.textContent;
			titleEl.appendChild( s );
		}

		bodyEl.textContent = '';
		var detail = card.querySelector( '.mc-detail' );
		if ( detail ) {
			Array.prototype.forEach.call( detail.childNodes, function ( n ) {
				bodyEl.appendChild( n.cloneNode( true ) );
			} );
		}

		visualEl.textContent = '';
		if ( card.dataset.mediaSrc ) {
			var img = document.createElement( 'img' );
			img.src = card.dataset.mediaSrc;
			img.alt = card.dataset.mediaAlt || '';
			if ( card.dataset.mediaW ) img.width = parseInt( card.dataset.mediaW, 10 );
			if ( card.dataset.mediaH ) img.height = parseInt( card.dataset.mediaH, 10 );
			img.decoding = 'async';
			visualEl.appendChild( img );
			visualEl.hidden = false;
		} else {
			visualEl.hidden = true;
		}

		dialog.showModal();
		sheet.scrollTop = 0;
		if ( card.id ) history.replaceState( null, '', '#' + card.id );
	}

	function requestClose( fromDrag ) {
		if ( ! dialog || ! dialog.open || closing ) return;
		if ( reduce.matches ) {
			dialog.close();
			return;
		}
		closing = true;
		if ( fromDrag ) {
			dialog.classList.add( 'is-dismissing' );
			dialog.style.transform = 'translateY(100%)';
		} else {
			dialog.classList.add( 'is-closing' );
		}
		setTimeout( function () {
			dialog.close();
		}, CLOSE_MS );
	}

	function onClosed() {
		closing = false;
		dialog.classList.remove( 'is-closing', 'is-dismissing', 'is-dragging' );
		dialog.style.transform = '';
		bodyEl.textContent = '';
		visualEl.textContent = '';
		if ( window.location.hash.length > 1 && document.querySelector( '.mc-card' + window.location.hash.replace( /[^#\w-]/g, '' ) ) ) {
			history.replaceState( null, '', window.location.pathname + window.location.search );
		}
		if ( lastTrigger && document.contains( lastTrigger ) ) lastTrigger.focus();
		lastTrigger = null;
	}

	/**
	 * Swipe down to dismiss (phones). Armed from the handle at any time, or from
	 * the sheet body when it is scrolled to the top. touchmove is non-passive so
	 * the drag can stop the page from also scrolling.
	 */
	function wireSwipe() {
		var startY = 0, lastY = 0, lastT = 0, velocity = 0, armed = false, dragging = false;

		dialog.addEventListener( 'touchstart', function ( e ) {
			if ( ! mobile.matches || e.touches.length !== 1 || closing ) return;
			startY = lastY = e.touches[ 0 ].clientY;
			lastT = e.timeStamp;
			velocity = 0;
			dragging = false;
			armed = !! e.target.closest( '.mc-handle' ) || sheet.scrollTop <= 0;
		}, { passive: true } );

		dialog.addEventListener( 'touchmove', function ( e ) {
			if ( ! armed ) return;
			var y = e.touches[ 0 ].clientY;
			var dy = y - startY;
			if ( ! dragging ) {
				if ( dy > 6 && ( sheet.scrollTop <= 0 || e.target.closest( '.mc-handle' ) ) ) {
					dragging = true;
					dialog.classList.add( 'is-dragging' );
				} else {
					if ( dy < -6 ) armed = false; // scrolling the content instead
					return;
				}
			}
			e.preventDefault();
			var dt = e.timeStamp - lastT;
			if ( dt > 0 ) velocity = ( y - lastY ) / dt;
			lastY = y;
			lastT = e.timeStamp;
			dialog.style.transform = 'translateY(' + Math.max( 0, dy ) + 'px)';
		}, { passive: false } );

		function end() {
			if ( ! dragging ) { armed = false; return; }
			dragging = false;
			armed = false;
			dialog.classList.remove( 'is-dragging' );
			var dy = lastY - startY;
			if ( dy > 110 || velocity > 0.6 ) {
				requestClose( true );
			} else {
				dialog.style.transform = ''; // springs back via the CSS transition
			}
		}
		dialog.addEventListener( 'touchend', end );
		dialog.addEventListener( 'touchcancel', end );
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '.mc-card .mc-open' );
		if ( ! btn ) return;
		var card = btn.closest( '.mc-card' );
		e.preventDefault();
		open( card, btn );
	} );

	function init() {
		var hash = window.location.hash;
		if ( hash.length > 1 ) {
			var id = hash.slice( 1 );
			var card = document.getElementById( id );
			if ( card && card.classList.contains( 'mc-card' ) ) open( card, card.querySelector( '.mc-open' ) );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
