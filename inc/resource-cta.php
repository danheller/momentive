<?php
/**
 * inc/resource-cta.php
 *
 * Shared helper for the post-type-aware resource CTA used on archive story
 * cards (patterns/story-card.php) and the momentive/resource-cta block.
 *
 * CTA label / URL rules (per Colleen's spec):
 *
 *   upcoming webinar / product-overview     → "Register now"  → permalink
 *   on-demand webinar / product-overview    → "Watch now"     → recording URL
 *   video / video testimonial               → "Watch now"     → permalink
 *   event                                   → "Learn more"    → permalink
 *   guide                                   → "Get the guide" → permalink
 *   toolkit / infographic                   → "Download now"  → permalink
 *   interactive-tool                        → "Get started"   → permalink
 *   everything else (post, case-study, …)   → "Read more"     → permalink
 *
 * Public API:
 *   momentive_resource_cta_config( int $post_id ): array   ['label', 'url']
 *   momentive_resource_cta_html( int $post_id, string $title = '' ): string
 */

/**
 * Returns the CTA label and URL for a given post.
 *
 * @param int $post_id
 * @return array{ label: string, url: string }
 */
function momentive_resource_cta_config( int $post_id ): array {
	$post_type = get_post_type( $post_id );
	$permalink = (string) get_permalink( $post_id );

	switch ( $post_type ) {

		case 'webinar':
		case 'product-overview':
			$status = function_exists( 'momentive_webinar_status' )
				? momentive_webinar_status( $post_id )
				: ( get_field( 'webinar_type', $post_id ) ?: 'upcoming' );

			$watchable = ( 'on-demand' === $status )
				&& ( ! function_exists( 'momentive_recording_is_available' )
					|| momentive_recording_is_available( $post_id ) );

			if ( $watchable ) {
				$url = function_exists( 'momentive_recording_url' )
					? (string) momentive_recording_url( $post_id )
					: $permalink;
				return [ 'label' => __( 'Watch now', 'momentive' ), 'url' => $url ];
			}
			return [ 'label' => __( 'Register now', 'momentive' ), 'url' => $permalink ];

		case 'video':
			return [ 'label' => __( 'Watch now', 'momentive' ), 'url' => $permalink ];

		case 'event':
			return [ 'label' => __( 'Learn more', 'momentive' ), 'url' => $permalink ];

		case 'podcast-episode':
			return [ 'label' => __( 'Listen now', 'momentive' ), 'url' => $permalink ];

		case 'guide':
			return [ 'label' => __( 'Get the guide', 'momentive' ), 'url' => $permalink ];

		case 'toolkit':
		case 'infographic':
			return [ 'label' => __( 'Download now', 'momentive' ), 'url' => $permalink ];

		case 'interactive-tool':
			return [ 'label' => __( 'Get started', 'momentive' ), 'url' => $permalink ];

		default:
			return [ 'label' => __( 'Read more', 'momentive' ), 'url' => $permalink ];
	}
}

/**
 * Returns the HTML for the top label badge/paragraph on a resource card.
 *
 * Mirrors the logic in blocks/resource-card-label/block.php and
 * patterns/story-card.php so the REST field (below) and the PHP block
 * both produce identical markup.
 *
 * @param int $post_id
 * @return string  The <p> element HTML, or '' when there's nothing to show.
 */
function momentive_resource_top_label_html( int $post_id ): string {
	$post_type = (string) get_post_type( $post_id );

	switch ( $post_type ) {

		case 'webinar':
		case 'product-overview':
			$status = function_exists( 'momentive_webinar_status' )
				? momentive_webinar_status( $post_id )
				: ( get_field( 'webinar_type', $post_id ) ?: 'upcoming' );
			$is_series = 'webinar' === $post_type
				&& function_exists( 'momentive_webinar_is_series' )
				&& momentive_webinar_is_series( $post_id );

			if ( 'on-demand' === $status ) {
				$variant = 'on-demand';
				$label   = 'product-overview' === $post_type
					? __( 'On-Demand Demo', 'momentive' )
					: __( 'On-Demand Webinar', 'momentive' );
			} elseif ( $is_series ) {
				$variant = 'series';
				$label   = __( 'Webinar Series', 'momentive' );
			} else {
				$variant = 'upcoming';
				$label   = 'product-overview' === $post_type
					? __( 'Upcoming Demo', 'momentive' )
					: __( 'Upcoming Webinar', 'momentive' );
			}

			return sprintf(
				'<p class="top-label is-webinar-%s">%s</p>',
				esc_attr( $variant ),
				esc_html( $label )
			);

		case 'event':
			$label = function_exists( 'momentive_event_type_label' )
				? momentive_event_type_label( $post_id )
				: 'Event';
			return '<p class="top-label wp-block-paragraph">' . esc_html( $label ) . '</p>';

		case 'press-article':
			$cats = get_the_category( $post_id );
			if ( empty( $cats ) ) return '';
			return '<p class="top-label wp-block-paragraph">' . esc_html( $cats[0]->name ) . '</p>';

		default:
			$type_obj = get_post_type_object( $post_type );
			$label    = $type_obj->labels->singular_name ?? '';
			if ( ! $label ) return '';
			return '<p class="top-label wp-block-paragraph">' . esc_html( $label ) . '</p>';
	}
}

/**
 * Returns a schedule HTML string for a resource card.
 *
 * Replicates the formatting from blocks/webinar-schedule/webinar-schedule.php
 * without SVG icon calls (the icon sprite may not be enumerated when the REST
 * API assembles a response outside a full page render, and the schedule text
 * alone is sufficient for the card context). Returns '' for non-time-sensitive
 * post types, and '' for on-demand webinars/demos (no future date to show).
 *
 * @param int $post_id
 * @return string  The schedule HTML, or ''.
 */
function momentive_resource_schedule_html( int $post_id ): string {
	$post_type = get_post_type( $post_id );
	if ( ! in_array( $post_type, [ 'webinar', 'product-overview' ], true ) ) return '';

	$status = function_exists( 'momentive_webinar_status' )
		? momentive_webinar_status( $post_id )
		: 'upcoming';
	if ( 'on-demand' === $status ) return '';

	$date_raw     = get_field( 'webinar_date', $post_id );
	$end_date_raw = get_field( 'webinar_end_date', $post_id );
	$time_start   = get_field( 'webinar_time_start', $post_id );
	$time_end     = get_field( 'webinar_time_end', $post_id );
	$timezone     = get_field( 'webinar_timezone', $post_id );

	$date_display = '';
	if ( $date_raw ) {
		$start_dt = DateTime::createFromFormat( 'Ymd', $date_raw );
		$end_dt   = $end_date_raw ? DateTime::createFromFormat( 'Ymd', $end_date_raw ) : false;
		if ( $start_dt ) {
			if ( $end_dt && $end_dt->format( 'Ymd' ) !== $start_dt->format( 'Ymd' ) ) {
				if ( $start_dt->format( 'Y-m' ) === $end_dt->format( 'Y-m' ) ) {
					$date_display = $start_dt->format( 'F j' ) . '–' . $end_dt->format( 'j, Y' );
				} elseif ( $start_dt->format( 'Y' ) === $end_dt->format( 'Y' ) ) {
					$date_display = $start_dt->format( 'F j' ) . ' – ' . $end_dt->format( 'F j, Y' );
				} else {
					$date_display = $start_dt->format( 'F j, Y' ) . ' – ' . $end_dt->format( 'F j, Y' );
				}
			} else {
				$date_display = $start_dt->format( 'F j, Y' );
			}
		}
	}

	$format_time = static function ( string $raw ): string {
		$dt = DateTime::createFromFormat( 'H:i:s', $raw )
			?: DateTime::createFromFormat( 'H:i', $raw );
		return $dt ? $dt->format( 'g:i a' ) : $raw;
	};

	$time_display = '';
	if ( $time_start ) {
		$time_display = $time_end
			? $format_time( $time_start ) . ' – ' . $format_time( $time_end )
			: $format_time( $time_start );
		if ( $timezone ) {
			$time_display .= ' ' . $timezone;
		}
	}

	if ( ! $date_display && ! $time_display ) return '';

	$calendar_icon = function_exists( 'momentive_render_icon' )
		? momentive_render_icon( 'calendar-days-full', 'class="webinar-schedule__icon"' )
		: '<svg aria-hidden="true" focusable="false" class="webinar-schedule__icon"><use href="#icon-calendar-days-full"></use></svg>';

	$clock_icon = function_exists( 'momentive_render_icon' )
		? momentive_render_icon( 'clock-full', 'class="webinar-schedule__icon"' )
		: '<svg aria-hidden="true" focusable="false" class="webinar-schedule__icon"><use href="#icon-clock-full"></use></svg>';

	$parts = [];
	if ( $date_display ) {
		$parts[] = '<span class="webinar-schedule__date">' . $calendar_icon . esc_html( $date_display ) . '</span>';
	}
	if ( $time_display ) {
		$parts[] = '<span class="webinar-schedule__time">' . $clock_icon . esc_html( $time_display ) . '</span>';
	}

	return '<div class="webinar-schedule">' . implode( '', $parts ) . '</div>';
}

/**
 * Formats a Ymd start/end pair as a display string ("June 21–23, 2026").
 *
 * @param string $start_raw Ymd.
 * @param string $end_raw   Ymd or ''.
 */
function momentive_format_ymd_range( string $start_raw, string $end_raw = '' ): string {
	$start = DateTime::createFromFormat( 'Ymd', $start_raw );
	if ( ! $start ) return '';
	$end = $end_raw ? DateTime::createFromFormat( 'Ymd', $end_raw ) : false;

	if ( ! $end || $end->format( 'Ymd' ) === $start->format( 'Ymd' ) ) {
		return $start->format( 'F j, Y' );
	}
	if ( $start->format( 'Y-m' ) === $end->format( 'Y-m' ) ) {
		return $start->format( 'F j' ) . '–' . $end->format( 'j, Y' );
	}
	if ( $start->format( 'Y' ) === $end->format( 'Y' ) ) {
		return $start->format( 'F j' ) . ' – ' . $end->format( 'F j, Y' );
	}
	return $start->format( 'F j, Y' ) . ' – ' . $end->format( 'F j, Y' );
}

/**
 * Corner date for time-sensitive resource cards, shown beside the CTA.
 *
 * Instead of the post's modified/published date (meaningless for these types),
 * each shows the date that matters:
 *   - event            → event start date (range if multi-day)
 *   - webinar          → original air date, on-demand only (upcoming webinars
 *                        already show their date in the schedule block)
 *   - product-overview → last-modified date, bare (these are refreshed regularly,
 *                        so freshness is the useful signal; "Last updated" is
 *                        screen-reader-only)
 *
 * @return array{text:string,iso:string,sr:string}|null  null = show no date.
 */
function momentive_resource_card_date( int $post_id ): ?array {
	switch ( get_post_type( $post_id ) ) {
		case 'event':
			$start = (string) get_field( 'event_start_date', $post_id );
			$text  = momentive_format_ymd_range( $start, (string) get_field( 'event_end_date', $post_id ) );
			if ( ! $text ) return null;
			return [
				'text' => $text,
				'iso'  => DateTime::createFromFormat( 'Ymd', $start )->format( 'Y-m-d' ),
				'sr'   => 'Event date: ',
			];

		case 'webinar':
			$status = function_exists( 'momentive_webinar_status' ) ? momentive_webinar_status( $post_id ) : '';
			if ( 'on-demand' !== $status ) return null;
			$start = (string) get_field( 'webinar_date', $post_id );
			$text  = momentive_format_ymd_range( $start );
			if ( ! $text ) return null;
			return [
				'text' => $text,
				'iso'  => DateTime::createFromFormat( 'Ymd', $start )->format( 'Y-m-d' ),
				'sr'   => 'Originally aired: ',
			];

		case 'product-overview':
			// An upcoming live demo already shows its own date/time in the
			// schedule block, so a second (modified) date would be redundant
			// and confusing. Only show this when there's no upcoming session.
			$status = function_exists( 'momentive_webinar_status' ) ? momentive_webinar_status( $post_id ) : '';
			if ( 'on-demand' !== $status ) return null;
			return [
				'text' => get_the_modified_date( 'F j, Y', $post_id ),
				'iso'  => get_the_modified_date( 'c', $post_id ),
				'sr'   => 'Last updated: ',
			];

		default:
			// Everything else (blog, case study, whitepaper, …): last-updated date,
			// matching the archive's sort-by-modified order.
			return [
				'text' => get_the_modified_date( 'F j, Y', $post_id ),
				'iso'  => get_the_modified_date( 'c', $post_id ),
				'sr'   => 'Last updated: ',
			];
	}
	return null;
}

/**
 * Echoes the corner date markup for a card, or nothing.
 */
function momentive_resource_card_date_html( int $post_id ): string {
	$d = momentive_resource_card_date( $post_id );
	if ( ! $d ) return '';
	return '<div class="wp-block-post-date">'
		. ( $d['sr'] ? '<span class="screen-reader-text">' . esc_html( $d['sr'] ) . '</span>' : '' )
		. '<time datetime="' . esc_attr( $d['iso'] ) . '">' . esc_html( $d['text'] ) . '</time>'
		. '</div>';
}

// ── REST field ────────────────────────────────────────────────────────────────
// Exposes resource_card_meta on all resource post types so filters.js can
// produce type-aware badges, schedules, and CTAs for AJAX-rendered cards
// without reimplementing PHP business logic in JavaScript.

add_action( 'rest_api_init', 'momentive_register_resource_card_meta_field' );

function momentive_register_resource_card_meta_field(): void {
	$types = function_exists( 'momentive_get_resource_post_types' )
		? momentive_get_resource_post_types()
		: [ 'post', 'case-study', 'webinar', 'product-overview', 'whitepaper', 'guide', 'infographic', 'event', 'toolkit', 'video' ];

	foreach ( array_filter( $types, 'post_type_exists' ) as $type ) {
		register_rest_field( $type, 'resource_card_meta', [
			'get_callback' => 'momentive_resource_card_meta_callback',
			'schema'       => [
				'type'        => 'object',
				'description' => 'Pre-computed display data for resource archive cards.',
			],
		] );
	}
}

/**
 * REST field callback — returns the card meta for a single resource.
 *
 * @param array $post_data  The REST API post object array (includes 'id').
 * @return array
 */
function momentive_resource_card_meta_callback( array $post_data ): array {
	$post_id   = (int) $post_data['id'];
	$post_type = (string) get_post_type( $post_id );
	$config    = momentive_resource_cta_config( $post_id );
	// Every type now gets its date via card_date_html (see momentive_resource_card_date),
	// so the legacy publish-date slot is off.
	$show_date = false;

	// Featured image URL computed server-side. _embed's wp:featuredmedia fails
	// for anonymous visitors when the attachment isn't publicly readable (e.g.
	// uploaded to a draft/private parent), so filters.js prefers this.
	$thumb_id  = get_post_thumbnail_id( $post_id );
	$image_url = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'large' ) : '';

	return [
		'image_url'      => $image_url ?: '',
		'top_label_html' => momentive_resource_top_label_html( $post_id ),
		'schedule_html'  => momentive_resource_schedule_html( $post_id ),
		'cta_label'      => $config['label'],
		'cta_url'        => $config['url'],
		'show_date'      => $show_date,
		'date_formatted' => get_the_date( 'F j, Y', $post_id ),
		// Type-specific corner date (event / on-demand webinar / product overview).
		// null for other types, which use show_date + the post date as before.
		'card_date_html' => momentive_resource_card_date_html( $post_id ),
	];
}

/**
 * Returns the anchor HTML for a resource CTA link.
 *
 * Outputs a `wp-block-read-more`-classed link so it inherits existing CTA
 * button styles, plus `resource-cta` and an `is-{post-type}` modifier for
 * any type-specific overrides.
 *
 * @param int    $post_id  Post to generate the CTA for.
 * @param string $title    Optional post title — appended as a screen-reader-only
 *                         ": {title}" suffix so assistive tech disambiguates
 *                         repeated "Register now" / "Read more" links on a page.
 * @return string          Anchor element HTML, ready to echo.
 */
function momentive_resource_cta_html( int $post_id, string $title = '' ): string {
	if ( ! $post_id ) return '';

	$config    = momentive_resource_cta_config( $post_id );
	$post_type = (string) get_post_type( $post_id );
	$classes   = 'wp-block-read-more resource-cta is-' . sanitize_html_class( $post_type );
	$sr_suffix = $title
		? '<span class="screen-reader-text">: ' . esc_html( $title ) . '</span>'
		: '';

	return sprintf(
		'<a class="%s" href="%s">%s%s</a>',
		esc_attr( $classes ),
		esc_url( $config['url'] ),
		esc_html( $config['label'] ),
		$sr_suffix
	);
}
