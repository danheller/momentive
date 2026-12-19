<?php
/**
 * Block: momentive/solution-resources
 *
 * Automatic grid of "resources" (blog posts, case studies, webinars,
 * whitepapers, infographics — see momentive_get_resource_post_types() in
 * inc/resources.php) tagged with the current Solution's linked category
 * term. Deliberately fully automatic — no manual curation field — mirroring
 * product-solution-tabs' behavior rather than linked-products'
 * curate-with-fallback pattern: whether a resource "belongs" to a Solution
 * is already decided on the resource itself, via its own category panel,
 * not from the Solution page.
 *
 * Query logic lives in momentive_query_resources_for_solution()
 * (inc/resources.php) so the same Solution → resources lookup is available
 * to the /momentive/v1/resources REST route without duplicating it.
 */

if ( ! function_exists( 'momentive_register_solution_resources_block' ) ) {

	add_action( 'init', 'momentive_register_solution_resources_block' );

	function momentive_register_solution_resources_block(): void {
		register_block_type( __DIR__ );

		// Front-end styles — registered here, enqueued conditionally below.
		wp_register_style(
			'momentive-solution-resources',
			get_template_directory_uri() . '/blocks/solution-resources/solution-resources.css',
			[],
			wp_get_theme()->get( 'Version' )
		);
	}

	// Conditional enqueue: only when the block is present (singular) — matches
	// the project's enqueue_block_assets + momentive_content_has_block pattern.
	add_action( 'enqueue_block_assets', function (): void {
		if ( is_admin() ) {
			return;
		}
		if ( momentive_content_has_block( 'momentive/solution-resources' ) ) {
			wp_enqueue_style( 'momentive-solution-resources' );
		}
	} );

	// Populate the Post Type Filter checkbox choices dynamically from the
	// registered resource post types so the field stays in sync with
	// momentive_get_resource_post_types() without manual ACF UI updates.
	add_filter( 'acf/load_field/name=filter_post_types', function ( array $field ): array {
		$choices = [];
		foreach ( momentive_get_resource_post_types() as $type ) {
			$obj = get_post_type_object( $type );
			$choices[ $type ] = $obj ? $obj->labels->name : $type;
		}
		// Rename 'post' to 'Blog' to match the admin rename.
		if ( isset( $choices['post'] ) ) {
			$choices['post'] = 'Blog';
		}
		$field['choices'] = $choices;
		return $field;
	} );
}

/**
 * Render callback (ACF renderTemplate target).
 *
 * @param array  $block      Block settings and attributes.
 * @param string $content    Block inner content (unused).
 * @param bool   $is_preview True during AJAX editor preview.
 * @param int    $post_id    The post ID this block is rendering on.
 */

if ( ! isset( $block ) ) {
	return;
}

$count = (int) get_field( 'count' );
$count = $count > 0 ? $count : 6;

// Optional post type filter — when set, limits results to the selected types.
// Validated against the registered resource post types so arbitrary slugs
// can't be injected.
$raw_post_type_filter = get_field( 'filter_post_types' );
$post_type_filter     = [];
if ( ! empty( $raw_post_type_filter ) && is_array( $raw_post_type_filter ) ) {
	$valid_types      = momentive_get_resource_post_types();
	$post_type_filter = array_values( array_intersect( $raw_post_type_filter, $valid_types ) );
}

// Optional solution override — when set, queries resources tagged to this
// specific Solution (parent or child) via the AI relevance tag, bypassing
// the current-page host detection. Takes priority over filter_category.
$filter_solution = (int) get_field( 'filter_solution' );

// Optional category override — when set (and no solution override), bypasses
// the solution-based query and queries resources by this category term
// directly. Allows the block to be used on non-Solution pages (e.g. Product
// Overview).
$filter_category = (int) get_field( 'filter_category' );

// Optional tag filter — narrows results from ANY query path to resources
// carrying at least one of the selected tags (OR logic across tags, AND logic
// with the solution/category). When this is the only filter set, it drives a
// standalone tag query, so the block works on any page type with no solution
// or category context required.
$raw_filter_tags = get_field( 'filter_tags' );
$filter_tags     = [];
if ( ! empty( $raw_filter_tags ) ) {
	$filter_tags = array_filter( array_map( 'intval', (array) $raw_filter_tags ) );
}

// Pre-build the tag tax_query clause. Reused in every query path below.
$tag_tax_clause = ! empty( $filter_tags )
	? [
		'taxonomy' => 'post_tag',
		'field'    => 'term_id',
		'terms'    => array_values( $filter_tags ),
		'operator' => 'IN',  // match any selected tag
	]
	: null;

// Slider mode — wraps the grid in a Splide-compatible structure.
$as_slider = (bool) get_field( 'as_slider' );
if ( $as_slider && ! is_admin() ) {
	wp_enqueue_script( 'sliders' );
}

// IMPORTANT: use the $post_id ACF passes into the renderTemplate, NOT
// get_the_ID() — inside an FSE template, blocks render outside the main
// query loop, so get_the_ID() is unreliable for resolving the host post.
// Same gotcha documented in linked-products/block.php and person-position.
$host_id = 0;
if ( isset( $post_id ) && $post_id ) {
	$host_id = is_numeric( $post_id ) ? (int) $post_id : 0;
}
if ( ! $host_id ) {
	$host_id = get_the_ID() ?: 0;
}

$host_type = $host_id ? get_post_type( $host_id ) : '';

// Resolve which solution ID drives the query.
// Priority: filter_solution field > current host page (when it's a solution).
// filter_category and filter_tags are separate paths that bypass solution
// resolution entirely.
if ( $filter_solution ) {
	$solution_id = $filter_solution;
} elseif ( 'solutions' === $host_type ) {
	$solution_id = $host_id;
} else {
	$solution_id = 0;
}

// Guard: require at least one of: a solution ID, a category override, or a
// tag filter — otherwise we'd have no basis for a query at all.
if ( ! $solution_id && ! $filter_category && empty( $filter_tags ) ) {
	if ( ! empty( $is_preview ) ) {
		echo '<div class="momentive-block-placeholder"><strong>Solution Resources</strong><p>Load resources automatically based on a solution, category, or tag. (If added to a solution post, the current solution is selected by default.)</p></div>';
	}
	return;
}

// Resolve the active post types for this instance.
$active_post_types = ! empty( $post_type_filter )
	? $post_type_filter
	: momentive_get_resource_post_types();

if ( ! $solution_id && ! $filter_category && ! empty( $filter_tags ) ) {
	// ── Tag-only path ────────────────────────────────────────────────────────
	// No solution or category context: query purely by tag across all resource
	// types. Used when placing the block on a topic page that isn't a Solution
	// and doesn't map to a single category term.
	$query = new WP_Query( [
		'post_type'        => $active_post_types,
		'post_status'      => 'publish',
		'posts_per_page'   => $count,
		'no_found_rows'    => true,
		'suppress_filters' => false,
		'orderby'          => 'date',
		'order'            => 'DESC',
		'tax_query'        => [ $tag_tax_clause ],
	] );

} elseif ( $filter_category && ! $filter_solution ) {
	// ── Category path ────────────────────────────────────────────────────────
	// Direct category query — works on any host post type.
	// filter_solution takes priority when both are set (solution-based query
	// is more specific than a broad category term).
	// When filter_tags is also set, the tag clause is ANDed in so only
	// resources matching both the category AND a selected tag are returned.
	$cat_clause = [
		'taxonomy'         => 'category',
		'field'            => 'term_id',
		'terms'            => $filter_category,
		'include_children' => true,
	];
	$tax_query = $tag_tax_clause
		? [ 'relation' => 'AND', $cat_clause, $tag_tax_clause ]
		: [ $cat_clause ];

	$query = new WP_Query( [
		'post_type'        => $active_post_types,
		'post_status'      => 'publish',
		'posts_per_page'   => $count,
		'no_found_rows'    => true,
		'suppress_filters' => false,
		'tax_query'        => $tax_query,
	] );

} else {
	// ── Solution path ────────────────────────────────────────────────────────
	// Solution-based two-tier query (AI relevance tags + category fallback).
	// Works for any solution — parent or child. Passing post_type narrows
	// both the ID pool (in resources.php) and the final WP_Query.
	// When filter_tags is also set, WP_Query applies the tag tax_query
	// alongside the post__in ID list — only posts in the solution's pool
	// AND matching a selected tag are returned.
	$solution_args = [ 'posts_per_page' => $count ];
	if ( ! empty( $post_type_filter ) ) {
		$solution_args['post_type'] = $active_post_types;
	}
	if ( $tag_tax_clause ) {
		$solution_args['tax_query'] = [ $tag_tax_clause ];
	}
	$query = momentive_query_resources_for_solution( $solution_id, $solution_args );
}

if ( ! $query->have_posts() ) {
	if ( ! empty( $is_preview ) ) {
		if ( ! $solution_id && ! $filter_category ) {
			$msg = 'No published resources found with the selected tags.';
		} elseif ( $filter_category && ! $filter_solution ) {
			$msg = ! empty( $filter_tags )
				? 'No published resources found in the selected category with the selected tags.'
				: 'No published resources found in the selected category.';
		} elseif ( $filter_solution ) {
			$msg = ! empty( $filter_tags )
				? 'No resources tagged to the selected Solution match the Tag Filter.'
				: 'No resources are tagged to the selected Solution yet. Publish some resources and the AI tagger will link them here.';
		} else {
			$msg = ! empty( $filter_tags )
				? 'No resources tagged to this Solution match the Tag Filter.'
				: 'No resources are currently tagged with this Solution yet.';
		}
		echo '<div class="momentive-block-placeholder"><strong>Solution Resources</strong><p>' . esc_html( $msg ) . '</p></div>';
	}
	return; // Front end: render nothing rather than an empty heading + grid.
}

$anchor     = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';
$extra_class = $as_slider ? ' resources-slider' : '';
$wrapper_attributes = get_block_wrapper_attributes();
$custom_classes = isset($wrapper_attributes['className']) ? ' ' . esc_attr($wrapper_attributes['className']) : '';
?>
<div class="solution-resources<?php echo esc_attr( $extra_class ); ?> <?php echo $custom_classes; ?>" <?php echo $wrapper_attributes; echo $anchor; ?>>

	<?php if ( $as_slider ) : ?>
	<div class="solution-resources__track">
	<?php endif; ?>

	<ul class="solution-resources__grid" role="list">
		<?php
		while ( $query->have_posts() ) :
			$query->the_post();
			?>
			<li class="solution-resources__item">
				<?php
				// story-card.php's default per-post-type top label (webinar
				// status badge / press-article category / post type label —
				// see its docblock) is exactly right for a mixed-type grid
				// like this one, so no $card_top_label override is passed
				// here: every card in this grid already shares the same
				// category by construction of the query above, so a plain
				// category-name label would be redundant regardless of type.
				get_template_part( 'patterns/story-card', null, [ 'inline_label' => true ] );
				?>
			</li>
		<?php
		endwhile;
		wp_reset_postdata();
		?>
	</ul>

	<?php if ( $as_slider ) : ?>
	</div><!-- .solution-resources__track -->
	<?php endif; ?>

</div>
