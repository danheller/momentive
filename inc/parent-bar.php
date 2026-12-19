<?php
/**
 * Parent bar — a "Momentive Software" button in the header's top bar that opens
 * a panel listing the Momentive Software family of products.
 *
 * Active on sites whose profile sets parent_bar.role = 'child' (GiveSmart, MIP).
 * The panel content comes from inc/parent-panel.php (cached copy of the parent
 * site's list, with a bundled fallback). Nothing here is editable per site and
 * there are no per-site look options: navy bar, left drawer, visible on mobile.
 *
 * How it attaches to the header
 *   The header is a template part saved in the database (Site Editor), so its
 *   markup can't be changed from the theme. Same technique as inc/landing-page.php:
 *   a render_block filter on the `header` template part. It
 *     1. finds the existing `.header-topbar__inner` and puts the toggle button
 *        first in it (the "A Momentive Software Company" paragraph, which the
 *        button replaces, is removed), marking `.header-topbar` with `.parent-bar`; or
 *     2. if the header has no top bar, adds a minimal one above the header.
 *   Skipped on pages using the simplified landing header.
 *
 * The panel and its backdrop are printed in wp_footer (before the icon sprite),
 * server-rendered, so the product links are in the page HTML. Closed, the panel
 * is `inert` and hidden. Without JavaScript the button does nothing (it is
 * hidden by CSS until parent-bar.js adds `.js-ready` to the bar).
 *
 * Not verified in a running WordPress (written without a PHP runtime; linted and
 * run against stub functions only).
 *
 * @package momentive
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Set once the toggle has been injected, so the footer prints a panel only when
 * there is a button to open it.
 */
function momentive_parent_bar_state( ?bool $set = null ): bool {
	static $active = false;
	if ( null !== $set ) {
		$active = $set;
	}
	return $active;
}

/**
 * Whether this request should carry the bar at all.
 */
function momentive_parent_bar_enabled(): bool {
	if ( 'child' !== momentive_parent_bar_role() || is_admin() || is_feed() ) {
		return false;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return false;
	}
	if ( function_exists( 'momentive_is_landing_header' ) && momentive_is_landing_header() ) {
		return false;
	}
	return (bool) momentive_parent_panel_data();
}

/**
 * Parent company name for the bar: brand.parent.name, else the panel heading.
 */
function momentive_parent_bar_name( array $data ): string {
	$parent = momentive_brand( 'parent', [] );
	$name   = is_array( $parent ) ? (string) ( $parent['name'] ?? '' ) : '';
	return '' !== $name ? $name : (string) $data['heading'];
}

/**
 * The toggle button markup.
 */
function momentive_parent_bar_toggle_html( array $data ): string {
	$name  = momentive_parent_bar_name( $data );
	$label = sprintf(
		/* translators: %s: parent company name, e.g. "Momentive Software" */
		__( '%s products', 'momentive' ),
		$name
	);

	$chev = '<svg class="parent-bar__chev" viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	$x    = '<svg class="parent-bar__x" viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="m3 3 6 6M9 3 3 9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>';

	return '<button type="button" class="parent-bar__toggle" aria-expanded="false" aria-controls="parent-panel" aria-label="' . esc_attr( $label ) . '">'
		. '<span class="parent-bar__logo" aria-hidden="true"></span>'
		. '<span class="parent-bar__name">' . esc_html( $name ) . '</span>'
		. '<span class="parent-bar__pill" aria-hidden="true">'
		. '<span class="parent-bar__label"><span class="parent-bar__label-open">' . esc_html__( 'Our products', 'momentive' ) . '</span><span class="parent-bar__label-close">' . esc_html__( 'Close', 'momentive' ) . '</span></span>'
		. $chev . $x
		. '</span></button>';
}

/**
 * Inject the toggle into the header template part's rendered HTML.
 * Pure string work (no globals) so it can be tested on saved markup.
 *
 * @return string The new HTML, or $html unchanged when already done.
 */
function momentive_parent_bar_inject( string $html, string $toggle ): string {
	if ( false !== strpos( $html, 'parent-bar__toggle' ) ) {
		return $html;
	}

	// 1. Existing top bar: toggle first inside .header-topbar__inner.
	$done = 0;
	$out  = preg_replace_callback(
		'/(<div\b[^>]*\bclass="[^"]*\bheader-topbar__inner\b[^"]*"[^>]*>)/',
		static function ( array $m ) use ( $toggle ): string {
			return $m[1] . $toggle;
		},
		$html,
		1,
		$done
	);

	if ( $done && null !== $out ) {
		// Mark the bar, and drop "A Momentive Software Company" (the button says it).
		$out = preg_replace(
			'/(<div\b[^>]*\bclass="[^"]*\bheader-topbar\b)([^"]*")/',
			'$1 parent-bar$2',
			$out,
			1
		);
		$out = preg_replace( '/<p\b[^>]*\bclass="[^"]*\bheader-parent\b[^"]*"[^>]*>.*?<\/p>\s*/s', '', $out, 1 );
		return (string) $out;
	}

	// 2. No top bar: add one as the first child of the header element.
	$bar = '<div class="wp-block-group header-topbar parent-bar"><div class="wp-block-group header-topbar__inner">' . $toggle . '</div></div>';
	$out = preg_replace_callback(
		'/^(\s*<[a-z][a-z0-9]*\b[^>]*>)/i',
		static function ( array $m ) use ( $bar ): string {
			return $m[1] . $bar;
		},
		$html,
		1,
		$done
	);

	return $done && null !== $out ? $out : $html;
}

add_filter( 'render_block', function ( string $content, array $block ): string {
	if ( 'core/template-part' !== ( $block['blockName'] ?? '' ) || 'header' !== ( $block['attrs']['slug'] ?? '' ) ) {
		return $content;
	}
	if ( momentive_parent_bar_state() || ! momentive_parent_bar_enabled() ) {
		return $content;
	}

	$data   = momentive_parent_panel_data();
	$result = momentive_parent_bar_inject( $content, momentive_parent_bar_toggle_html( $data ) );
	if ( $result !== $content ) {
		momentive_parent_bar_state( true );
	}
	return $result;
}, 20, 2 );

/**
 * Host without "www.", for telling which product is "this site".
 */
function momentive_parent_bar_host( string $url ): string {
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	return preg_replace( '/^www\./i', '', strtolower( $host ) );
}

/**
 * The panel (and backdrop), printed at the end of the page.
 */
function momentive_parent_bar_print_panel(): void {
	if ( ! momentive_parent_bar_state() ) {
		return;
	}
	$data = momentive_parent_panel_data();
	if ( ! $data ) {
		return;
	}

	$items = (array) apply_filters( 'momentive_parent_panel_items', $data['items'] );
	usort( $items, static fn( array $a, array $b ): int => strcasecmp( $a['name'], $b['name'] ) );

	// Hosts that mean "this site": the one being served right now, plus the profile's match_hosts.
	$here = array_merge( [ momentive_parent_bar_host( home_url( '/' ) ) ], momentive_parent_bar_config()['match_hosts'] );
	$utm  = [
		'utm_source'   => momentive_parent_bar_config()['utm_source'],
		'utm_medium'   => 'parent-bar',
		'utm_campaign' => 'all-products',
	];

	$name = momentive_parent_bar_name( $data );
	/* translators: %s: parent company name */
	$aria = sprintf( __( '%s products', 'momentive' ), $name );

	echo '<div class="parent-panel__scrim" data-parent-scrim hidden></div>';
	echo '<aside id="parent-panel" class="parent-panel" aria-label="' . esc_attr( $aria ) . '" inert><div class="parent-panel__inner">';
	echo '<button type="button" class="parent-panel__close" aria-label="' . esc_attr__( 'Close', 'momentive' ) . '"><svg viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="m3 3 6 6M9 3 3 9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></button>';

	echo '<div class="parent-panel__intro"><h2>' . esc_html( $data['heading'] ) . '</h2>';
	if ( '' !== $data['summary'] ) {
		echo '<p>' . esc_html( $data['summary'] ) . '</p>';
	}
	if ( '' !== $data['about']['url'] && '' !== $data['about']['label'] ) {
		echo '<a class="parent-panel__about" href="' . esc_url( add_query_arg( $utm, $data['about']['url'] ) ) . '">' . esc_html( $data['about']['label'] ) . ' &rarr;</a>';
	}
	echo '</div>';

	echo '<section class="parent-panel__group"><h3>' . esc_html__( 'Our products', 'momentive' ) . '</h3><ul class="parent-panel__list">';
	foreach ( $items as $item ) {
		$current = in_array( momentive_parent_bar_host( $item['url'] ), $here, true );
		$style   = $item['accent'] ? ' style="--icon-link-accent:' . esc_attr( $item['accent'] ) . '"' : '';

		if ( $item['icon'] ) {
			$icon = '<span class="parent-panel__icon" aria-hidden="true">' . momentive_render_icon( $item['icon'] ) . '</span>';
		} else {
			$icon = '<span class="parent-panel__icon parent-panel__icon--tile" aria-hidden="true">' . esc_html( mb_substr( $item['name'], 0, 1 ) ) . '</span>';
		}

		$href = $current ? home_url( '/' ) : add_query_arg( $utm, $item['url'] );

		echo '<li class="parent-panel__item' . ( $current ? ' is-current' : '' ) . '"' . $style . '>';
		echo '<a href="' . esc_url( $href ) . '"' . ( $current ? ' aria-current="true"' : '' ) . '>' . $icon;
		echo '<span><span class="parent-panel__name">' . esc_html( $item['name'] );
		if ( $current ) {
			echo '<span class="parent-panel__here">' . esc_html__( 'You are here', 'momentive' ) . '</span>';
		}
		echo '</span>';
		if ( '' !== $item['tagline'] ) {
			echo '<span class="parent-panel__tag">' . esc_html( $item['tagline'] ) . '</span>';
		}
		echo '</span></a></li>';
	}
	echo '</ul></section>';

	if ( '' !== $data['updated'] ) {
		echo '<p class="parent-panel__foot">' . esc_html( sprintf( /* translators: %s: date */ __( 'Updated %s.', 'momentive' ), wp_date( get_option( 'date_format' ), strtotime( $data['updated'] ) ) ) ) . '</p>';
	}

	echo '</div></aside>';
}
// Before the icon sprite (wp_footer priority 20) so the panel's icons get into it.
add_action( 'wp_footer', 'momentive_parent_bar_print_panel', 5 );

/**
 * Stylesheet + script, only when a bar was actually injected. The header is
 * rendered after wp_enqueue_scripts, so these are enqueued from wp_footer's
 * start for the script and via late style printing for the CSS: the CSS must
 * be in <head> to avoid a flash, so it is enqueued early whenever the bar is
 * *expected* (child site, data present, not a landing header), and the bar's
 * actual presence only decides the panel and script.
 */
add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! momentive_parent_bar_enabled() ) {
		return;
	}
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'momentive-parent-bar',
		$uri . '/assets/css/parent-bar.css',
		[ 'momentive' ],
		(string) filemtime( $dir . '/assets/css/parent-bar.css' )
	);
	wp_enqueue_script(
		'momentive-parent-bar',
		$uri . '/assets/js/parent-bar.js',
		[],
		(string) filemtime( $dir . '/assets/js/parent-bar.js' ),
		[ 'in_footer' => true, 'strategy' => 'defer' ]
	);
}, 20 );
