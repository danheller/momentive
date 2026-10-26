<?php
/**
 * Security headers — Content-Security-Policy (Report-Only).
 *
 * Sent as Report-Only so nothing breaks while the allowlist is tuned: the
 * browser console logs "[Report Only] Refused to load…" for each violation
 * instead of blocking it. Review on staging (forms, Wistia, analytics, editor),
 * add the missing origins below, then flip MOMENTIVE_CSP_ENFORCE to true
 * (wp-config.php) or change $header_name.
 *
 * 'unsafe-inline' is required for now: WordPress core, block styles and
 * pasted HubSpot/Wistia embed codes all emit inline <script>/<style>.
 * Tightening that means nonces and is a later step.
 *
 * Per-site origins come from the site profile's `csp_sources` (see below).
 *
 * Skipped in wp-admin / login — the admin loads far too much inline code to
 * allowlist sensibly.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'send_headers', function (): void {
	if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}

	// Structural policy shared by every site. Third-party origins (HubSpot, Wistia,
	// analytics, consent and marketing tags, embeds…) are per-site: they live in
	// the active profile's `csp_sources` (config/profiles/{profile}.php), keyed by
	// directive, and are appended to the lists below. A site with no `csp_sources`
	// gets a self-only policy, which in Report-Only mode just logs violations.
	$sources = [
		'default-src'     => [ "'self'" ],
		'script-src'      => [ "'self'", "'unsafe-inline'", "'unsafe-eval'" ],
		'worker-src'      => [ "'self'", 'blob:' ],
		'style-src'       => [ "'self'", "'unsafe-inline'" ],
		'img-src'         => [ "'self'", 'data:', 'blob:', 'https:' ],
		'font-src'        => [ "'self'", 'data:' ],
		'media-src'       => [ "'self'", 'blob:' ],
		'connect-src'     => [ "'self'" ],
		'frame-src'       => [ "'self'" ],
		'object-src'      => [ "'none'" ],
		'base-uri'        => [ "'self'" ],
		'form-action'     => [ "'self'" ],
		'frame-ancestors' => [ "'self'" ],
	];

	if ( function_exists( 'momentive_site_config_value' ) ) {
		foreach ( (array) momentive_site_config_value( 'csp_sources', [] ) as $directive => $origins ) {
			$sources[ $directive ] = array_merge( $sources[ $directive ] ?? [], (array) $origins );
		}
	}

	/** Add/remove origins per environment: add_filter( 'momentive_csp_sources', … ) */
	$sources = apply_filters( 'momentive_csp_sources', $sources );

	$enforce = defined( 'MOMENTIVE_CSP_ENFORCE' ) && MOMENTIVE_CSP_ENFORCE;

	// Browsers ignore frame-ancestors in a Report-Only policy (and log an error
	// for every page load), so only send it once the policy is enforced.
	if ( ! $enforce ) {
		unset( $sources['frame-ancestors'] );
	}

	$policy = implode( '; ', array_map(
		fn( $directive, $values ) => $directive . ' ' . implode( ' ', array_unique( $values ) ),
		array_keys( $sources ),
		$sources
	) );

	$header_name = $enforce
		? 'Content-Security-Policy'
		: 'Content-Security-Policy-Report-Only';

	header( $header_name . ': ' . $policy );
} );
