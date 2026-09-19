/**
 * Webinar / Event Promo Toast
 *
 * Handles:
 *  - Cookie-based dismissal check (per featured post; 30-day lifetime)
 *  - Delayed entry animation (card on desktop, strip on mobile)
 *  - Mobile strip tap-to-expand / collapse
 *  - Responsive swap: switches between card and strip on viewport resize
 *
 * Config is injected by wp_localize_script as window.momentivePromo:
 *   { delay: Number (ms), cookieKey: String }
 */
( function () {
	'use strict';

	var cfg        = window.momentivePromo || {};
	var DELAY      = typeof cfg.delay === 'number' ? cfg.delay : 600;
	var COOKIE_KEY = cfg.cookieKey || 'mswprom';
	var COOKIE_DAYS = 30;
	var MOBILE_MAX  = 767; // px — matches the SCSS breakpoint

	// ── Cookie helpers ──────────────────────────────────────────────────────────

	function hasDismissed() {
		return document.cookie.split( ';' ).some( function ( c ) {
			return c.trim().indexOf( COOKIE_KEY + '=' ) === 0;
		} );
	}

	function setDismissed() {
		var exp = new Date();
		exp.setDate( exp.getDate() + COOKIE_DAYS );
		document.cookie = COOKIE_KEY + '=1; path=/; expires=' + exp.toUTCString() + '; SameSite=Lax';
	}

	// ── Viewport check ──────────────────────────────────────────────────────────

	function isMobile() {
		return window.innerWidth <= MOBILE_MAX;
	}

	// ── Show / hide helpers ─────────────────────────────────────────────────────

	function showCard( card ) {
		card.classList.add( 'is-visible' );
	}

	function showStrip( strip ) {
		strip.classList.add( 'is-visible' );
	}

	function dismissAll( card, strip ) {
		setDismissed();

		// Trigger exit animations.
		card.classList.remove( 'is-visible' );
		card.classList.add( 'is-exiting' );
		strip.classList.remove( 'is-visible' );
		strip.classList.add( 'is-exiting' );

		// Remove from paint after animation completes (~250ms).
		setTimeout( function () {
			card.style.display  = 'none';
			strip.style.display = 'none';
		}, 280 );
	}

	// ── Init ────────────────────────────────────────────────────────────────────

	function init() {
		// Already dismissed for this featured post? Do nothing.
		if ( hasDismissed() ) return;

		var card  = document.getElementById( 'promo-card' );
		var strip = document.getElementById( 'promo-strip' );
		if ( ! card || ! strip ) return;

		// ── Delayed entry ───────────────────────────────────────────────────────
		setTimeout( function () {
			if ( hasDismissed() ) return; // user may have dismissed elsewhere during delay
			if ( isMobile() ) {
				showStrip( strip );
			} else {
				showCard( card );
			}
		}, DELAY );

		// ── Dismiss buttons (card close + "Not interested") ─────────────────────
		var dismissBtns = document.querySelectorAll( '[data-promo-dismiss]' );
		dismissBtns.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				dismissAll( card, strip );
			} );
		} );

		// ── Register links — set cookie on click, no animation needed ────────────
		// Navigation is already happening; the cookie just prevents the toast from
		// reappearing on whatever page they land on next.
		var registerLinks = document.querySelectorAll( '.promo-btn-register' );
		registerLinks.forEach( function ( link ) {
			link.addEventListener( 'click', function () {
				setDismissed();
			} );
		} );

		// ── Mobile strip: tap bar to expand ─────────────────────────────────────
		var stripBar      = strip.querySelector( '[data-promo-strip-toggle]' );
		var stripExpanded = strip.querySelector( '.promo-strip__expanded' );

		if ( stripBar && stripExpanded ) {
			stripBar.addEventListener( 'click', function () {
				var isOpen = strip.classList.contains( 'is-open' );
				strip.classList.toggle( 'is-open', ! isOpen );
				stripBar.setAttribute( 'aria-expanded', ! isOpen ? 'true' : 'false' );
				stripExpanded.hidden = isOpen; // hide when collapsing
			} );
		}

		// ── Responsive swap on resize ───────────────────────────────────────────
		// Switches between the card and strip if the user resizes across the
		// breakpoint, e.g. dev tools or foldable device.
		var resizeTimer;
		var wasOnMobile = isMobile();

		window.addEventListener( 'resize', function () {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( function () {
				if ( hasDismissed() ) return;
				var onMobile = isMobile();
				if ( onMobile === wasOnMobile ) return; // crossed the breakpoint only
				wasOnMobile = onMobile;

				if ( onMobile ) {
					card.classList.remove( 'is-visible' );
					showStrip( strip );
				} else {
					strip.classList.remove( 'is-visible', 'is-open' );
					if ( stripExpanded ) stripExpanded.hidden = true;
					showCard( card );
				}
			}, 150 );
		} );
	}

	// Run after DOM is ready.
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
