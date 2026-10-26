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

			// Per-tab accent: the nav is a sibling of the panels, so a panel's
			// own `--accent-color` override can't cascade to its tab button.
			// Read the panel's resolved value and mirror it onto the button.
			var panelAccent = getComputedStyle( panel ).getPropertyValue( '--accent-color' ).trim();
			if ( panelAccent ) {
				btn.style.setProperty( '--tab-accent', panelAccent );
			}

			var labelSpan = document.createElement( 'span' );
			labelSpan.textContent = label;
			btn.appendChild( labelSpan );

			nav.appendChild( btn );
			return btn;
		} );

		container.insertBefore( nav, container.firstChild );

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
		// Activate a tab by index
		// ------------------------------------------------------------------
		function activate( index, pushHash ) {
			tabs.forEach( function ( tab, i ) {
				var isActive = i === index;
				tab.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
				tab.setAttribute( 'tabindex', isActive ? '0' : '-1' );
				tab.classList.toggle( 'is-active', isActive );
				panels[ i ].hidden = ! isActive;
			} );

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
			activate( next, true );
			tabs[ next ].focus();
		} );

		if ( select ) {
			select.addEventListener( 'change', function () {
				activate( parseInt( select.value, 10 ), true );
			} );
		}

		// Click handler
		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				activate( i, true );
				tab.focus();
			} );
		} );

		// ------------------------------------------------------------------
		// Deep-link resolution: #tab-{slug} or the container's own anchor
		// ------------------------------------------------------------------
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
						return true;
					}
				}
			}

			return false;
		}

		// Activate first tab (or a deep-linked one).
		if ( ! resolveHash() ) {
			activate( 0, false );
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
