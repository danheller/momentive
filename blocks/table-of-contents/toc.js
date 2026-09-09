( function () {
	'use strict';

	// ── Shared scroll helper ──────────────────────────────────────────────────
	// Used by both the per-instance click handlers and the scroll-spy.
	// Defined once here so every instance reads the same live values.

	function getStickyOffset() {
		var headerHeight = document.querySelector( '.site-header' )?.offsetHeight ?? 64;
		var barHeight    = parseFloat(
			getComputedStyle( document.documentElement )
				.getPropertyValue( '--announcement-bar-height' )
		) || 0;
		return headerHeight + barHeight;
	}

	function scrollToTarget( target ) {
		var top = target.getBoundingClientRect().top + window.scrollY - getStickyOffset() - 48;
		// 48px (3rem) places the heading comfortably below the sticky header.
		window.scrollTo( { top: top, behavior: 'smooth' } );
	}

	// ── Initialise each TOC instance independently ────────────────────────────
	// Multiple instances can exist on one page (e.g. split around a full-width
	// block). Each gets its own toggle / collapse / sessionStorage logic.
	// Smooth-scroll click handlers and scroll-spy are wired across ALL instances
	// so every link on the page scrolls correctly regardless of which sidebar
	// it lives in.

	var tocBlocks = Array.from( document.querySelectorAll( '.toc-block' ) );
	if ( tocBlocks.length === 0 ) return;

	// Collect every toc-link on the page (across all instances).
	var allLinks = [];

	tocBlocks.forEach( function ( tocBlock ) {
		var tocList    = tocBlock.querySelector( '.toc-list' ) || tocBlock.querySelector( '#toc-list' );
		var toggleBtn  = tocBlock.querySelector( '.toc-toggle' );
		var storageKey = tocBlock.dataset.storageKey;
		var links      = Array.from( tocBlock.querySelectorAll( '.toc-link' ) );

		allLinks = allLinks.concat( links );

		if ( ! tocList || ! toggleBtn ) return;

		// ── Auto-collapse if TOC exceeds threshold ────────────────────────────
		var storedPref = storageKey ? sessionStorage.getItem( storageKey ) : null;

		if ( ! storedPref ) {
			if ( tocList.scrollHeight > window.innerHeight * 0.5 ) {
				tocList.setAttribute( 'hidden', '' );
				toggleBtn.setAttribute( 'aria-expanded', 'false' );
				toggleBtn.setAttribute( 'aria-label', 'Expand contents' );
			}
		}

		// ── Restore expand/collapse state from sessionStorage ─────────────────

		if ( storedPref === 'collapsed' ) {
			tocList.setAttribute( 'hidden', '' );
			toggleBtn.setAttribute( 'aria-expanded', 'false' );
			toggleBtn.setAttribute( 'aria-label', 'Expand contents' );
		} else if ( storedPref === 'expanded' ) {
			tocList.removeAttribute( 'hidden' );
			toggleBtn.setAttribute( 'aria-expanded', 'true' );
			toggleBtn.setAttribute( 'aria-label', 'Collapse contents' );
		}

		// ── Toggle ────────────────────────────────────────────────────────────

		toggleBtn.addEventListener( 'click', function () {
			var isExpanded = toggleBtn.getAttribute( 'aria-expanded' ) === 'true';

			if ( isExpanded ) {
				tocList.setAttribute( 'hidden', '' );
				toggleBtn.setAttribute( 'aria-expanded', 'false' );
				toggleBtn.setAttribute( 'aria-label', 'Expand contents' );
				if ( storageKey ) sessionStorage.setItem( storageKey, 'collapsed' );
			} else {
				tocList.removeAttribute( 'hidden' );
				toggleBtn.setAttribute( 'aria-expanded', 'true' );
				toggleBtn.setAttribute( 'aria-label', 'Collapse contents' );
				if ( storageKey ) sessionStorage.setItem( storageKey, 'expanded' );
			}
		} );
	} );

	// ── Smooth scroll (all links across all instances) ────────────────────────

	allLinks.forEach( function ( link ) {
		link.addEventListener( 'click', function ( e ) {
			var href = link.getAttribute( 'href' );
			if ( ! href || href === '#' ) return;

			var target = document.querySelector( href );
			if ( ! target ) return;

			e.preventDefault();
			scrollToTarget( target );
			history.pushState( null, null, href );
		} );
	} );

	// ── Build section map (across all instances) ──────────────────────────────

	var sections = [];

	allLinks.forEach( function ( link ) {
		var anchor  = link.dataset.anchor;
		if ( ! anchor ) return;
		var element = document.getElementById( anchor );
		if ( ! element ) return;
		// Avoid duplicate entries when the same anchor appears in two instances.
		var alreadyMapped = sections.some( function ( s ) { return s.element === element; } );
		if ( ! alreadyMapped ) {
			sections.push( { element: element } );
		}
	} );

	if ( sections.length === 0 ) return;

	// ── Scroll-spy ────────────────────────────────────────────────────────────

	var lastActiveHref = null;
	var ticking        = false;

	function updateActive() {
		var scrollY  = window.scrollY;
		var offset   = getStickyOffset() + Math.round( window.innerHeight * 0.3 );
		var current  = null;

		for ( var i = sections.length - 1; i >= 0; i-- ) {
			var top = sections[i].element.getBoundingClientRect().top + scrollY;
			if ( scrollY >= top - offset ) {
				current = sections[i];
				break;
			}
		}

		// Before first heading: highlight first item.
		if ( ! current ) {
			current = sections[0];
		}

		var currentHref = current ? '#' + current.element.id : null;
		if ( currentHref === lastActiveHref ) {
			ticking = false;
			return;
		}

		allLinks.forEach( function ( l ) {
			l.classList.remove( 'is-active' );
			l.removeAttribute( 'aria-current' );
		} );

		if ( current ) {
			// Mark every link (across all instances) pointing at this anchor.
			allLinks.forEach( function ( l ) {
				if ( l.getAttribute( 'href' ) === '#' + current.element.id ) {
					l.classList.add( 'is-active' );
					l.setAttribute( 'aria-current', 'true' );
					scrollTocListToActive( l );
				}
			} );
		}

		lastActiveHref = currentHref;
		ticking = false;
	}

	// ── Scroll TOC list to keep active link visible ───────────────────────────

	function scrollTocListToActive( activeLink ) {
		var tocList = activeLink.closest( '.toc-list' ) || activeLink.closest( '#toc-list' );
		if ( ! tocList ) return;
		if ( tocList.scrollHeight <= tocList.clientHeight ) return;

		var listTop    = tocList.getBoundingClientRect().top;
		var linkTop    = activeLink.getBoundingClientRect().top;
		var linkHeight = activeLink.offsetHeight;
		var listHeight = tocList.clientHeight;

		tocList.scrollTo( {
			top: tocList.scrollTop + ( linkTop - listTop ) - ( listHeight / 2 ) + ( linkHeight / 2 ),
			behavior: 'smooth',
		} );
	}

	window.addEventListener( 'scroll', function () {
		if ( ! ticking ) {
			requestAnimationFrame( updateActive );
			ticking = true;
		}
	}, { passive: true } );

	window.addEventListener( 'resize', updateActive );
	window.addEventListener( 'load',   updateActive );
	updateActive();

} () );
