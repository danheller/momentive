<?php
/**
 * Webinar Form Heading block — render template.
 *
 * Outputs a bold paragraph above the HubSpot form. Text is determined by
 * whether the webinar is upcoming or on-demand, with an optional editor
 * override via the block-level ACF field.
 *
 * Variables provided by ACF's block renderer:
 *   $block      – block settings and attributes
 *   $is_preview – true during editor AJAX preview
 *   $post_id    – the host post ID (reliable in FSE templates)
 */

// Resolve the host post — same pattern as hubspot-form.php.
$post_id = $post_id ?? get_queried_object_id();

$status = function_exists( 'momentive_webinar_status' )
	? momentive_webinar_status( $post_id )
	: ( get_field( 'webinar_type', $post_id ) ?: 'on-demand' );

// Limbo: event has ended but recording is not yet available.
// Takes precedence over any override — showing a stale heading above
// no form would be misleading.
if (
	'on-demand' === $status
	&& function_exists( 'momentive_recording_is_available' )
	&& ! momentive_recording_is_available( $post_id )
) {
	return;
}

// Editor override takes precedence over the default status-based text.
$override = trim( (string) get_field( 'form_heading_override' ) );

// Product overview with both a live registration and an earlier recorded
// overview on offer (see acf/overview-forms): heading covers both buttons.
$two_options = 'upcoming' === $status
	&& function_exists( 'momentive_get_previous_ondemand_overview' )
	&& momentive_get_previous_ondemand_overview( (int) $post_id );

if ( $override ) {
	$text = $override;
} elseif ( $two_options ) {
	$text = __( 'Save your spot for the upcoming live overview or watch the latest on-demand overview.', 'momentive' );
} elseif ( 'upcoming' === $status ) {
	$text = __( 'Save your spot', 'momentive' );
} elseif ( 'product-overview' === get_post_type( $post_id ) ) {
	$text = __( 'Fill out the form to watch this overview', 'momentive' );
} else {
	$text = __( 'Fill out the form to watch this webinar', 'momentive' );
}

printf( '<p><strong>%s</strong></p>', esc_html( $text ) );
