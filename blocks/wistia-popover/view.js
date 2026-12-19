( function () {
	'use strict';

	/**
	 * Wistia popover — on-demand loading.
	 *
	 * Wistia's player.js (plus the publicApi/popover/hls chunks it pulls in) is
	 * ~600 KB and ~600 ms of CPU on a throttled mobile run, and <wistia-player>
	 * starts fetching media as soon as it upgrades. The block's poster is a plain
	 * child of the (not yet upgraded) <wistia-player> element, so it displays fine
	 * without any Wistia code. This script therefore loads player.js only when
	 * someone shows intent:
	 *
	 *   - hover / touchstart / keyboard focus on a block  → warm up (load script)
	 *   - click on the poster or a .js-video-play button  → load, then open
	 *
	 * Nothing from Wistia is requested on page load.
	 */

	var PLAYER_SRC = 'https://fast.wistia.com/player.js';
	var loading    = null;

	/** Inject player.js once; resolves when the custom element is defined. */
	function loadWistia() {
		if ( loading ) return loading;

		loading = new Promise( function ( resolve, reject ) {
			if ( window.customElements && customElements.get( 'wistia-player' ) ) {
				resolve();
				return;
			}
			var s     = document.createElement( 'script' );
			s.src     = PLAYER_SRC;
			s.async   = true;
			s.onload  = function () {
				customElements.whenDefined( 'wistia-player' ).then( resolve );
			};
			s.onerror = function () {
				loading = null; // allow a retry on the next interaction
				reject( new Error( 'Wistia player failed to load' ) );
			};
			document.head.appendChild( s );
		} );

		return loading;
	}

	/** Find the player for a .js-video-play button (same scoping as before). */
	function playerForButton( btn ) {
		var container = btn.closest( '.wp-block-column, .post-sidebar, .post-layout' );
		return ( container || document ).querySelector( 'wistia-player' );
	}

	// ── Warm up on intent ────────────────────────────────────────────────────
	[ 'pointerenter', 'touchstart', 'focusin' ].forEach( function ( type ) {
		document.addEventListener(
			type,
			function ( e ) {
				if ( e.target.closest && e.target.closest( '.wistia-popover, .js-video-play' ) ) {
					loadWistia().catch( function () {} );
				}
			},
			{ passive: true, capture: true }
		);
	} );

	// ── Poster / link click before the player is ready ───────────────────────
	document.addEventListener( 'click', function ( e ) {
		var block = e.target.closest && e.target.closest( '.wistia-popover' );
		if ( ! block || block.dataset.wistiaReady === '1' ) return;

		e.preventDefault();
		e.stopPropagation();

		loadWistia().then( function () {
			block.dataset.wistiaReady = '1';
			// Give Wistia a frame to attach its handlers to the slotted trigger,
			// then replay the click so its own popover logic handles it.
			requestAnimationFrame( function () {
				var trigger = block.querySelector( '[slot] figure, [slot] a, [slot]' );
				if ( trigger ) trigger.click();
			} );
		} ).catch( function () {} );
	}, true );

	// ── .js-video-play buttons (added via Additional CSS class) ──────────────
	function initVideoTriggers() {
		document.querySelectorAll( '.js-video-play' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function ( e ) {
				e.preventDefault();

				var player = playerForButton( btn );
				if ( ! player ) return;

				loadWistia().then( function () {
					var block = player.closest( '.wistia-popover' );
					if ( block ) block.dataset.wistiaReady = '1';
					if ( typeof player.play === 'function' ) {
						player.play();
					}
				} ).catch( function () {} );
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initVideoTriggers );
	} else {
		initVideoTriggers();
	}
} )();
