( function () {
	'use strict';

	const { esc, initLowerLabels, renderCategoryLink, debounce } = window.SiteUtils;

	// Data-driven post-type map localized from PHP:
	//   { slug: { label, singular, endpoint } }
	// Read lazily (inside the helpers, not at module-parse time) so it works
	// regardless of whether the localized global is printed before or after
	// this script.
	function postTypeMap() {
		return ( window.momentiveResourceFilters && window.momentiveResourceFilters.postTypes ) || {};
	}

	function postTypeEndpoint( slug ) {
		return postTypeMap()[ slug ]?.endpoint ?? '/wp-json/wp/v2/posts';
	}

	function postTypeSingular( slug ) {
		return postTypeMap()[ slug ]?.singular ?? '';
	}

	function initLoadMore( grid ) {
		const queryBlock = grid.closest( '.wp-block-query' );
		const pagination = queryBlock?.querySelector( '.wp-block-query-pagination' );

		if ( ! pagination ) return null;

		const btn = document.createElement( 'div' );
		btn.className = 'load-more-wrapper';
		btn.innerHTML = `
			<div class="wp-block-buttons is-content-justification-center">
				<div class="wp-block-button">
					<button class="wp-block-button__link wp-element-button load-more-btn" type="button">
						Load More
					</button>
				</div>
			</div>
		`;

		pagination.insertAdjacentElement( 'afterend', btn );
		pagination.hidden = true;

		return btn.querySelector( '.load-more-btn' );
	}

	function initAccordionLoadMore( accordion ) {
		const btn = document.createElement( 'div' );
		btn.className = 'load-more-wrapper';
		btn.innerHTML = `
			<div class="wp-block-buttons is-content-justification-center">
				<div class="wp-block-button">
					<button class="wp-block-button__link wp-element-button load-more-btn" type="button">
						Load More
					</button>
				</div>
			</div>
		`;
		accordion.insertAdjacentElement( 'afterend', btn );
		return btn.querySelector( '.load-more-btn' );
	}

	function findNearestQuery( bar ) {
		let el = bar.nextElementSibling;
		while ( el ) {
			const grid = el.querySelector( '.wp-block-post-template' );
			if ( grid ) return { type: 'grid', el: grid };
	
			const accordion = el.querySelector( '.momentive-accordion.is-query-mode' );
			if ( accordion ) return { type: 'accordion', el: accordion };
	
			el = el.nextElementSibling;
		}
		const fallbackGrid = bar.closest( '.wp-block-group' )
			?.querySelector( '.wp-block-post-template' ) ?? null;
		if ( fallbackGrid ) return { type: 'grid', el: fallbackGrid };
	
		const fallbackAccordion = bar.closest( '.wp-block-group' )
			?.querySelector( '.momentive-accordion.is-query-mode' ) ?? null;
		if ( fallbackAccordion ) return { type: 'accordion', el: fallbackAccordion };
	
		return null;
	}

	function initFilterBar( bar ) {
		const queryTarget = findNearestQuery( bar );
		if ( ! queryTarget ) return;
		
		const isAccordion = queryTarget.type === 'accordion';
		const grid        = isAccordion ? null : queryTarget.el;
		const accordion   = isAccordion ? queryTarget.el : null;
		
		const moreBtn = isAccordion ? initAccordionLoadMore( accordion ) : initLoadMore( grid );

		// ── Read the default post type from a data attribute set by PHP ───────
		// This drives renderCard's top-label logic when no post_type filter
		// is actively selected by the user.
		const defaultPostType = bar.dataset.defaultPostType || 'post';

		// Custom taxonomies — read once from the data attribute set by PHP.
		// Shape: [ { slug: 'organization_type', label: 'Organization Type' }, … ]
		const customTaxonomies = ( () => {
			try {
				return JSON.parse( bar.dataset.customTaxonomies || '[]' );
			} catch {
				return [];
			}
		} )();

		// Default sort field ('date' or 'modified'), set by the block's
		// defaultOrderby attribute. Accordion mode always uses menu_order.
		// 'webinar_date' is only understood by /wp/v2/webinar (inc/webinars.php);
		// the multi-type route falls back to 'date' (see multiParams below).
		const defaultOrderby = [ 'modified', 'webinar_date' ].includes( bar.dataset.defaultOrderby )
			? bar.dataset.defaultOrderby
			: 'date';

		// Which date the cards display: the last-updated date when the block
		// defaults to modified sorting, otherwise the published date. Shown as
		// a bare date; the label is screen-reader-only for semantics.
		const showModified = defaultOrderby === 'modified';
		const srDateLabel  = showModified ? '<span class="screen-reader-text">Last updated: </span>' : '';
		const dateField    = obj => ( showModified && obj.modified ) ? obj.modified : obj.date;

		const state = {
			categories:      [],
			postTypes:       [],
			customTaxFilters: Object.fromEntries( customTaxonomies.map( t => [ t.slug, [] ] ) ),
			search:          '',
			orderby:         isAccordion ? 'menu_order' : defaultOrderby,
			order:           isAccordion ? 'asc' : 'desc',
			page:            1,
			totalPages:      1,
			loading:         false,
		};

		// Seed totalPages from the data attribute PHP already wrote on the accordion wrapper,
		// then immediately show or hide the button. Without this, the button stays hidden
		// until the first fetch fires (which only happens on user interaction).
		if ( isAccordion && moreBtn ) {
			state.totalPages = parseInt( accordion.dataset.totalPages || '1', 10 );
			moreBtn.closest( '.load-more-wrapper' ).hidden = state.totalPages <= 1;
		}

		const toggle      = bar.querySelector( '.filter-toggle' );
		const panel       = bar.querySelector( '.filter-panel' );
		const resetBtn    = bar.querySelector( '.filter-reset' );
		const countBadge  = bar.querySelector( '.filter-toggle .filter-count' );
		const activeTags  = bar.querySelector( '.filter-active-tags' );
		const searchInput = bar.querySelector( '.filter-search' );
		const sortSelect  = bar.querySelector( '.filter-sort' );

		toggle?.addEventListener( 'click', () => {
			const open = toggle.getAttribute( 'aria-expanded' ) === 'true';
			toggle.setAttribute( 'aria-expanded', String( ! open ) );
			panel?.toggleAttribute( 'hidden', open );
		} );

		// Close the panel and any open inline dropdowns when clicking outside the filter bar.
		document.addEventListener( 'click', ( e ) => {
			// Clicks inside a dropdown (its toggle or panel) are handled by that
			// dropdown. Anything else — including blank space elsewhere in the
			// bar, the search box, or the active-tags area — closes open panels.
			if ( e.target.closest?.( '.filter-dropdown' ) && bar.contains( e.target ) ) return;
			if ( toggle?.getAttribute( 'aria-expanded' ) === 'true' && ! bar.contains( e.target ) ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
				panel?.toggleAttribute( 'hidden', true );
			}
			closeAllDropdowns();
		} );

		// Escape closes any open dropdown and returns focus to its toggle.
		bar.addEventListener( 'keydown', ( e ) => {
			if ( e.key !== 'Escape' ) return;
			const open = bar.querySelector( '.filter-dropdown-toggle[aria-expanded="true"]' );
			if ( ! open ) return;
			closeAllDropdowns();
			open.focus();
		} );

		bar.querySelectorAll( '.filter-group-toggle' ).forEach( legend => {
			legend.addEventListener( 'click', () => {
				const expanded = legend.getAttribute( 'aria-expanded' ) !== 'false';
				legend.setAttribute( 'aria-expanded', String( ! expanded ) );
				legend.nextElementSibling?.toggleAttribute( 'hidden', expanded );
			} );
		} );

		// ── Inline taxonomy dropdowns ─────────────────────────────────────────
		// Each custom taxonomy renders as its own dropdown in the filter bar top.
		// Only one can be open at a time.

		function closeAllDropdowns() {
			bar.querySelectorAll( '.filter-dropdown-toggle[aria-expanded="true"]' ).forEach( btn => {
				btn.setAttribute( 'aria-expanded', 'false' );
				btn.closest( '.filter-dropdown' )
					?.querySelector( '.filter-dropdown-panel' )
					?.setAttribute( 'hidden', '' );
			} );
		}

		bar.querySelectorAll( '.filter-dropdown-toggle' ).forEach( btn => {
			btn.addEventListener( 'click', () => {
				const isOpen = btn.getAttribute( 'aria-expanded' ) === 'true';
				closeAllDropdowns();
				if ( ! isOpen ) {
					btn.setAttribute( 'aria-expanded', 'true' );
					btn.closest( '.filter-dropdown' )
						?.querySelector( '.filter-dropdown-panel' )
						?.removeAttribute( 'hidden' );
				}
			} );
		} );

		bar.querySelectorAll( 'input[name="category"]' ).forEach( input => {
			input.addEventListener( 'change', () => {
				state.categories = Array.from(
					bar.querySelectorAll( 'input[name="category"]:checked' )
				).map( el => el.value );
				state.page = 1;
				syncUI();
				fetchPosts();
			} );
		} );

		// ── "All types" checkbox ──────────────────────────────────────────────
		// Separate input (name="post_type_all") so it never lands in state.postTypes.
		// Checked  = all individual types selected.
		// Indeterminate = some selected.
		// Unchecked = none selected.

		const allTypesInput = bar.querySelector( 'input.post-type-all' );

		function syncAllTypesCheckbox() {
			if ( ! allTypesInput ) return;
			const inputs   = Array.from( bar.querySelectorAll( 'input[name="post_type"]' ) );
			const checked  = inputs.filter( i => i.checked ).length;
			const total    = inputs.length;
			if ( checked === total && total > 0 ) {
				allTypesInput.checked       = true;
				allTypesInput.indeterminate = false;
			} else if ( checked === 0 ) {
				allTypesInput.checked       = false;
				allTypesInput.indeterminate = false;
			} else {
				allTypesInput.checked       = false;
				allTypesInput.indeterminate = true;
			}
		}

		allTypesInput?.addEventListener( 'change', () => {
			const inputs = Array.from( bar.querySelectorAll( 'input[name="post_type"]' ) );
			if ( allTypesInput.checked ) {
				inputs.forEach( el => { el.checked = true; } );
				state.postTypes = inputs.map( el => el.value );
			} else {
				inputs.forEach( el => { el.checked = false; } );
				state.postTypes = [];
			}
			allTypesInput.indeterminate = false;
			state.page = 1;
			syncUI();
			fetchPosts();
		} );

		bar.querySelectorAll( 'input[name="post_type"]' ).forEach( input => {
			input.addEventListener( 'change', () => {
				state.postTypes = Array.from(
					bar.querySelectorAll( 'input[name="post_type"]:checked' )
				).map( el => el.value );
				state.page = 1;
				syncAllTypesCheckbox();
				syncUI();
				fetchPosts();
			} );
		} );

		// Wire custom taxonomy checkboxes (one listener per taxonomy slug).
		customTaxonomies.forEach( tax => {
			bar.querySelectorAll( `input[name="${ tax.slug }"]` ).forEach( input => {
				input.addEventListener( 'change', () => {
					state.customTaxFilters[ tax.slug ] = Array.from(
						bar.querySelectorAll( `input[name="${ tax.slug }"]:checked` )
					).map( el => el.value );
					state.page = 1;
					syncUI();
					fetchPosts();
				} );
			} );
		} );

		const debouncedSearch = debounce( () => {
			state.search = searchInput?.value.trim() ?? '';
			state.page   = 1;
			syncUI();
			fetchPosts();
		}, 350 );

		searchInput?.addEventListener( 'input', debouncedSearch );

		sortSelect?.addEventListener( 'change', () => {
			const [ orderby, order ] = ( sortSelect.value || `${ defaultOrderby }-desc` ).split( '-' );
			state.orderby = orderby;
			state.order   = order;
			state.page    = 1;
			updateURL();
			fetchPosts();
		} );

		resetBtn?.addEventListener( 'click', () => {
			bar.querySelectorAll( 'input[type="checkbox"]' ).forEach( el => {
				el.checked = false;
			} );
			if ( searchInput ) searchInput.value = '';
			state.categories     = [];
			state.postTypes      = [];
			state.customTaxFilters = Object.fromEntries( customTaxonomies.map( t => [ t.slug, [] ] ) );
			state.search         = '';
			state.page           = 1;
			syncUI();
			fetchPosts();
		} );

		moreBtn?.addEventListener( 'click', () => {
			if ( state.loading ) return;
			state.page++;
			fetchPosts( true );
		} );

		// ── Auto-query / deep-link boot ───────────────────────────────────────
		// applyURLState() reads ?cat=&type=&search=&sort= from the URL, pre-
		// checks the matching inputs, seeds state, and returns true when at
		// least one param was found. URL params always take priority over the
		// auto-query default so a shared link lands with the expected filters.
		const hasURLState = applyURLState();

		if ( hasURLState ) {
			fetchPosts();
		} else if ( bar.dataset.autoQuery === 'true' ) {
			// No URL params: select all types (including the "All" checkbox) and
			// fetch so the grid opens with the merged multi-type view.
			const typeInputs = Array.from( bar.querySelectorAll( 'input[name="post_type"]' ) );
			typeInputs.forEach( el => { el.checked = true; } );
			state.postTypes = typeInputs.map( el => el.value );
			if ( allTypesInput ) { allTypesInput.checked = true; allTypesInput.indeterminate = false; }
			fetchPosts();
		}

		// Restore filter state when the user navigates back/forward.
		window.addEventListener( 'popstate', () => {
			bar.querySelectorAll( 'input[type="checkbox"]' ).forEach( el => { el.checked = false; } );
			if ( allTypesInput ) { allTypesInput.checked = false; allTypesInput.indeterminate = false; }
			if ( searchInput ) searchInput.value = '';
			if ( sortSelect ) sortSelect.value = isAccordion ? 'menu_order-asc' : `${ defaultOrderby }-desc`;
			state.categories       = [];
			state.postTypes        = [];
			state.customTaxFilters = Object.fromEntries( customTaxonomies.map( t => [ t.slug, [] ] ) );
			state.search           = '';
			state.orderby          = isAccordion ? 'menu_order' : defaultOrderby;
			state.order            = isAccordion ? 'asc' : 'desc';
			state.page             = 1;
			const urlRestored = applyURLState();
			// If navigating back to the unfiltered state on an auto-query page,
			// restore the "all types" selection the same way the initial boot does.
			if ( ! urlRestored && bar.dataset.autoQuery === 'true' ) {
				const typeInputs = Array.from( bar.querySelectorAll( 'input[name="post_type"]' ) );
				typeInputs.forEach( el => { el.checked = true; } );
				state.postTypes = typeInputs.map( el => el.value );
				if ( allTypesInput ) { allTypesInput.checked = true; allTypesInput.indeterminate = false; }
				syncUI();
			}
			fetchPosts();
		} );

		// ── Fetch ─────────────────────────────────────────────────────────────
		async function fetchPosts( append = false ) {
			if ( state.loading ) return;
			state.loading = true;

			// aria-busy on whichever container is active.
			const busyTarget = isAccordion ? accordion : grid;
			busyTarget.setAttribute( 'aria-busy', 'true' );

			if ( moreBtn ) {
				moreBtn.disabled    = true;
				moreBtn.textContent = 'Loading…';
			}

			// ── Resolve which post type(s) to query ────────────────────────────
			// Accordion mode (FAQ query mode) only ever targets a single type in
			// practice, so it keeps the original single-endpoint behavior. Grid
			// mode now supports true multi-type merging: when more than one
			// post_type checkbox is active, this calls the momentive/v1/resources
			// REST route (inc/resources.php) instead of falling back to a single
			// type. That route runs one WP_Query across several post types, so
			// merge, sort, and pagination stay correct — the gap this file used
			// to document as "a separate, planned feature."
			const isMultiType = ! isAccordion && state.postTypes.length > 1;

			const activePostType = state.postTypes.length === 1
				? state.postTypes[0]
				: defaultPostType;

			try {
				let posts;

				if ( isMultiType ) {
					const multiParams = new URLSearchParams( {
						per_page: 15,
						page:     state.page,
						orderby:  state.orderby === 'webinar_date' ? 'date' : state.orderby,
						order:    state.order,
						post_type: state.postTypes.join( ',' ),
					} );
					if ( state.categories.length ) {
						multiParams.set( 'categories', state.categories.join( ',' ) );
					}
					if ( state.search ) {
						multiParams.set( 'search', state.search );
					}

					const res        = await fetch( `/wp-json/momentive/v1/resources?${ multiParams }` );
					state.totalPages = parseInt( res.headers.get( 'X-WP-TotalPages' ) || '1', 10 );
					posts            = await res.json();

					const html = posts.map( renderMultiTypeCard ).join( '' );

					if ( append ) {
						grid.insertAdjacentHTML( 'beforeend', html );
					} else {
						grid.innerHTML = html;
					}
					initLowerLabels( grid );

				} else {
					const params = new URLSearchParams( {
						per_page: 15,
						page:     state.page,
						orderby:  state.orderby,
						order:    state.order,
						_embed:   true,
					} );

					if ( state.categories.length ) {
						params.set( 'categories', state.categories.join( ',' ) );
					}
					// Append any active custom taxonomy filters as native REST params.
					// WP auto-generates ?{taxonomy_slug}= for show_in_rest taxonomies.
					Object.entries( state.customTaxFilters ).forEach( ( [ slug, ids ] ) => {
						if ( ids.length ) params.set( slug, ids.join( ',' ) );
					} );
					if ( state.search ) {
						params.set( 'search', state.search );
					}
						// Core's /wp/v2/{type} endpoints know nothing about the Archive
						// Visibility toggles; this param makes inc/archive-visibility.php
						// apply them server-side (grid mode only, not FAQ accordions).
						if ( ! isAccordion ) {
							params.set( 'visibility_context', bar.dataset.visibilityContext || 'archive' );
						}


					const endpoint = postTypeEndpoint( activePostType );

					// Single fetch — result used by both grid and accordion paths.
					const res        = await fetch( `${ endpoint }?${ params }` );
					state.totalPages = parseInt( res.headers.get( 'X-WP-TotalPages' ) || '1', 10 );
					posts            = await res.json();

					if ( isAccordion ) {
						const headingLevel = parseInt( accordion.dataset.headingLevel, 10 ) || 3;
						const items = posts.map( post => buildAccordionItem( post, headingLevel ) ).join( '' );

						if ( append ) {
							accordion.insertAdjacentHTML( 'beforeend', items );
							accordion.querySelectorAll( '.accordion-trigger:not([data-init])' )
								.forEach( t => { t.setAttribute( 'data-init', '' ); wireAccordionTrigger( t ); } );
						} else {
							accordion.innerHTML = items;
							accordion.querySelectorAll( '.accordion-trigger' )
								.forEach( t => { t.setAttribute( 'data-init', '' ); wireAccordionTrigger( t ); } );
						}
					} else {
						const html = posts.map( post =>
							activePostType === 'fundraiser'
								? renderDonationExampleCard( post )
								: renderCard( post, activePostType )
						).join( '' );

						if ( append ) {
							grid.insertAdjacentHTML( 'beforeend', html );
						} else {
							grid.innerHTML = html;
						}
						initLowerLabels( grid );
					}
				}

			} catch ( err ) {
				console.error( 'Resource filter fetch error:', err );
			} finally {
				state.loading = false;
				busyTarget.removeAttribute( 'aria-busy' );

				if ( moreBtn ) {
					moreBtn.disabled    = false;
					moreBtn.textContent = 'Load More';
					moreBtn.closest( '.load-more-wrapper' ).hidden =
						state.page >= state.totalPages;
				}
			}
		}

		// ── Card renderer ─────────────────────────────────────────────────────
		// activePostType is now passed as a parameter instead of being
		// referenced from an outer scope — this was the source of the
		// ReferenceError when renderCard was called via posts.map().

		function renderCard( post, activePostType ) {
			const terms   = post._embedded?.[ 'wp:term' ] ?? [];
			const cats    = terms.find( group => group[0]?.taxonomy === 'category' ) ?? [];
			const media   = post._embedded?.[ 'wp:featuredmedia' ]?.[0];
			const dateIso = dateField( post );
			const date    = new Date( dateIso ).toLocaleDateString( 'en-US', {
				month: 'long', day: 'numeric', year: 'numeric',
			} );
			const excerpt = ( post.excerpt?.rendered ?? '' )
				.replace( /<[^>]+>/g, '' )
				.replace( /&hellip;/g, '…' )
				.slice( 0, 140 );

			const catLinks = cats.map( renderCategoryLink ).join( '<span class="wp-block-post-terms__separator"> </span>' );

			// resource_card_meta is a PHP-computed REST field (inc/resource-cta.php)
			// that exposes the type-aware top label, schedule, CTA label/URL, and
			// whether to show the publication date. Use it when available; fall back
			// to the previous static-label / "Read more" behaviour otherwise.
			const cardMeta = post.resource_card_meta;

			const topLabel = cardMeta
				? cardMeta.top_label_html
				: ( activePostType === 'press-article'
					? ( cats[0] ? `<p class="top-label wp-block-paragraph">${ esc( cats[0].name ) }</p>` : '' )
					: ( postTypeSingular( activePostType )
						? `<p class="top-label wp-block-paragraph">${ esc( postTypeSingular( activePostType ) ) }</p>`
						: '' ) );

			const schedule = cardMeta?.schedule_html ?? '';
			const ctaLabel = cardMeta?.cta_label ?? 'Read more';
			const ctaUrl   = cardMeta?.cta_url   ?? post.link;
			const showDate = cardMeta ? cardMeta.show_date : true;
				const cardDateHtml = cardMeta?.card_date_html ?? '';

			return `<li class="wp-block-post">
				<div class="wp-block-group story-card">

					${ topLabel }

					<figure class="wp-block-post-featured-image">
						<a href="${ esc( post.link ) }" tabindex="-1" aria-hidden="true">
							<img src="${ esc( cardMeta?.image_url || media?.source_url || ( window.momentiveResourceFilters?.themeUri + '/assets/images/default-card-image.webp' ) ) }"
								 alt=""
								 loading="lazy">
						</a>
					</figure>

					<div class="story-content">

						${ activePostType !== 'press-article' && catLinks
							? `<div class="taxonomy-category lower-label wp-block-post-terms">
								${ catLinks }
							   </div>`
							: ''
						}

						<h3 class="wp-block-post-title">
							<a href="${ esc( post.link ) }">${ post.title.rendered }</a>
						</h3>
						${ schedule }

						<div class="wp-block-post-excerpt">
							<p>${ excerpt }…</p>
						</div>

						<div class="wp-block-group meta">
							<a class="wp-block-read-more resource-cta is-${ esc( activePostType ) }" href="${ esc( ctaUrl ) }">
								${ esc( ctaLabel ) }
								<span class="screen-reader-text">: ${ post.title.rendered }</span>
							</a>
							${ showDate ? `<div class="wp-block-post-date">
								${ srDateLabel }<time datetime="${ esc( dateIso ) }">${ date }</time>
							</div>` : cardDateHtml }
						</div>

					</div>
				</div>
			</li>`;
		}

		// ── Donation Example card renderer ───────────────────────────────────
		// Used when activePostType === 'donation-example'. Reads custom REST
		// fields (organization_name, campaign_link) registered in donation-examples.php,
		// plus wp:term groups for organization_type (badge) and fundraising_features (pills).

		function renderDonationExampleCard( post ) {
			const terms        = post._embedded?.[ 'wp:term' ] ?? [];
			const orgTypes     = terms.find( g => g[0]?.taxonomy === 'organization_type' ) ?? [];
			const features     = terms.find( g => g[0]?.taxonomy === 'fundraising_features' ) ?? [];
			const media        = post._embedded?.[ 'wp:featuredmedia' ]?.[0];
			const campaignLink = post.campaign_link || post.link;
			const orgName      = post.organization_name || '';
			const excerpt      = ( post.excerpt?.rendered ?? '' )
				.replace( /<[^>]+>/g, '' )
				.replace( /&hellip;/g, '…' )
				.slice( 0, 140 );

			const orgBadge = orgTypes[0]
				? `<span class="fundraiser-card__org-badge">${ esc( orgTypes[0].name ) }</span>`
				: '';

			const featurePills = features.map(
				f => `<span class="fundraiser-card__feature-pill">${ esc( f.name ) }</span>`
			).join( '' );

			const imageHtml = media
				? `<figure class="fundraiser-card__image">
						<a href="${ esc( campaignLink ) }" tabindex="-1" aria-hidden="true" target="_blank" rel="noopener noreferrer">
							<img src="${ esc( media.source_url ) }"
								 alt=""
								 loading="lazy">
						</a>
						${ orgBadge }
					</figure>`
				: '';

			return `<li class="wp-block-post">
				<div class="story-card fundraiser-card">

					${ imageHtml }

					${ featurePills
						? `<div class="fundraiser-card__features">${ featurePills }</div>`
						: ''
					}

					<div class="story-content">
						<h3 class="wp-block-post-title">
							<a href="${ esc( campaignLink ) }" target="_blank" rel="noopener noreferrer">
								${ post.title?.rendered ?? '' }
							</a>
						</h3>
						${ orgName
							? `<p class="fundraiser-card__org-name">${ esc( orgName ) }</p>`
							: ''
						}
						${ excerpt
							? `<div class="wp-block-post-excerpt"><p>${ esc( excerpt ) }…</p></div>`
							: ''
						}
					</div>

				</div>
			</li>`;
		}

		// ── Multi-type card renderer ─────────────────────────────────────────
		// Renders an item from the momentive/v1/resources REST route (a flat
		// shape — see momentive_resource_to_rest_item() in inc/resources.php),
		// not a core /wp/v2/{type} response, so it can't share renderCard()
		// above directly. Top label always shows the post type's singular
		// label (item.type_label) rather than a category name: results here
		// span several types, so the type is the discriminating piece of
		// info, same reasoning momentive/solution-resources uses server-side.
		function renderMultiTypeCard( item ) {
			const dateIso = dateField( item );
			const date = new Date( dateIso ).toLocaleDateString( 'en-US', {
				month: 'long', day: 'numeric', year: 'numeric',
			} );

			const catLinks = ( item.categories || [] )
				.map( renderCategoryLink )
				.join( '<span class="wp-block-post-terms__separator"> </span>' );

			// resource_card_meta is added to the /momentive/v1/resources response
			// by momentive_resource_to_rest_item() (inc/resources.php). Use it for
			// type-aware labels, schedule, CTA, and date visibility; fall back to
			// the previous static type_label / "Read more" behaviour when absent.
			const cardMeta = item.resource_card_meta;

			const topLabel = cardMeta
				? cardMeta.top_label_html
				: ( item.type_label
					? `<p class="top-label wp-block-paragraph">${ esc( item.type_label ) }</p>`
					: '' );

			const schedule = cardMeta?.schedule_html ?? '';
			const ctaLabel = cardMeta?.cta_label ?? 'Read more';
			const ctaUrl   = cardMeta?.cta_url   ?? item.link;
			const showDate = cardMeta ? cardMeta.show_date : true;
				const cardDateHtml = cardMeta?.card_date_html ?? '';

			return `<li class="wp-block-post">
				<div class="wp-block-group story-card">

					${ topLabel }

					<figure class="wp-block-post-featured-image">
						<a href="${ esc( item.link ) }" tabindex="-1" aria-hidden="true">
							<img src="${ esc( item.featured_image || ( window.momentiveResourceFilters?.themeUri + '/assets/images/default-card-image.webp' ) ) }"
								 alt=""
								 loading="lazy">
						</a>
					</figure>

					<div class="story-content">

						${ catLinks
							? `<div class="taxonomy-category lower-label wp-block-post-terms">
								${ catLinks }
							   </div>`
							: ''
						}

						<h3 class="wp-block-post-title">
							<a href="${ esc( item.link ) }">${ esc( item.title ) }</a>
						</h3>
						${ schedule }

						<div class="wp-block-post-excerpt">
							<p>${ esc( item.excerpt ) }</p>
						</div>

						<div class="wp-block-group meta">
							<a class="wp-block-read-more resource-cta" href="${ esc( ctaUrl ) }">
								${ esc( ctaLabel ) }
								<span class="screen-reader-text">: ${ esc( item.title ) }</span>
							</a>
							${ showDate ? `<div class="wp-block-post-date">
								${ srDateLabel }<time datetime="${ esc( dateIso ) }">${ date }</time>
							</div>` : cardDateHtml }
						</div>

					</div>
				</div>
			</li>`;
		}


		// ── URL deep-linking ──────────────────────────────────────────────────
		// Serializes the current filter state into URL query params and updates
		// the browser URL via replaceState (no history entry per filter change).
		// Param names: cat=<id,id>, type=<slug,slug>, <tax_slug>=<id,id>,
		//              search=<term>, sort=<orderby-order>.
		// The sort param is omitted when it matches the archive's default so
		// links stay clean for the common case.

		function updateURL() {
			const params      = new URLSearchParams( window.location.search );
			const managed     = [ 'cat', 'type', 'search', 'sort' ];
			customTaxonomies.forEach( t => managed.push( t.slug ) );
			managed.forEach( k => params.delete( k ) );

			if ( state.categories.length ) params.set( 'cat', state.categories.join( ',' ) );
			// Omit ?type= when all configured types are selected — that's the
			// default "no filter" state and the URL should stay clean.
			if ( state.postTypes.length && ! allTypesInput?.checked ) {
				params.set( 'type', state.postTypes.join( ',' ) );
			}
			customTaxonomies.forEach( t => {
				const ids = state.customTaxFilters[ t.slug ] || [];
				if ( ids.length ) params.set( t.slug, ids.join( ',' ) );
			} );
			if ( state.search ) params.set( 'search', state.search );
			const defaultSort = isAccordion ? 'menu_order-asc' : `${ defaultOrderby }-desc`;
			const currentSort = `${ state.orderby }-${ state.order }`;
			if ( currentSort !== defaultSort ) params.set( 'sort', currentSort );

			const qs     = params.toString();
			const newURL = window.location.pathname + ( qs ? '?' + qs : '' ) + window.location.hash;
			history.replaceState( null, '', newURL );
		}

		// Reads URL params, pre-checks matching inputs, seeds state.
		// Returns true when at least one filter param was present.

		function applyURLState() {
			const params  = new URLSearchParams( window.location.search );
			let   changed = false;

			const catParam = params.get( 'cat' );
			if ( catParam ) {
				state.categories = catParam.split( ',' ).filter( Boolean );
				state.categories.forEach( id => {
					const input = bar.querySelector( `input[name="category"][value="${ id }"]` );
					if ( input ) input.checked = true;
				} );
				changed = true;
			}

			const typeParam = params.get( 'type' );
			if ( typeParam ) {
				state.postTypes = typeParam.split( ',' ).filter( Boolean );
				state.postTypes.forEach( slug => {
					const input = bar.querySelector( `input[name="post_type"][value="${ slug }"]` );
					if ( input ) input.checked = true;
				} );
				changed = true;
			}

			customTaxonomies.forEach( tax => {
				const taxParam = params.get( tax.slug );
				if ( taxParam ) {
					state.customTaxFilters[ tax.slug ] = taxParam.split( ',' ).filter( Boolean );
					state.customTaxFilters[ tax.slug ].forEach( id => {
						const input = bar.querySelector( `input[name="${ tax.slug }"][value="${ id }"]` );
						if ( input ) input.checked = true;
					} );
					changed = true;
				}
			} );

			const searchParam = params.get( 'search' );
			if ( searchParam ) {
				state.search = searchParam;
				if ( searchInput ) searchInput.value = searchParam;
				changed = true;
			}

			const sortParam = params.get( 'sort' );
			if ( sortParam ) {
				const parts = sortParam.match( /^(.+)-(asc|desc)$/ );
				if ( parts ) {
					state.orderby = parts[1];
					state.order   = parts[2];
					if ( sortSelect ) sortSelect.value = sortParam;
					changed = true;
				}
			}

			if ( changed ) syncUI();
			return changed;
		}

		// ── UI sync ───────────────────────────────────────────────────────────

		function syncUI() {
			const customTaxActive  = Object.values( state.customTaxFilters ).reduce( ( n, ids ) => n + ids.length, 0 );
			// When "All types" is checked, post-type selection isn't a real filter.
			const postTypesActive  = allTypesInput?.checked ? 0 : state.postTypes.length;
			const totalActive = state.categories.length + postTypesActive +
								customTaxActive + ( state.search ? 1 : 0 );
			const hasActive   = totalActive > 0;

			if ( countBadge ) {
				countBadge.textContent = totalActive;
				countBadge.hidden      = ! hasActive;
			}

			// Per-dropdown badges — post_type, category, and custom taxonomies.
			bar.querySelectorAll( '.filter-dropdown' ).forEach( dropdown => {
				const taxSlug = dropdown.dataset.tax;
				let count;
				if ( taxSlug === 'post_type' ) {
					count = allTypesInput?.checked ? 0 : state.postTypes.length;
				} else if ( taxSlug === 'category' ) {
					count = state.categories.length;
				} else {
					count = ( state.customTaxFilters[ taxSlug ] || [] ).length;
				}
				const badge = dropdown.querySelector( '.filter-count' );
				if ( badge ) {
					badge.textContent = String( count );
					badge.hidden      = count === 0;
				}
			} );

			if ( resetBtn ) resetBtn.hidden = ! hasActive;

			renderActiveTags();
			updateURL();
		}

		function renderActiveTags() {
			if ( ! activeTags ) return;

			const tags = [];

			bar.querySelectorAll( 'input[name="category"]:checked' ).forEach( el => {
				tags.push( {
					label: el.closest( 'label' )?.querySelector( '.filter-item-label' )?.textContent?.trim(),
					value: el.value,
					name:  'category',
				} );
			} );

			// When every type is selected, the Type filter isn't narrowing anything,
			// so don't list each type as an active filter.
			const typeInputs  = Array.from( bar.querySelectorAll( 'input[name="post_type"]' ) );
			const allTypesOn  = typeInputs.length > 0 && typeInputs.every( el => el.checked );

			if ( ! allTypesOn ) bar.querySelectorAll( 'input[name="post_type"]:checked' ).forEach( el => {
				tags.push( {
					label: el.closest( 'label' )?.querySelector( '.filter-item-label' )?.textContent?.trim(),
					value: el.value,
					name:  'post_type',
				} );
			} );

			customTaxonomies.forEach( tax => {
				bar.querySelectorAll( `input[name="${ tax.slug }"]:checked` ).forEach( el => {
					tags.push( {
						label: el.closest( 'label' )?.querySelector( '.filter-item-label' )?.textContent?.trim(),
						value: el.value,
						name:  tax.slug,
					} );
				} );
			} );

			if ( state.search ) {
				tags.push( { label: `"${ state.search }"`, value: '__search__', name: 'search' } );
			}

			activeTags.innerHTML = tags.map( tag => `
				<span class="active-tag">
					${ esc( tag.label ) }
					<button type="button"
							data-name="${ esc( tag.name ) }"
							data-value="${ esc( tag.value ) }"
							aria-label="Remove filter: ${ esc( tag.label ) }">×</button>
				</span>
			` ).join( '' );

			activeTags.querySelectorAll( 'button' ).forEach( btn => {
				btn.addEventListener( 'click', () => {
					const { name, value } = btn.dataset;
					if ( name === 'search' ) {
						if ( searchInput ) searchInput.value = '';
						state.search = '';
					} else {
						const input = bar.querySelector(
							`input[name="${ name }"][value="${ value }"]`
						);
						if ( input ) {
							input.checked = false;
							input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
							return;
						}
					}
					state.page = 1;
					syncUI();
					fetchPosts();
				} );
			} );
		}

		function buildAccordionItem( post, headingLevel = 3 ) {
			const itemId  = 'accordion-item-' + post.id;
			const panelId = itemId + '-panel';

			// Pull category name from embedded terms (requires _embed=true in the fetch).
			const terms   = post._embedded?.[ 'wp:term' ] ?? [];
			const cats    = terms.find( group => group[0]?.taxonomy === 'category' ) ?? [];
			const catName = cats[0]?.name ?? '';
			const catSlug = catName ? catName.toLowerCase().replace( /\s+/g, '-' ) : '';
			const color   = cats[0]?.tag_color ?? '';

			const catHtml = catName
				? `<span class="accordion-category" data-category="${ esc( catSlug ) }">${ esc( catName ) }</span>`
				: '';

			return `<div class="accordion-item"${ color ? ` style="--category-color: ${ esc( color ) }"` : '' }>
				<h${ headingLevel } class="accordion-heading"><button class="accordion-trigger" type="button"
					aria-expanded="false"
					aria-controls="${ esc( panelId ) }"
					id="${ esc( itemId ) }" data-init>
					<span class="accordion-question">${ post.title?.rendered ?? '' }</span>
					${ catHtml }
					<span class="accordion-chevron" aria-hidden="true">
						<svg viewBox="0 0 12 12" xmlns="http://www.w3.org/2000/svg">
							<path d="M1.5 4L6 8L10.5 4" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/>
						</svg>
					</span>
				</button>
				</h${ headingLevel }><div class="accordion-panel" id="${ esc( panelId ) }"
					role="region" aria-labelledby="${ esc( itemId ) }" hidden>
					<div class="accordion-panel-inner">${ post.content?.rendered ?? '' }</div>
				</div>
			</div>`;
		}
		
		function openItem( trigger ) {
			const panel = document.getElementById( trigger.getAttribute( 'aria-controls' ) );
			trigger.setAttribute( 'aria-expanded', 'true' );
			trigger.closest( '.accordion-item' )?.classList.add( 'is-open' );
			if ( panel ) panel.removeAttribute( 'hidden' );
		}

		function closeItem( trigger ) {
			const panel = document.getElementById( trigger.getAttribute( 'aria-controls' ) );
			trigger.setAttribute( 'aria-expanded', 'false' );
			trigger.closest( '.accordion-item' )?.classList.remove( 'is-open' );
			if ( panel ) panel.setAttribute( 'hidden', '' );
		}

		function wireAccordionTrigger( trigger ) {
			trigger.addEventListener( 'click', function () {
				const isOpen = trigger.getAttribute( 'aria-expanded' ) === 'true';
				isOpen ? closeItem( trigger ) : openItem( trigger );
			} );
		}

	}

	// ── Boot ──────────────────────────────────────────────────────────────────

	document.addEventListener( 'DOMContentLoaded', () => {
		document.querySelectorAll( '.resource-filter-bar' ).forEach( initFilterBar );
		initLowerLabels( document );
	} );

} () );