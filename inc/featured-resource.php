<?php
/**
 * inc/featured-resource.php
 *
 * Featured Resource: a Settings → Featured Content options page that lets
 * editors pin any single published resource (blog post, webinar, case study,
 * etc.) to the Resources archive's Featured section.
 *
 * Settings page slug: momentive-featured-content  (under Settings → General)
 * ACF field name:     featured_resource           (options page field)
 *
 * Public API:
 *   momentive_get_featured_resource( bool $with_fallback = true ): int
 *     Returns the pinned post ID, or 0. When $with_fallback is true (default),
 *     falls back to the most recent published resource tagged "featured" when
 *     nothing is manually pinned.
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
				'key'           => 'field_6b00fe01a0002',
				'label'         => 'Featured Resource',
				'name'          => 'featured_resource',
				'type'          => 'post_object',
				'instructions'  => 'Pin the resource that appears in the "Featured" section of the Resources archive. Any published resource (blog post, webinar, case study, whitepaper, etc.) can be selected. Leave blank to fall back to the most recent post tagged "featured".',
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
					'event',
					'toolkit',
				],
				'taxonomy'      => '',
				'allow_null'    => 1,
				'multiple'      => 0,
				'return_format' => 'id',
				'ui'            => 1,
				'filters'       => [ 'search', 'post_type' ],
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

// ── Helper ────────────────────────────────────────────────────────────────────

/**
 * Returns the post ID of the currently featured resource.
 *
 * @param bool $with_fallback When true (default), falls back to the most recent
 *                            published resource tagged "featured" if nothing is
 *                            manually pinned on the options page.
 * @return int Post ID, or 0 if nothing is pinned/found.
 */
function momentive_get_featured_resource( bool $with_fallback = true ): int {
	$id = (int) get_field( 'featured_resource', 'option' );
	if ( $id && get_post_status( $id ) === 'publish' ) {
		return $id;
	}

	if ( ! $with_fallback ) {
		return 0;
	}

	// Fallback: most recent published resource carrying the "featured" tag.
	$resource_types = function_exists( 'momentive_get_resource_post_types' )
		? momentive_get_resource_post_types()
		: [ 'post', 'case-study', 'webinar', 'whitepaper', 'guide', 'infographic' ];

	$fallback = get_posts( [
		'post_type'      => array_values( array_filter( $resource_types, 'post_type_exists' ) ),
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'tax_query'      => [
			[
				'taxonomy' => 'post_tag',
				'field'    => 'slug',
				'terms'    => 'featured',
			],
		],
	] );

	return (int) ( $fallback[0] ?? 0 );
}
