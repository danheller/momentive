<?php
/**
 * Site configuration and module manifest.
 *
 * Lets one copy of the theme serve more than one site (Momentive, GiveSmart).
 * Two parts:
 *
 *   1. Site profile — config/profiles/{profile}.php returns an array of
 *      per-site settings. The profile is chosen by the MOMENTIVE_SITE_PROFILE
 *      constant in wp-config.php (default: "momentive"), overridable via the
 *      `momentive_site_profile` filter.
 *
 *   2. Module manifest — momentive_module_registry() lists, in load order,
 *      every block and inc/ module functions.php pulls in, each tagged with the
 *      feature that owns it (or null = always on). functions.php loops over
 *      momentive_module_files() at file scope, so included files keep global
 *      scope exactly as with a bare require.
 *
 * Feature switches are deploy-time decisions made in code, deliberately not an
 * editor-facing UI: turning a CPT off changes rewrite rules, ACF location
 * rules, patterns and cross-CPT queries. Anything editors should control
 * (branding copy, links, defaults) belongs in an ACF options page instead.
 *
 * Default: a feature not named in the profile is ENABLED.
 *
 * This file must load before any module that calls these helpers, so it is
 * required early in functions.php and is never itself listed in the registry.
 *
 * @package momentive
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -----------------------------------------------------------------------------
   Profile + config
----------------------------------------------------------------------------- */

/**
 * Active site profile slug.
 */
function momentive_site_profile(): string {
	$profile = defined( 'MOMENTIVE_SITE_PROFILE' ) ? (string) MOMENTIVE_SITE_PROFILE : 'momentive';
	$profile = sanitize_key( (string) apply_filters( 'momentive_site_profile', $profile ) );
	return '' !== $profile ? $profile : 'momentive';
}

/**
 * Values used when a profile omits a key.
 */
function momentive_site_config_defaults(): array {
	return [
		'scope_term_slug' => 'solutions',
		'product_base'    => 'products', // URL base of the Product CPT (and the overview / comparison URLs under it)
		'product_archive' => true,       // false = no /{base}/ archive, so an editable Page can own that URL
		'csp_sources'     => [],
		'brand'           => [],
		'llms'            => [], // curated llms.txt layer; empty = generated from content types
		'theme_json'      => '',
		'parent_bar'      => [], // 'role' => 'child' | 'source' — see inc/parent-panel.php
		'features'        => [],
	];
}

/**
 * Resolved config for this request: defaults, then the profile file, then the
 * `momentive_site_config` filter. Cached after the first call, so the filter
 * must be registered before functions.php runs (e.g. from an mu-plugin).
 * An unknown or unreadable profile falls back to the Momentive profile.
 */
function momentive_site_config(): array {
	static $config = null;
	if ( null !== $config ) {
		return $config;
	}

	$dir     = get_template_directory() . '/config/profiles/';
	$profile = momentive_site_profile();
	$file    = $dir . $profile . '.php';
	if ( ! is_readable( $file ) ) {
		$file = $dir . 'momentive.php';
	}

	$loaded = is_readable( $file ) ? require $file : [];
	$config = array_replace_recursive( momentive_site_config_defaults(), is_array( $loaded ) ? $loaded : [] );
	$config = apply_filters( 'momentive_site_config', $config, $profile );

	return is_array( $config ) ? $config : momentive_site_config_defaults();
}

/**
 * One top-level config value.
 *
 * @param mixed $default Returned when the key is absent.
 * @return mixed
 */
function momentive_site_config_value( string $key, $default = null ) {
	$config = momentive_site_config();
	return array_key_exists( $key, $config ) ? $config[ $key ] : $default;
}

/* -----------------------------------------------------------------------------
   Brand strings
----------------------------------------------------------------------------- */

/**
 * One value from the profile's `brand` array (name, short_name,
 * llms_summary, llms_case_studies_note, footer…). Returns $default when the
 * profile doesn't set it, so a new site renders neutral output rather than
 * another site's wording.
 *
 * @param mixed $default
 * @return mixed
 */
function momentive_brand( string $key, $default = '' ) {
	$brand = momentive_site_config_value( 'brand', [] );
	return is_array( $brand ) && array_key_exists( $key, $brand ) ? $brand[ $key ] : $default;
}

/* -----------------------------------------------------------------------------
   Product URL base
----------------------------------------------------------------------------- */

/**
 * URL base of the Product CPT: "products" gives /products/{slug}/, "product"
 * gives /product/{slug}/. Set `product_base` in the site profile; the
 * `momentive_product_base` filter can override it. Overview and comparison URLs
 * hang off the same base. After changing it, the rewrite rules re-flush once by
 * themselves (see the stamps in products.php, product-overviews.php and
 * comparisons.php). Slashes are trimmed and each segment is slug-sanitised, so a
 * bad value falls back to "products" rather than breaking the rewrite rules.
 */
function momentive_product_base(): string {
	static $base = null;
	if ( null !== $base ) {
		return $base;
	}

	$raw   = apply_filters( 'momentive_product_base', (string) momentive_site_config_value( 'product_base', 'products' ) );
	$parts = array_filter( array_map( 'sanitize_title', explode( '/', trim( (string) $raw, '/' ) ) ), 'strlen' );
	$base  = $parts ? implode( '/', $parts ) : 'products';

	return $base;
}

/**
 * Whether the Product CPT has its own /{base}/ archive. Profiles whose index
 * is an editable Page at that URL (MIP's /product/) turn it off, because the
 * CPT archive rule would otherwise shadow the Page.
 */
function momentive_product_has_archive(): bool {
	return (bool) apply_filters( 'momentive_product_has_archive', (bool) momentive_site_config_value( 'product_archive', true ) );
}

/* -----------------------------------------------------------------------------
   Features
----------------------------------------------------------------------------- */

/**
 * Hard dependencies between features: feature => features it cannot run without.
 * A feature whose dependency is off is forced off too (logged under WP_DEBUG).
 *
 * First pass, built from the documented architecture. Re-check before relying
 * on it for a new profile: switch the feature off on a dev copy and load the
 * front end, the editor, and the relevant admin list tables.
 */
function momentive_feature_requires(): array {
	return [
		'product-overviews'  => [ 'products', 'webinars' ], // overview-forms calls momentive_webinar_status()
		'resource-relevance' => [ 'solutions' ],
	];
}

/**
 * Whether a feature is on for this site.
 */
function momentive_feature_enabled( string $feature ): bool {
	static $warned = [];

	$features = (array) ( momentive_site_config()['features'] ?? [] );
	$enabled  = array_key_exists( $feature, $features ) ? (bool) $features[ $feature ] : true;

	if ( $enabled ) {
		foreach ( momentive_feature_requires()[ $feature ] ?? [] as $dependency ) {
			if ( ! momentive_feature_enabled( $dependency ) ) {
				$enabled = false;
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG && empty( $warned[ $feature ] ) ) {
					$warned[ $feature ] = true;
					error_log( sprintf( 'Momentive: feature "%s" forced off because "%s" is disabled.', $feature, $dependency ) );
				}
				break;
			}
		}
	}

	return (bool) apply_filters( 'momentive_feature_enabled', $enabled, $feature );
}

/* -----------------------------------------------------------------------------
   Module manifest
----------------------------------------------------------------------------- */

/**
 * Load order for everything functions.php pulls in, by group. Keys are paths
 * relative to the theme root; values are the owning feature, or null when the
 * file is always loaded. PHP keeps insertion order, so this is the load order.
 *
 * Groups mirror where functions.php loaded them before this existed (a block
 * module and an inc/ module can depend on that ordering):
 *   blocks  — section 3.3
 *   content — section 4.0 (post types, taxonomies, resources layer)
 *   admin   — section 7.0
 *
 * Deliberately not listed: defer-styles, page-styles and security-headers
 * (required directly, always on), and inc/acf-groups.php (not loaded by
 * functions.php today).
 */
function momentive_module_registry(): array {
	return [

		'blocks' => [
			'blocks/breadcrumbs/block.php'            => null,
			'blocks/icon-shuffle/block.php'           => null,
			'blocks/resource-filters/block.php'       => null,
			'blocks/table-of-contents/block.php'      => null,
			'blocks/social-share/block.php'           => null,
			'blocks/post-byline/block.php'            => null,
			'blocks/post-cta-button/block.php'        => null,
			'blocks/related-posts/block.php'          => null,
			'blocks/impact-stat/block.php'            => null,
			'blocks/stat-columns/block.php'           => null,
			'blocks/testimonial/block.php'            => null,
			'blocks/accordion/block.php'              => null,
			'blocks/hubspot-form/block.php'           => null,
			'blocks/megamenu-panel/block.php'         => null,
			'blocks/solution-slide/block.php'         => 'solutions',
			'blocks/product-marquee/block.php'        => 'products',
			'blocks/product-card/block.php'           => 'products',
			'blocks/product-solution-tabs/block.php'  => 'products',
			'blocks/back-link/block.php'              => null,
			'blocks/webinar-cta/block.php'            => 'webinars',
			'blocks/webinar-form-heading/block.php'   => 'webinars',
			'blocks/overview-forms/block.php'         => 'product-overviews',
			'blocks/webinar-presenters/block.php'     => 'webinars',
			'blocks/webinar-schedule/block.php'       => 'webinars',
			'blocks/webinar-status/block.php'         => 'webinars',
			'blocks/recording/block.php'              => 'recordings',
			'blocks/podcast-player/block.php'         => 'podcasts',
			'blocks/person/block.php'                 => 'people',
			'blocks/person-metadata/block.php'        => 'people',
			'blocks/linked-products/block.php'        => 'products',
			'blocks/icon-list/block.php'              => null,
			'blocks/solution-resources/block.php'     => 'solutions',
			'blocks/featured-resources/block.php'     => null,
			'blocks/tabs/block.php'                   => null,
			'blocks/tab-panel/block.php'              => null,
			'blocks/layered-graphic/block.php'        => null, // registers the shared assets; must precede its two children
			'blocks/graphic-overlay/block.php'        => null,
			'blocks/graphic-meter/block.php'          => null,
			'blocks/graphic-pill/block.php'           => null,
			'blocks/product-strip/block.php'          => null, // registers the shared assets; must precede its child
			'blocks/product-strip-item/block.php'     => null,
			'blocks/fundraiser-list/block.php'        => 'fundraisers',
			'blocks/previous-studies/block.php'       => null,
			'blocks/wistia-popover/block.php'         => null,
			'blocks/video-lightbox/block.php'         => null,
			'blocks/infographic-preview/block.php'    => null,
			'blocks/modal-card/block.php'             => null,
			'blocks/case-accordion/block.php'         => null,
			'blocks/reviews/block.php'                => null,
			'blocks/star-rating/block.php'            => null,
			'blocks/integration-list/block.php'       => 'integrations',
			'blocks/award-recipient-list/block.php'   => 'award-recipients',
			'blocks/client-marquee/block.php'         => 'clients',
			'blocks/dynamic-post-link/block.php'      => null,
			'blocks/comparison-table/block.php'       => null,
			'blocks/competitor-logo/block.php'        => 'comparisons',
			'blocks/featured-resource/block.php'      => null,
			'blocks/upcoming-events/block.php'        => null,
			'blocks/resource-card-label/block.php'    => null,
			'blocks/resource-schedule/block.php'      => null,
			'blocks/resource-cta/block.php'           => null,
			'blocks/resource-series/block.php'        => null,
		],

		'content' => [
			'inc/icons.php'                           => null,
			'inc/parent-panel.php'                    => 'parent-bar', // Momentive Software panel data: bundled/cached/options + REST feed (no-op without profile parent_bar.role)
			'inc/parent-bar.php'                      => 'parent-bar', // header toggle + panel on child sites
			'inc/image-sizes.php'                     => null, // momentive_image_size(): on-demand intermediate sizes
			'inc/solution-terms.php'                    => null, // solution ⇄ category term helpers; used by always-on modules
			'inc/solutions.php'                       => 'solutions',
			'inc/blog-and-newsroom.php'               => null,
			'inc/people.php'                          => 'people',
			'inc/seo-author.php'                      => 'people',
			'inc/schema-brand.php'                    => null, // parentOrganization/Organization schema, webinar Event/VideoObject, title + meta fallbacks, brand alt text
			'inc/testimonials.php'                    => 'testimonials',
			'inc/faq.php'                             => 'faq',
			'inc/products.php'                        => 'products',
			'inc/webinars.php'                        => 'webinars',
			'inc/recordings.php'                      => 'recordings', // not a post type: a passthrough to what were formerly "assets"
			'inc/case-studies.php'                    => 'case-studies',
			'inc/whitepapers.php'                     => 'whitepapers',
			'inc/videos.php'                          => 'videos',
			'inc/podcasts.php'                        => 'podcasts',
			'inc/podcast-sync.php'                    => 'podcasts', // hourly RSS sync + `wp momentive podcast-sync`
			'inc/infographics.php'                    => 'infographics',
			'inc/events.php'                          => 'events',
			'inc/interactive-tools.php'               => 'interactive-tools',
			'inc/toolkits.php'                        => 'toolkits',
			'inc/guides.php'                          => 'guides',
			'inc/integrations.php'                    => 'integrations',
			'inc/fundraisers.php'                     => 'fundraisers',
			'inc/product-overviews.php'               => 'product-overviews',
			'inc/comparisons.php'                     => 'comparisons', // /products/{p}/alternatives/ hubs + /vs-{competitor}/ pages
			'inc/award-recipients.php'                => 'award-recipients',
			'inc/who-we-serve.php'                    => 'who-we-serve',
			'inc/clients.php'                         => 'clients',
			'inc/resources.php'                       => null, // cross-CPT "Resources" query layer + REST endpoint
			'inc/llms-txt.php'                        => null, // dynamic /llms.txt for AI agents
			'inc/consensus-demo.php'                  => null, // `js-consensus-demo` button → Consensus demo in a modal
			'inc/resource-series.php'                 => null, // `resource-series` taxonomy + series item resolver
			'inc/archive-visibility.php'              => null, // hide_from_archives / hide_from_resource_center toggles
			'inc/search.php'                          => null, // site search: scope, ?type= filter, counts, stylesheet
			'inc/resource-relevance.php'              => 'resource-relevance', // AI-assisted per-child-Solution relevance tagging
			'inc/resource-relevance-browser.php'      => 'resource-relevance', // Solutions submenu + Tagged Solutions column/filter
			'inc/default-card-image.php'              => null, // fallback image for posts with no featured image
			'inc/featured-resource.php'               => null, // Settings → Featured Content options page + helper
			'inc/resource-cta.php'                    => null, // shared resource CTA config/html helper
		],

		'admin' => [
			'inc/announcement-bar-settings.php'       => null,
			'inc/webinar-promo.php'                   => 'webinars',
			'inc/header-footer-edit-buttons.php'      => null, // "Edit Header" / "Edit Footer" hover buttons for editors
			'inc/landing-page.php'                    => null, // simplified header / footer swap via ACF fields
			'inc/ams-quiz.php'                        => 'ams-quiz',
			'inc/last-modified-editor.php'            => null, // Last Modified Date: locked by default, per-save unlock
			'inc/custom-menu-order.php'               => null, // dashboard sidebar menu order
			'inc/patterns.php'                        => null,
			'inc/check-content-for-block.php'         => null, // recursive block-in-content check (incl. patterns)
			'inc/swoop-heading-cleanup.php'           => null, // strip stray &nbsp; in is-style-has-swoop headings
			'inc/bg-rings-animation.php'              => null,
			'inc/disable-comments.php'                => null,
			'inc/admin-columns.php'                   => null,
			'inc/admin-list-compact.php'              => null, // category chips + capped column widths on list tables
			'inc/quick-edit-byline.php'               => 'people', // Byline column + Quick Edit for post_author_ref on Blog / Newsroom
			'inc/admin-dashboard.php'                 => null, // dashboard widgets
		],
	];
}

/**
 * Absolute paths of the enabled modules in one registry group, in load order.
 *
 * functions.php requires these from a top-level foreach (not from inside a
 * function) so each included file runs in global scope, as before.
 *
 * @param string $group 'blocks' | 'content' | 'admin'.
 * @return string[]
 */
function momentive_module_files( string $group ): array {
	$files = [];
	foreach ( momentive_module_registry()[ $group ] ?? [] as $path => $feature ) {
		if ( null !== $feature && ! momentive_feature_enabled( $feature ) ) {
			continue;
		}
		$files[] = get_template_directory() . '/' . $path;
	}
	return $files;
}

/* -----------------------------------------------------------------------------
   Solutions scope (shared category parent term)
----------------------------------------------------------------------------- */

/**
 * The parent term in the shared `category` taxonomy whose children are the
 * "solution" categories. Products, testimonials, FAQs, case studies,
 * whitepapers, guides and infographics all scope their category pickers to it.
 * Null when the term doesn't exist or the profile sets no slug.
 */
function momentive_get_scope_parent_term(): ?WP_Term {
	$slug = (string) momentive_site_config_value( 'scope_term_slug', '' );
	if ( '' === $slug ) {
		return null;
	}
	$term = get_term_by( 'slug', $slug, 'category' );
	return $term instanceof WP_Term ? $term : null;
}

/**
 * Shared callback for `acf/fields/taxonomy/query/name=…` filters: limits a
 * category picker to the children of the scope parent term, sorted by name.
 * Replaces the identical closure that used to live in each CPT's inc/ file.
 */
function momentive_scope_category_picker_args( array $args ): array {
	$parent = momentive_get_scope_parent_term();
	if ( $parent ) {
		$args['parent']  = $parent->term_id;
		$args['orderby'] = 'name';
		$args['order']   = 'ASC';
	}
	return $args;
}

/* -----------------------------------------------------------------------------
   Site logo (per-site header/footer logo, no per-site SCSS)
----------------------------------------------------------------------------- */

/**
 * CSS custom properties for the profile's `logo` setting:
 *
 *   'logo' => [
 *       'dark'   => 'mip-logo.svg',        // header; file in assets/images/
 *       'light'  => 'mip-logo-white.svg',  // footer
 *       'height' => '2.75rem',             // optional; header link height
 *   ],
 *
 * momentive.scss reads --site-logo / --site-logo-white / --site-logo-height with
 * the Momentive logo as the fallback, so a new site needs two SVGs and a profile
 * entry rather than new SCSS rules. A missing file is skipped (fallback logo).
 * URLs are absolute because a url() inside a custom property resolves against
 * the page, not the stylesheet.
 */
function momentive_site_logo_css(): string {
	$logo = momentive_site_config_value( 'logo', [] );
	if ( ! is_array( $logo ) || ! $logo ) {
		return '';
	}

	$dir = get_template_directory() . '/assets/images/';
	$uri = get_template_directory_uri() . '/assets/images/';
	$css = '';

	foreach ( [ 'dark' => '--site-logo', 'light' => '--site-logo-white' ] as $key => $property ) {
		$file = isset( $logo[ $key ] ) ? basename( (string) $logo[ $key ] ) : '';
		if ( '' !== $file && is_readable( $dir . $file ) ) {
			$css .= sprintf( '%s:url("%s");', $property, esc_url( $uri . $file ) );
		}
	}
	if ( ! empty( $logo['height'] ) && preg_match( '/^[\d.]+(rem|em|px)$/', (string) $logo['height'] ) ) {
		$css .= '--site-logo-height:' . $logo['height'] . ';';
	}

	return '' === $css ? '' : ':root{' . $css . '}';
}

add_action( 'wp_enqueue_scripts', function () {
	$css = momentive_site_logo_css();
	if ( '' !== $css ) {
		wp_add_inline_style( 'momentive', $css );
	}
}, 20 );

// Same variables in the block editor canvas, so the header preview matches.
add_filter( 'block_editor_settings_all', function ( array $settings ): array {
	$css = momentive_site_logo_css();
	if ( '' !== $css ) {
		$settings['styles'][] = [ 'css' => $css ];
	}
	return $settings;
} );

/**
 * `site-{profile}` body class, for the occasional one-off rule that genuinely
 * is site-specific (e.g. `.site-mip .something`). Prefer a profile setting or
 * a CSS variable where one will do.
 */
add_filter( 'body_class', function ( array $classes ): array {
	$classes[] = 'site-' . momentive_site_profile();
	return $classes;
} );

/* -----------------------------------------------------------------------------
   Theme.json overlay (per-site palette)
----------------------------------------------------------------------------- */

/**
 * Applies the profile's `theme_json` overlay (config/profiles/{name}.theme.json)
 * on top of the base theme.json, at the theme origin — so it re-colours the site
 * from code, with no Site Editor "Browse styles" selection stored in the
 * database, and user changes made in the Site Editor still win over it. The
 * overlay must carry `"version": 3` and, for list settings like the colour
 * palette, the full list (same slugs as theme.json), so it works whether WP
 * merges presets by slug or replaces the list.
 */
add_filter( 'wp_theme_json_data_theme', function ( $theme_json ) {
	$name = sanitize_file_name( (string) momentive_site_config_value( 'theme_json', '' ) );
	if ( '' === $name ) {
		return $theme_json;
	}
	$file = get_template_directory() . '/config/profiles/' . $name . '.theme.json';
	if ( ! is_readable( $file ) ) {
		return $theme_json;
	}
	$data = json_decode( (string) file_get_contents( $file ), true );
	return is_array( $data ) ? $theme_json->update_with( $data ) : $theme_json;
} );
