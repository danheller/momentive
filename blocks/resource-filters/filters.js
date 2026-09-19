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

		const state = {
			categories:      [],
			postTypes:       [],
			customTaxFilters: Object.fromEntries( customTaxonomies.map( t => [ t.slug, [] ] ) ),
			search:          '',
			orderby:         isAccordion ? 'menu_order' : 'date',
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
			if ( bar.contains( e.target ) ) return;
			if ( toggle?.getAttribute( 'aria-expanded' ) === 'true' ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
				panel?.toggleAttribute( 'hidden', true );
			}
			closeAllDropdowns();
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

		bar.querySelectorAll( 'input[name="post_type"]' ).forEach( input => {
			input.addEventListener( 'change', () => {
				state.postTypes = Array.from(
					bar.querySelectorAll( 'input[name="post_type"]:checked' )
				).map( el => el.value );
				state.page = 1;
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
			const [ orderby, order ] = ( sortSelect.value || 'date-desc' ).split( '-' );
			state.orderby = orderby;
			state.order   = order;
			state.page    = 1;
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

		// ── Auto-query on page load ────────────────────────────────────────────
		// When the filter bar carries data-auto-query="true" (set by PHP when
		// showPostTypes is true and multiple types are configured — see the
		// Resources archive page), pre-select all post-type checkboxes and fire
		// an initial multi-type fetch so the grid opens with all resource types
		// rather than the server-rendered single-type Query Loop output.
		if ( bar.dataset.autoQuery === 'true' ) {
			const allTypeInputs = bar.querySelectorAll( 'input[name="post_type"]' );
			allTypeInputs.forEach( el => { el.checked = true; } );
			state.postTypes = Array.from( allTypeInputs ).map( el => el.value );
			fetchPosts();
		}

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
						orderby:  state.orderby,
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

					const endpoint = postTypeEndpoint( activePostType );

					// Single fetch — result used by both grid and accordion paths.
					const res        = await fetch( `${ endpoint }?${ params }` );
					state.totalPages = parseInt( res.headers.get( 'X-WP-TotalPages' ) || '1', 10 );
					posts            = await res.json();

					if ( isAccordion ) {
						const items = posts.map( buildAccordionItem ).join( '' );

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
			const date    = new Date( post.date ).toLocaleDateString( 'en-US', {
				month: 'long', day: 'numeric', year: 'numeric',
			} );
			const excerpt = ( post.excerpt?.rendered ?? '' )
				.replace( /<[^>]+>/g, '' )
				.replace( /&hellip;/g, '…' )
				.slice( 0, 140 );

			const catLinks = cats.map( renderCategoryLink ).join( '<span class="wp-block-post-terms__separator"> </span>' );

			const isPost = activePostType === 'post';

			// Top-label rule:
			//   • press-article → first category name (its long-standing behavior)
			//   • every other type, including post → the post type's SINGULAR
			//     label (e.g. "Blog" for post, "Case Study" for case-study),
			//     sourced from the PHP-localized map.
			const topLabelText = activePostType === 'press-article'
				? ( cats[0] ? cats[0].name : '' )
				: postTypeSingular( activePostType );

			const topLabel = topLabelText
				? `<p class="top-label wp-block-paragraph">${ esc( topLabelText ) }</p>`
				: '';

			return `<li class="wp-block-post">
				<div class="wp-block-group story-card">

					${ topLabel }

					${ media ? `<figure class="wp-block-post-featured-image" style="aspect-ratio:16/9">
						<a href="${ esc( post.link ) }" tabindex="-1" aria-hidden="true">
							<img src="${ esc( media.source_url ) }"
								 alt=""
								 loading="lazy"
								 style="width:100%;height:100%;object-fit:cover;">
						</a>
					</figure>` : '' }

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
						<div class="wp-block-post-excerpt">
							<p>${ excerpt }…</p>
						</div>
						<div class="wp-block-group meta">
							<a class="wp-block-read-more" href="${ esc( post.link ) }">
								Read more
								<span class="screen-reader-text">: ${ post.title.rendered }</span>
							</a>
							<div class="wp-block-post-date">
								<time datetime="${ esc( post.date ) }">${ date }</time>
							</div>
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
				? `<figure class="fundraiser-card__image" style="aspect-ratio:16/9;position:relative;">
						<a href="${ esc( campaignLink ) }" tabindex="-1" aria-hidden="true" target="_blank" rel="noopener noreferrer">
							<img src="${ esc( media.source_url ) }"
								 alt=""
								 loading="lazy"
								 style="width:100%;height:100%;object-fit:cover;display:block;">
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
								${ esc( post.title?.rendered ?? '' ) }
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
			const date = new Date( item.date ).toLocaleDateString( 'en-US', {
				month: 'long', day: 'numeric', year: 'numeric',
			} );

			const catLinks = ( item.categories || [] )
				.map( renderCategoryLink )
				.join( '<span class="wp-block-post-terms__separator"> </span>' );

			const topLabel = item.type_label
				? `<p class="top-label wp-block-paragraph">${ esc( item.type_label ) }</p>`
				: '';

			return `<li class="wp-block-post">
				<div class="wp-block-group story-card">

					${ topLabel }

					<figure class="wp-block-post-featured-image" style="aspect-ratio:16/9">
						<a href="${ esc( item.link ) }" tabindex="-1" aria-hidden="true">
							<img src="${ esc( item.featured_image || ( window.momentiveResourceFilters?.themeUri + '/assets/images/default-card-image.webp' ) ) }"
								 alt=""
								 loading="lazy"
								 style="width:100%;height:100%;object-fit:cover;">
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
						<div class="wp-block-post-excerpt">
							<p>${ esc( item.excerpt ) }</p>
						</div>
						<div class="wp-block-group meta">
							<a class="wp-block-read-more" href="${ esc( item.link ) }">
								Read more
								<span class="screen-reader-text">: ${ esc( item.title ) }</span>
							</a>
							<div class="wp-block-post-date">
								<time datetime="${ esc( item.date ) }">${ date }</time>
							</div>
						</div>

					</div>
				</div>
			</li>`;
		}


		// ── UI sync ───────────────────────────────────────────────────────────

		function syncUI() {
			const customTaxActive = Object.values( state.customTaxFilters ).reduce( ( n, ids ) => n + ids.length, 0 );
			const totalActive = state.categories.length + state.postTypes.length +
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
					count = state.postTypes.length;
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

			bar.querySelectorAll( 'input[name="post_type"]:checked' ).forEach( el => {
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

		function buildAccordionItem( post ) {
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
				<button class="accordion-trigger" type="button"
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
				<div class="accordion-panel" id="${ esc( panelId ) }"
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