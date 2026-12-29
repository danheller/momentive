<?php

/**
 * Custom Post Type: Comparisons (competitor "alternatives" hubs + "vs" pages)
 *
 * Two modes, chosen by momentive_comparisons_use_products()
 * ─────────────────────────────────────────────────────────────────────────────
 * PRODUCTS mode (the `products` feature is on — Momentive, MIP):
 *   /products/{product}/alternatives/      one hub per product
 *   /products/{product}/vs-{competitor}/   one page per competitor
 *   Each post is linked to a Product (linked_product). URLs, title, slug and the
 *   page tint all derive from that product. Described below.
 *
 * STANDALONE mode (no Products CPT — a single-product site):
 *   /{base}/alternatives/                  the hub (base defaults to "comparisons";
 *   /{base}/vs-{competitor}/               profile key comparisons.base overrides it)
 *   Plain CPT: native rewrite, no custom rules, no linked product, no tint. The
 *   title uses the site brand ("GiveSmart vs. Golden", "GiveSmart Alternatives",
 *   from momentive_brand('short_name')). The post_name is just "alternatives" or
 *   "vs-{competitor}".
 *   Force a mode with the `momentive_comparisons_use_products` filter.
 *
 * Why a CPT and not product child pages: a comparison isn't a facet of the
 * product. It has its own template and fields, there can be many per product,
 * and keeping them out of `product` keeps every product query, the Products
 * archive and the admin Products list free of rows that aren't products.
 *
 * Title and slug are DERIVED, not typed
 * ─────────────────────────────────────────────────────────────────────────────
 * The CPT has no title field (`title` support is off). On every save
 * (acf/save_post, priority 20 — after ACF has stored the fields) the title and
 * the internal post_name are generated from page_kind + competitor_name (+
 * linked_product in products mode):
 *
 *   products   versus  "{Product} vs. {Competitor}"  {product}-vs-{competitor}
 *              hub     "{Product} Alternatives"      {product}-alternatives
 *   standalone versus  "{Brand} vs. {Competitor}"    vs-{competitor}
 *              hub     "{Brand} Alternatives"        alternatives
 *
 * In products mode the internal post_name is unique per product by
 * construction, so two products can each have a "vs-golden" page. The public
 * URL is only a mask:
 *   1. add_rewrite_rule maps /products/{p}/vs-{c}/ to name={p}-vs-{c} (a plain
 *      native singular query — no parse_query surgery like product-overviews
 *      needs) and /products/{p}/alternatives/ to name={p}-alternatives.
 *   2. post_type_link builds those same URLs from the linked product's *current*
 *      slug and the stored competitor slug.
 * If a product is renamed or its slug changes, a post_updated hook re-syncs
 * every linked comparison. The OLD public URLs then 404 — add redirects.
 *
 * Only one hub per product (or per site, in standalone mode) is meaningful. A
 * duplicate collides on post_name and is flagged with an admin notice.
 *
 * Page color (products mode): comparison pages borrow their linked product's
 * --page-accent-color / --page-icon-color, same as the product's own page
 * (momentive_get_product_colors(), inc/products.php). The shared "Single Posts"
 * block in momentive.scss lists body.single-comparison.
 *
 * Breadcrumbs: Home > Products > {Product} > Alternatives (hub) or
 * "{Product} vs. {Competitor}" (versus); in standalone mode versus pages show
 * Home > {hub} > page. Hooked into the breadcrumbs block via two filters and
 * mirrored into Yoast's breadcrumb schema.
 *
 * Hub contents are written (intro copy, CTA) in the hub's own post content; the
 * list of competitors is automatic — see momentive_get_comparisons().
 */


// ─────────────────────────────────────────────────────────────────────────────
// Mode
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Whether comparisons are linked to Product posts (URLs nested under
 * /products/{product}/) or stand alone. Follows the `products` feature; a
 * profile can't switch it separately, but the filter can.
 */
function momentive_comparisons_use_products(): bool {
	static $use = null;
	if ( null === $use ) {
		$use = (bool) apply_filters(
			'momentive_comparisons_use_products',
			momentive_feature_enabled( 'products' )
		);
	}
	return $use;
}

/** Standalone-mode URL base: profile `comparisons.base`, default "comparisons". */
function momentive_comparisons_base(): string {
	$cfg  = momentive_site_config_value( 'comparisons', [] );
	$base = is_array( $cfg ) ? trim( (string) ( $cfg['base'] ?? '' ), '/ ' ) : '';
	return $base !== '' ? sanitize_title( $base ) : 'comparisons';
}


// ─────────────────────────────────────────────────────────────────────────────
// Post type registration
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'init', 'momentive_comparisons_setup' );

function momentive_comparisons_setup(): void {

	$labels = [
		'name'               => _x( 'Comparisons', 'Post type general name', 'momentive' ),
		'singular_name'      => _x( 'Comparison', 'Post type singular name', 'momentive' ),
		'menu_name'          => _x( 'Comparisons', 'Admin Menu text', 'momentive' ),
		'name_admin_bar'     => _x( 'Comparison', 'Add New on Toolbar', 'momentive' ),
		'add_new'            => __( 'Add New', 'momentive' ),
		'add_new_item'       => __( 'Add New Comparison', 'momentive' ),
		'new_item'           => __( 'New Comparison', 'momentive' ),
		'edit_item'          => __( 'Edit Comparison', 'momentive' ),
		'view_item'          => __( 'View Comparison', 'momentive' ),
		'all_items'          => __( 'All Comparisons', 'momentive' ),
		'search_items'       => __( 'Search Comparisons', 'momentive' ),
		'not_found'          => __( 'No comparisons found.', 'momentive' ),
		'not_found_in_trash' => __( 'No comparisons found in Trash.', 'momentive' ),
	];

	$use_products = momentive_comparisons_use_products();

	$args = [
		'labels'             => $labels,
		'public'             => true,
		'hierarchical'       => false,
		'show_in_rest'       => true,
		// No 'title': it is generated (momentive_comparison_sync_identity()). The
		// post-title block and the admin list still read the stored post_title.
		'supports'           => [ 'editor', 'excerpt', 'thumbnail', 'revisions' ],
		'has_archive'        => false,
		'publicly_queryable' => true,
		'show_in_nav_menus'  => false,
		'capability_type'    => 'post',
	];

	if ( $use_products ) {
		$args['show_in_menu'] = 'edit.php?post_type=product'; // nested under Products
		// Fallback only (unlinked drafts). Linked posts get the derived URL below.
		$args['rewrite'] = [ 'slug' => 'comparisons', 'with_front' => false ];
	} else {
		$args['show_in_menu']  = true;
		$args['menu_icon']     = 'dashicons-columns';
		$args['menu_position'] = 26;
		$args['rewrite']       = [ 'slug' => momentive_comparisons_base(), 'with_front' => false ];
	}

	register_post_type( 'comparison', $args );
}


// ─────────────────────────────────────────────────────────────────────────────
// Derived permalink (products mode): /{product base}/{product}/alternatives/ and
// /vs-{competitor}/
// ─────────────────────────────────────────────────────────────────────────────

// 'top' so these win over the hierarchical product rule (products/(.+?)/?).
add_action( 'init', function(): void {
	if ( ! momentive_comparisons_use_products() ) {
		return;
	}
	$base = preg_quote( momentive_product_base(), '#' ); // profile key product_base
	add_rewrite_rule(
		'^' . $base . '/([^/]+)/vs-([^/]+)/?$',
		'index.php?post_type=comparison&name=$matches[1]-vs-$matches[2]',
		'top'
	);
	add_rewrite_rule(
		'^' . $base . '/([^/]+)/alternatives/?$',
		'index.php?post_type=comparison&name=$matches[1]-alternatives',
		'top'
	);
}, 10 );

add_filter( 'post_type_link', function ( string $link, WP_Post $post ): string {
	if ( 'comparison' !== $post->post_type || ! momentive_comparisons_use_products() ) {
		return $link;
	}

	$product_id = (int) get_post_meta( $post->ID, 'linked_product', true );
	$product    = $product_id ? get_post_field( 'post_name', $product_id ) : '';
	if ( ! $product ) {
		return $link; // unlinked draft: keep the /comparisons/{slug}/ fallback
	}

	if ( 'hub' === ( get_post_meta( $post->ID, 'page_kind', true ) ?: 'versus' ) ) {
		return home_url( user_trailingslashit( momentive_product_base() . '/' . $product . '/alternatives' ) );
	}

	$competitor = (string) get_post_meta( $post->ID, '_comparison_competitor_slug', true );
	if ( '' === $competitor ) {
		return $link;
	}
	return home_url( user_trailingslashit( momentive_product_base() . '/' . $product . '/vs-' . $competitor ) );
}, 10, 2 );

// One-time rewrite flush. Bump the stamp after any rule change (same pattern as
// product-overviews.php, guides.php, people.php). The mode and base are part of
// the stamp so switching either re-flushes.
add_action( 'init', function(): void {
	$stamp = '2026-12-18.1:' . ( momentive_comparisons_use_products() ? 'products:' . momentive_product_base() : 'standalone:' . momentive_comparisons_base() );
	if ( get_option( 'momentive_comparison_rewrite_stamp' ) !== $stamp ) {
		flush_rewrite_rules( false ); // false = skip .htaccess (WP Engine manages it)
		update_option( 'momentive_comparison_rewrite_stamp', $stamp );
	}
}, 11 ); // after register_post_type + add_rewrite_rule (both priority 10)


// ─────────────────────────────────────────────────────────────────────────────
// Derived title + internal slug
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Regenerate a comparison's post_title and post_name from its fields. Safe to
 * call repeatedly: it writes only when something actually differs.
 */
function momentive_comparison_sync_identity( int $post_id ): void {
	static $busy = false;
	if ( $busy ) {
		return;
	}

	$post = get_post( $post_id );
	if ( ! $post || 'comparison' !== $post->post_type || in_array( $post->post_status, [ 'trash', 'auto-draft' ], true ) ) {
		return;
	}

	$use_products = momentive_comparisons_use_products();
	$product      = null;
	if ( $use_products ) {
		$product_id = (int) get_field( 'linked_product', $post_id );
		$product    = $product_id ? get_post( $product_id ) : null;
		if ( ! $product || 'product' !== $product->post_type ) {
			return;
		}
		$subject = $product->post_title;
		$prefix  = $product->post_name . '-';
	} else {
		$subject = (string) momentive_brand( 'short_name', get_bloginfo( 'name' ) );
		$prefix  = '';
	}

	$kind       = get_field( 'page_kind', $post_id ) ?: 'versus';
	$competitor = trim( (string) get_field( 'competitor_name', $post_id ) );
	$comp_slug  = '';

	if ( 'hub' === $kind ) {
		/* translators: %s: product or brand name */
		$title = sprintf( __( '%s Alternatives', 'momentive' ), $subject );
		$name  = $prefix . 'alternatives';
	} else {
		$comp_slug = sanitize_title( $competitor );
		if ( '' === $comp_slug ) {
			return; // competitor_name is required for versus pages; nothing to derive yet
		}
		/* translators: 1: our product/brand name, 2: competitor name */
		$title = sprintf( __( '%1$s vs. %2$s', 'momentive' ), $subject, $competitor );
		$name  = $prefix . 'vs-' . $comp_slug;
	}

	$title = (string) apply_filters( 'momentive_comparison_title', $title, $product, $competitor, $kind );

	update_post_meta( $post_id, '_comparison_competitor_slug', $comp_slug );

	if ( $post->post_title !== $title || $post->post_name !== $name ) {
		$busy = true;
		wp_update_post( wp_slash( [
			'ID'         => $post_id,
			'post_title' => $title,
			'post_name'  => $name,
		] ) );
		$busy = false;
	}

	// Collision check. On publish WP appends -2 to a duplicate post_name, which
	// makes the page unreachable at its public URL; drafts aren't made unique
	// at all. Either way, tell the editor rather than leaving a dead page.
	$clash = get_posts( [
		'post_type'        => 'comparison',
		'name'             => $name,
		'post_status'      => [ 'publish', 'draft', 'pending', 'future', 'private' ],
		'exclude'          => [ $post_id ],
		'fields'           => 'ids',
		'posts_per_page'   => 1,
		'no_found_rows'    => true,
		'suppress_filters' => true,
	] );
	if ( $clash || get_post_field( 'post_name', $post_id ) !== $name ) {
		update_post_meta( $post_id, '_comparison_conflict', 1 );
	} else {
		delete_post_meta( $post_id, '_comparison_conflict' );
	}
}

add_action( 'acf/save_post', function ( $post_id ): void {
	if ( ! is_numeric( $post_id ) || 'comparison' !== get_post_type( (int) $post_id ) ) {
		return;
	}
	if ( wp_is_post_revision( (int) $post_id ) || wp_is_post_autosave( (int) $post_id ) ) {
		return;
	}
	momentive_comparison_sync_identity( (int) $post_id );
}, 20 );

// A renamed product (title) or re-slugged product changes every linked
// comparison's derived title/post_name — re-sync them. (Products mode only.)
add_action( 'post_updated', function ( int $product_id, WP_Post $after, WP_Post $before ): void {
	if ( 'product' !== $after->post_type || ! momentive_comparisons_use_products() ) {
		return;
	}
	if ( $after->post_title === $before->post_title && $after->post_name === $before->post_name ) {
		return;
	}
	foreach ( momentive_get_comparison_ids( 'any', $product_id ) as $id ) {
		momentive_comparison_sync_identity( $id );
	}
}, 10, 3 );

// Standalone mode has no linked product: hide the field (an unrendered field is
// skipped by ACF's required-validation, so it can't block saving).
add_filter( 'acf/prepare_field/name=linked_product', function ( $field ) {
	return momentive_comparisons_use_products() ? $field : false;
} );


// ─────────────────────────────────────────────────────────────────────────────
// Page color (products mode): borrow the linked product's tint
// ─────────────────────────────────────────────────────────────────────────────
//
// Same custom properties the single-product page injects (inc/products.php), so
// anything keyed to --page-accent-color / --page-icon-color works unchanged.
// The SCSS that derives the tinted backgrounds from it is in momentive.scss
// "7.5 - Single Posts" (body.single-comparison).

add_action( 'wp_head', function (): void {
	if ( ! is_singular( 'comparison' ) || ! momentive_comparisons_use_products() ) {
		return;
	}
	$product_id = (int) get_post_meta( get_queried_object_id(), 'linked_product', true );
	if ( ! $product_id || ! function_exists( 'momentive_get_product_colors' ) ) {
		return;
	}

	$colors = momentive_get_product_colors( $product_id );
	$props  = '';
	if ( $colors['accent'] ) $props .= '--page-accent-color: ' . esc_attr( $colors['accent'] ) . '; ';
	if ( $colors['icon'] )   $props .= '--page-icon-color: '   . esc_attr( $colors['icon'] )   . '; ';

	if ( $props ) {
		echo '<style>body { ' . $props . '}</style>';
	}
} );


// ─────────────────────────────────────────────────────────────────────────────
// Query helpers (hub list, product pages)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * IDs of comparisons, optionally limited to one product.
 *
 * @param string $kind       'versus' | 'hub' | 'any'
 * @param int    $product_id 0 = no product filter (always the case in standalone mode)
 * @return int[]
 */
function momentive_get_comparison_ids( string $kind = 'versus', int $product_id = 0, bool $published_only = false ): array {
	$meta = [];
	if ( $product_id ) {
		$meta[] = [ 'key' => 'linked_product', 'value' => $product_id ];
	}
	if ( 'hub' === $kind ) {
		$meta[] = [ 'key' => 'page_kind', 'value' => 'hub' ];
	} elseif ( 'versus' === $kind ) {
		$meta[] = [ 'relation' => 'OR',
			[ 'key' => 'page_kind', 'value' => 'versus' ],
			[ 'key' => 'page_kind', 'compare' => 'NOT EXISTS' ] ];
	}

	return array_map( 'intval', get_posts( [
		'post_type'        => 'comparison',
		'post_status'      => $published_only ? 'publish' : [ 'publish', 'draft', 'pending', 'future', 'private' ],
		'posts_per_page'   => -1,
		'fields'           => 'ids',
		'orderby'          => 'title',
		'order'            => 'ASC',
		'no_found_rows'    => true,
		'suppress_filters' => false,
		'meta_query'       => $meta ?: [],
	] ) );
}

/**
 * Published "vs" pages, A–Z — what a hub's competitor list shows. Pass the
 * product ID in products mode; standalone sites pass nothing.
 */
function momentive_get_comparisons( int $product_id = 0 ): array {
	return momentive_get_comparison_ids( 'versus', $product_id, true );
}

/** Permalink of the published hub (for a product, in products mode), or ''. */
function momentive_get_comparison_hub_url( int $product_id = 0 ): string {
	$ids = momentive_get_comparison_ids( 'hub', $product_id, true );
	return $ids ? (string) get_permalink( $ids[0] ) : '';
}


// ─────────────────────────────────────────────────────────────────────────────
// Hub competitor grid (Query Loop)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * The hub's competitor grid is a native Query Loop (post-title, post-excerpt)
 * plus the momentive/competitor-logo field block. Add the class
 * 'comparison-card-query' to the INNER Post Template block (not the outer Query
 * block — see CLAUDE.md "Query filters") and this filter swaps the query for
 * momentive_get_comparisons(): published "vs" pages, A–Z, for the product of
 * the page being viewed. Pagination is off: the list is bounded.
 *
 * Which product: a hub (or any comparison) uses its linked_product; a product
 * page uses itself. Standalone mode, or no product found, lists every vs page.
 * Front end only — the editor preview is not filtered (same as product-card-query).
 */
add_filter( 'query_loop_block_query_vars', function ( array $query, WP_Block $block ): array {
	$class = $block->parsed_block['attrs']['className'] ?? '';
	if ( ! str_contains( $class, 'comparison-card-query' ) ) {
		return $query;
	}

	$product_id = 0;
	if ( momentive_comparisons_use_products() ) {
		$current = get_queried_object_id();
		$type    = $current ? get_post_type( $current ) : '';
		if ( 'comparison' === $type ) {
			$linked     = get_field( 'linked_product', $current );
			$product_id = is_object( $linked ) ? (int) $linked->ID : (int) ( is_array( $linked ) ? ( $linked['ID'] ?? 0 ) : $linked );
		} elseif ( 'product' === $type ) {
			$product_id = (int) $current;
		}
	}

	$ids = momentive_get_comparisons( $product_id );

	$query['post_type']      = 'comparison';
	$query['post__in']       = $ids ?: [ 0 ]; // [0] = match nothing, not everything
	$query['orderby']        = 'post__in';
	$query['posts_per_page'] = max( 1, count( $ids ) );
	$query['paged']          = 1;
	$query['offset']         = 0;
	unset( $query['tax_query'], $query['meta_query'], $query['s'], $query['post__not_in'] );

	return $query;
}, 10, 2 );


// ─────────────────────────────────────────────────────────────────────────────
// Breadcrumbs
// ─────────────────────────────────────────────────────────────────────────────

/**
 * The trail above the current page, as [ [ 'label' =>, 'url' => ], … ] (Home is
 * added by the caller).
 *   products:   Products > {Product (and its parent products)}
 *   standalone: the hub, for versus pages when a published hub exists
 */
function momentive_comparison_breadcrumb_trail( WP_Post $post ): array {
	$trail = [];

	if ( momentive_comparisons_use_products() ) {
		$product_id = (int) get_post_meta( $post->ID, 'linked_product', true );
		if ( ! $product_id || ! get_post( $product_id ) ) {
			return $trail;
		}
		if ( post_type_exists( 'product' ) && ( $archive = get_post_type_archive_link( 'product' ) ) ) {
			$trail[] = [ 'label' => get_post_type_object( 'product' )->labels->name, 'url' => $archive ];
		}
		foreach ( array_reverse( get_post_ancestors( $product_id ) ) as $ancestor_id ) {
			$trail[] = [ 'label' => momentive_breadcrumb_label( $ancestor_id ), 'url' => get_permalink( $ancestor_id ) ];
		}
		$trail[] = [
			'label' => momentive_breadcrumb_label( $product_id ),
			// Alias-only products redirect to their Solution; link there directly.
			'url'   => function_exists( 'momentive_get_product_link' ) ? momentive_get_product_link( $product_id ) : get_permalink( $product_id ),
		];
		return $trail;
	}

	if ( 'hub' !== ( get_post_meta( $post->ID, 'page_kind', true ) ?: 'versus' ) ) {
		$hub = momentive_get_comparison_ids( 'hub', 0, true );
		if ( $hub ) {
			$trail[] = [ 'label' => __( 'Alternatives', 'momentive' ), 'url' => get_permalink( $hub[0] ) ];
		}
	}
	return $trail;
}

// Visible breadcrumb block (blocks/breadcrumbs/block.php).
add_filter( 'momentive_breadcrumb_ancestors', function ( array $crumbs, WP_Post $post ): array {
	return 'comparison' === $post->post_type
		? array_merge( $crumbs, momentive_comparison_breadcrumb_trail( $post ) )
		: $crumbs;
}, 10, 2 );

// The hub's own crumb reads "Alternatives" (the product crumb just before it
// already names the product); versus pages keep the full "{Product} vs. {Competitor}".
add_filter( 'momentive_breadcrumb_current_label', function ( string $label, WP_Post $post ): string {
	if ( 'comparison' === $post->post_type && 'hub' === ( get_post_meta( $post->ID, 'page_kind', true ) ?: 'versus' ) ) {
		return __( 'Alternatives', 'momentive' );
	}
	return $label;
}, 10, 2 );

// Yoast's BreadcrumbList schema is built from its own trail, which for this CPT
// would be Home > {current}. Keep it identical to the visible breadcrumbs.
add_filter( 'wpseo_breadcrumb_links', function ( array $links ): array {
	if ( ! is_singular( 'comparison' ) ) {
		return $links;
	}
	$post  = get_queried_object();
	$trail = [ [ 'url' => home_url( '/' ), 'text' => __( 'Home', 'momentive' ) ] ];
	foreach ( momentive_comparison_breadcrumb_trail( $post ) as $crumb ) {
		$trail[] = [ 'url' => $crumb['url'], 'text' => $crumb['label'] ];
	}
	$label = apply_filters( 'momentive_breadcrumb_current_label', momentive_breadcrumb_label( $post->ID ), $post );
	$trail[] = [ 'url' => get_permalink( $post ), 'text' => $label, 'id' => $post->ID ];
	return $trail;
} );


// ─────────────────────────────────────────────────────────────────────────────
// Admin: conflict notice, list columns
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'admin_notices', function (): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'comparison' !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}
	$post_id = (int) ( $_GET['post'] ?? 0 );
	if ( ! $post_id || ! get_post_meta( $post_id, '_comparison_conflict', true ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p><strong>'
		. esc_html__( 'Duplicate comparison.', 'momentive' ) . '</strong> '
		. esc_html__( 'Another comparison already exists for this competitor (or a hub already exists). This page will not be reachable at its public URL. Edit or trash the duplicate.', 'momentive' )
		. '</p></div>';
} );

add_filter( 'manage_comparison_posts_columns', function ( array $columns ): array {
	$new = [];
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			if ( momentive_comparisons_use_products() ) {
				$new['comparison_product'] = __( 'Product', 'momentive' );
			}
			$new['comparison_kind'] = __( 'Type', 'momentive' );
		}
	}
	return $new;
} );

add_action( 'manage_comparison_posts_custom_column', function ( string $column, int $post_id ): void {
	if ( 'comparison_product' === $column ) {
		$product_id = (int) get_post_meta( $post_id, 'linked_product', true );
		if ( ! $product_id ) {
			echo '<span style="color:#787c82;">—</span>';
			return;
		}
		printf( '<a href="%s">%s</a>', esc_url( (string) get_edit_post_link( $product_id ) ), esc_html( get_the_title( $product_id ) ) );
	} elseif ( 'comparison_kind' === $column ) {
		echo 'hub' === ( get_post_meta( $post_id, 'page_kind', true ) ?: 'versus' )
			? esc_html__( 'Hub', 'momentive' )
			: esc_html__( 'Versus', 'momentive' );
	}
}, 10, 2 );
