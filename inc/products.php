<?php

/**
 * Custom Post Type: Products
 *
 * Mirrors the Solutions CPT setup where appropriate, with these differences:
 *   - Hierarchical (parent/child, e.g. a feature page under a product;
 *     URLs nest as /products/{parent}/{child}/). Child products are kept
 *     OUT of product lists (marquee, tabs, card Query Loops) — see the
 *     post_parent = 0 constraints below.
 *   - URL slug: /products/
 *   - Categories shared with Solutions (children of the "Solutions" category)
 *   - Product Type taxonomy: "Active Product" / "Orphan Product"
 *   - ACF fields: accent_color, product_icon (parallel to solution equivalents)
 */


// ---------------------------------------------------------------------------
// Post type
// ---------------------------------------------------------------------------

add_action( 'init', 'momentive_products_setup' );

// One-time rewrite flush whenever the URL base (or archive on/off) changes, so
// switching a profile's `product_base` never needs a manual Permalinks re-save.
// Runs after every CPT and rewrite rule is registered (priority 10).
add_action( 'init', function (): void {
	$stamp = momentive_product_base() . ( momentive_product_has_archive() ? ':archive' : ':no-archive' );
	if ( get_option( 'momentive_product_base_stamp' ) !== $stamp ) {
		flush_rewrite_rules( false ); // false = skip .htaccess (WP Engine manages it)
		update_option( 'momentive_product_base_stamp', $stamp, false );
	}
}, 99 );

function momentive_products_setup(): void {

	$labels = [
		'name'               => _x( 'Products', 'Post type general name', 'momentive' ),
		'singular_name'      => _x( 'Product', 'Post type singular name', 'momentive' ),
		'menu_name'          => _x( 'Products', 'Admin Menu text', 'momentive' ),
		'name_admin_bar'     => _x( 'Product', 'Add New on Toolbar', 'momentive' ),
		'add_new'            => __( 'Add New', 'momentive' ),
		'add_new_item'       => __( 'Add New Product', 'momentive' ),
		'new_item'           => __( 'New Product', 'momentive' ),
		'edit_item'          => __( 'Edit Product', 'momentive' ),
		'view_item'          => __( 'View Product', 'momentive' ),
		'all_items'          => __( 'All Products', 'momentive' ),
		'search_items'       => __( 'Search Products', 'momentive' ),
		'not_found'          => __( 'No products found.', 'momentive' ),
		'not_found_in_trash' => __( 'No products found in Trash.', 'momentive' ),
	];

	$args = [
		'labels'             => $labels,
		'public'             => true,
		'hierarchical'       => true,   // Parent/child (feature pages, future sub-products).
		'menu_icon'          => 'dashicons-screenoptions',
		'menu_position'      => 30,
		'show_in_rest'       => true,
		'supports'           => [
			'title',
			'editor',
			'excerpt',
			'thumbnail',
			'revisions',
			'page-attributes', // Parent dropdown + menu order.
		],
		'rewrite'            => [
			'slug'       => momentive_product_base(),
			'with_front' => false,
		],
		'has_archive'        => momentive_product_has_archive() ? momentive_product_base() : false,
		'show_in_nav_menus'  => true,
		'publicly_queryable' => true,
		'capability_type'    => 'post',
		'taxonomies'         => [ 'category', 'product_type' ],
		'template'           => [],   // Populated later once pages are built out.
		'template_lock'      => false,
	];

	register_post_type( 'product', $args );


	// ── Product Type taxonomy ──────────────────────────────────────────────
	//
	// Two terms mirror the old site's "product-type" taxonomy:
	//   Active Product  (nicename: active-product)
	//   Orphan Product (nicename: orphan-product)
	//
	// "Orphan" reflects products that exist but aren't actively marketed —
	// useful for filtering them out of front-end queries (e.g. the marquee)
	// while keeping their posts available for search and direct links.

	$type_labels = [
		'name'              => _x( 'Product Types', 'taxonomy general name', 'momentive' ),
		'singular_name'     => _x( 'Product Type', 'taxonomy singular name', 'momentive' ),
		'all_items'         => __( 'All Types', 'momentive' ),
		'edit_item'         => __( 'Edit Type', 'momentive' ),
		'add_new_item'      => __( 'Add New Type', 'momentive' ),
		'new_item_name'     => __( 'New Type Name', 'momentive' ),
		'menu_name'         => __( 'Product Types', 'momentive' ),
	];

	register_taxonomy( 'product_type', [ 'product' ], [
		'labels'            => $type_labels,
		'hierarchical'      => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'publicly_queryable' => false,  // No front-end archive needed.
		'public'            => false,
		'rewrite'           => false,
	] );


	// ── Seed Product Type terms if they don't exist yet ───────────────────
	// Runs on every init but wp_insert_term() is a no-op when the term
	// already exists, so this is safe to leave in permanently.

	if ( ! term_exists( 'Active Product', 'product_type' ) ) {
		wp_insert_term( 'Active Product', 'product_type', [ 'slug' => 'active-product' ] );
	}
	if ( ! term_exists( 'Orphan Product', 'product_type' ) ) {
		wp_insert_term( 'Orphan Product', 'product_type', [ 'slug' => 'orphan-product' ] );
	}
}


// ---------------------------------------------------------------------------
// Shared solution categories — scoped to children of "Solutions"
// ---------------------------------------------------------------------------
//
// Products and testimonials both use children of the built-in "Solutions"
// category. This filter restricts the category metabox / block panel on
// product posts to only show those children, keeping the UI uncluttered.

add_filter( 'acf/fields/taxonomy/query/name=product_category', 'momentive_scope_category_picker_args' );

// hide the default category panel

add_action( 'enqueue_block_editor_assets', function() {
	if ( get_post_type() !== 'product' ) return;

	wp_add_inline_script( 'wp-blocks', "
		wp.domReady( function() {
			wp.data.dispatch( 'core/edit-post' )
				.removeEditorPanel( 'taxonomy-panel-category' );
		} );
	" );
} );


// ---------------------------------------------------------------------------
// Accent color — product singular pages
// ---------------------------------------------------------------------------
//
// Injects --page-accent-color as a root-level custom property on single product pages,
// making it available to any block on the page without inline styles on every
// individual element. Parallels the Solutions equivalent in solutions.php.

/**
 * Resolve a product's two page colors: [ 'accent' => hero tint (tint_color),
 * 'icon' => icon/brand color (accent_color) ]. Child products fall back to
 * their parent's values when their own are empty. Shared by the single-product
 * wp_head injection below and by comparison pages (inc/comparisons.php), which
 * borrow their linked product's colors.
 *
 * Note: Product accent colors are divided into a tinted color used in the hero
 * background (tint_color) and a color used for the product icon (accent_color).
 * It might be worth renaming these later.
 *
 * @return array{accent: string, icon: string}
 */
function momentive_get_product_colors( int $product_id ): array {
	$accent = (string) get_field( 'tint_color', $product_id );
	$icon   = (string) get_field( 'accent_color', $product_id );

	$parent_id = wp_get_post_parent_id( $product_id );
	if ( $parent_id ) {
		$accent = $accent ?: (string) get_field( 'tint_color', $parent_id );
		$icon   = $icon   ?: (string) get_field( 'accent_color', $parent_id );
	}

	return [ 'accent' => $accent, 'icon' => $icon ];
}

add_action( 'wp_head', function() {
	if ( ! is_singular( 'product' ) ) return;

	$colors = momentive_get_product_colors( (int) get_the_ID() );

	$props = '';
	if ( $colors['accent'] ) $props .= '--page-accent-color: ' . esc_attr( $colors['accent'] ) . '; ';
	if ( $colors['icon'] )   $props .= '--page-icon-color: '   . esc_attr( $colors['icon'] )   . '; ';

	if ( $props ) {
		echo '<style>body { ' . $props . '}</style>';
	}
} );

// ---------------------------------------------------------------------------
// ACF: product_icon field — icon picker population + preview
// ---------------------------------------------------------------------------

add_action( 'acf/render_field/name=product_icon', function( array $field ): void {
	$slug = $field['value'];
	// Ignore legacy attachment IDs that may have been imported.
	if ( ! $slug || is_numeric( $slug ) ) return;

	echo '<div style="margin-top:8px; width:48px; height:48px;">';
	momentive_output_svg_symbols( [ $slug ] );
	echo '<svg style="width:100%;height:100%;"><use href="#icon-' . esc_attr( $slug ) . '"></use></svg>';
	echo '</div>';
} );

add_filter( 'acf/load_field/name=product_icon', function( array $field ): array {
	// Guard: only populate for product posts so we don't interfere with any
	// other post type that might happen to have a field named product_icon.
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && $screen->post_type !== 'product' ) {
		return $field;
	}

	$field['choices'] = array_merge(
		[ '' => '— None —' ],
		momentive_get_available_icons()
	);
	return $field;
} );


// ---------------------------------------------------------------------------
// Admin column: show Product Type badge in the posts list
// ---------------------------------------------------------------------------

add_filter( 'manage_product_posts_columns', function( array $columns ): array {
	unset( $columns['taxonomy-product_type'] ); // remove WP's auto column
	$new = [];
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( $key === 'title' ) {
			$new['product_type'] = __( 'Type', 'momentive' );
			$new['accent_color'] = __( 'Brand Color', 'momentive' );
			$new['tint_color']   = __( 'Tint Color', 'momentive' );
		}
	}
	return $new;
} );

add_action( 'manage_product_posts_custom_column', function( string $column, int $post_id ): void {
	if ( $column === 'product_type' ) {
		$terms = get_the_terms( $post_id, 'product_type' );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			echo '<span style="color:#999">—</span>';
			return;
		}

		foreach ( $terms as $term ) {
			$color = $term->slug === 'active-product' ? '#00a32a' : '#787c82';
			printf(
				'<span style="display:inline-block;padding:2px 8px;border-radius:3px;font-size:11px;font-weight:600;background:%s;color:#fff;">%s</span>',
				esc_attr( $color ),
				esc_html( $term->name )
			);
		}
		return;
	}

	if ( $column === 'accent_color' || $column === 'tint_color' ) {
		$color = get_field( $column, $post_id );
		if ( ! $color ) {
			echo '<span style="color:#999">—</span>';
			return;
		}

		printf(
			'<span style="display:inline-flex;align-items:center;gap:6px;">
				<span style="display:inline-block;width:16px;height:16px;border-radius:3px;border:1px solid rgba(0,0,0,0.15);background:%s;"></span>
				<code>%s</code>
			</span>',
			esc_attr( $color ),
			esc_html( $color )
		);
	}
}, 10, 2 );


// ---------------------------------------------------------------------------
// Product Marquee: only query Active Products
// ---------------------------------------------------------------------------
//
// The product-marquee render callback uses get_posts() with post_type=product.
// This filter adds a product_type term constraint to that query so Orphan
// products are excluded from the scrolling marquee automatically.
//
// The filter is keyed to the 'product-marquee' query context set by the block.
// If you ever need an unfiltered product list elsewhere, use a different
// 'suppress_filters' => true query or a different post_type context.

add_filter( 'momentive_product_marquee_query_args', function( array $args ): array {
	$args['post_parent'] = 0; // top-level products only; child pages aren't marquee tiles.
	$args['tax_query'] = [
		[
			'taxonomy' => 'product_type',
			'field'    => 'slug',
			'terms'    => 'active-product',
		],
	];
	return $args;
} );


// ---------------------------------------------------------------------------
// Product Card block: exclude Orphan products from Query Loop
// ---------------------------------------------------------------------------
//
// The acf/product-card block is used inside a native Query Loop block.
// To trigger this filter, add the class 'product-card-query' to the INNER
// Post Template block (not the outer Query block) via its Advanced panel.
// Applying the class to the outer Query block silently no-ops the filter —
// this is a documented WP gotcha; see CLAUDE.md "Query filters".

add_filter( 'query_loop_block_query_vars', function ( array $query, WP_Block $block ): array {
	$class = $block->parsed_block['attrs']['className'] ?? '';
	if ( ! str_contains( $class, 'product-card-query' ) ) {
		return $query;
	}

	// Top-level products only; child pages (features, sub-products) are
	// reached from their parent, not listed alongside it.
	$query['post_parent'] = 0;

	$existing = $query['tax_query'] ?? [];
	$query['tax_query'] = array_merge(
		[ 'relation' => 'AND' ],
		$existing,
		[
			[
				'taxonomy' => 'product_type',
				'field'    => 'slug',
				'terms'    => [ 'orphan-product', 'unlisted' ],
				'operator' => 'NOT IN',
			],
		]
	);
	return $query;
}, 10, 2 );

// ---------------------------------------------------------------------------
// Post Template "View all" card
// ---------------------------------------------------------------------------
//
// core/post-template only repeats its inner blocks per post, so a static
// trailing card can't be added in the editor. Opt in by adding the class
// 'has-view-all' to the INNER Post Template block (same block as
// 'product-card-query'). The link goes to the queried post type's archive.
// Front end only; the editor preview doesn't show it.

add_filter( 'render_block_core/post-template', function ( string $html, array $block, WP_Block $instance ): string {
	$class = $block['attrs']['className'] ?? '';
	if ( ! str_contains( $class, 'has-view-all' ) || ! str_contains( $html, '<li' ) ) {
		return $html; // opt-in only; nothing extra for an empty loop
	}

	$post_type = $instance->context['query']['postType'] ?? 'post';
	$url       = get_post_type_archive_link( $post_type );
	if ( ! $url ) {
		return $html;
	}

	$card = sprintf(
		'<li class="wp-block-post view-all-card"><a class="view-all-card__link" href="%s">%s</a></li>',
		esc_url( $url ),
		esc_html__( 'View all products', 'momentive' )
	);

	// Insert before the last closing </ul>.
	$pos = strrpos( $html, '</ul>' );
	return $pos === false ? $html : substr_replace( $html, $card, $pos, 0 );
}, 10, 3 );

// ---------------------------------------------------------------------------
// Redirect-to-Solution: some legacy "products" are really Solution aliases
// ---------------------------------------------------------------------------
//
// A handful of legacy products exist only to populate product lists/archives
// (Product Marquee, product-solution-tabs, linked-products) via ACF fields
// that only products carry — but their real content lives on a Solution
// page, and a visitor should never actually land on the product's own
// singular page. `redirect_to_solution` (Product Settings, Post Object →
// solutions) is the flag; its mere presence on a product means "alias this
// product to that Solution" — no separate on/off toggle needed.
//
// Two things read this field:
//   1. momentive_get_product_link() — the one resolver every product-linking
//      block/template should call instead of get_permalink() directly, so
//      on-site clicks (Marquee, product-solution-tabs, linked-products) go
//      straight to the Solution with no extra redirect hop.
//   2. The template_redirect handler below — catches anything that reaches
//      the product's own URL directly (stale external links, search-engine-
//      indexed URLs, bookmarks) and 301s it to the Solution. This is a
//      deliberate, permanent architecture decision rather than a temporary
//      state, so a permanent redirect (not a 302) is the correct choice for
//      SEO/link-equity purposes.
//
// Deliberately NOT paired with the `orphan-product` product_type term —
// the legacy site includes some of these aliased products in the Marquee
// and other product lists, so whether a given alias should still appear
// there stays an independent, per-product editorial decision.

/**
 * Resolves the URL a product should link to: the aliased Solution's
 * permalink when `redirect_to_solution` is set (and points to a real,
 * published Solution), otherwise the product's own permalink. Use this
 * anywhere a product card/link is rendered instead of calling
 * get_permalink() directly, so internal links skip the redirect hop below.
 */
function momentive_get_product_link( int $product_id ): string {
	$solution_id = get_field( 'redirect_to_solution', $product_id );
	if ( $solution_id && get_post_type( $solution_id ) === 'solutions' && get_post_status( $solution_id ) === 'publish' ) {
		$solution_link = get_permalink( $solution_id );
		if ( $solution_link ) {
			return $solution_link;
		}
	}
	return get_permalink( $product_id ) ?: '';
}

// Catch direct hits on an aliased product's own singular page (external
// links, search results, bookmarks) and send them to the Solution instead.
add_action( 'template_redirect', function (): void {
	if ( ! is_singular( 'product' ) || is_preview() ) {
		return;
	}
	$product_id  = get_the_ID();
	$solution_id = get_field( 'redirect_to_solution', $product_id );
	if ( ! $solution_id || get_post_type( $solution_id ) !== 'solutions' || get_post_status( $solution_id ) !== 'publish' ) {
		return;
	}
	$solution_link = get_permalink( $solution_id );
	if ( ! $solution_link ) {
		return;
	}
	wp_safe_redirect( $solution_link, 301 );
	exit;
} );

// Admin notice reminding editors an aliased product's front end never
// renders — easy to forget while editing summary/logo/colors on one, since
// only those list-facing fields actually matter for a redirect-only product.
add_action( 'edit_form_after_title', function ( WP_Post $post ): void {
	if ( $post->post_type !== 'product' ) {
		return;
	}
	$solution_id = get_field( 'redirect_to_solution', $post->ID );
	if ( ! $solution_id ) {
		return;
	}
	printf(
		'<div class="notice notice-warning inline"><p>This product redirects visitors to <a href="%s"><strong>%s</strong></a>. Its own singular page is never shown on the front end — only the fields used in product lists (summary, logo, icon, colors) matter here.</p></div>',
		esc_url( get_edit_post_link( $solution_id ) ?: '' ),
		esc_html( get_the_title( $solution_id ) )
	);
} );


// ---------------------------------------------------------------------------
// For new 'product' posts, use "patterns/product-content.php" pattern.
// ---------------------------------------------------------------------------


add_action( 'init', function() {
	$cpt = get_post_type_object( 'product' );
	if ( ! $cpt ) return;
	$registry = WP_Block_Patterns_Registry::get_instance();
	$pattern  = $registry->get_registered( 'momentive/product-content' );
	if ( $pattern && ! empty( $pattern['content'] ) ) {
		$cpt->template = momentive_blocks_to_cpt_template(
			parse_blocks( $pattern['content'] )
		);
	}
	$cpt->template_lock = false;
}, 30 );
