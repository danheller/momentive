<?php
/**
 * Site profile: GiveSmart (product site).
 *
 * Starter profile — a deliberately stripped-down copy of the Momentive profile.
 * Everything marked TODO needs real GiveSmart values before launch.
 *
 * Activate with  define( 'MOMENTIVE_SITE_PROFILE', 'givesmart' );  in wp-config.php.
 * Keys left out fall back to momentive_site_config_defaults() (inc/site-config.php);
 * a feature not listed under 'features' is ENABLED, so every module this site
 * doesn't want is listed explicitly as false below.
 *
 * @package momentive
 */

return [

	// No "Solutions" family on this site, so category pickers are not scoped to a
	// parent term. Set a slug here if GiveSmart adds an equivalent parent category.
	'scope_term_slug' => '',

	// Palette overlay: config/profiles/givesmart.theme.json (purple #68419E).
	'theme_json' => 'givesmart',

	// Brand copy used by shared templates, patterns and llms.txt. TODO: review all.
	'brand' => [
		'name'                   => 'GiveSmart',
		'short_name'             => 'GiveSmart',
		// Draft taken from the fundraising page hero copy — needs editorial review.
		'llms_summary'           => 'GiveSmart brings fundraising and donor management together for nonprofits, schools, and foundations, with tools for campaigns, events and auctions, and donor relationships.',
		'llms_blog_note'         => '', // TODO
		'llms_case_studies_note' => 'How nonprofits and schools use GiveSmart.',
		'footer' => [
			// {year} is replaced with the current year. TODO: confirm legal wording.
			'copyright'    => '© {year} GiveSmart. Built for your mission.',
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

	// Content-Security-Policy origins, appended per directive to the self-only
	// policy in inc/security-headers.php. Empty = self-only: fine while the CSP is
	// Report-Only, but it WILL block HubSpot/Wistia/analytics once
	// MOMENTIVE_CSP_ENFORCE is on. TODO: copy what GiveSmart actually uses from
	// config/profiles/momentive.php (HubSpot forms, Wistia, GTM/GA, consent tool…).
	'csp_sources' => [
		// 'script-src'  => [ … ],
		// 'connect-src' => [ … ],
		// 'frame-src'   => [ … ],
	],

	// Module switches. Keys match the registry in momentive_module_registry().
	// Enabled = what the Figma examples (product page, client support hub) imply:
	// client logos, testimonials, FAQ accordion, customer stories, resource cards,
	// training webinars. Flip the rest on as GiveSmart needs them.
	'features' => [
		// On
		'clients'            => true,  // logo marquee ("8,000+ nonprofits and schools")
		'testimonials'       => true,  // testimonial slider
		'faq'                => true,  // FAQ accordion
		'case-studies'       => true,  // "Explore customer stories"
		'products'           => true,  // case-study-content pattern uses the linked-products block
		'webinars'           => true,  // "Explore training" / on-demand webinars
		'recordings'         => true,
		'guides'             => true,  // "Fundraising Guides" resource cards
		'people'             => true,  // bylines + presenters (webinars/blog)

		// Off — Momentive-specific or not yet needed
		'solutions'          => false,
		'who-we-serve'       => false,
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
		'events'             => false,
	],
];
