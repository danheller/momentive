<?php
/**
 * Parent panel — the "Momentive Software family" content shown by the parent bar.
 *
 * One site owns this content (the SOURCE, momentivesoftware.com); every other
 * site that carries the parent bar (a CHILD: GiveSmart, MIP, …) shows a copy.
 * Nobody edits the panel on a child site, so an update is made once.
 *
 * Roles come from the site profile (config/profiles/{profile}.php):
 *
 *   'parent_bar' => [
 *       'role'       => 'child' | 'source',  // anything else = this module does nothing
 *       'feed_url'   => '…',                 // child only; default: brand.parent.url + /wp-json/momentive/v1/parent-panel
 *       'utm_source' => 'givesmart',         // child only; default: sanitized brand short_name
 *       'match_hosts'=> [ 'givesmart.com', … ], // child only; every host this site is served from (live, staging, …),
 *                                            // so the panel can mark "You are here" when the feed lists the live URL
 *   ],
 *
 * SOURCE
 *   - Settings → Parent Panel (ACF options page, acf-json/group_6b4e0c2a0001.json)
 *     holds the heading, summary, "About" link and the product list.
 *   - GET /wp-json/momentive/v1/parent-panel publishes it as JSON.
 *   - With no products entered yet it serves the bundled copy
 *     (config/parent-panel.json); `wp momentive parent-panel seed` copies that
 *     into the options page as a starting point.
 *
 * CHILD
 *   - Reads a cached copy of the source's JSON. The copy is refreshed in the
 *     background (daily WP-Cron, plus a one-off when the copy is missing or
 *     older than 26 hours), never during a page view, so a slow or down source
 *     can't slow this site. Every page is rendered on the server from that copy,
 *     so the links are in the HTML for crawlers and there is no layout shift.
 *   - Until the first fetch succeeds (or if the source is unreachable and the
 *     cache is empty) the bundled config/parent-panel.json is used.
 *   - `wp momentive parent-panel refresh` fetches now; `show` prints what is
 *     currently being used and where it came from.
 *
 * All data is run through momentive_parent_panel_sanitize() before it is cached
 * or served: https links only, icon slugs must exist in assets/icons/, hex
 * colours only, at most 40 products.
 *
 * Rendering lives in inc/parent-bar.php.
 *
 * @package momentive
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const MOMENTIVE_PARENT_PANEL_CACHE   = 'momentive_parent_panel_cache';   // [ 'fetched' => int, 'data' => array ]  (not autoloaded)
const MOMENTIVE_PARENT_PANEL_STATUS  = 'momentive_parent_panel_status';  // [ 'time' => int, 'ok' => bool, 'message' => string ]
const MOMENTIVE_PARENT_PANEL_STATE   = 'momentive_parent_panel_state';   // source only: [ 'hash' => string, 'updated' => 'Y-m-d' ]
const MOMENTIVE_PARENT_PANEL_MAX_AGE = 26 * HOUR_IN_SECONDS;
const MOMENTIVE_PARENT_PANEL_MAX_ITEMS = 40;

/* -----------------------------------------------------------------------------
   Config
----------------------------------------------------------------------------- */

/**
 * The profile's `parent_bar` settings, normalised.
 *
 * @return array{role:string,feed_url:string,utm_source:string,match_hosts:string[]}
 */
function momentive_parent_bar_config(): array {
	$cfg = momentive_site_config_value( 'parent_bar', [] );
	$cfg = is_array( $cfg ) ? $cfg : [];

	$role = (string) ( $cfg['role'] ?? '' );

	$utm = sanitize_key( (string) ( $cfg['utm_source'] ?? '' ) );
	if ( '' === $utm ) {
		$utm = sanitize_title( (string) momentive_brand( 'short_name', get_bloginfo( 'name' ) ) );
	}

	// Hosts may be given as bare hosts or full URLs; stored as lower-case hosts without "www.".
	$hosts = [];
	foreach ( (array) ( $cfg['match_hosts'] ?? [] ) as $h ) {
		$h = (string) $h;
		$h = strtolower( (string) ( false !== strpos( $h, '//' ) ? wp_parse_url( $h, PHP_URL_HOST ) : trim( $h, " /\t" ) ) );
		$h = preg_replace( '/^www\./', '', $h );
		if ( '' !== $h ) {
			$hosts[] = $h;
		}
	}

	return [
		'role'        => in_array( $role, [ 'child', 'source' ], true ) ? $role : '',
		'feed_url'    => (string) ( $cfg['feed_url'] ?? '' ),
		'utm_source'  => $utm,
		'match_hosts' => array_values( array_unique( $hosts ) ),
	];
}

/**
 * 'child', 'source' or '' (module inactive on this site).
 */
function momentive_parent_bar_role(): string {
	return momentive_parent_bar_config()['role'];
}

/**
 * Where a child fetches the source's JSON. Override with the
 * MOMENTIVE_PARENT_PANEL_FEED constant (e.g. a staging source in wp-config.php)
 * or the `momentive_parent_panel_feed_url` filter.
 */
function momentive_parent_panel_feed_url(): string {
	if ( defined( 'MOMENTIVE_PARENT_PANEL_FEED' ) && MOMENTIVE_PARENT_PANEL_FEED ) {
		$url = (string) MOMENTIVE_PARENT_PANEL_FEED;
	} else {
		$url = momentive_parent_bar_config()['feed_url'];
		if ( '' === $url ) {
			$parent = momentive_brand( 'parent', [] );
			$base   = is_array( $parent ) ? (string) ( $parent['url'] ?? '' ) : '';
			$url    = '' !== $base ? trailingslashit( $base ) . 'wp-json/momentive/v1/parent-panel' : '';
		}
	}

	return esc_url_raw( (string) apply_filters( 'momentive_parent_panel_feed_url', $url ), [ 'https', 'http' ] );
}

/* -----------------------------------------------------------------------------
   Sanitising (applied to bundled, fetched and options-page data alike)
----------------------------------------------------------------------------- */

/**
 * Validate and clean one panel payload. Returns null when it has no usable
 * products, so callers fall back instead of rendering an empty panel.
 *
 * @param mixed $raw Decoded JSON / assembled array.
 * @return array{heading:string,summary:string,about:array{label:string,url:string},items:array<int,array{name:string,tagline:string,url:string,accent:string,icon:string}>,updated:string}|null
 */
function momentive_parent_panel_sanitize( $raw ): ?array {
	if ( ! is_array( $raw ) ) {
		return null;
	}

	$icons = function_exists( 'momentive_get_available_icons' ) ? momentive_get_available_icons() : [];
	$items = [];

	foreach ( array_slice( (array) ( $raw['items'] ?? [] ), 0, MOMENTIVE_PARENT_PANEL_MAX_ITEMS ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$name = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
		$url  = esc_url_raw( (string) ( $row['url'] ?? '' ), [ 'https' ] );
		if ( '' === $name || '' === $url ) {
			continue;
		}
		$icon = sanitize_key( (string) ( $row['icon'] ?? '' ) );

		$items[] = [
			'name'    => $name,
			'tagline' => sanitize_text_field( (string) ( $row['tagline'] ?? '' ) ),
			'url'     => $url,
			'accent'  => (string) sanitize_hex_color( (string) ( $row['accent'] ?? '' ) ),
			'icon'    => isset( $icons[ $icon ] ) ? $icon : '',
		];
	}

	if ( ! $items ) {
		return null;
	}

	$about   = is_array( $raw['about'] ?? null ) ? $raw['about'] : [];
	$heading = sanitize_text_field( (string) ( $raw['heading'] ?? '' ) );
	$label   = sanitize_text_field( (string) ( $raw['bar_label'] ?? '' ) );
	$updated = (string) ( $raw['updated'] ?? '' );

	return [
		'heading' => '' !== $heading ? $heading : 'Momentive Software',
		'bar_label' => '' !== $label ? $label : 'Momentive Software', // text on the header button
		'summary' => sanitize_textarea_field( (string) ( $raw['summary'] ?? '' ) ),
		'about'   => [
			'label' => sanitize_text_field( (string) ( $about['label'] ?? '' ) ),
			'url'   => esc_url_raw( (string) ( $about['url'] ?? '' ), [ 'https' ] ),
		],
		'items'   => $items,
		'updated' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $updated ) ? $updated : '',
	];
}

/* -----------------------------------------------------------------------------
   Sources of data
----------------------------------------------------------------------------- */

/**
 * The copy that ships with the theme (config/parent-panel.json).
 */
function momentive_parent_panel_bundled(): ?array {
	static $bundled = false;
	if ( false !== $bundled ) {
		return $bundled;
	}

	$file    = get_template_directory() . '/config/parent-panel.json';
	$json    = is_readable( $file ) ? file_get_contents( $file ) : false;
	$bundled = false !== $json ? momentive_parent_panel_sanitize( json_decode( $json, true ) ) : null;

	return $bundled;
}

/**
 * Source site: the panel as edited on Settings → Parent Panel, or null while
 * no products have been entered.
 */
function momentive_parent_panel_from_options(): ?array {
	if ( ! function_exists( 'get_field' ) ) {
		return null;
	}

	$rows = get_field( 'parent_panel_items', 'option' );
	if ( ! is_array( $rows ) || ! $rows ) {
		return null;
	}

	$items = [];
	foreach ( $rows as $row ) {
		$items[] = [
			'name'    => $row['product_name'] ?? '',
			'tagline' => $row['product_tagline'] ?? '',
			'url'     => $row['product_url'] ?? '',
			'accent'  => $row['product_accent'] ?? '',
			'icon'    => $row['product_icon'] ?? '',
		];
	}

	$about = get_field( 'parent_panel_about', 'option' );
	$state = get_option( MOMENTIVE_PARENT_PANEL_STATE, [] );

	return momentive_parent_panel_sanitize( [
		'heading' => get_field( 'parent_panel_heading', 'option' ),
		'bar_label' => get_field( 'parent_panel_bar_label', 'option' ),
		'summary' => get_field( 'parent_panel_summary', 'option' ),
		'about'   => [
			'label' => is_array( $about ) ? ( $about['title'] ?? '' ) : '',
			'url'   => is_array( $about ) ? ( $about['url'] ?? '' ) : '',
		],
		'items'   => $items,
		'updated' => is_array( $state ) ? ( $state['updated'] ?? '' ) : '',
	] );
}

/**
 * Where the data in use comes from, for `wp momentive parent-panel show`.
 */
function momentive_parent_panel_origin(): string {
	if ( 'source' === momentive_parent_bar_role() ) {
		return momentive_parent_panel_from_options() ? 'options page (Settings → Parent Panel)' : 'bundled config/parent-panel.json (options page is empty)';
	}
	$cache = get_option( MOMENTIVE_PARENT_PANEL_CACHE );
	return is_array( $cache ) && is_array( $cache['data'] ?? null )
		? 'cached copy of ' . momentive_parent_panel_feed_url() . ' (fetched ' . wp_date( 'Y-m-d H:i', (int) ( $cache['fetched'] ?? 0 ) ) . ')'
		: 'bundled config/parent-panel.json (nothing cached yet)';
}

/**
 * The panel data this site should use right now. Never makes an HTTP request.
 */
function momentive_parent_panel_data(): ?array {
	static $data = false;
	if ( false !== $data ) {
		return $data;
	}

	$role = momentive_parent_bar_role();
	if ( '' === $role ) {
		return $data = null;
	}

	if ( 'source' === $role ) {
		$found = momentive_parent_panel_from_options() ?: momentive_parent_panel_bundled();
	} else {
		$cache = get_option( MOMENTIVE_PARENT_PANEL_CACHE );
		$found = is_array( $cache ) && is_array( $cache['data'] ?? null ) ? $cache['data'] : null;
		$fresh = is_array( $cache ) && ( time() - (int) ( $cache['fetched'] ?? 0 ) ) < MOMENTIVE_PARENT_PANEL_MAX_AGE;
		if ( ! $fresh ) {
			momentive_parent_panel_schedule_refresh();
		}
		$found = $found ?: momentive_parent_panel_bundled();
	}

	$filtered = apply_filters( 'momentive_parent_panel_data', $found );
	return $data = is_array( $filtered ) ? $filtered : null;
}

/* -----------------------------------------------------------------------------
   Child: fetching, caching, scheduling
----------------------------------------------------------------------------- */

/**
 * Fetch the source's JSON now and cache it. Returns the data, or a WP_Error
 * (the previous cached copy is left in place on any failure).
 *
 * @return array|WP_Error
 */
function momentive_parent_panel_refresh() {
	$url = momentive_parent_panel_feed_url();

	$result = '' === $url
		? new WP_Error( 'no_feed', 'No feed URL: set parent_bar.feed_url or brand.parent.url in the site profile.' )
		: wp_safe_remote_get( $url, [
			'timeout'             => 8,
			'redirection'         => 3,
			'limit_response_size' => 200 * KB_IN_BYTES,
			'headers'             => [ 'Accept' => 'application/json' ],
			'user-agent'          => 'Momentive-ParentPanel/1; ' . home_url( '/' ),
		] );

	if ( ! is_wp_error( $result ) ) {
		$code = (int) wp_remote_retrieve_response_code( $result );
		$data = 200 === $code ? momentive_parent_panel_sanitize( json_decode( (string) wp_remote_retrieve_body( $result ), true ) ) : null;
		if ( null === $data ) {
			$result = new WP_Error( 'bad_feed', 200 === $code ? 'The feed did not contain a usable product list.' : "The feed answered HTTP $code." );
		} else {
			update_option( MOMENTIVE_PARENT_PANEL_CACHE, [ 'fetched' => time(), 'data' => $data ], false );
			update_option( MOMENTIVE_PARENT_PANEL_STATUS, [ 'time' => time(), 'ok' => true, 'message' => '' ], false );
			return $data;
		}
	}

	update_option( MOMENTIVE_PARENT_PANEL_STATUS, [ 'time' => time(), 'ok' => false, 'message' => $result->get_error_message() ], false );
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( 'Momentive parent panel refresh failed: ' . $result->get_error_message() );
	}
	return $result;
}

/**
 * Queue a background refresh, at most one per 15 minutes so an unreachable
 * source can't cause a request storm.
 */
function momentive_parent_panel_schedule_refresh(): void {
	if ( wp_next_scheduled( 'momentive_parent_panel_refresh_now' ) ) {
		return;
	}
	$status = get_option( MOMENTIVE_PARENT_PANEL_STATUS );
	if ( is_array( $status ) && ( time() - (int) ( $status['time'] ?? 0 ) ) < 15 * MINUTE_IN_SECONDS ) {
		return;
	}
	wp_schedule_single_event( time() + 30, 'momentive_parent_panel_refresh_now' );
}

add_action( 'momentive_parent_panel_refresh_now', 'momentive_parent_panel_refresh' );
add_action( 'momentive_parent_panel_refresh_daily', 'momentive_parent_panel_refresh' );

add_action( 'init', function (): void {
	if ( 'child' === momentive_parent_bar_role() && ! wp_next_scheduled( 'momentive_parent_panel_refresh_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'momentive_parent_panel_refresh_daily' );
	}
} );

/* -----------------------------------------------------------------------------
   Source: options page + JSON feed
----------------------------------------------------------------------------- */

add_action( 'init', function (): void {
	if ( 'source' !== momentive_parent_bar_role() || ! function_exists( 'acf_add_options_sub_page' ) ) {
		return;
	}
	acf_add_options_sub_page( [
		'page_title'  => 'Parent Panel',
		'menu_title'  => 'Parent Panel',
		'menu_slug'   => 'momentive-parent-panel',
		'parent_slug' => 'options-general.php',
		'capability'  => 'manage_options',
	] );
} );

/**
 * Icon choices for the product select: every file in assets/icons/.
 */
add_filter( 'acf/load_field/key=field_6b4e0c2a1009', function ( array $field ): array {
	$field['choices'] = [ '' => 'None (shows the first letter on the product colour)' ] + momentive_get_available_icons();
	return $field;
} );

/**
 * Remember when the published content last changed, for the feed's `updated`.
 */
add_action( 'acf/save_post', function ( $post_id ): void {
	if ( 'options' !== $post_id || 'source' !== momentive_parent_bar_role() ) {
		return;
	}
	$current = momentive_parent_panel_from_options();
	if ( ! $current ) {
		return;
	}
	unset( $current['updated'] );
	$hash  = md5( (string) wp_json_encode( $current ) );
	$state = get_option( MOMENTIVE_PARENT_PANEL_STATE, [] );
	if ( ! is_array( $state ) || ( $state['hash'] ?? '' ) !== $hash ) {
		update_option( MOMENTIVE_PARENT_PANEL_STATE, [ 'hash' => $hash, 'updated' => wp_date( 'Y-m-d' ) ], false );
	}
}, 30 );

add_action( 'admin_notices', function (): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || false === strpos( (string) $screen->id, 'momentive-parent-panel' ) || 'source' !== momentive_parent_bar_role() ) {
		return;
	}
	if ( momentive_parent_panel_from_options() ) {
		echo '<div class="notice notice-info"><p>Changes here appear in the Momentive Software panel on every site that carries it within about a day (each site refreshes its copy daily).</p></div>';
	} else {
		echo '<div class="notice notice-warning"><p>No products entered yet, so the feed is serving the copy bundled with the theme (<code>config/parent-panel.json</code>). Add products below to take over, or run <code>wp momentive parent-panel seed</code> to start from the bundled list.</p></div>';
	}
} );

add_action( 'rest_api_init', function (): void {
	if ( 'source' !== momentive_parent_bar_role() ) {
		return;
	}
	register_rest_route( 'momentive/v1', '/parent-panel', [
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$data = momentive_parent_panel_data();
			if ( ! $data ) {
				return new WP_Error( 'momentive_no_panel', 'No panel content available.', [ 'status' => 404 ] );
			}
			$data['version'] = 1;
			$response        = new WP_REST_Response( $data );
			$response->header( 'Cache-Control', 'public, max-age=3600' );
			return $response;
		},
	] );
} );

/* -----------------------------------------------------------------------------
   Child: Settings → Parent Panel (status + "Refresh now")
----------------------------------------------------------------------------- */

add_action( 'admin_menu', function (): void {
	if ( 'child' !== momentive_parent_bar_role() ) {
		return;
	}
	add_options_page( 'Parent Panel', 'Parent Panel', 'manage_options', 'momentive-parent-panel', 'momentive_parent_panel_render_admin_page' );
} );

function momentive_parent_panel_render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$data   = momentive_parent_panel_data();
	$cache  = get_option( MOMENTIVE_PARENT_PANEL_CACHE );
	$status = get_option( MOMENTIVE_PARENT_PANEL_STATUS );
	$fmt    = 'M j, Y g:i a';
	$result = isset( $_GET['refreshed'] ) ? sanitize_key( wp_unslash( $_GET['refreshed'] ) ) : '';

	echo '<div class="wrap"><h1>Parent Panel</h1>';

	if ( 'ok' === $result ) {
		echo '<div class="notice notice-success is-dismissible"><p>Fetched the latest panel from the parent site.</p></div>';
	} elseif ( 'fail' === $result ) {
		echo '<div class="notice notice-error is-dismissible"><p>Could not refresh: ' . esc_html( is_array( $status ) ? (string) ( $status['message'] ?? '' ) : '' ) . ' The previous copy is still in use.</p></div>';
	}

	echo '<p>The "Momentive Software" panel in the header is managed on the parent site and copied here automatically about once a day. Nothing is edited on this site.</p>';
	echo '<table class="widefat striped" style="max-width:48rem"><tbody>';
	printf( '<tr><th scope="row">Source</th><td><code>%s</code></td></tr>', esc_html( momentive_parent_panel_feed_url() ?: '(not configured)' ) );
	printf( '<tr><th scope="row">Showing</th><td>%s</td></tr>', esc_html( momentive_parent_panel_origin() ) );
	printf( '<tr><th scope="row">Products</th><td>%d</td></tr>', $data ? count( $data['items'] ) : 0 );
	if ( is_array( $cache ) && ! empty( $cache['fetched'] ) ) {
		printf( '<tr><th scope="row">Last successful fetch</th><td>%s</td></tr>', esc_html( wp_date( $fmt, (int) $cache['fetched'] ) ) );
	}
	if ( is_array( $status ) && ! empty( $status['time'] ) ) {
		printf(
			'<tr><th scope="row">Last attempt</th><td>%s — %s</td></tr>',
			esc_html( wp_date( $fmt, (int) $status['time'] ) ),
			! empty( $status['ok'] ) ? 'succeeded' : 'failed: ' . esc_html( (string) ( $status['message'] ?? '' ) )
		);
	}
	$next = wp_next_scheduled( 'momentive_parent_panel_refresh_daily' );
	printf( '<tr><th scope="row">Next automatic refresh</th><td>%s</td></tr>', $next ? esc_html( wp_date( $fmt, $next ) ) : 'not scheduled yet (it is scheduled on the next page load)' );
	echo '</tbody></table>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:1rem">';
	echo '<input type="hidden" name="action" value="momentive_parent_panel_refresh">';
	wp_nonce_field( 'momentive_parent_panel_refresh' );
	submit_button( 'Refresh now', 'primary', 'submit', false );
	echo '</form></div>';
}

add_action( 'admin_post_momentive_parent_panel_refresh', function (): void {
	if ( ! current_user_can( 'manage_options' ) || 'child' !== momentive_parent_bar_role() ) {
		wp_die( 'You are not allowed to do that.', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'momentive_parent_panel_refresh' );

	$result = momentive_parent_panel_refresh();
	wp_safe_redirect( add_query_arg( 'refreshed', is_wp_error( $result ) ? 'fail' : 'ok', admin_url( 'options-general.php?page=momentive-parent-panel' ) ) );
	exit;
} );

/* -----------------------------------------------------------------------------
   WP-CLI:  wp momentive parent-panel <show|refresh|seed>
----------------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'momentive parent-panel', function ( array $args ): void {
		$action = $args[0] ?? 'show';
		$role   = momentive_parent_bar_role();

		if ( '' === $role ) {
			WP_CLI::error( 'This site\'s profile has no parent_bar.role, so the parent panel is inactive.' );
		}

		if ( 'refresh' === $action ) {
			if ( 'child' !== $role ) {
				WP_CLI::error( 'Only child sites fetch a feed; this site is the source.' );
			}
			$result = momentive_parent_panel_refresh();
			if ( is_wp_error( $result ) ) {
				WP_CLI::error( $result->get_error_message() );
			}
			WP_CLI::success( sprintf( 'Fetched %d products from %s.', count( $result['items'] ), momentive_parent_panel_feed_url() ) );
			return;
		}

		if ( 'seed' === $action ) {
			if ( 'source' !== $role ) {
				WP_CLI::error( 'Only the source site has an options page to seed.' );
			}
			$bundled = momentive_parent_panel_bundled();
			if ( ! $bundled || ! function_exists( 'update_field' ) ) {
				WP_CLI::error( 'Bundled copy or ACF is not available.' );
			}
			$rows = [];
			foreach ( $bundled['items'] as $item ) {
				$rows[] = [
					'product_name'    => $item['name'],
					'product_tagline' => $item['tagline'],
					'product_url'     => $item['url'],
					'product_accent'  => $item['accent'],
					'product_icon'    => $item['icon'],
				];
			}
			update_field( 'parent_panel_heading', $bundled['heading'], 'option' );
			update_field( 'parent_panel_bar_label', $bundled['bar_label'], 'option' );
			update_field( 'parent_panel_summary', $bundled['summary'], 'option' );
			update_field( 'parent_panel_about', [ 'title' => $bundled['about']['label'], 'url' => $bundled['about']['url'], 'target' => '' ], 'option' );
			update_field( 'parent_panel_items', $rows, 'option' );
			WP_CLI::success( sprintf( 'Seeded %d products from the bundled copy.', count( $rows ) ) );
			return;
		}

		$data = momentive_parent_panel_data();
		WP_CLI::log( 'Role:   ' . $role );
		WP_CLI::log( 'Source: ' . momentive_parent_panel_origin() );
		$status = get_option( MOMENTIVE_PARENT_PANEL_STATUS );
		if ( 'child' === $role && is_array( $status ) ) {
			WP_CLI::log( sprintf( 'Last fetch attempt: %s (%s) %s', wp_date( 'Y-m-d H:i', (int) $status['time'] ), $status['ok'] ? 'ok' : 'failed', (string) $status['message'] ) );
		}
		WP_CLI::log( $data ? (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) : 'No data.' );
	} );
}
