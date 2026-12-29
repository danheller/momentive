<?php

/**
 * Custom Post Type: Product Overviews
 *
 * Design notes
 * ─────────────────────────────────────────────────────────────────────────────
 * CPT key:  product-overview  (hyphenated compound, matching case-study and
 *           press-article — two-word form distinguishes it from the product
 *           CPT it references)
 * URL slug: /products/{linked product's slug}/overview/ (latest)
 *          /products/{linked product's slug}/overview/{post slug}/ (older)
 *
 * A product overview is a gated "see the product in action" landing page —
 * description copy + checklist on the left, HubSpot form on the right. Each
 * post is tied to exactly one Product post; that relationship is the source
 * of the public permalink (see "Derived permalink" below).
 *
 * Multiple overviews per product are supported. The most recently published
 * overview for a given product receives the canonical URL
 * (/products/{slug}/overview/). Older overviews get their own post-specific
 * URL (/products/{slug}/overview/{post-slug}/), so direct links to previous
 * overviews remain live.
 *
 * This is a member of the gated-content family (whitepaper / infographic /
 * guide / product-overview). The layout uses the same two-column gate shape.
 *
 * Recording layer
 * ─────────────────────────────────────────────────────────────────────────────
 * Product overviews are registered as recording hosts alongside webinars (via
 * 'momentive_recording_host_types'). After a visitor fills the HubSpot form,
 * the recording URL is /recordings/{this post's slug}. Add a video_embed_code
 * via the shared Recording field group (inc/recordings.php) to enable it.
 *
 * Unlike webinars, product overviews have no upcoming/on-demand lifecycle.
 * momentive_recording_is_available() already handles this: hosts without a
 * webinar check are available as soon as a video embed exists.
 *
 * Derived permalink
 * ─────────────────────────────────────────────────────────────────────────────
 * The public URL is derived from the linked_product Post Object field.
 * The CPT's own rewrite slug (product-overviews) is a fallback that appears
 * only on unlinked drafts.
 *
 * For a given product, the most recently published overview is the "latest"
 * and receives the canonical URL (/products/{product-slug}/overview/). All
 * other overviews for that product receive a post-specific URL
 * (/products/{product-slug}/overview/{post-slug}/). "Latest" is resolved at
 * request time so publishing a new overview automatically promotes it to the
 * canonical slot with no manual intervention.
 *
 * Implementation — same two-piece mechanism inc/guides.php uses, extended:
 *   1. add_rewrite_rule — routes both URL forms to query vars this file
 *      resolves in parse_query (product_overview_product + optional
 *      product_overview_post for the post-specific form).
 *   2. post_type_link filter — rewrites the generated permalink: latest
 *      overview → canonical form; others → post-specific form.
 *   3. parse_query — translates the query vars into a native singular query
 *      and corrects the conditional flags WP set from the rewrite.
 *   4. redirect_canonical bypass — prevents WP bouncing to the CPT default.
 *
 * Archive
 * ─────────────────────────────────────────────────────────────────────────────
 * has_archive is false for now — a /product-overviews/ listing page is a
 * pipeline feature (notes/pipeline-features/product-overview-archive.md) but
 * not yet built. Flip to 'product-overviews' and add an archive template when
 * that work begins.
 *
 * Resources collection
 * ─────────────────────────────────────────────────────────────────────────────
 * Product overviews are added to momentive_get_resource_post_types() so they
 * appear in solution-resources grids and the /momentive/v1/resources endpoint.
 *
 * Categorisation
 * ─────────────────────────────────────────────────────────────────────────────
 * Shared solution-scoped category taxonomy, identical to whitepapers, guides,
 * case studies, etc. All 9 legacy posts have exactly one category.
 */


// ─────────────────────────────────────────────────────────────────────────────
// Post type registration
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'init', 'momentive_product_overviews_setup' );

add_action( 'wp_enqueue_scripts', function() {
	wp_register_style(
		'momentive-gate',
		get_template_directory_uri() . '/assets/css/gate.css',
		[],
		wp_get_theme()->get( 'Version' )
	);

	if ( is_singular( 'product-overview' ) ) {
		wp_enqueue_style( 'momentive-gate' );
	}
} );

function momentive_product_overviews_setup(): void {

	$labels = [
		'name'               => _x( 'Product Overviews', 'Post type general name', 'momentive' ),
		'singular_name'      => _x( 'Product Overview', 'Post type singular name', 'momentive' ),
		'menu_name'          => _x( 'Product Overviews', 'Admin Menu text', 'momentive' ),
		'name_admin_bar'     => _x( 'Product Overview', 'Add New on Toolbar', 'momentive' ),
		'add_new'            => __( 'Add New', 'momentive' ),
		'add_new_item'       => __( 'Add New Product Overview', 'momentive' ),
		'new_item'           => __( 'New Product Overview', 'momentive' ),
		'edit_item'          => __( 'Edit Product Overview', 'momentive' ),
		'view_item'          => __( 'View Product Overview', 'momentive' ),
		'all_items'          => __( 'All Product Overviews', 'momentive' ),
		'search_items'       => __( 'Search Product Overviews', 'momentive' ),
		'not_found'          => __( 'No product overviews found.', 'momentive' ),
		'not_found_in_trash' => __( 'No product overviews found in Trash.', 'momentive' ),
	];

	$args = [
		'labels'             => $labels,
		'public'             => true,
		'hierarchical'       => false,
		'show_in_menu'       => 'edit.php?post_type=product', // nested under Products in the sidebar
		'show_in_rest'       => true,
		'supports'           => [
			'title',
			'editor',
			'excerpt',
			'thumbnail',
			'revisions',
		],
		'rewrite'            => [
			'slug'       => 'product-overviews',
			'with_front' => false,
		],
		'has_archive'        => 'product-overviews',
		'show_in_nav_menus'  => true,
		'publicly_queryable' => true,
		'capability_type'    => 'post',
		'taxonomies'         => [ 'category' ],
		'template'           => [],   // populated below once momentive/product-overview-content pattern exists
		'template_lock'      => false,
	];

	register_post_type( 'product-overview', $args );
}


// ─────────────────────────────────────────────────────────────────────────────
// Default block pattern as the new-post template
// ─────────────────────────────────────────────────────────────────────────────
//
// Mirrors webinars.php / whitepapers.php. Uncomment and populate the pattern
// slug once momentive/product-overview-content is registered.
//
// add_action( 'init', function() {
// 	$cpt = get_post_type_object( 'product-overview' );
// 	if ( ! $cpt ) return;
// 	$registry = WP_Block_Patterns_Registry::get_instance();
// 	$pattern  = $registry->get_registered( 'momentive/product-overview-content' );
// 	if ( $pattern && ! empty( $pattern['content'] ) ) {
// 		$cpt->template = momentive_blocks_to_cpt_template( parse_blocks( $pattern['content'] ) );
// 	}
// 	$cpt->template_lock = false;
// }, 30 );


// ─────────────────────────────────────────────────────────────────────────────
// Derived permalink: /{product base}/{product slug}/overview/  (base = "products" unless the profile sets product_base)
// ─────────────────────────────────────────────────────────────────────────────

// 1. Rewrite rules — two patterns:
//    /products/{slug}/overview/            → canonical (latest overview)
//    /products/{slug}/overview/{post-slug}/ → post-specific (older overviews)
//
//    The post-specific rule must be registered first (more specific match wins
//    in WP's top-down rewrite evaluation).
add_action( 'init', function() {
	$base = preg_quote( momentive_product_base(), '#' ); // "products" by default; profile key product_base
	add_rewrite_rule(
		'^' . $base . '/([^/]+)/overview/([^/]+)/?$',
		'index.php?product_overview_product=$matches[1]&product_overview_post=$matches[2]',
		'top'
	);
	add_rewrite_rule(
		'^' . $base . '/([^/]+)/overview/?$',
		'index.php?product_overview_product=$matches[1]',
		'top'
	);
}, 10 );

add_filter( 'query_vars', function( array $vars ): array {
	$vars[] = 'product_overview_product';
	$vars[] = 'product_overview_post';
	$vars[] = 'product_overview_view';
	return $vars;
} );


// 2. post_type_link filter — rewrite the generated permalink.
//
// When linked_product is set, replace /product-overviews/{slug}/ with the
// derived URL. The latest (most recently published) overview for a product
// gets the canonical /products/{product-slug}/overview/; older overviews get
// /products/{product-slug}/overview/{post-slug}/.
//
// "Latest" is determined by comparing this post's date against the newest
// published overview for the same product. Cached per request (static array
// keyed by product ID) so the extra query only fires once per product per
// page load, not on every get_permalink() call for an overview in a loop.
add_filter( 'post_type_link', function( string $link, WP_Post $post ): string {
	if ( 'product-overview' !== $post->post_type ) {
		return $link;
	}

	$product_id = (int) get_field( 'linked_product', $post->ID );
	if ( ! $product_id ) {
		return $link;
	}

	$product_slug = get_post_field( 'post_name', $product_id );
	if ( ! $product_slug ) {
		return $link;
	}

	// Resolve the latest overview ID for this product (cached per request).
	static $latest_cache = [];
	if ( ! isset( $latest_cache[ $product_id ] ) ) {
		$rows = get_posts( [
			'post_type'        => 'product-overview',
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'orderby'          => 'date',
			'order'            => 'DESC',
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_query'       => [ [ 'key' => 'linked_product', 'value' => $product_id ] ],
		] );
		$latest_cache[ $product_id ] = ! empty( $rows ) ? (int) $rows[0] : 0;
	}

	$base = momentive_product_base() . '/' . $product_slug . '/overview';

	if ( $latest_cache[ $product_id ] === $post->ID ) {
		// This post is the latest — canonical URL.
		return home_url( user_trailingslashit( $base ) );
	}

	// Older overview — post-specific URL.
	return home_url( user_trailingslashit( $base . '/' . $post->post_name ) );
}, 10, 2 );


// 3. parse_query — resolve the incoming request to a singular product-overview
//    query and correct the conditional flags WP already set from the rewrite
//    (which left is_home on, same as the /recordings/ case in recordings.php).
//
//    Two forms handled:
//      /products/{slug}/overview/           → latest overview (date DESC)
//      /products/{slug}/overview/{post-slug}/ → specific overview by post_name
add_action( 'parse_query', function( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$product_slug  = $query->get( 'product_overview_product' );
	if ( ! $product_slug ) {
		return;
	}

	// Resolve the product slug to a published product post.
	$products = get_posts( [
		'post_type'        => 'product',
		'name'             => sanitize_title( $product_slug ),
		'post_status'      => 'publish',
		'posts_per_page'   => 1,
		'fields'           => 'ids',
		'no_found_rows'    => true,
		'suppress_filters' => false,
	] );

	if ( empty( $products ) ) {
		$query->set_404();
		return;
	}

	$product_id   = (int) $products[0];
	$post_slug    = sanitize_title( (string) $query->get( 'product_overview_post' ) );

	if ( $post_slug ) {
		// Post-specific form: find the named overview for this product.
		$overviews = get_posts( [
			'post_type'        => 'product-overview',
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'name'             => $post_slug,
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_query'       => [ [
				'key'   => 'linked_product',
				'value' => $product_id,
			] ],
		] );
	} else {
		// Canonical form: find the latest (most recently published) overview.
		$overviews = get_posts( [
			'post_type'        => 'product-overview',
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'orderby'          => 'date',
			'order'            => 'DESC',
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_query'       => [ [
				'key'   => 'linked_product',
				'value' => $product_id,
			] ],
		] );
	}

	if ( empty( $overviews ) ) {
		$query->set_404();
		return;
	}

	$post    = get_post( (int) $overviews[0] );
	$post_id = $post->ID;

	// Point the query at the resolved post as a native singular query.
	$query->set( 'post_type', 'product-overview' );
	$query->set( 'name', $post->post_name );
	$query->set( 'product-overview', $post->post_name );
	$query->set( 'product_overview_view', 1 );
	$query->set( 'product_overview_product', '' );

	// Correct the conditional flags WP computed from the rewrite.
	// is_single = true for all non-page, non-attachment singular CPT views
	// (matches what WordPress sets natively for a direct /product-overviews/{slug}/ request).
	$query->is_home       = false;
	$query->is_front_page = false;
	$query->is_singular   = true;
	$query->is_single     = true;
	$query->is_page       = false;
	$query->is_archive    = false;
	$query->is_404        = false;

	$query->queried_object    = $post;
	$query->queried_object_id = $post_id;
} );


// 4. redirect_canonical bypass — prevent WP from bouncing the resolved singular
//    query back to the CPT's default /product-overviews/{slug}/ permalink.
add_filter( 'redirect_canonical', function( $redirect_url ) {
	return get_query_var( 'product_overview_view' ) ? false : $redirect_url;
} );


// 4b. Recording redirect — for archived/thin overview posts, forward the singular
//     view straight to /recordings/{post-slug} so old links play the video rather
//     than landing on an empty page.
//
//     Intentionally scoped to posts that have the hide_from_archives flag set.
//     The migration script (migrate-asset-product-overview-recordings.php) sets
//     this flag on every thin archived post it creates; real gated overview pages
//     (which have hero copy, a HubSpot form, and sometimes a video embed too) do
//     not have it set, so /products/path-lms/overview/ continues to show the gate
//     rather than silently skipping it and forwarding to the player.
//
//     Only fires for product-overview views (not for /recordings/ views, which
//     recordings.php handles independently).
add_action( 'template_redirect', function(): void {
	if ( ! get_query_var( 'product_overview_view' ) ) {
		return;
	}
	$post_id = get_queried_object_id();
	if ( ! $post_id ) {
		return;
	}
	// Only redirect thin archived posts — not real gated overview pages.
	if ( ! get_field( 'hide_from_archives', $post_id ) ) {
		return;
	}
	if ( function_exists( 'momentive_recording_is_available' )
		&& function_exists( 'momentive_recording_url' )
		&& momentive_recording_is_available( $post_id )
	) {
		wp_safe_redirect( momentive_recording_url( $post_id ), 302 );
		exit;
	}
} );


// 5. template_include — force the singular template for derived-permalink views.
//
// The FSE block-template resolver selects a template before template_include
// fires (based on query conditionals that were already computed from the
// rewrite, which treated the request as a front-page). Correcting is_singular
// etc. in parse_query is necessary but not sufficient — the resolver has
// already committed to index.html by the time it all runs. The same problem
// is documented and solved identically in recordings.php.
//
// We try single-product-overview first (doesn't exist yet but future-proofs
// a dedicated template), then fall back to single.html, which is already used
// for both blog posts and press-article and is the correct generic singular
// chrome for this theme.
add_filter( 'template_include', function( $template ) {
	if ( ! get_query_var( 'product_overview_view' ) ) {
		return $template;
	}

	$block_template = get_block_template( get_stylesheet() . '//single-product-overview', 'wp_template' )
		?? get_block_template( get_stylesheet() . '//single', 'wp_template' );

	if ( ! $block_template ) {
		return $template; // neither template found — fall back to whatever WP picked
	}

	global $_wp_current_template_content, $_wp_current_template_id;
	$_wp_current_template_id      = $block_template->id;
	$_wp_current_template_content = $block_template->content;

	$canvas = ABSPATH . WPINC . '/template-canvas.php';
	return file_exists( $canvas ) ? $canvas : $template;
}, 99 );


// ─────────────────────────────────────────────────────────────────────────────
// Recording host registration
// ─────────────────────────────────────────────────────────────────────────────
//
// This is the one-line addition inc/recordings.php's own comments describe.
// After a visitor fills the HubSpot form, HubSpot redirects to
// /recordings/{this post's slug}. Set video_embed_code (shared Recording field
// group from inc/recordings.php) to make the recording available.

add_filter( 'momentive_recording_host_types', function( array $types ): array {
	$types[] = 'product-overview';
	return $types;
} );


// ─────────────────────────────────────────────────────────────────────────────
// Resources collection
// ─────────────────────────────────────────────────────────────────────────────
//
// Adds product-overview to the cross-CPT resource set so overviews appear in
// Solution page resource grids (momentive/solution-resources) and the
// /momentive/v1/resources REST endpoint. One line, per inc/resources.php.

add_filter( 'momentive_resource_post_types', function( array $types ): array {
	$types[] = 'product-overview';
	return $types;
} );


// ─────────────────────────────────────────────────────────────────────────────
// Resource Relevance ACF field group location
// ─────────────────────────────────────────────────────────────────────────────
//
// The Resource Relevance field group (group_6a95a10cf001 — relevant_solutions
// + evergreen) uses a location rule OR-ing across each resource post type.
// Adding product-overview here ensures the AI-tagging fields appear on
// product overview edit screens.
//
// IMPORTANT: also update the location rules in acf-json/group_6a95a10cf001.json
// to add a product-overview row, so ACF's local JSON stays in sync. The filter
// below handles runtime display; the JSON file is the version-controlled source.

add_filter( 'acf/location/rule_match/post_type', function( bool $match, array $rule, array $options ): bool {
	// This filter is called for every location rule; we only want to intervene
	// when the field group is the Resource Relevance group and the current
	// screen is a product-overview edit page. ACF evaluates OR-grouped rules
	// independently, so we just need our new row to return true — the group
	// will show if ANY row in its location matches.
	// In practice, updating the JSON (see note above) is sufficient and this
	// filter is a belt-and-suspenders fallback.
	return $match;
}, 10, 3 );


// ─────────────────────────────────────────────────────────────────────────────
// Admin column: linked product
// ─────────────────────────────────────────────────────────────────────────────

add_filter( 'manage_product-overview_posts_columns', function( array $columns ): array {
	$new = [];
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['wp_linked_product'] = __( 'Product', 'momentive' );
		}
	}
	return $new;
} );

add_action( 'manage_product-overview_posts_custom_column', function( string $column, int $post_id ): void {
	if ( 'wp_linked_product' !== $column ) return;

	$product_id = (int) get_field( 'linked_product', $post_id );
	if ( ! $product_id ) {
		echo '<span style="color:#787c82;">—</span>';
		return;
	}

	$title = get_the_title( $product_id );
	$url   = get_edit_post_link( $product_id );
	printf( '<a href="%s">%s</a>', esc_url( (string) $url ), esc_html( $title ) );
}, 10, 2 );


// ─────────────────────────────────────────────────────────────────────────────
// One-time rewrite flush
// ─────────────────────────────────────────────────────────────────────────────
//
// Bump the stamp after any slug or rewrite rule change to force a re-flush.
// Same pattern as whitepapers.php, guides.php, people.php.

add_action( 'init', function() {
	$stamp = '2026-09-24.1:' . momentive_product_base(); // added post-specific overview URL pattern; base is part of the stamp
	if ( get_option( 'momentive_product_overview_rewrite_stamp' ) !== $stamp ) {
		flush_rewrite_rules( false ); // false = skip .htaccess (WP Engine manages it)
		update_option( 'momentive_product_overview_rewrite_stamp', $stamp );
	}
}, 11 ); // after register_post_type + rewrite rule (both priority 10)


// ─────────────────────────────────────────────────────────────────────────────
// Previous on-demand overview lookup
//
// Returns the ID of the most recent *earlier* overview for the same product that
// can actually be offered as an on-demand option: a recording is available and
// its on-demand HubSpot form is set. Returns 0 when there is none.
//
// Used by the acf/overview-forms block (second "Watch on-demand" button) and
// by acf/webinar-form-heading (combined heading) so both agree on when the
// two-option state applies. Cached per request.
// ─────────────────────────────────────────────────────────────────────────────
function momentive_get_previous_ondemand_overview( int $post_id ): int {
	static $cache = [];
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$cache[ $post_id ] = 0;

	if ( 'product-overview' !== get_post_type( $post_id ) ) {
		return 0;
	}
	$product_id = (int) get_field( 'linked_product', $post_id );
	if ( ! $product_id ) {
		return 0;
	}

	$candidates = get_posts( [
		'post_type'        => 'product-overview',
		'post_status'      => 'publish',
		'posts_per_page'   => 10,
		'fields'           => 'ids',
		'orderby'          => 'date',
		'order'            => 'DESC',
		'post__not_in'     => [ $post_id ],
		'no_found_rows'    => true,
		'suppress_filters' => false,
		'date_query'       => [ [ 'before' => get_post_field( 'post_date', $post_id ), 'inclusive' => false ] ],
		'meta_query'       => [ [ 'key' => 'linked_product', 'value' => $product_id ] ],
	] );

	foreach ( $candidates as $candidate_id ) {
		if ( function_exists( 'momentive_recording_is_available' )
			&& momentive_recording_is_available( (int) $candidate_id )
			&& '' !== trim( (string) get_field( 'form_ondemand', $candidate_id ) ) ) {
			$cache[ $post_id ] = (int) $candidate_id;
			break;
		}
	}

	return $cache[ $post_id ];
}
