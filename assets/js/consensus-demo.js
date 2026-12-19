/**
 * Consensus demo launcher.
 * Click a `.js-consensus-demo` button (core/button; the class may sit on the
 * wrapper or the link) to open its href in a modal dialog.
 * Without JS (or for a non-Consensus URL) the link behaves normally.
 */
( function () {
	'use strict';

	function isConsensusUrl( href ) {
		try {
			var u = new URL( href, window.location.href );
			return u.protocol === 'https:' && /(^|\.)goconsensus\.com$/.test( u.hostname );
		} catch ( e ) {
			return false;
		}
	}

	function openDemo( src, opener ) {
		var dialog = document.createElement( 'dialog' );
		dialog.className = 'consensus-dialog';
		dialog.setAttribute( 'aria-label', 'Interactive demo' );

		var inner = document.createElement( 'div' );
		inner.className = 'consensus-dialog__inner';

		var close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'consensus-dialog__close';
		close.setAttribute( 'aria-label', 'Close demo' );
		close.textContent = '×';

		var frame = document.createElement( 'iframe' );
		frame.src = src;
		frame.title = 'Interactive demo';
		frame.setAttribute( 'allow', 'autoplay; fullscreen' );
		frame.setAttribute( 'sandbox', 'allow-scripts allow-same-origin allow-popups allow-forms allow-downloads' );
		frame.setAttribute( 'allowfullscreen', '' );

		inner.appendChild( close );
		inner.appendChild( frame );
		dialog.appendChild( inner );
		document.body.appendChild( dialog );
		dialog.showModal();

		close.addEventListener( 'click', function () { dialog.close(); } );
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) { dialog.close(); }
		} );
		dialog.addEventListener( 'close', function () {
			dialog.remove();
			if ( opener && opener.focus ) { opener.focus(); }
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest( 'a' );
		if ( ! link || ! link.closest( '.js-consensus-demo' ) ) { return; }
		if ( e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0 ) { return; }
		if ( ! isConsensusUrl( link.href ) || typeof HTMLDialogElement === 'undefined' ) { return; }
		e.preventDefault();
		openDemo( link.href, link );
	} );
}() );
