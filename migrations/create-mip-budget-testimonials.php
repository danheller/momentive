<?php
/**
 * Creates the three MIP budgeting quotes from the Budget Management page as
 * Testimonials CPT posts, tagged `mip-budget-management`.
 *
 *   wp eval-file migrations/create-mip-budget-testimonials.php              # dry run (default)
 *   wp eval-file migrations/create-mip-budget-testimonials.php live --user=<admin>
 *
 * Idempotent: a testimonial whose post title already exists is skipped.
 * Quote text is verbatim from mip-budget-ai-package.docx. Not run against a live WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$live = ( isset( $args ) && in_array( 'live', (array) $args, true ) ) || getenv( 'MOMENTIVE_LIVE' ) === '1';
$tag  = 'mip-budget-management';

$rows = [
	[
		'title' => 'Fiscal Director, Health and Human Services Nonprofit',
		'quote' => '“We have 10-15 grants and use [MIP] to track expenditures, employee time, and costs allocated to the appropriate grants. MIP handles budgets operating on different grant periods and is easy to use.”',
		'name'  => '',
		'desc'  => 'Fiscal Director, Health and Human Services Nonprofit',
	],
	[
		'title' => 'Jacob O.',
		'quote' => '“MIP’s ability to track expenses, budgets and taxes has allowed growth to skyrocket over the last four years.”',
		'name'  => 'Jacob O.',
		'desc'  => 'CFO, Ponca Tribe of Nebraska',
	],
	[
		'title' => 'Karen K.',
		'quote' => '“Our greatest challenge with our organization is the multiple programs we offer and the different funding sources we have to report to. We have foundations, we have grants, and we have individual donors.”',
		'name'  => 'Karen K.',
		'desc'  => 'Executive Director, Homer Senior Citizen’s Incorporated',
	],
];

WP_CLI::log( $live ? 'LIVE run' : 'DRY RUN (add the word "live" to write)' );

foreach ( $rows as $r ) {
	$existing = get_page_by_title( $r['title'], OBJECT, 'testimonials' );
	if ( $existing ) {
		WP_CLI::log( "skip (exists #{$existing->ID}): {$r['title']}" );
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
