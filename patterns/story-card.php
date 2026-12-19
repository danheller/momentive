<?php
/**
 * Title: Story Card (internal)
 * Slug: momentive/story-card
 * Inserter: no
 *
 * Template Part: Story Card
 *
 * Top label rule (default, per post type): webinar → live status badge
 * (upcoming/on-demand/series, same markup as acf/webinar-status); press
 * article → first category name, unlinked; everything else → the post
 * type's own singular label (post's is rewritten to "Blog" by
 * inc/rename-posts-to-blog.php, so no special case is needed for it here).
 *
 * Expected to run inside a WP_Query loop (the_post() already called).
 *
 * @var int    $card_heading_level  Optional. Heading level for post title. Default 3.
 * @var string $card_top_label      Optional escape hatch: overrides the
 *                                  per-post-type logic above with a literal
 *                                  string. Pass '' to suppress the top label
 *                                  entirely. Leave unset for the default
 *                                  behavior described above.
 */
global $post;
$post_type     = get_post_type();
$is_blog       = $post_type === 'post';
$heading_level = isset( $card_heading_level ) ? (int) $card_heading_level : 3;
$top_label     = isset( $card_top_label ) ? (string) $card_top_label : null;
$permalink     = get_permalink();
$title         = get_the_title();

// Opt-in (get_template_part() $args): also emit the top label inside the
// lower label, hidden by default. A layout that drops the image (e.g. the
// compact cards in featured-resources' lead layout) can show it
// there in CSS so the type label and the category chips share one row.
$inline_label  = ! empty( $args['inline_label'] );
?>
<div class="story-card">

    <?php // ── Top label ──────────────────────────────────────────────────── ?>

    <?php
    // Captured (not echoed directly) so the same markup can be reused inside
    // the lower label below when $inline_label is set.
    ob_start();
    ?>
    <?php if ( null !== $top_label ) : ?>
        <?php if ( '' !== $top_label ) : ?>
        <p class="top-label wp-block-paragraph"><?php echo esc_html( $top_label ); ?></p>
        <?php endif; ?>
    <?php elseif ( 'webinar' === $post_type ) : ?>
        <?php
        // Webinars: the live upcoming/on-demand/series status badge — the
        // same markup acf/webinar-status renders on a webinar's own page —
        // rather than a plain category name or post-type label. This file
        // (the actual renderTemplate body, not the ACF block wiring) reads
        // the current global $post via get_the_ID(), so it works correctly
        // here even though story-card.php always runs inside a secondary
        // WP_Query loop, never the main query.
        get_template_part( 'blocks/webinar-status/webinar-status' );
        ?>
    <?php elseif ( 'event' === $post_type ) : ?>
        <?php
        // Events: "Virtual Event" or "In-Person Event" based on the event_type
        // ACF field. Defaults to "Virtual Event" when the field is unset.
        ?>
        <p class="top-label wp-block-paragraph"><?php echo esc_html( momentive_event_type_label( get_the_ID() ) ); ?></p>
    <?php elseif ( 'press-article' === $post_type ) : ?>
        <?php
        // Press articles: first category name, unlinked.
        $cats = get_the_category();
        if ( ! empty( $cats ) ) :
        ?>
        <p class="top-label wp-block-paragraph"><?php echo esc_html( $cats[0]->name ); ?></p>
        <?php endif; ?>
    <?php else : ?>
        <?php
        // Everything else — including 'post', whose singular label is
        // rewritten to "Blog" by inc/rename-posts-to-blog.php, so no
        // special case is needed for it here: the post type's own
        // singular label (e.g. "Case Study", "Whitepaper", "Infographic").
        $type_obj   = get_post_type_object( $post_type );
        $type_label = $type_obj->labels->singular_name ?? '';
        if ( $type_label ) :
        ?>
        <p class="top-label wp-block-paragraph"><?php echo esc_html( $type_label ); ?></p>
        <?php endif; ?>
    <?php endif; ?>
    <?php
    $top_label_html = trim( ob_get_clean() );
    echo $top_label_html;
    ?>

    <?php // ── Featured image ─────────────────────────────────────────────── ?>

    <figure>
        <a href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" aria-hidden="true">
            <?php if ( has_post_thumbnail() ) :
                the_post_thumbnail( 'large', [
                    'alt'   => '',  // decorative — title link below is the accessible label
                ] );
            else : ?>
                <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/default-card-image.webp' ); ?>"
                     alt=""
                     loading="lazy">
            <?php endif; ?>
        </a>
    </figure>

    <?php // ── Card body ──────────────────────────────────────────────────── ?>

    <div class="story-content">
		<?php // Lower label: categories, linked — blog posts only 
/*			if ( $is_blog ) :*/
			$cats = get_the_category();
			if ( ! empty( $cats ) ) :
				$cat_links = array_map( 'momentive_term_link_with_color', $cats );
			?>
			<div class="taxonomy-category lower-label wp-block-post-terms">
				<?php
				// Duplicate of the top label (see $inline_label above). Hidden
				// by default (momentive.scss); display:none also keeps it out
				// of the accessibility tree, so it's never read twice.
				if ( $inline_label && '' !== $top_label_html ) {
					echo preg_replace( '/class="top-label\b/', 'class="top-label top-label--inline', $top_label_html, 1 );
					echo '<span class="wp-block-post-terms__separator"> </span>';
				}
				?>
				<?php echo implode(
					'<span class="wp-block-post-terms__separator"> </span>',
					$cat_links
				); ?>
			</div>
			<?php /*endif;*/ ?>
		<?php endif; ?>

        <<?php echo 'h' . $heading_level; ?> class="wp-block-post-title">
            <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
        </<?php echo 'h' . $heading_level; ?>>

		<?php
		// Schedule: date / time / timezone for time-sensitive post types,
		// above the excerpt. webinar-schedule.php renders nothing for on-demand posts.
		if ( in_array( $post_type, [ 'webinar', 'product-overview' ], true ) ) :
			// The "Next Live Demo" eyebrow belongs on the singular view only,
			// so suppress it on cards (the REST/JS cards never include it).
			add_filter( 'momentive_overview_schedule_eyebrow', '__return_empty_string' );
			get_template_part( 'blocks/webinar-schedule/webinar-schedule' );
			remove_filter( 'momentive_overview_schedule_eyebrow', '__return_empty_string' );
		endif;
		?>

        <div class="wp-block-post-excerpt">
            <p><?php echo wp_trim_words( get_the_excerpt(), 20, '…' ); ?></p>
        </div>

        <div class="meta">
        	<?php
			// CTA — type-aware label and URL via the shared helper in
			// inc/resource-cta.php. Includes a screen-reader title suffix so
			// assistive tech can distinguish repeated "Register now" links.
			if ( function_exists( 'momentive_resource_cta_html' ) ) {
				echo momentive_resource_cta_html( get_the_ID(), $title );
			} else {
				// Fallback when inc/resource-cta.php isn't loaded yet.
				echo '<a class="wp-block-read-more" href="' . esc_url( $permalink ) . '">'
					. 'Read more'
					. '<span class="screen-reader-text">: ' . esc_html( $title ) . '</span>'
					. '</a>';
			}

			// Type-specific date: event start, on-demand air date, otherwise last updated.
			echo momentive_resource_card_date_html( get_the_ID() );
			?>
        </div>

    </div>
</div>