<?php
/**
 * Creates the three MIP Schools quotes as Testimonials CPT posts, tagged `mip-schools`.
 *
 *   wp eval-file migrations/create-mip-schools-testimonials.php              # dry run (default)
 *   wp eval-file migrations/create-mip-schools-testimonials.php live --user=<admin>
 *
 * Idempotent: matches an existing testimonial by normalized quote text (CLAUDE.md convention). If one
 * exists it is only tagged, never duplicated. Quote text is verbatim from mip-schools-ai-package.docx.
 * The editor notes ask that both named clients be confirmed as current and that the unnamed third quote be cleared (or swapped) before publishing.
 * Not run against a live WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$live = ( isset( $args ) && in_array( 'live', (array) $args, true ) ) || getenv( 'MOMENTIVE_LIVE' ) === '1';
$tag  = 'mip-schools';

$norm = function ( string $s ): string {
	return preg_replace( '/[^a-z0-9]+/', '', strtolower( wp_strip_all_tags( $s ) ) );
};

$rows = [
	[
		'title' => 'Anna L.',
		'quote' => '“MIP is so cost effective and easy to use that when the organization doubled in size in terms of personnel and budget it was no question that we would be keeping MIP as our accounting system. Because we were so confident in the product, we were able to focus more on our programs and other work and not have to worry about MIP’s ability to grow as we do.”',
		'name'  => 'Anna L.',
		'desc'  => 'Finance Program Office, New Visions for Public Schools',
	],
	[
		'title' => 'Ellen D.',
		'quote' => '“We use MIP Accounting for all of our accounting and payroll across our organization. … [It’s] easy to use and implement. Even new users can get up to speed quickly on MIP Accounting.”',
		'name'  => 'Ellen D.',
		'desc'  => 'Leadership Public School',
	],
	[
		'title' => 'Administrator, School Client',
		'quote' => '“It helps us keep accurate financial records, which is extremely useful for our annual audit. It accommodates as many GL codes and departments as you need to maintain detailed, accurate records.”',
		'name'  => 'Administrator',
		'desc'  => 'School client',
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
