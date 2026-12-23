<?php
/**
 * Creates the three MIP Government quotes as Testimonials CPT posts, tagged `mip-government`.
 *
 *   wp eval-file migrations/create-mip-government-testimonials.php              # dry run (default)
 *   wp eval-file migrations/create-mip-government-testimonials.php live --user=<admin>
 *
 * Idempotent: matches an existing testimonial by normalized quote text (CLAUDE.md convention). If one
 * exists it is only tagged, never duplicated. Quote text is verbatim from mip-government-ai-package.docx.
 * The editor notes ask that both named clients be confirmed as current and that the unnamed third quote be cleared (or swapped) before publishing.
 * Not run against a live WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$live = ( isset( $args ) && in_array( 'live', (array) $args, true ) ) || getenv( 'MOMENTIVE_LIVE' ) === '1';
$tag  = 'mip-government';

$norm = function ( string $s ): string {
	return preg_replace( '/[^a-z0-9]+/', '', strtolower( wp_strip_all_tags( $s ) ) );
};

$rows = [
	[
		'title' => 'Jacob O.',
		'quote' => '“MIP’s ability to track expenses, budgets and taxes has allowed growth to skyrocket over the last four years.”',
		'name'  => 'Jacob O.',
		'desc'  => 'CFO, Ponca Tribe of Nebraska',
	],
	[
		'title' => 'Binhyen B.',
		'quote' => '“MIP is a great fit … we are able to track a lot of things and set up reports [the way we want them].”',
		'name'  => 'Binhyen B.',
		'desc'  => 'Sr. Accountant, Water Replenishment District',
	],
	[
		'title' => 'Judy M.',
		'quote' => '“We had limited resources in our city. Towns have limited budgets, so we had to start with the intention of finding a solution that would grow with us for the long term.”',
		'name'  => 'Judy M.',
		'desc'  => 'Town Clerk, Town of Rising Sun',
	],
];

// Index existing testimonials by normalized quote text.
$by_quote = [];
foreach ( get_posts( [ 'post_type' => 'testimonials', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ] ) as $pid ) {
	$by_quote[ $norm( (string) get_post_field( 'post_content', $pid ) ) ] = $pid;
}

WP_CLI::log( $live ? 'LIVE run' : 'DRY RUN (add the word "live" to write)' );

foreach ( $rows as $r ) {
	$key = $norm( $r['quote'] );
	if ( isset( $by_quote[ $key ] ) ) {
		WP_CLI::log( "exists #{$by_quote[$key]}: {$r['title']} (tag only)" );
		if ( $live ) { wp_set_post_tags( $by_quote[ $key ], [ $tag ], true ); }
		continue;
	}
	WP_CLI::log( "create: {$r['title']}" );
	if ( ! $live ) { continue; }

	$id = wp_insert_post( wp_slash( [
		'post_type'    => 'testimonials',
		'post_status'  => 'publish',
		'post_title'   => $r['title'],
		'post_content' => $r['quote'],
	] ), true );
	if ( is_wp_error( $id ) ) { WP_CLI::warning( $id->get_error_message() ); continue; }

	update_field( 'testimonial_author_name', $r['name'], $id );
	update_field( 'testimonial_author_description', $r['desc'], $id );
	wp_set_post_tags( $id, [ $tag ], false );
	WP_CLI::success( "created #{$id}" );
}
