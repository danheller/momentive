/**
 * Tabs block — front-end JS
 * blocks/tabs/tabs.js
 *
 * Builds the <nav> tab bar from data-label / data-icon attributes on each
 * .momentive-tab-panel inside a .momentive-tabs container, then manages
 * show/hide with the `hidden` attribute.
 *
 * Accessibility: ARIA tablist / tab / tabpanel pattern.
 * Deep-linking:  URL hash `#tab-{kebab-slug-of-label}` or the tab container's
 *                own anchor id, e.g. `#my-tabs` (scrolls to the tab and
 *                activates the first panel).
 * Keyboard:      Arrow left/right cycle tabs; Home/End jump to first/last.
 * No-JS:         All panels render without `hidden`, so content is always
 *                accessible; the tab nav is added by this script only.
 */

( function () {
	'use strict';

	// Convert a label string into a URL-safe kebab slug.
	function slugify( str ) {
		return str
			.toLowerCase()
			.replace( /[^a-z0-9]+/g, '-' )
			.replace( /^-+|-+$/g, '' );
	}

	function makeIcon( iconSlug ) {
		var icon = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		icon.setAttribute( 'aria-hidden', 'true' );
		icon.setAttribute( 'focusable', 'false' );
		icon.classList.add( 'momentive-tabs__icon' );
		var use = document.createElementNS( 'http://www.w3.org/2000/svg', 'use' );
		use.setAttributeNS( 'http://www.w3.org/1999/xlink', 'href', '#icon-' + iconSlug );
		use.setAttribute( 'href', '#icon-' + iconSlug );
		icon.appendChild( use );
		return icon;
	}

	function initTabs( container ) {
		var panels = Array.prototype.slice.call(
			container.querySelectorAll( ':scope > .momentive-tab-panel' )
		);

		if ( panels.length === 0 ) { return; }

		// Mark as JS-enhanced early so CSS can pre-style the active state.
		container.classList.add( 'momentive-tabs--js' );

		// ------------------------------------------------------------------
		// Build tab nav
		// ------------------------------------------------------------------
		var nav      = document.createElement( 'div' );
		nav.className = 'momentive-tabs__nav';
		nav.setAttribute( 'role', 'tablist' );

		// Only an author-set id is stable across page loads, so only that is
		// reported to analytics (a generated id would be a different value
		// on every view).
		var authoredId = container.id || '';
		var tabId = container.id || ( 'tabs-' + Math.random().toString( 36 ).slice( 2 ) );
		if ( ! container.id ) { container.id = tabId; }

		var tabs = panels.map( function ( panel, i ) {
			var label    = panel.getAttribute( 'data-label' ) || ( 'Tab ' + ( i + 1 ) );
			var iconSlug = panel.getAttribute( 'data-icon' ) || '';
			var panelId  = tabId + '-panel-' + i;
			var tabBtnId = tabId + '-tab-' + i;

			panel.id = panelId;
			panel.setAttribute( 'role', 'tabpanel' );
			panel.setAttribute( 'aria-labelledby', tabBtnId );

			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.id   = tabBtnId;
			btn.className = 'momentive-tabs__tab';
			btn.setAttribute( 'role', 'tab' );
			btn.setAttribute( 'aria-selected', 'false' );
			btn.setAttribute( 'aria-controls', panelId );
			btn.setAttribute( 'tabindex', '-1' );
			btn.setAttribute( 'data-panel-index', String( i ) );

			if ( iconSlug ) {
				btn.appendChild( makeIcon( iconSlug ) );
			}

			var labelSpan = document.createElement( 'span' );
			labelSpan.textContent = label;
			labelSpan.setAttribute( 'data-text', label );
			btn.appendChild( labelSpan );

			nav.appendChild( btn );
			return btn;
		} );

		container.insertBefore( nav, container.firstChild );

		// ------------------------------------------------------------------
		// Problem scroll: optional small headings (data-nav-heading /
		// data-content-heading, set in the Tabs block's inspector). The nav
		// heading and the tablist share a sticky wrapper; the content heading
		// sits above the first panel. A <p>, not a heading element, so the
		// page outline doesn't change.
		// ------------------------------------------------------------------
		var navHeadingText     = container.getAttribute( 'data-nav-heading' ) || '';
		var contentHeadingText = container.getAttribute( 'data-content-heading' ) || '';
		if ( container.classList.contains( 'is-style-problem-scroll' ) && ( navHeadingText || contentHeadingText ) ) {
			container.classList.add( 'has-side-headings' );
			if ( navHeadingText ) {
				var side = document.createElement( 'div' );
				side.className = 'momentive-tabs__side';
				var navHeading = document.createElement( 'p' );
				navHeading.className = 'momentive-tabs__heading momentive-tabs__heading--nav';
				navHeading.id = tabId + '-nav-heading';
				navHeading.textContent = navHeadingText;
				container.insertBefore( side, nav );
				side.appendChild( navHeading );
				side.appendChild( nav );
				nav.setAttribute( 'aria-labelledby', navHeading.id );
			}
			if ( contentHeadingText ) {
				var contentHeading = document.createElement( 'p' );
				contentHeading.className = 'momentive-tabs__heading momentive-tabs__heading--content';
				contentHeading.textContent = contentHeadingText;
				container.insertBefore( contentHeading, panels[ 0 ] );
			}
		}

		// ------------------------------------------------------------------
		// Minimal style: on mobile the tab bar collapses into a select.
		// Built always (cheap), shown/hidden purely by CSS media query.
		// ------------------------------------------------------------------
		var select = null;
		var selectWrap = null;
		var selectIcon = null;

		if ( container.classList.contains( 'is-style-minimal' ) ) {
			selectWrap = document.createElement( 'div' );
			selectWrap.className = 'momentive-tabs__select-wrap';

			select = document.createElement( 'select' );
			select.className = 'momentive-tabs__select';
			select.setAttribute( 'aria-label', 'Choose a section' );

			panels.forEach( function ( panel, i ) {
				var opt = document.createElement( 'option' );
				opt.value = String( i );
				opt.textContent = panel.getAttribute( 'data-label' ) || ( 'Tab ' + ( i + 1 ) );
				select.appendChild( opt );
			} );

			selectWrap.appendChild( select );
			container.insertBefore( selectWrap, nav.nextSibling );
		}

		// ------------------------------------------------------------------
		// Minimal style: a single sliding underline indicator that animates
		// between tabs (positioned from the active tab's offsets).
		// ------------------------------------------------------------------
		var indicator   = null;
		var activeIndex = 0;
		var metrics     = null; // [ { x, w } ] per tab, cached.

		// Position the indicator from cached metrics only — no layout reads,
		// so clicking a tab never forces a synchronous reflow.
		function placeIndicator() {
			if ( ! indicator || ! metrics || ! metrics[ activeIndex ] ) { return; }
			indicator.style.setProperty( '--indicator-x', metrics[ activeIndex ].x + 'px' );
			indicator.style.setProperty( '--indicator-w', metrics[ activeIndex ].w + 'px' );
		}

		// Runs inside ResizeObserver callbacks, i.e. after the browser has
		// already laid the page out, so these reads are free.
		function measureTabs() {
			var next = tabs.map( function ( tab ) {
				return { x: tab.offsetLeft, w: tab.offsetWidth };
			} );
			// Nav hidden (mobile select shown): keep old metrics until visible.
			if ( ! next.some( function ( m ) { return m.w > 0; } ) ) { return; }
			metrics = next;
			placeIndicator();
		}

		if ( container.classList.contains( 'is-style-minimal' ) ) {
			indicator = document.createElement( 'span' );
			indicator.className = 'momentive-tabs__indicator';
			indicator.setAttribute( 'aria-hidden', 'true' );
			nav.appendChild( indicator );
			container.classList.add( 'has-tab-indicator' );

			// Tab widths are state-independent (see tabs.css), so metrics only
			// change on resize / font load / becoming visible. The observer
			// fires once on observe(), which does the initial placement.
			if ( 'ResizeObserver' in window ) {
				var ro = new ResizeObserver( measureTabs );
				ro.observe( nav );
				tabs.forEach( function ( tab ) { ro.observe( tab ); } );
			} else {
				window.addEventListener( 'resize', measureTabs );
				window.addEventListener( 'load', measureTabs );
			}
		}

		// ------------------------------------------------------------------
		// Problem scroll style: panels all stay visible. The list is sticky; a scroll
		// spy highlights whichever panel is mid-screen, and picking a tab scrolls to it.
		// ------------------------------------------------------------------
		var scrollMode = container.classList.contains( 'is-style-problem-scroll' );
		var spyLock    = 0; // ignore the spy while our own smooth scroll is running

		function scrollToPanel( index ) {
			var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			spyLock = Date.now() + ( reduce ? 100 : 900 );
			panels[ index ].scrollIntoView( { behavior: reduce ? 'auto' : 'smooth', block: 'center' } );
		}

		// ------------------------------------------------------------------
		// Activate a tab by index
		// ------------------------------------------------------------------
		function activate( index, pushHash ) {
			tabs.forEach( function ( tab, i ) {
				var isActive = i === index;
				tab.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
				tab.setAttribute( 'tabindex', isActive ? '0' : '-1' );
				tab.classList.toggle( 'is-active', isActive );
				if ( ! scrollMode ) { panels[ i ].hidden = ! isActive; }
				panels[ i ].classList.toggle( 'is-current', isActive );
			} );

			activeIndex = index;
			placeIndicator();

			if ( select ) {
				select.value = String( index );

				// Swap the icon beside the select to match the active tab.
				if ( selectIcon ) { selectWrap.removeChild( selectIcon ); selectIcon = null; }
				var slug = panels[ index ].getAttribute( 'data-icon' ) || '';
				if ( slug ) {
					selectIcon = makeIcon( slug );
					selectWrap.insertBefore( selectIcon, select );
				}
				var accent = tabs[ index ].style.getPropertyValue( '--tab-accent' );
				if ( accent ) {
					selectWrap.style.setProperty( '--tab-accent', accent );
				} else {
					selectWrap.style.removeProperty( '--tab-accent' );
				}
			}

			if ( pushHash ) {
				var label = panels[ index ].getAttribute( 'data-label' ) || '';
				var slug  = slugify( label );
				if ( slug ) {
					var newUrl = window.location.href.replace( /#.*$/, '' ) + '#tab-' + slug;
					history.replaceState( null, '', newUrl );
				}
			}
		}

		// ------------------------------------------------------------------
		// Visitor-initiated activation (click, keyboard, mobile select).
		// Initial state, deep links and back/forward go through activate()
		// directly, so they are never counted as interactions.
		//
		// Pushes a `tab_click` event to the GTM dataLayer, only when the
		// visitor actually switches tabs (re-clicking the active tab is not
		// reported). Params: tab_label, tab_index (1-based), tabs_id
		// (author-set anchor id, or empty). The GTM/GA4 tag that forwards it
		// lives in the GTM container, not in this theme.
		// ------------------------------------------------------------------
		function userActivate( index ) {
			var changed = index !== activeIndex;
			activate( index, true );
			if ( scrollMode ) { scrollToPanel( index ); }
			if ( ! changed ) { return; }
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push( {
				event:     'tab_click',
				tab_label: panels[ index ].getAttribute( 'data-label' ) || ( 'Tab ' + ( index + 1 ) ),
				tab_index: index + 1,
				tabs_id:   authoredId
			} );
		}

		// ------------------------------------------------------------------
		// Keyboard navigation (ARIA tab pattern)
		// ------------------------------------------------------------------
		nav.addEventListener( 'keydown', function ( e ) {
			var current = Array.prototype.indexOf.call( tabs, document.activeElement );
			if ( current === -1 ) { return; }

			var next = current;
			if ( e.key === 'ArrowRight' || e.key === 'ArrowDown' ) {
				next = ( current + 1 ) % tabs.length;
			} else if ( e.key === 'ArrowLeft' || e.key === 'ArrowUp' ) {
				next = ( current - 1 + tabs.length ) % tabs.length;
			} else if ( e.key === 'Home' ) {
				next = 0;
			} else if ( e.key === 'End' ) {
				next = tabs.length - 1;
			} else {
				return;
			}

			e.preventDefault();
			userActivate( next );
			tabs[ next ].focus();
		} );

		if ( select ) {
			select.addEventListener( 'change', function () {
				userActivate( parseInt( select.value, 10 ) );
			} );
		}

		// Click handler
		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				userActivate( i );
				tab.focus();
			} );
		} );

		// ------------------------------------------------------------------
		// Deep-link resolution: #tab-{slug} or the container's own anchor
		// ------------------------------------------------------------------
		var deepIndex = -1; // panel chosen by a #tab-… deep link (scroll style needs it before the spy runs)

		function resolveHash() {
			var hash = window.location.hash.slice( 1 ); // strip #
			if ( ! hash ) { return false; }

			// Check for tab-{slug} form.
			if ( hash.startsWith( 'tab-' ) ) {
				var targetSlug = hash.slice( 4 );
				for ( var i = 0; i < panels.length; i++ ) {
					var panelLabel = panels[ i ].getAttribute( 'data-label' ) || '';
					if ( slugify( panelLabel ) === targetSlug ) {
						activate( i, false );
						deepIndex = i;
						return true;
					}
				}
			}

			return false;
		}

		// Activate first tab (or a deep-linked one).
		if ( ! resolveHash() ) {
			activate( 0, false );
		} else {
			// Deep-linked: the hash matches no element id, so the browser doesn't
			// scroll. Scroll the block into view ourselves once layout and the
			// announcement bar settle; scroll-margin-top (tabs.css) clears the
			// sticky header.
			var scrollToTabs = function () {
				if ( scrollMode ) {
					spyLock = Date.now() + 900;
					panels[ deepIndex > -1 ? deepIndex : activeIndex ].scrollIntoView( { block: 'center' } );
					return;
				}
				container.scrollIntoView( { block: 'start' } );
			};
			if ( document.readyState === 'complete' ) {
				window.requestAnimationFrame( scrollToTabs );
			} else {
				window.addEventListener( 'load', function () {
					window.setTimeout( scrollToTabs, 100 );
				} );
			}
		}

		// Per-tab accent: the nav is a sibling of the panels, so a panel's own
		// `--accent-color` override can't cascade to its tab button. Mirror the
		// panel's resolved value onto the button — but only after first paint,
		// when styles are clean, so getComputedStyle() doesn't force a style
		// recalculation during init.
		function applyAccents() {
			panels.forEach( function ( panel, i ) {
				var value = getComputedStyle( panel ).getPropertyValue( '--accent-color' ).trim();
				if ( value ) { tabs[ i ].style.setProperty( '--tab-accent', value ); }
			} );
			if ( selectWrap ) {
				var accent = tabs[ activeIndex ].style.getPropertyValue( '--tab-accent' );
				if ( accent ) { selectWrap.style.setProperty( '--tab-accent', accent ); }
			}
		}
		window.requestAnimationFrame( function () {
			window.setTimeout( applyAccents, 0 );
		} );

		// Enable the slide transition only after the indicator's initial
		// placement has painted, so it doesn't sweep in from the left on load.
		if ( indicator ) {
			window.requestAnimationFrame( function () {
				window.requestAnimationFrame( function () {
					indicator.classList.add( 'is-animated' );
				} );
			} );
		}

		// Scroll spy (Problem scroll style): a thin band across the middle of the viewport.
		if ( deepIndex > -1 ) { spyLock = Date.now() + 1800; } // the deep-link scroll runs after load
		if ( scrollMode && 'IntersectionObserver' in window ) {
			var spy = new IntersectionObserver( function ( entries ) {
				if ( Date.now() < spyLock ) { return; }
				entries.forEach( function ( entry ) {
					if ( ! entry.isIntersecting ) { return; }
					var i = panels.indexOf( entry.target );
					if ( i !== -1 && i !== activeIndex ) { activate( i, false ); }
				} );
			}, { rootMargin: '-45% 0px -45% 0px', threshold: 0 } );
			panels.forEach( function ( panel ) { spy.observe( panel ); } );
		}

		// Re-check hash on popstate (browser back/forward).
		window.addEventListener( 'popstate', function () {
			if ( ! resolveHash() ) {
				activate( 0, false );
			}
		} );
	}

	// ------------------------------------------------------------------
	// Initialise all .momentive-tabs containers on the page
	// ------------------------------------------------------------------
	function initAll() {
		var containers = document.querySelectorAll( '.momentive-tabs:not(.momentive-tabs--editor)' );
		containers.forEach( initTabs );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}
} )();
