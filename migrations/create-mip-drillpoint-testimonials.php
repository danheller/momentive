<?php
/**
 * Creates (or tags) the three MIP DrillPoint quotes as Testimonials CPT posts, tagged `mip-drillpoint`.
 *
 *   wp eval-file migrations/create-mip-drillpoint-testimonials.php              # dry run (default)
 *   wp eval-file migrations/create-mip-drillpoint-testimonials.php live --user=<admin>
 *
 * Idempotent: matches an existing testimonial by normalized quote text (CLAUDE.md convention). If one
 * exists it is only tagged, never duplicated. Quote text is verbatim from mip-drillpoint-ai-package.docx.
 * The Karen K. quote here is a longer version than the one in the Budget script, so it creates a separate post.
 * Editor notes: confirm HopeWorks is still a client and approves the quote; Christina P. and Karen K. talk about MIP reporting in general, not DrillPoint.
 * Not run against a live WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$live = ( isset( $args ) && in_array( 'live', (array) $args, true ) ) || getenv( 'MOMENTIVE_LIVE' ) === '1';
$tag  = 'mip-drillpoint';

$norm = function ( string $s ): string {
	return preg_replace( '/[^a-z0-9]+/', '', strtolower( wp_strip_all_tags( $s ) ) );
};

$rows = [
	[
		'title' => 'Karen K. (reporting)',
		'quote' => '“Our greatest challenge with our organization is the multiple programs we offer and the different funding sources we have to report to. We have foundations, we have grants, and we have individual donors. MIP has allowed us to pull all these pieces together and report even in different fiscal years versus calendar year, as well as provide excellent board reports to our board.”',
		'name'  => 'Karen K.',
		'desc'  => 'Executive Director, Homer Senior Citizen’s Incorporated',
	],
	[
		'title' => 'Christina P.',
		'quote' => '“I really enjoy MIP. It makes my life easier. I’m not having to manipulate data in order to get information to present. I truly can pull financials out of the system and then make pretty charts out of them for my board.”',
		'name'  => 'Christina P.',
		'desc'  => 'Director of Finance and Operations, USG Foundation',
	],
	[
		'title' => 'Jason G.',
		'quote' => '“With various program directors, board meetings, annual audits, and traditional budgeting requirements we needed something to help with data access, functionality, and presentation. DrillPoint improves the accessibility and presentation of financial data within the MIP system. It also helps us easily review and filter multiple segments of our operations and compare to budget.”',
		'name'  => 'Jason G.',
		'desc'  => 'Chief Financial Officer, HopeWorks',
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
