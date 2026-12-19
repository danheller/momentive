<?php
/**
 * inc/featured-resource.php
 *
 * Featured Resources: a Settings → Featured Content options page that lets
 * editors pin up to three published resources (blog post, webinar, case study,
 * etc.), in a hand-chosen order. Slot 1 is "the" featured resource: it leads
 * the Resources archive's Featured section AND is the large card in the
 * homepage's momentive/featured-resources block.
 *
 * Settings page slug: momentive-featured-content  (under Settings → General)
 * ACF field name:     featured_resources          (options page, relationship, max 3)
 *
 * Public API:
 *   momentive_get_featured_resources( int $count = 3, bool $with_fallback = true ): int[]
 *     Ordered post IDs. Pins first (drag order = display order, never sorted
 *     by date); remaining slots are topped up from the newest resources tagged
 *     "featured" when $with_fallback is true.
 *   momentive_get_featured_resource( bool $with_fallback = true ): int
 *     Slot 1 only (back-compat: archive Featured section, dashboard, upcoming-events).
 *
 * Legacy: this used to be a single post-object field named `featured_resource`.
 * Its stored value is still read as slot 1 until the options page is saved once
 * with the new field, so nothing breaks on deploy.
 */

// ── Options page ──────────────────────────────────────────────────────────────

add_action( 'init', function (): void {
	if ( ! function_exists( 'acf_add_options_sub_page' ) ) return;
	acf_add_options_sub_page( [
		'page_title'  => 'Featured Content',
		'menu_title'  => 'Featured Content',
		'menu_slug'   => 'momentive-featured-content',
		'parent_slug' => 'options-general.php',
		'capability'  => 'edit_posts',
	] );
} );

// ── ACF field group ───────────────────────────────────────────────────────────

add_action( 'acf/init', function (): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) return;
	acf_add_local_field_group( [
		'key'    => 'group_6b00fe01a0001',
		'title'  => 'Featured Content Settings',
		'fields' => [
			[
				'key'           => 'field_6b00fe01a0003',
				'label'         => 'Featured Resources',
				'name'          => 'featured_resources',
				'type'          => 'relationship',
				'instructions'  => 'Pick up to three resources and drag them into the order you want. The first one is the lead: it appears at the top of the Resources archive and as the large card on the homepage. Any published resource (blog post, webinar, case study, whitepaper, etc.) can be selected. Empty slots are filled automatically with the most recent resources tagged "featured".',
				'required'      => 0,
				'post_type'     => [
					'post',
					'webinar',
					'product-overview',
					'case-study',
					'whitepaper',
					'infographic',
					'guide',
					'video',
					'podcast-episode',
					'event',
					'toolkit',
				],
				'taxonomy'      => '',
				'filters'       => [ 'search', 'post_type' ],
				'elements'      => [ 'featured_image' ],
				'min'           => 0,
				'max'           => 3,
				'return_format' => 'id',
			],
		],
		'location' => [
			[ [ 'param' => 'options_page', 'operator' => '==', 'value' => 'momentive-featured-content' ] ],
		],
		'menu_order'            => 0,
		'position'              => 'normal',
		'style'                 => 'default',
		'label_placement'       => 'top',
		'instruction_placement' => 'label',
	] );
} );

// ── Helpers ───────────────────────────────────────────────────────────────────

/**
 * Ordered, de-duplicated IDs of the pinned resources that are still published.
 *
 * @return int[]
 */
function momentive_get_pinned_resources(): array {
	$ids = get_field( 'featured_resources', 'option' );
	$ids = is_array( $ids ) ? $ids : [];

	// Legacy single-pin value, until the options page is saved with the new field.
	if ( ! $ids ) {
		$legacy = (int) get_option( 'options_featured_resource' );
		if ( $legacy ) {
			$ids = [ $legacy ];
		}
	}

	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );

	return array_values( array_filter( $ids, static function ( int $id ): bool {
		return get_post_status( $id ) === 'publish';
	} ) );
}

/**
 * Ordered IDs of the featured resources.
 *
 * Pins keep the order the editor dragged them into. Remaining slots (when
 * $with_fallback) are filled from the newest published resources tagged
 * "featured", skipping any that are already pinned and any hidden from the
 * Resource Center. Hand-picked pins ignore the visibility toggles on purpose:
 * choosing a post here is a deliberate decision.
 *
 * @param int  $count         Max IDs to return (1–3 in practice).
 * @param bool $with_fallback Top up empty slots from the "featured" tag.
 * @return int[]
 */
function momentive_get_featured_resources( int $count = 3, bool $with_fallback = true ): array {
	$count = max( $count, 1 );
	$ids   = array_slice( momentive_get_pinned_resources(), 0, $count );

	if ( ! $with_fallback || count( $ids ) >= $count ) {
		return $ids;
	}

	$resource_types = function_exists( 'momentive_get_resource_post_types' )
		? momentive_get_resource_post_types()
		: [ 'post', 'case-study', 'webinar', 'whitepaper', 'guide', 'infographic' ];

	$args = [
		'post_type'      => array_values( array_filter( $resource_types, 'post_type_exists' ) ),
		'post_status'    => 'publish',
		'posts_per_page' => $count - count( $ids ),
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'post__not_in'   => $ids,
		'tax_query'      => [
			[
				'taxonomy' => 'post_tag',
				'field'    => 'slug',
				'terms'    => 'featured',
			],
		],
	];
	if ( function_exists( 'momentive_resource_visibility_meta_query' ) ) {
		$args['meta_query'] = momentive_resource_visibility_meta_query();
	}

	return array_merge( $ids, array_map( 'intval', get_posts( $args ) ) );
}

/**
 * Returns the post ID of the lead featured resource (slot 1).
 *
 * @param bool $with_fallback When true (default), falls back to the most recent
 *                            published resource tagged "featured" if nothing is
 *                            pinned on the options page.
 * @return int Post ID, or 0 if nothing is pinned/found.
 */
function momentive_get_featured_resource( bool $with_fallback = true ): int {
	return (int) ( momentive_get_featured_resources( 1, $with_fallback )[0] ?? 0 );
}
