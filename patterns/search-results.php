<?php
/**
 * Title: Search Results (internal)
 * Slug: momentive/search-results
 * Inserter: no
 *
 * Dynamic body of templates/search.html: refine form, result count, post-type
 * chips, compact result list, pagination, and the no-results state. Runs against
 * the main query (scope/filtering lives in inc/search.php).
 */
global $wp_query;

$term         = get_search_query( false );
$active_type  = function_exists( 'momentive_search_active_type' ) ? momentive_search_active_type() : '';
$types        = function_exists( 'momentive_search_post_types' ) ? momentive_search_post_types() : [];
$counts       = ( $term !== '' && function_exists( 'momentive_search_type_counts' ) ) ? momentive_search_type_counts( $term ) : [];
$total_all    = array_sum( $counts );
$found        = (int) $wp_query->found_posts;
$resource_ids = function_exists( 'momentive_get_resource_post_types' ) ? momentive_get_resource_post_types() : [];
$base_url     = home_url( '/' );
?>
<!-- wp:group {"className":"is-style-bg-ellipse hero-background","layout":{"type":"constrained"}} -->
<div class="wp-block-group is-style-bg-ellipse hero-background"><!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Search</p>
<!-- /wp:paragraph -->

<!-- wp:query-title {"type":"search","level":1,"fontSize":"display"} /-->


	<form role="search" method="get" class="search-results__form" action="<?php echo esc_url( $base_url ); ?>">
		<label class="screen-reader-text" for="search-results-input">Search</label>
		<input id="search-results-input" type="search" name="s" value="<?php echo esc_attr( $term ); ?>" placeholder="Search momentivesoftware.com" autocomplete="off">
		<?php if ( $active_type ) : ?>
			<input type="hidden" name="type" value="<?php echo esc_attr( $active_type ); ?>">
		<?php endif; ?>
		<button type="submit" class="wp-element-button">Search</button>
	</form>
	
</div>
<!-- /wp:group -->


<!-- wp:group {"className":"search-results content-width","layout":{"type":"constrained"}} -->
<div class="wp-block-group search-results content-width">

	<?php if ( have_posts() ) : ?>

		<p class="search-results__count" aria-live="polite">
			<?php
			printf(
				/* translators: 1: number of results, 2: search term */
				esc_html( _n( '%1$s result for “%2$s”', '%1$s results for “%2$s”', $found, 'momentive' ) ),
				esc_html( number_format_i18n( $found ) ),
				esc_html( $term )
			);
			?>
		</p>

		<?php if ( count( $counts ) > 1 || $active_type ) : ?>
		<nav class="search-results__types" aria-label="Filter results by type">
			<a class="search-chip<?php echo $active_type ? '' : ' is-active'; ?>"
			   href="<?php echo esc_url( add_query_arg( 's', rawurlencode( $term ), $base_url ) ); ?>"
			   <?php echo $active_type ? '' : 'aria-current="true"'; ?>>
				All <span class="search-chip__count"><?php echo (int) $total_all; ?></span>
			</a>
			<?php foreach ( $counts as $slug => $n ) :
				$is_active = ( $slug === $active_type );
				?>
				<a class="search-chip<?php echo $is_active ? ' is-active' : ''; ?>"
				   href="<?php echo esc_url( add_query_arg( [ 's' => rawurlencode( $term ), 'type' => $slug ], $base_url ) ); ?>"
				   <?php echo $is_active ? 'aria-current="true"' : ''; ?>>
					<?php
						// Plural label when more than one result of this type.
						$type_obj = get_post_type_object( $slug );
						$chip_label = ( $n > 1 && $type_obj && ! empty( $type_obj->labels->name ) )
							? $type_obj->labels->name
							: ( $types[ $slug ] ?? $slug );
						echo esc_html( $chip_label );
					?>
					
					<span class="search-chip__count"><?php echo (int) $n; ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php endif; ?>

		<div class="search-results__list">
		<?php
		while ( have_posts() ) :
			the_post();

			$pt = get_post_type();
			if ( 'event' === $pt && function_exists( 'momentive_event_type_label' ) ) {
				$label = momentive_event_type_label( get_the_ID() );
			} else {
				$label = $types[ $pt ] ?? ( get_post_type_object( $pt )->labels->singular_name ?? '' );
			}

			// Excerpt: manual excerpt if set, else a trimmed plain-text slice of the content
			// (the theme's get_the_excerpt filter intentionally returns '' for blank excerpts).
			$excerpt = get_the_excerpt();
			if ( '' === trim( $excerpt ) ) {
				$excerpt = wp_trim_words(
					wp_strip_all_tags( excerpt_remove_blocks( strip_shortcodes( get_the_content( null, false ) ) ) ),
					30,
					'…'
				);
			} else {
				$excerpt = wp_trim_words( $excerpt, 30, '…' );
			}

			$date_html = ( in_array( $pt, $resource_ids, true ) && function_exists( 'momentive_resource_card_date_html' ) )
				? momentive_resource_card_date_html( get_the_ID() )
				: '';
			?>
			<article class="search-result">
				<?php if ( $label ) : ?>
					<p class="top-label"><?php echo esc_html( $label ); ?></p>
				<?php endif; ?>
				<h2 class="search-result__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<?php if ( $excerpt ) : ?>
					<p class="search-result__excerpt"><?php echo esc_html( $excerpt ); ?></p>
				<?php endif; ?>
				<?php if ( $date_html ) : ?>
					<div class="search-result__meta"><?php echo $date_html; // already escaped by helper ?></div>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
		</div>

		<?php
		the_posts_pagination( [
			'mid_size'  => 3,
			'prev_text' => 'Previous',
			'next_text' => 'Next',
		] );
		?>

	<?php else : ?>

		<div class="search-results__empty">
			<h2 class="h3">
				<?php echo '' !== $term
					? esc_html( sprintf( 'No results for “%s”', $term ) )
					: 'Enter a search term to get started'; ?>
			</h2>
			<p>Check the spelling, try a more general term, or browse one of these instead:</p>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/resources/' ) ); ?>">All resources</a></li>
				<li><a href="<?php echo esc_url( home_url( '/solutions/' ) ); ?>">Solutions</a></li>
				<li><a href="<?php echo esc_url( home_url( '/' . momentive_product_base() . '/' ) ); ?>">Products</a></li>
				<li><a href="<?php echo esc_url( home_url( '/newsroom/' ) ); ?>">Newsroom</a></li>
			</ul>
		</div>

	<?php endif; ?>

</div>
<!-- /wp:group -->
