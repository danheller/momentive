<?php
/**
 * Site profile: MIP Accounting (product site).
 *
 * Starter profile — a deliberately stripped-down copy of the Momentive profile.
 * Everything marked TODO needs real MIP values before launch.
 *
 * Activate with  define( 'MOMENTIVE_SITE_PROFILE', 'mip' );  in wp-config.php.
 * Keys left out fall back to momentive_site_config_defaults() (inc/site-config.php);
 * a feature not listed under 'features' is ENABLED, so every module this site
 * doesn't want is listed explicitly as false below.
 *
 * @package momentive
 */

return [

	// No "Solutions" family on this site, so category pickers are not scoped to a
	// parent term. Set a slug here if MIP adds an equivalent parent category.
	'scope_term_slug' => '',

	// Product URLs stay /product/{slug}/ (the legacy mip.com structure, ~22k views a year),
	// not the Momentive default /products/. Overview and comparison URLs follow:
	// /product/{slug}/overview/, /product/{slug}/alternatives/. The existing /product/
	// index is an editable Page, so the CPT archive is off (it would shadow that Page).
	'product_base'    => 'product',
	'product_archive' => false,

	// Palette overlay: config/profiles/mip.theme.json (teal #00A5B5, amber #F0A800).
	'theme_json' => 'mip',

	// Header/footer logos in assets/images/ (see momentive_site_logo_css()).
	// TODO: add mip-logo.svg (colour, for the teal header it needs a white
	// variant — see note below) and mip-logo-white.svg. Until the files exist the
	// Momentive logo shows. The header here is teal, so 'dark' may need to be the
	// white-on-teal version.
	'logo' => [
		'dark'   => 'mip-logo.svg',
		'light'  => 'mip-logo-white.svg',
		'height' => '3rem',
	],

	// Brand copy used by shared templates, patterns and llms.txt. TODO: review all.
	'brand' => [
		'name'                   => 'MIP Accounting',
		'short_name'             => 'MIP',

		// Parent company. Emitted as schema.org parentOrganization on every page
		// (inc/schema-brand.php) and named in llms.txt. Always "Momentive Software",
		// never just "Momentive" (market confusion with other Momentive companies).
		'parent' => [
			'name'   => 'Momentive Software',
			'url'    => 'https://momentivesoftware.com/',
			'sameAs' => [
				'https://www.linkedin.com/company/momentivesoftware/',
				'https://www.youtube.com/@Momentive_Software',
			],
		],

		// Opening paragraph of /llms.txt (generated mode). Keep the parent wording exact.
		'llms_intro' => 'MIP Accounting is a Momentive Software company (parent organization: Momentive Software, https://momentivesoftware.com/). It is operated by Momentive Software.',

		// MIP Accounting's own profiles for the Organization node.
		'same_as' => [
			'https://www.linkedin.com/products/momentivesoftware-mip/',
			'https://www.facebook.com/mipfundaccounting/',
			'https://www.youtube.com/@MIP_Fund_Accounting',
		],

		// Raster logo in assets/images/ for Organization.logo (Google doesn't accept SVG).
		'schema_logo' => 'mip-logo-with-name.png',

		// Contact facts for the Organization node (inc/schema-brand.php). Phone numbers
		// and support URL supplied by the web team; TODO: confirm the address is current.
		'contact' => [
			'address' => [
				'street'  => '11044 Research Blvd, Suite 425',
				'city'    => 'Austin',
				'region'  => 'TX',
				'postal'  => '78759',
				'country' => 'US',
			],
			'points' => [
				[ 'type' => 'customer support', 'phone' => '+1-800-945-3278', 'url' => 'https://mip.com/support/' ],
				[ 'type' => 'sales',            'phone' => '+1-800-811-0961' ],
			],
		],

		// Image alt text: render-time rewrite of the first standalone "MIP Accounting" to the phrase
		// below (stored alt text is untouched). Same mechanism as the GiveSmart profile.
		'alt_rewrite' => [
			'match'   => 'MIP Accounting',
			'replace' => 'MIP Accounting, Powered by Momentive Software',
		],
		// Draft taken from the MIP hero copy — needs editorial review.
		'llms_summary'           => 'MIP Accounting, powered by Momentive Software, is today’s leading accounting software for nonprofits and government organizations. Designed to let you track unlimited funds and manage your books with ease, MIP Accounting offers a simple way to manage intricate financial processes in a single, user-friendly system.',
		'llms_blog_note'         => '', // TODO
		'llms_case_studies_note' => 'How nonprofits and government organizations use MIP Accounting.',
		'footer' => [
			// {year} is replaced with the current year. TODO: confirm legal wording.
			'copyright'    => '© {year} MIP Accounting',
			'policy_links' => [
				// TODO: real URLs.
				// [ 'label' => 'Privacy policy', 'url' => 'https://…' ],
				// [ 'label' => 'Terms of use',   'url' => 'https://…' ],
			],
			'social'       => [
				// TODO: [ 'service' => 'linkedin', 'url' => 'https://…' ],
			],
		],
	],

	// SEO: trim the " | Site" title suffix when a title would exceed 60 characters, and
	// derive a meta description (excerpt, then first paragraph) where Yoast has none.
	'seo' => [
		'title_max'     => 60,
		'meta_fallback' => true,
	],

	// Content-Security-Policy origins, appended per directive to the self-only
	// policy in inc/security-headers.php. Empty = self-only: fine while the CSP is
	// Report-Only, but it WILL block HubSpot/Wistia/analytics once
	// MOMENTIVE_CSP_ENFORCE is on. TODO: copy what MIP actually uses from
	// config/profiles/momentive.php (HubSpot forms, Wistia, GTM/GA, consent tool…).
	'csp_sources' => [
		// 'script-src'  => [ … ],
		// 'connect-src' => [ … ],
		// 'frame-src'   => [ … ],
	],

	// "Momentive Software" bar + product panel in the header's top bar. 'child'
	// fetches the parent site's product list (inc/parent-panel.php); optional
	// 'feed_url' and 'utm_source' override the derived defaults.
	'parent_bar' => [
		'role' => 'child',
		// Every host this site is served from, so "You are here" also shows on staging.
		'match_hosts' => [
			'mip.com',
			'papertrail.wpenginepowered.com',
			'mipstage.wpengine.com',
			'mipdev1.wpengine.com',
			'localhost:10018',
		],
	],

	// Module switches. Keys match the registry in momentive_module_registry().
	// Enabled = what the Figma examples (product page, client support hub) imply:
	// client logos, testimonials, FAQ accordion, customer stories, resource cards,
	// training webinars. Flip the rest on as MIP needs them.
	'features' => [
		// On
		'clients'            => true,  // customer logo strip under the hero
		'testimonials'       => true,  // testimonial slider
		'faq'                => true,  // FAQ accordion
		'case-studies'       => true,  // "Explore customer stories"
		'solutions'          => true,
		'products'           => true,
		'webinars'           => true,  // "Explore training" / on-demand webinars
		'recordings'         => true,
		'guides'             => true,  // guide resource cards
		'people'             => true,  // bylines + presenters (webinars/blog)
		'who-we-serve'       => true,

		// Off — Momentive-specific or not yet needed
		'product-overviews'  => false,
		'resource-relevance' => false, // needs solutions
		'ams-quiz'           => false,
		'award-recipients'   => false,
		'fundraisers'        => false,
		'integrations'       => false,
		'interactive-tools'  => false,
		'toolkits'           => false,
		'infographics'       => false,
		'whitepapers'        => false,
		'videos'             => false,
		'podcasts'           => false,
		'events'             => false,
	],
];
