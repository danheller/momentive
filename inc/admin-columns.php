<?php
/**
 * Admin list table customizations.
 *
 * Replaces the ambiguous built-in "Date" column (which shows either publish
 * date or modified date depending on post status) with explicit "Published"
 * and "Last Modified" columns on every post type's list table. Both are
 * sortable and display date + time in the site's configured timezone/format.
 */

// ── Column headers ─────────────────────────────────────────────────────────────

add_filter( 'manage_posts_columns', 'momentive_replace_date_columns' );
add_filter( 'manage_pages_columns', 'momentive_replace_date_columns' );

function momentive_replace_date_columns( array $columns ): array {
	// Drop the built-in Date column; add our two explicit replacements.
	unset( $columns['date'] );
	$columns['momentive_dates'] = __( 'Published / Modified', 'momentive' );
	return $columns;
}

// ── Column rendering ───────────────────────────────────────────────────────────

add_action( 'manage_posts_custom_column', 'momentive_render_date_columns', 10, 2 );
add_action( 'manage_pages_custom_column', 'momentive_render_date_columns', 10, 2 );

function momentive_render_date_columns( string $column, int $post_id ): void {
	if ( 'momentive_dates' !== $column ) {
		return;
	}

	// Published (line 1) — '—' for posts that have never been published.
	$post = get_post( $post_id );
	if ( $post && '0000-00-00 00:00:00' === $post->post_date ) {
		echo '<span aria-hidden="true">—</span>';
	} else {
		momentive_render_admin_date( get_post_time( 'U', false, $post_id ) );
	}

	// Last modified (line 2, muted) — only when it differs from the publish day.
	$pub = get_post_time( 'Y-m-d', false, $post_id );
	$mod = get_post_modified_time( 'Y-m-d', false, $post_id );
	if ( $mod && $mod !== $pub ) {
		echo '<br><span class="momentive-modified">Edited ';
		momentive_render_admin_date( get_post_modified_time( 'U', false, $post_id ) );
		echo '</span>';
	}
}

/**
 * Render a date + time cell.
 *
 * @param int|false $timestamp Local-timezone Unix timestamp (as returned by
 *                             get_post_time/get_post_modified_time with $gmt=false).
 */
function momentive_render_admin_date( int|false $timestamp ): void {
	if ( ! $timestamp ) {
		echo '<span aria-hidden="true">—</span>';
		return;
	}

	// Compact "May 15, 2026" visible; full date + time and "x ago" on hover.
	$short = date_i18n( 'M j, Y', $timestamp );
	$full  = date_i18n( get_option( 'date_format' ) . ' \a\t ' . get_option( 'time_format' ), $timestamp );
	$ago   = human_time_diff( $timestamp ) . ' ago';

	printf(
		'<abbr title="%s">%s</abbr>',
		esc_attr( $full . ' (' . $ago . ')' ),
		esc_html( $short )
	);
}

// ── Sortable columns ───────────────────────────────────────────────────────────

// `manage_posts_sortable_columns` is NOT a real WP filter. WP applies
// `manage_{screen_id}_sortable_columns` where screen_id is `edit-{post_type}`.
// Hook on `current_screen` so we know the exact screen ID at registration time.

add_action( 'current_screen', function ( WP_Screen $screen ): void {
	if ( 'edit' !== $screen->base ) return;
	add_filter( "manage_{$screen->id}_sortable_columns", 'momentive_sortable_date_columns' );
} );

function momentive_sortable_date_columns( array $columns ): array {
	// One sortable header can only carry one order key; sort by publish date.
	$columns['momentive_dates'] = 'date';
	return $columns;
}