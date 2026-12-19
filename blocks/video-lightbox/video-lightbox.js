( function () {
	'use strict';

	/**
	 * Video lightbox — one shared <dialog> for every .vl-card on the page.
	 *
	 * The iframe is created on open and removed on close, so nothing from YouTube
	 * loads until someone clicks, and closing the dialog stops playback. Without
	 * JS the thumbnail stays a plain link to youtube.com. Deep link: #video-{id}
	 * opens that video on load; opening writes the hash with replaceState.
	 */

	var dialog, frameWrap, captionEl, lastTrigger;
	var HASH = '#video-';

	function build() {
		if ( dialog ) return;

		dialog = document.createElement( 'dialog' );
		dialog.className = 'vl-dialog';
		dialog.setAttribute( 'aria-label', 'Video player' );
		dialog.innerHTML =
			'<div class="vl-inner">' +
				'<div class="vl-bar">' +
					'<p class="vl-caption"></p>' +
					'<button type="button" class="vl-close" aria-label="Close video">' +
						'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>' +
					'</button>' +
				'</div>' +
				'<div class="vl-frame"></div>' +
			'</div>';
		document.body.appendChild( dialog );

		frameWrap = dialog.querySelector( '.vl-frame' );
		captionEl = dialog.querySelector( '.vl-caption' );

		dialog.querySelector( '.vl-close' ).addEventListener( 'click', function () {
			dialog.close();
		} );
		// A click on the backdrop lands on the <dialog> itself (the inner wrapper fills it).
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) dialog.close();
		} );
		dialog.addEventListener( 'close', function () {
			frameWrap.innerHTML = '';
			if ( window.location.hash.indexOf( HASH ) === 0 ) {
				history.replaceState( null, '', window.location.pathname + window.location.search );
			}
			if ( lastTrigger && document.contains( lastTrigger ) ) lastTrigger.focus();
			lastTrigger = null;
		} );
	}

	function open( id, title, trigger ) {
		if ( ! /^[A-Za-z0-9_-]{11}$/.test( id ) ) return;
		build();
		lastTrigger = trigger || null;

		captionEl.textContent = title || '';
		dialog.setAttribute( 'aria-label', title || 'Video player' );

		var iframe = document.createElement( 'iframe' );
		iframe.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&playsinline=1';
		iframe.title = title || 'YouTube video player';
		iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
		iframe.setAttribute( 'allowfullscreen', '' );
		iframe.setAttribute( 'referrerpolicy', 'strict-origin-when-cross-origin' );
		frameWrap.innerHTML = '';
		frameWrap.appendChild( iframe );

		if ( ! dialog.open ) dialog.showModal();
		history.replaceState( null, '', HASH + id );
	}

	document.addEventListener( 'click', function ( e ) {
		var trigger = e.target.closest && e.target.closest( '.vl-card .vl-trigger' );
		if ( ! trigger ) return;
		// Let "open in new tab" gestures behave like a normal link.
		if ( e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) return;

		var card = trigger.closest( '.vl-card' );
		e.preventDefault();
		open( card.dataset.videoId, card.dataset.videoTitle, trigger );
	} );

	// maxresdefault.jpg doesn't exist for every upload; YouTube then serves a 120x90 stand-in.
	function fixThumb( img ) {
		var fb = img.getAttribute( 'data-fallback' );
		if ( ! fb ) return;
		function check() {
			if ( img.naturalWidth && img.naturalWidth <= 120 ) {
				img.removeAttribute( 'data-fallback' );
				img.src = fb;
			}
		}
		if ( img.complete ) check();
		else img.addEventListener( 'load', check, { once: true } );
	}

	function init() {
		document.querySelectorAll( '.vl-card img[data-fallback]' ).forEach( fixThumb );
		document.querySelectorAll( '.vl-card .vl-trigger' ).forEach( function ( t ) {
			t.setAttribute( 'aria-haspopup', 'dialog' );
		} );

		if ( window.location.hash.indexOf( HASH ) === 0 ) {
			var id = window.location.hash.slice( HASH.length );
			var card = document.querySelector( '.vl-card[data-video-id="' + id + '"]' );
			if ( card ) open( id, card.dataset.videoTitle, card.querySelector( '.vl-trigger' ) );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
