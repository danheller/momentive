<?php
/**
 * Compact admin list tables.
 *
 * Gives the Title column more room on every post-type list table by:
 *  1. Rendering Categories as small color-coded chips using each category's
 *     ACF `short_label` (e.g. "AMS", "LMS", "Event"), colored by the linked
 *     Solution's accent color (get_solution_color_for_term()). Falls back to the
 *     full term name when no short label is set. Chips link to the list
 *     filtered by that category and show the full name on hover.
 *  2. Capping the width of the secondary columns (Tags, Tagged Solutions,
 *     Status, Published/Modified, etc.) in CSS so the Title column gets the
 *     remaining space.
 *
 * (The Resource Series column is hidden via show_admin_column => false in
 * inc/resource-series.php; the taxonomy's meta box and filter still work.)
 */

// ── Categories → compact chips ────────────────────────────────────────────────

add_filter( 'manage_posts_columns', function ( array $columns ): array {
	$out = [];
	foreach ( $columns as $key => $label ) {
		if ( 'categories' === $key || 'taxonomy-category' === $key ) {
			$out['momentive_cats'] = $label;
			continue;
		}
		$out[ $key ] = $label;
	}
	return $out;
}, 20 );

add_action( 'manage_posts_custom_column', function ( string $column, int $post_id ): void {
	if ( 'momentive_cats' !== $column ) {
		return;
	}

	$terms = get_the_terms( $post_id, 'category' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		echo '<span aria-hidden="true">—</span>';
		return;
	}

	$post_type = get_post_type( $post_id );
	echo '<div class="momentive-chips">';
	foreach ( $terms as $term ) {
		$short = trim( (string) get_field( 'short_label', 'category_' . $term->term_id ) );
		$label = '' !== $short ? $short : $term->name;
		$color = get_solution_color_for_term( (int) $term->term_id );
		$url   = add_query_arg(
			[ 'post_type' => $post_type, 'category_name' => $term->slug ],
			admin_url( 'edit.php' )
		);
		printf(
			'<a class="momentive-chip" href="%s" title="%s"%s>%s</a>',
			esc_url( $url ),
			esc_attr( $term->name ),
			preg_match( '/^#[0-9a-f]{3,8}$/i', $color ) ? ' style="--chip:' . esc_attr( $color ) . '"' : '',
			esc_html( $label )
		);
	}
	echo '</div>';
}, 10, 2 );

// ── Column widths + chip styles ───────────────────────────────────────────────

add_action( 'admin_head-edit.php', function (): void {
	?>
	<style>
		.wp-list-table.posts { table-layout: fixed; }
		/* Title gets everything left over; secondary columns are capped. */
		.wp-list-table.posts th.column-title,
		.wp-list-table.posts td.column-title { width: auto; min-width: 260px; }
		.wp-list-table.posts .column-cb { width: 2.2em; }
		.wp-list-table.posts .column-momentive_cats { width: 140px; }
		.wp-list-table.posts .column-tags,
		.wp-list-table.posts .column-taxonomy-post_tag,
		.wp-list-table.posts .column-taxonomy-solution_tag { width: 70px; }
		.wp-list-table.posts .column-webinar_status { width: 90px; }
		.wp-list-table.posts .column-webinar_date_col { width: 100px; }
		.wp-list-table.posts .column-momentive_dates { width: 120px; }
		.wp-list-table.posts .momentive-modified { color: #787c82; font-size: 11px; }
		.wp-list-table.posts .column-relevant_solutions_col { width: 130px; }
		.wp-list-table.posts .column-author { width: 90px; }
		.wp-list-table.posts th.column-wpseo-score,
		.wp-list-table.posts th.column-wpseo-score-readability,
		.wp-list-table.posts td.column-wpseo-score,
		.wp-list-table.posts td.column-wpseo-score-readability,
		.wp-list-table.posts .column-wpseo-links,
		.wp-list-table.posts .column-wpseo-linked { width: 36px; }
		/* Let long titles/words break instead of forcing wide columns. */
		.wp-list-table.posts td { overflow-wrap: anywhere; }
		/* Top-align every cell so multi-line titles don't center against shorter columns. */
		.wp-list-table.posts tbody th,
		.wp-list-table.posts tbody td { vertical-align: top; }

		.momentive-chips { display: flex; flex-wrap: wrap; gap: 4px; }
		.momentive-chip {
			--chip: #646970;
			display: inline-block;
			padding: 1px 7px;
			border-radius: 10px;
			background: var(--chip);
			color: #fff;
			font-size: 11px;
			font-weight: 600;
			line-height: 1.6;
			text-decoration: none;
			white-space: nowrap;
		}
		.momentive-chip:hover,
		.momentive-chip:focus { color: #fff; filter: brightness(.9); }
	</style>
	<?php
} );
