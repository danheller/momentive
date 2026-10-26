( function () {

	// Swoop path definitions — add more shapes here as needed.
	// Each path's `length` must match the actual SVG path length,
	// or leave it null to have JS measure it automatically.
	const SWOOPS = {
		'swoop-default': {
			viewBox: '0 0 500 150',
			d: 'M7.7,145.6C109,125,299.9,116.2,401,121.3c42.1,2.2,87.6,11.8,87.3,25.7',
		},
		'swoop-straight': {
			viewBox: '0 0 500 50',
			d: 'M0,25 Q250,5 500,25',
		},
		'swoop-double': {
			viewBox: '0 0 500 80',
			d: 'M5,30 Q250,5 495,30 M5,55 Q250,30 495,55',
		},
	};

	function getSwoopKey( el ) {
		for ( const key of Object.keys( SWOOPS ) ) {
			if ( el.classList.contains( key ) ) return key;
		}
		return 'swoop-default';
	}

	function buildSVG( swoop ) {
		const svg = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		svg.setAttribute( 'viewBox', swoop.viewBox );
		svg.setAttribute( 'preserveAspectRatio', 'none' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.classList.add( 'swoop-svg' );

		// Support multiple paths (e.g. swoop-double)
		const paths = Array.isArray( swoop.d ) ? swoop.d : [ swoop.d ];
		paths.forEach( d => {
			const path = document.createElementNS( 'http://www.w3.org/2000/svg', 'path' );
			path.setAttribute( 'd', d );
			svg.appendChild( path );
		} );

		return svg;
	}

	function initSwoop( heading ) {
		const strong = heading.querySelector( 'strong' );
		if ( ! strong ) return;

		const swoopKey = getSwoopKey( heading );
		const swoop    = SWOOPS[ swoopKey ];
		const svg      = buildSVG( swoop );

		strong.style.position = 'relative';
		strong.appendChild( svg );

		// Wait for the browser to paint before measuring path length.
		// Double-rAF ensures we're past the style recalc phase.
		requestAnimationFrame( () => {
			requestAnimationFrame( () => {
				svg.querySelectorAll( 'path' ).forEach( path => {
					const len = path.getTotalLength();

					// Bail out if measurement still failed
					if ( ! len ) {
						path.style.strokeDasharray  = '';
						path.style.strokeDashoffset = '';
						return;
					}
//					path.style.setProperty( '--swoop-path-length', len );
				} );

				// Start observing only after the path is correctly hidden.
				// This also prevents the "flash" on headings already in the viewport.
				heading.classList.add( 'is-ready' );
				observe( heading );
			} );
		} );
	}

	function observe( heading ) {
		const io = new IntersectionObserver(
			( entries ) => {
				entries.forEach( entry => {
					if ( entry.isIntersecting ) {
						heading.classList.add( 'is-visible' );
						io.unobserve( heading ); // fire once
					}
				} );
			},
			{ threshold: 0.3 }
		);
		io.observe( heading );
	}

	document.addEventListener( 'DOMContentLoaded', () => {
		document.querySelectorAll( '.is-style-has-swoop' ).forEach( heading => {
			initSwoop( heading );
		} );

		moveBlogPrefooter();
		initMobileDrawer();
	} );

	// ── Megamenu ──────────────────────────────────────────────────────────────
	
	const navItems  = document.querySelectorAll( '.wp-block-navigation-item.has-megamenu' );
	const panels    = document.querySelectorAll( '.megamenu-panel' );
	const container = document.querySelector( '.megamenu-panels' );
	
	// Pending open/close timers — cancelled when the cursor reverses direction.
	let openTimer = null;
	let closeTimer = null;
	
	function openPanel( name ) {
		if ( window.innerWidth < 1024 ) return;
		closeAll();
	
		const panel   = document.querySelector( `.megamenu-panel[data-menu="${ name }"]` );
		const trigger = document.querySelector(
			`.wp-block-navigation-item.has-megamenu[data-menu="${ name }"], .megamenu--${ name }`
		);
		if ( ! panel ) return;
	
		panel.style.opacity = '0';
		panel.style.display = 'block';
		const targetHeight  = panel.scrollHeight;
		panel.style.display = '';
		panel.style.opacity = '';
	
		container.style.height = `${ targetHeight }px`;
		panel.classList.add( 'is-open' );
		trigger?.setAttribute( 'aria-expanded', 'true' );
	}
	
	function scheduleOpen( name ) {
		const alreadyOpen = container?.querySelector( '.megamenu-panel.is-open' );
	
		// No panel open: open immediately — deliberate hover, no diagonal-travel risk.
		if ( ! alreadyOpen ) {
			cancelOpen();
			openPanel( name );
			return;
		}
	
		// Panel already open: delay to absorb accidental corner-brushing while the
		// user moves their cursor diagonally from the nav toward the panel below.
		cancelOpen();
		openTimer = setTimeout( () => openPanel( name ), 160 );
	}
	
	function cancelOpen() {
		clearTimeout( openTimer );
		openTimer = null;
	}
	
	function scheduleClose() {
		clearTimeout( closeTimer );
		closeTimer = setTimeout( closeAll, 150 );
	}

	function cancelClose() {
		clearTimeout( closeTimer );
		closeTimer = null;
	}

	function closeAll() {
		cancelOpen();  // prevent a delayed open from firing after close
		cancelClose(); // prevent a re-entrant scheduled close
		panels.forEach(   p => p.classList.remove( 'is-open' ) );
		navItems.forEach( n => n.setAttribute( 'aria-expanded', 'false' ) );
		if ( container ) container.style.height = '';
	}
	
	navItems.forEach( item => {
		const name = item.dataset.menu
			?? [ ...item.classList ]
				.find( c => c.startsWith( 'megamenu--' ) )
				?.replace( 'megamenu--', '' );
	
		if ( ! name ) return;
	
		item.addEventListener( 'mouseenter', () => scheduleOpen( name ) );
		item.addEventListener( 'mouseleave', cancelOpen ); // cursor left before delay fired
	
		item.querySelector( 'a' )?.addEventListener( 'keydown', e => {
			if ( e.key !== 'Enter' && e.key !== ' ' ) return;
			const isOpen = item.getAttribute( 'aria-expanded' ) === 'true';
			if ( isOpen ) {
				closeAll();
			} else {
				e.preventDefault();
				openPanel( name );
				document.querySelector( `.megamenu-panel[data-menu="${ name }"]` )
					?.querySelector( 'a, button' )
					?.focus();
			}
		} );
	} );
	
	document.addEventListener( 'keydown', e => {
		if ( e.key === 'Escape' ) closeAll();
	} );
	
	document.addEventListener( 'click', e => {
		if ( ! e.target.closest( '.site-header' ) ) closeAll();
	} );
	
	// Delay close when the cursor leaves the header so brief exits don't collapse
	// the panel (e.g. overshooting the nav bar slightly on the way to a panel link).
	document.querySelector( '.site-header' )?.addEventListener( 'mouseleave', scheduleClose );
	document.querySelector( '.site-header' )?.addEventListener( 'mouseenter', cancelClose );
	
	// Arrow keys within an open panel move between focusable items.
	container?.addEventListener( 'keydown', e => {
		if ( ! [ 'ArrowDown', 'ArrowUp' ].includes( e.key ) ) return;
		const openPanel = container.querySelector( '.megamenu-panel.is-open' );
		if ( ! openPanel ) return;
	
		const focusable = [ ...openPanel.querySelectorAll( 'a, button' ) ];
		const index     = focusable.indexOf( document.activeElement );
	
		if ( e.key === 'ArrowDown' ) {
			e.preventDefault();
			focusable[ Math.min( index + 1, focusable.length - 1 ) ]?.focus();
		} else if ( e.key === 'ArrowUp' ) {
			e.preventDefault();
			if ( index <= 0 ) {
				const activeMenu = openPanel.dataset.menu;
				closeAll();
				document.querySelector(
					`.wp-block-navigation-item.has-megamenu[data-menu="${ activeMenu }"] a,
					 .megamenu--${ activeMenu } a`
				)?.focus();
			} else {
				focusable[ index - 1 ]?.focus();
			}
		}
	} );

	// ── Prefooter gradient + blog-post relocation ────────────────────────────
	//
	// On non-blog pages the .prefooter block is already adjacent to .site-footer
	// in the template HTML; updateFooterGradient() just sizes the CSS gradient.
	//
	// On single blog posts the block lives inside .wp-block-post-content (it's
	// the last block in post_content). moveBlogPrefooter() lifts it out and
	// inserts it immediately before .site-footer, producing the same visual
	// result as non-blog pages. CSS hides it while it's still in the wrong
	// position (see momentive.scss — .wp-block-post-content .prefooter).

	function moveBlogPrefooter() {
		const prefooter = document.querySelector( '.wp-block-post-content .prefooter' );
		if ( ! prefooter ) return;
		const footer = document.querySelector( '.site-footer' );
		if ( ! footer ) return;

		footer.parentNode.insertBefore( prefooter, footer );

		// Remove the hide rule now that the element is in the right place,
		// then recalculate the gradient with the correct height.
		prefooter.style.removeProperty( 'display' );
		updateFooterGradient();
	}

	function updateFooterGradient() {
		const prefooter = document.querySelector( '.prefooter' );
		const footer    = document.querySelector( '.site-footer' );
		if ( ! footer ) return;

		// Measure the actual distance from the footer's top edge to the
		// prefooter's top edge — this captures both the prefooter's height
		// and any gap between the two elements (e.g. a margin-top on the
		// footer's block wrapper in the simple/landing footer variant).
		let extraHeight = 0;
		if ( prefooter ) {
			const footerTop    = footer.getBoundingClientRect().top    + window.scrollY;
			const prefooterTop = prefooter.getBoundingClientRect().top + window.scrollY;
			extraHeight = Math.max( 0, footerTop - prefooterTop );
		}

		footer.style.setProperty( '--gradient-overshoot', `calc(100% + ${ extraHeight }px)` );
	}

	updateFooterGradient();
	window.addEventListener( 'resize', updateFooterGradient );

	// Re-run whenever the document height changes (e.g. a HubSpot form in the
	// hero loads late and pushes content down after the initial measurement).
	if ( typeof ResizeObserver !== 'undefined' ) {
		new ResizeObserver( updateFooterGradient ).observe( document.body );
	}

	// ── Mobile drawer navigation ───────────────────────────────────────────────
	//
	// On tablet/mobile the responsive overlay shows top-level nav items.
	// For items with a megamenu, clicking the row slides the primary list
	// offscreen left and slides in a secondary panel (cloned from the matching
	// .megamenu-panel) from the right. A "← Back" button returns to the list;
	// a "View All [Section]" link at the bottom links to the section's top page.

	function initMobileDrawer() {
		const nav = document.querySelector( '.wp-block-navigation' );
		if ( ! nav ) return;

		const overlay = nav.querySelector( '.wp-block-navigation__responsive-container' );
		if ( ! overlay ) return;

		const content = overlay.querySelector( '.wp-block-navigation__responsive-container-content' );
		if ( ! content ) return;

		const primaryList = content.querySelector( 'ul.wp-block-navigation__container' );
		if ( ! primaryList ) return;

		// Build the drawer shell — two panels side-by-side inside a clipping wrapper.
		const drawer    = document.createElement( 'div' );
		drawer.className = 'mobile-drawer';

		const primary   = document.createElement( 'div' );
		primary.className = 'mobile-drawer__primary';

		const secondary = document.createElement( 'div' );
		secondary.className  = 'mobile-drawer__secondary';
		secondary.setAttribute( 'aria-hidden', 'true' );

		primaryList.parentNode.insertBefore( drawer, primaryList );
		primary.appendChild( primaryList );
		drawer.appendChild( primary );
		drawer.appendChild( secondary );

		// For each megamenu item, add a dedicated arrow toggle button.
		// The link itself navigates normally; only the button opens the drawer.
		nav.querySelectorAll( '.wp-block-navigation-item.has-megamenu' ).forEach( item => {
			const link = item.querySelector( ':scope > .wp-block-navigation-item__content' );
			if ( ! link ) return;

			const name = item.dataset.menu
				?? [ ...item.classList ]
					.find( c => c.startsWith( 'megamenu--' ) )
					?.replace( 'megamenu--', '' );
			if ( ! name ) return;

			const label = ( link.querySelector( '.wp-block-navigation-item__label' )?.textContent
				?? link.textContent ).trim();

			const toggle = document.createElement( 'button' );
			toggle.className = 'mobile-drawer-toggle';
			toggle.setAttribute( 'aria-label', `Open ${ label } submenu` );
			item.appendChild( toggle );

			toggle.addEventListener( 'click', e => {
				e.stopPropagation();
				openMobileSubpanel( drawer, secondary, name, toggle );
			} );
		} );

		// Back button — delegated so it works after innerHTML is replaced.
		secondary.addEventListener( 'click', e => {
			const back = e.target.closest( '.mobile-drawer-back' );
			if ( ! back ) return;
			closeMobileSubpanel( drawer, secondary );
			secondary._opener?.focus();
		} );

		// Reset the drawer whenever the overlay is closed.
		overlay.querySelector( '.wp-block-navigation__responsive-container-close' )
			?.addEventListener( 'click', () => closeMobileSubpanel( drawer, secondary, true ) );
	}

	function openMobileSubpanel( drawer, secondary, name, opener ) {
		const panel = document.querySelector( `.megamenu-panel[data-menu="${ name }"]` );
		if ( ! panel ) return;

		secondary._opener = opener;

		// Clone first so we can extract the .read-more link before injecting.
		const cloned   = panel.cloneNode( true );
		const readMore = cloned.querySelector( '.read-more a' );
		const viewAll  = readMore
			? `<a class="mobile-drawer__view-all" href="${ readMore.getAttribute( 'href' ) }">${ readMore.textContent.trim() } <span aria-hidden="true">→</span></a>`
			: '';

		secondary.innerHTML = `
			<div class="mobile-drawer__secondary-inner">
				<button class="mobile-drawer-back" aria-label="Back to main menu">
					<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
						<path d="M10 3L5 8l5 5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
					Back
				</button>
				<div class="mobile-drawer__panel-content"></div>
				${ viewAll }
			</div>
		`;

		// .read-more is already hidden by the mobile panel CSS; no need to remove it from clone.
		secondary.querySelector( '.mobile-drawer__panel-content' ).appendChild( cloned );

		// Reading a layout property forces a reflow so the browser registers
		// the secondary panel's starting position before the class change that
		// triggers the CSS transition. Without this, both DOM mutations land in
		// the same frame and there's no "from" state to animate from.
		void secondary.offsetWidth;

		drawer.classList.add( 'is-secondary-open' );
		secondary.setAttribute( 'aria-hidden', 'false' );
		secondary.querySelector( '.mobile-drawer-back' )?.focus();
	}

	function closeMobileSubpanel( drawer, secondary, instant = false ) {
		drawer.classList.remove( 'is-secondary-open' );
		secondary.setAttribute( 'aria-hidden', 'true' );

		if ( instant ) {
			secondary.innerHTML = '';
		} else {
			secondary.addEventListener( 'transitionend', () => {
				if ( ! drawer.classList.contains( 'is-secondary-open' ) ) {
					secondary.innerHTML = '';
				}
			}, { once: true } );
		}
	}

	// Sticky-bottom bar — slides up from below once scrolled to the bar's
	// intended DOM position, stays fixed at the bottom, slides out near footer.
	// Move the block in the editor to control where it "scrolls in" from;
	// the bar's DOM position is used as the trigger, not any specific sentinel class.
	const bar = document.querySelector( '.is-style-sticky-bar' );

	if ( bar ) {
		// Insert a 0-height marker at the bar's DOM position.
		// position:fixed takes the bar out of flow, so we need this in-flow
		// reference to know the scroll offset that should trigger the bar.
		const marker = document.createElement( 'div' );
		marker.setAttribute( 'aria-hidden', 'true' );
		marker.style.cssText = 'height:0;overflow:hidden;pointer-events:none;';
		bar.parentNode.insertBefore( marker, bar );

		const barH   = bar.offsetHeight;
		const rem    = parseFloat( getComputedStyle( document.documentElement ).fontSize );
		const exitEl = document.querySelector( '.prefooter' ) || document.querySelector( '.site-footer' );

		const updateBar = () => {
			const vpBottom   = window.scrollY + window.innerHeight;
			const markerDocY = marker.getBoundingClientRect().top + window.scrollY - barH;
			const exitDocY   = exitEl
				? exitEl.getBoundingClientRect().top + window.scrollY
				: Infinity;

			// Slide in: when viewport bottom reaches the bar's natural bottom
			// (marker + barH) plus the 2rem bottom offset — seamless handoff.
			// Slide out: when the prefooter (or footer if no prefooter) enters the viewport.
			const shouldStick = vpBottom >= markerDocY + barH + rem * 2
			                 && vpBottom < exitDocY;

			bar.classList.toggle( 'is-stuck', shouldStick );
		};

		window.addEventListener( 'scroll', updateBar, { passive: true } );
		updateBar(); // handle page loads where already scrolled
	}
	
} () );
