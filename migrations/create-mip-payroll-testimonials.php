<?php
/**
 * Creates the three MIP Payroll & HR quotes as Testimonials CPT posts, tagged `mip-payroll-hr`.
 *
 *   wp eval-file migrations/create-mip-payroll-testimonials.php              # dry run (default)
 *   wp eval-file migrations/create-mip-payroll-testimonials.php live --user=<admin>
 *
 * Idempotent: matches an existing testimonial by normalized quote text (CLAUDE.md convention). If one
 * exists it is only tagged, never duplicated. Quote text is verbatim from mip-payroll-hr-ai-package.docx.
 * The editor notes ask that org names and quote clearance be confirmed before publishing.
 * Not run against a live WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$live = ( isset( $args ) && in_array( 'live', (array) $args, true ) ) || getenv( 'MOMENTIVE_LIVE' ) === '1';
$tag  = 'mip-payroll-hr';

$norm = function ( string $s ): string {
	return preg_replace( '/[^a-z0-9]+/', '', strtolower( wp_strip_all_tags( $s ) ) );
};

$rows = [
	[
		'title' => 'Kimberly T.',
		'quote' => '“EWS saves the Payroll team a day and a half worth of time every single pay period.”',
		'name'  => 'Kimberly T.',
		'desc'  => 'Director of Finance, Carolina Family Health Center',
	],
	[
		'title' => 'Cindy L.',
		'quote' => '“With EWS, employees now log their hours in the system and supervisors approve them online. There’s no manual entry required, and the data is automatically shared with MIP.”',
		'name'  => 'Cindy L.',
		'desc'  => 'CFO, Area Agency on Aging of Southwest Arkansas',
	],
	[
		'title' => 'Annete T.',
		'quote' => '“[Issuing] our pay stubs electronically, instead of mailing them out by hand … saved our organization money and time that can best be used in other pertinent areas of our budgets.”',
		'name'  => 'Annete T.',
		'desc'  => 'Pittsylvania County Community Action',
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
