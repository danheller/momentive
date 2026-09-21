/**
 * Webinar Series — session expand/collapse
 *
 * Selectors
 * ─────────────────────────────────────────────────────────────────────────────
 * .session-card          — outer wrapper for each session row
 * .session-expandable    — any block that should hide/show with the toggle
 *                          (description group, presenters block, etc.)
 *                          Tags sit between these and are intentionally excluded.
 * .session-toggle        — the WP button block wrapper that triggers the toggle
 *
 * Default open/closed state
 * ─────────────────────────────────────────────────────────────────────────────
 * One session on the page  → expanded by default  (no point collapsing it)
 * Two or more sessions     → collapsed by default (keeps the schedule scannable)
 *
 * Animation
 * ─────────────────────────────────────────────────────────────────────────────
 * Uses the grid-template-rows: 0fr → 1fr trick for smooth height animation
 * without needing a hard-coded max-height. Requires an inner wrapper div with
 * overflow:hidden; this script injects .session-expandable-inner as that wrapper
 * so the block markup doesn't need it.
 *
 * prefers-reduced-motion is handled entirely in SCSS (transition: none).
 *
 * Accessibility
 * ─────────────────────────────────────────────────────────────────────────────
 * aria-expanded is kept in sync on the interactive element inside .session-toggle.
 * aria-controls references all expandable region IDs for this card.
 */

( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var cards    = document.querySelectorAll( '.session-card' );
		var isSingle = cards.length === 1;

		cards.forEach( function ( card, cardIndex ) {
			var toggleWrapper = card.querySelector( '.session-toggle' );
			var expandables   = card.querySelectorAll( '.session-expandable' );

			if ( ! toggleWrapper || ! expandables.length ) return;

			// The actual focusable element inside the WP button block.
			// WP renders: <div class="wp-block-button session-toggle"><a ...>
			var toggleEl = toggleWrapper.querySelector( 'a, button' ) || toggleWrapper;

			// ── Inject inner wrappers for the grid animation trick ──────────
			// SCSS targets .session-expandable > .session-expandable-inner.
			// We wrap existing children once; a guard class prevents re-wrapping
			// on any future DOMContentLoaded (e.g. if the script is somehow re-run).
			expandables.forEach( function ( expandable, j ) {
				if ( expandable.querySelector( ':scope > .session-expandable-inner' ) ) return;

				var inner = document.createElement( 'div' );
				inner.className = 'session-expandable-inner';

				// Move all current children into the inner wrapper.
				while ( expandable.firstChild ) {
					inner.appendChild( expandable.firstChild );
				}
				expandable.appendChild( inner );

				// Generate a stable ID for aria-controls.
				expandable.id = expandable.id || ( 'session-expandable-' + cardIndex + '-' + j );
			} );

			// ── ARIA wiring ─────────────────────────────────────────────────
			var expandableIds = Array.prototype.map.call(
				expandables,
				function ( el ) { return el.id; }
			).join( ' ' );

			toggleEl.setAttribute( 'aria-controls', expandableIds );
			if ( ! toggleEl.id ) {
				toggleEl.id = 'session-toggle-' + cardIndex;
			}

			// ── Default state ───────────────────────────────────────────────
			// Single session → open; multiple sessions → closed.
			function open() {
				card.classList.add( 'is-open' );
				toggleEl.setAttribute( 'aria-expanded', 'true' );
				toggleEl.textContent = 'Read less';
			}

			function close() {
				card.classList.remove( 'is-open' );
				toggleEl.setAttribute( 'aria-expanded', 'false' );
				toggleEl.textContent = 'Read more';
			}

			if ( isSingle ) {
				open();
			} else {
				close();
			}

			// ── Click handler ───────────────────────────────────────────────
			toggleWrapper.addEventListener( 'click', function ( e ) {
				e.preventDefault();

				if ( card.classList.contains( 'is-open' ) ) {
					close();
				} else {
					open();

					// After the transition, scroll the last expandable into view
					// if it's off the bottom of the viewport.
					setTimeout( function () {
						var last = expandables[ expandables.length - 1 ];
						var rect = last.getBoundingClientRect();
						if ( rect.bottom > window.innerHeight ) {
							last.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
						}
					}, 320 );
				}
			} );
		} );
	} );
} )();
