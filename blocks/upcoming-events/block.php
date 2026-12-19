<?php
/**
 * Block: momentive/upcoming-events
 *
 * Renders a grid of upcoming webinars and product overview demos, queried
 * together across both post types by future webinar_date — solving the
 * Query Loop's single-post-type limitation.
 *
 * Cards use the webinar-specific layout: status badge, featured image,
 * category terms, title, excerpt, schedule (date/time/timezone), and a
 * status-aware CTA ("Register now" or "Watch now") via the shared
 * webinar-schedule.php and webinar-cta.php render templates.
 *
 * ACF fields (block-level):
 *   heading  — section heading, default "Upcoming Events"
 *   count    — max events to show, default 9. 3 or fewer render as the static
 *              grid; more than 3 render as a Splide carousel (.resources-slider).
 */

// ── Registration ──────────────────────────────────────────────────────────────

if ( ! function_exists( 'momentive_register_upcoming_events_block' ) ) {

	add_action( 'init', 'momentive_register_upcoming_events_block' );

	function momentive_register_upcoming_events_block(): void {
		register_block_type( __DIR__ );

		// ACF field group (local PHP registration — edit via ACF UI to add acf-json/).
		if ( ! function_exists( 'acf_add_local_field_group' ) ) return;
		acf_add_local_field_group( [
			'key'    => 'group_6b00fe00a0001',
			'title'  => 'Upcoming Events Block',
			'fields' => [
				[
					'key'           => 'field_6b00fe00a0002',
					'label'         => 'Heading',
					'name'          => 'heading',
					'type'          => 'text',
					'default_value' => 'Upcoming Events',
					'placeholder'   => 'Upcoming Events',
				],
				[
					'key'           => 'field_6b00fe00a0003',
					'label'         => 'Max Number of Events',
					'name'          => 'count',
					'type'          => 'number',
					'instructions'  => 'Up to 3 events show as a grid; more than 3 become a carousel.',
					'default_value' => 9,
					'min'           => 1,
					'max'           => 12,
					'step'          => 1,
				],
			],
			'location' => [
				[ [ 'param' => 'block', 'operator' => '==', 'value' => 'momentive/upcoming-events' ] ],
			],
		] );
	}

	// Enqueue the webinar-schedule stylesheet when this block is on the page,
	// in addition to the conditions already in webinar-schedule/block.php.
	add_action( 'enqueue_block_assets', function (): void {
		if ( is_admin() ) return;
		if ( ! momentive_content_has_block( 'momentive/upcoming-events' ) ) return;
		wp_enqueue_style(
			'momentive-webinar-schedule',
			get_template_directory_uri() . '/blocks/webinar-schedule/style.css',
			[],
			wp_get_theme()->get( 'Version' )
		);
	} );

	// Carousel-mode layout (only matters when >3 events render as a slider).
	add_action( 'enqueue_block_assets', function (): void {
		// Also on the Resources archive page, where the block may be placed via a
		// template/pattern that momentive_content_has_block() doesn't see.
		if ( ! is_admin() && ! is_page( 'resources' ) && ! momentive_content_has_block( 'momentive/upcoming-events' ) ) return;
		wp_enqueue_style(
			'momentive-upcoming-events',
			get_template_directory_uri() . '/blocks/upcoming-events/upcoming-events.css',
			[],
			filemtime( get_template_directory() . '/blocks/upcoming-events/upcoming-events.css' )
		);
	} );
}

// ── Render template ───────────────────────────────────────────────────────────

if ( ! isset( $block ) ) return;

$heading = get_field( 'heading' ) ?: 'Upcoming Events';
$count   = (int) get_field( 'count' );
$count   = $count > 0 ? $count : 9;

// Query webinars and product overviews with a future (or today) webinar_date.
// webinar_date is stored by ACF in Ymd format, which is lexicographically
// sortable — string comparisons work correctly for >= and order.
$today = wp_date( 'Ymd' ); // site timezone — gmdate() rolls over at ~8 pm ET and drops today's events early

// Exclude the pinned featured resource if it's a webinar or product-overview —
// it's already displayed in the Featured section immediately above this block,
// so showing it again here would be redundant.
// Only applies when the featured resource is one of the types this query covers;
// a pinned blog post or case study is invisible to this query anyway.
$exclude_ids = [];
if ( function_exists( 'momentive_get_featured_resource' ) ) {
	$featured_id = momentive_get_featured_resource( /* with_fallback */ false );
	if ( $featured_id && in_array( get_post_type( $featured_id ), [ 'webinar', 'product-overview' ], true ) ) {
		$exclude_ids[] = $featured_id;
	}
}

$query = new WP_Query( [
	'post_type'      => [ 'webinar', 'product-overview' ],
	'post_status'    => 'publish',
	'posts_per_page' => $count,
	'no_found_rows'  => true,
	'orderby'        => 'meta_value',
	'meta_key'       => 'webinar_date',
	'order'          => 'ASC',
	'post__not_in'   => $exclude_ids,
	'meta_query'     => [
		[
			'key'     => 'webinar_date',
			'value'   => $today,
			'compare' => '>=',
			'type'    => 'CHAR', // Ymd stored as string; lexicographic compare is correct
		],
	],
] );

if ( ! $query->have_posts() ) {
	if ( ! empty( $is_preview ) ) {
		echo '<div class="momentive-block-placeholder"><strong>Upcoming Events</strong>'
			. '<p>No upcoming webinars or product overview demos found (webinar_date ≥ today).</p></div>';
	}
	return;
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';

// More than 3 events → carousel (Splide, via the shared .resources-slider hookup
// in assets/js/sliders.js: 3 / 2 / 1 per page by breakpoint, dot pagination).
// 3 or fewer → the static 3-column grid, unchanged.
$as_slider = $query->post_count > 3;
if ( $as_slider && ! is_admin() ) {
	wp_enqueue_script( 'sliders' );
}

$wrap_class = 'upcoming-events-block' . ( $as_slider ? ' resources-slider' : '' );
$col_class  = $as_slider
	? 'upcoming-events__grid'
	: 'upcoming-events-grid is-layout-grid column-grid columns-3 wp-block-post-template';
?>
<div class="<?php echo esc_attr( $wrap_class ); ?>"<?php echo $anchor; ?>>

	<?php if ( $heading ) : ?>
	<p class="h3 has-large-font-size"><?php echo esc_html( $heading ); ?></p>
	<?php endif; ?>

	<?php if ( $as_slider ) : ?><div class="upcoming-events__track"><?php endif; ?>
	<ul class="<?php echo esc_attr( $col_class ); ?>" role="list">
	<?php
	while ( $query->have_posts() ) :
		$query->the_post();
		$permalink = get_permalink();
		$title     = get_the_title();
		$post_type = get_post_type();
		?>
		<li class="upcoming-events-block__item upcoming-events__item">
		<div class="story-card">

			<?php
			// ── Status badge ────────────────────────────────────────────────
			// webinar-status.php reads get_the_ID() — correct while in the loop.
			// Works for product-overview too since it shares the same date fields.
			get_template_part( 'blocks/webinar-status/webinar-status' );
			?>

			<?php // ── Featured image ──────────────────────────────────────── ?>
			<figure>
				<a href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" aria-hidden="true">
					<?php if ( has_post_thumbnail() ) :
						the_post_thumbnail( 'large', [
							'alt'   => '',
						] );
					else : ?>
						<img
							src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/default-card-image.webp' ); ?>"
							alt="" loading="lazy">
					<?php endif; ?>
				</a>
			</figure>

			<?php // ── Card body ───────────────────────────────────────────── ?>
			<div class="story-content">

				<?php
				// Category terms — shared solution categories.
				$cats = get_the_category();
				if ( ! empty( $cats ) ) :
					$cat_links = array_map( 'momentive_term_link_with_color', $cats );
				?>
				<div class="taxonomy-category lower-label wp-block-post-terms">
					<?php echo implode(
						'<span class="wp-block-post-terms__separator"> </span>',
						$cat_links
					); ?>
				</div>
				<?php endif; ?>

				<h3 class="wp-block-post-title">
					<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
				</h3>

				<?php
				// ── Schedule (date / time / timezone) ───────────────────────
				// Sits above the excerpt, matching the other cards.
				// webinar-schedule.php reads get_the_ID() and renders nothing
				// when webinar_date is empty or the event is already on-demand.
				get_template_part( 'blocks/webinar-schedule/webinar-schedule' );
				?>

				<div class="wp-block-post-excerpt">
					<p><?php echo wp_trim_words( get_the_excerpt(), 30, '…' ); ?></p>
				</div>

				<?php
				// ── Status-aware CTA ("Register now" / "Watch now") ─────────
				// webinar-cta.php reads get_the_ID() and falls back gracefully
				// when momentive_recording_is_available() isn't registered.
				?>
				<div class="meta">
					<?php get_template_part( 'blocks/webinar-cta/webinar-cta' ); ?>
				</div>

			</div>
		</div>
		</li>
		<?php
	endwhile;
	wp_reset_postdata();
	?>
	</ul>
	<?php if ( $as_slider ) : ?></div><!-- .upcoming-events__track --><?php endif; ?>

</div>
