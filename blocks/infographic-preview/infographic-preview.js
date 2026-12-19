( function () {
	'use strict';

	/**
	 * Infographic lightbox — one shared <dialog> for every .ig-card on the page.
	 *
	 * Only cards set to "lightbox" are intercepted; cards set to "new tab" (and
	 * everyone without JS) just follow the link to the full image. The <img> is
	 * created on open and removed on close, so the big file never loads until
	 * someone asks for it.
	 */

	var dialog, scroller, captionEl, downloadEl, lastTrigger;

	function build() {
		if ( dialog ) return;

		dialog = document.createElement( 'dialog' );
		dialog.className = 'ig-dialog';
		dialog.setAttribute( 'aria-label', 'Infographic' );
		dialog.innerHTML =
			'<div class="ig-bar">' +
				'<p class="ig-caption"></p>' +
				'<div class="ig-actions">' +
					'<a class="ig-download" download>Download</a>' +
					'<button type="button" class="ig-close" aria-label="Close infographic">' +
						'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>' +
					'</button>' +
				'</div>' +
			'</div>' +
			'<div class="ig-scroll"></div>';
		document.body.appendChild( dialog );

		scroller   = dialog.querySelector( '.ig-scroll' );
		captionEl  = dialog.querySelector( '.ig-caption' );
		downloadEl = dialog.querySelector( '.ig-download' );

		dialog.querySelector( '.ig-close' ).addEventListener( 'click', function () {
			dialog.close();
		} );
		// A click on the backdrop lands on the <dialog> element itself.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) dialog.close();
		} );
		dialog.addEventListener( 'close', function () {
			scroller.innerHTML = '';
			if ( lastTrigger && document.contains( lastTrigger ) ) lastTrigger.focus();
			lastTrigger = null;
		} );
	}

	function open( url, alt, trigger, pdf ) {
		build();
		lastTrigger = trigger || null;

		var title = alt || 'Infographic';
		captionEl.textContent = title;
		dialog.setAttribute( 'aria-label', title );
		// With a PDF set the Download button gives the PDF; otherwise the image itself.
		downloadEl.href = pdf || url;
		downloadEl.textContent = pdf ? 'Download PDF' : 'Download';

		var img = document.createElement( 'img' );
		img.src = url;
		img.alt = alt || '';
		scroller.innerHTML = '';
		scroller.scrollTop = 0;
		scroller.appendChild( img );

		if ( ! dialog.open ) dialog.showModal();
	}

	document.addEventListener( 'click', function ( e ) {
		var trigger = e.target.closest && e.target.closest( '.ig-card[data-opens="lightbox"] .ig-trigger' );
		if ( ! trigger ) return;
		// Let "open in new tab" gestures behave like a normal link.
		if ( e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) return;

		e.preventDefault();
		open( trigger.href, trigger.dataset.alt, trigger, trigger.dataset.download );
	} );

	function init() {
		document.querySelectorAll( '.ig-card[data-opens="lightbox"] .ig-trigger' ).forEach( function ( t ) {
			t.setAttribute( 'aria-haspopup', 'dialog' );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
