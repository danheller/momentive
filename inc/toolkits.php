<?php

/**
 * Custom Post Type: Toolkits
 *
 * CPT key:  toolkit  (singular, matching the pattern of webinar, whitepaper, etc.)
 * URL slug: /toolkits/{slug}/
 *
 * A toolkit is a gated resource-collection page — one HubSpot form, but
 * instead of gating a single PDF or video, it gates a bundle: a curated set
 * of webinars/templates or a long buyer's-guide with accordion sections.
 *
 * Content architecture
 * ─────────────────────────────────────────────────────────────────────────────
 * Two layout variants, distinguished by a `toolkit_type` ACF field:
 *
 *   standard     — Gated shell + a card grid of bundled webinars/templates.
 *                  Cards are Post Object references into the `webinar` CPT
 *                  (not hand-typed labels), so card titles and thumbnails stay
 *                  in sync if the referenced webinar is updated.
 *
 *   buyers-guide — Gated shell + a series of accordion sections (each backed
 *                  by a `momentive/accordion` block), a dark CTA box (a synced
 *                  block pattern), and an optional two-button CTA band.
 *
 * All published toolkits are gated — no ungated variant exists in this corpus,
 * unlike infographics. The `enable_gated_content` flag can be respected if a
 * future ungated toolkit is ever created.
 *
 * Categorization
 * ─────────────────────────────────────────────────────────────────────────────
 * Shared solution-scoped "category" taxonomy (children of the "Solutions"
 * parent term), identical to webinars, whitepapers, case studies, etc.
 * Included in momentive_get_resource_post_types() so toolkits appear in the
 * Resources archive filter and Solution-page resource grids.
 *
 * Note on buyer's-guide posts
 * ─────────────────────────────────────────────────────────────────────────────
 * The two buyer's-guide posts each have 7 accordion sections × 3–5 rows of
 * HTML content. A targeted WP-CLI migration script may be worth writing for
 * those two posts specifically to handle the Word-artifact cleanup and
 * accordion assembly — assess before hand-building them.
 */


// ─────────────────────────────────────────────────────────────────────────────
// Post type registration
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'init', 'momentive_toolkits_setup' );

function momentive_toolkits_setup(): void {

	$labels = [
		'name'               => _x( 'Toolkits', 'Post type general name', 'momentive' ),
		'singular_name'      => _x( 'Toolkit', 'Post type singular name', 'momentive' ),
		'menu_name'          => _x( 'Toolkits', 'Admin Menu text', 'momentive' ),
		'name_admin_bar'     => _x( 'Toolkit', 'Add New on Toolbar', 'momentive' ),
		'add_new'            => __( 'Add New', 'momentive' ),
		'add_new_item'       => __( 'Add New Toolkit', 'momentive' ),
		'new_item'           => __( 'New Toolkit', 'momentive' ),
		'edit_item'          => __( 'Edit Toolkit', 'momentive' ),
		'view_item'          => __( 'View Toolkit', 'momentive' ),
		'all_items'          => __( 'All Toolkits', 'momentive' ),
		'search_items'       => __( 'Search Toolkits', 'momentive' ),
		'not_found'          => __( 'No toolkits found.', 'momentive' ),
		'not_found_in_trash' => __( 'No toolkits found in Trash.', 'momentive' ),
	];

	$args = [
		'labels'             => $labels,
		'public'             => true,
		'hierarchical'       => false,
		'menu_icon'          => 'dashicons-archive',
		'menu_position'      => 40,
		'show_in_rest'       => true,   // Block editor
		'supports'           => [
			'title',
			'editor',
			'excerpt',
			'thumbnail',
			'revisions',
		],
		'rewrite'            => [
			'slug'       => 'toolkits',
			'with_front' => false,
		],
		'has_archive'        => true,
		'show_in_nav_menus'  => false,
		'publicly_queryable' => true,
		'capability_type'    => 'post',
		'taxonomies'         => [ 'category', 'post_tag' ],  // Solution-scoped categories (shared)
	];

	register_post_type( 'toolkit', $args );
}


// ─────────────────────────────────────────────────────────────────────────────
// One-time rewrite flush
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'init', function() {
	$stamp = '2026-08-28.1';
	if ( get_option( 'momentive_toolkit_rewrite_stamp' ) !== $stamp ) {
		flush_rewrite_rules( false ); // false = skip .htaccess rewrite (WP Engine manages it)
		update_option( 'momentive_toolkit_rewrite_stamp', $stamp );
	}
}, 11 ); // after register_post_type (priority 10)


// ─────────────────────────────────────────────────────────────────────────────
// Front-end styles
// ─────────────────────────────────────────────────────────────────────────────

// Enqueue gate.css on standard-type toolkit singles.
// The stylesheet is registered by whitepapers.php (handle: momentive-gate);
// we only enqueue it here, never re-register, so load order doesn't matter.
add_action( 'wp_enqueue_scripts', function() {
	if ( ! is_singular( 'toolkit' ) ) return;
	if ( get_field( 'toolkit_type' ) !== 'standard' ) return;
	wp_enqueue_style( 'momentive-gate' );
} );


// ─────────────────────────────────────────────────────────────────────────────
// Admin list table — "Toolkit Type" column + filter dropdown
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Human-readable labels for toolkit_type values.
 * Single source of truth used by the column renderer and the filter dropdown.
 */
function momentive_toolkit_type_labels(): array {
	return [
		'standard'     => __( 'Standard',      'momentive' ),
		'buyers-guide' => __( "Buyer's Guide",  'momentive' ),
		'chaptered'    => __( 'Chaptered',      'momentive' ),
	];
}

// Add the column after "Title".
add_filter( 'manage_toolkit_posts_columns', function( array $columns ): array {
	// Insert after 'title' by splitting and reassembling.
	$new = [];
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['toolkit_type'] = __( 'Type', 'momentive' );
		}
	}
	return $new;
} );

// Render the column value.
add_action( 'manage_toolkit_posts_custom_column', function( string $column, int $post_id ): void {
	if ( 'toolkit_type' !== $column ) return;

	$value  = get_post_meta( $post_id, 'toolkit_type', true );
	$labels = momentive_toolkit_type_labels();
	$label  = $labels[ $value ] ?? '';

	if ( $label ) {
		echo esc_html( $label );
	} else {
		echo '<span aria-hidden="true">—</span>';
	}
}, 10, 2 );

// Make the column sortable.
add_filter( 'manage_edit-toolkit_sortable_columns', function( array $columns ): array {
	$columns['toolkit_type'] = 'toolkit_type';
	return $columns;
} );

// Render the filter dropdown above the list table.
add_action( 'restrict_manage_posts', function( string $post_type ): void {
	if ( 'toolkit' !== $post_type ) return;

	$current = sanitize_key( $_GET['toolkit_type_filter'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$labels  = momentive_toolkit_type_labels();

	echo '<select name="toolkit_type_filter" id="toolkit_type_filter">';
	echo '<option value="">' . esc_html__( 'All types', 'momentive' ) . '</option>';
	foreach ( $labels as $value => $label ) {
		printf(
			'<option value="%s"%s>%s</option>',
			esc_attr( $value ),
			selected( $current, $value, false ),
			esc_html( $label )
		);
	}
	echo '</select>';
} );

// Apply the filter to the query when a type is selected.
add_action( 'parse_query', function( \WP_Query $query ): void {
	global $pagenow;

	if ( ! is_admin() ) return;
	if ( 'edit.php' !== $pagenow ) return;
	if ( ( $_GET['post_type'] ?? '' ) !== 'toolkit' ) return; // phpcs:ignore WordPress.Security.NonceVerification

	$filter = sanitize_key( $_GET['toolkit_type_filter'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $filter ) return;

	$allowed = array_keys( momentive_toolkit_type_labels() );
	if ( ! in_array( $filter, $allowed, true ) ) return;

	$query->query_vars['meta_key']   = 'toolkit_type'; // phpcs:ignore WordPress.DB.SlowDBQuery
	$query->query_vars['meta_value'] = $filter;        // phpcs:ignore WordPress.DB.SlowDBQuery
} );
