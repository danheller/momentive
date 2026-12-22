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

	// Header/footer logos in assets/images/ (see momentive_site_logo_css()).
	'logo' => [
		'dark'   => 'givesmart-logo.svg',
		'light'  => 'givesmart-logo-white.svg',
		'height' => '3rem',
	],

	// Brand copy used by shared templates, patterns and llms.txt. TODO: review all.
	'brand' => [
		'name'                   => 'GiveSmart',
		'short_name'             => 'GiveSmart',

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
		'llms_intro' => 'GiveSmart is a Momentive Software company (parent organization: Momentive Software, https://momentivesoftware.com/). givesmart.com and the properties listed under "Other GiveSmart properties" are all operated by GiveSmart, powered by Momentive Software.',

		// GiveSmart's own profiles for the Organization node.
		'same_as' => [
			'https://www.youtube.com/@GiveSmart',
			'https://www.linkedin.com/products/momentivesoftware-givesmart/',
		],

		// Raster logo in assets/images/ for Organization.logo (Google doesn't accept SVG).
		// 1000x254 PNG, includes the "Powered by Momentive" lockup.
		'schema_logo' => 'givesmart-logo.png',

		// Other GiveSmart domains: emitted as WebSite nodes (front page) and an llms.txt
		// section. app.mobilecause.com is left out on purpose: it redirects to fundraise.
		// A help.givesmart.com host, if it exists, is not listed yet.
		// Contact facts, copied from the old tag-manager Organization block (2026-12-21).
		// TODO: confirm address, phone and hours are still current before launch.
		'contact' => [
			'address'   => [ 'street' => '999 Oakmont Plaza Drive', 'city' => 'Westmont', 'region' => 'IL', 'postal' => '60559', 'country' => 'US' ],
			'telephone' => '+1-800-667-8075',
			'hours'     => 'Mo-Fr 08:00-17:00',
		],

		'related_properties' => [
			[ 'name' => 'GiveSmart Events',                    'url' => 'https://e.givesmart.com/',        'note' => 'GiveSmart event ticketing and guest check-in.' ],
			[ 'name' => 'GiveSmart Donor CRM',                    'url' => 'https://donorcrm.givesmart.com/', 'note' => 'Sign in to GiveSmart Donor CRM.' ],
			[ 'name' => 'GiveSmart Fundraise',                    'url' => 'https://fundraise.givesmart.com/', 'note' => 'GiveSmart fundraising pages and campaigns. app.mobilecause.com redirects here.' ],
			[ 'name' => 'GiveSmart Support',                      'url' => 'https://support.givesmart.com/',  'note' => 'GiveSmart help center and customer support.' ],
		],

		// Image alt text: render-time rewrite of the first standalone "GiveSmart" to the
		// phrase below (stored alt text is untouched). Skipped when already present.
		'alt_rewrite' => [
			'match'   => 'GiveSmart',
			'replace' => 'GiveSmart, Powered by Momentive Software',
		],
		// Draft taken from the fundraising page hero copy — needs editorial review.
		'llms_summary'           => 'GiveSmart, powered by Momentive Software, brings fundraising and donor management together for nonprofits, schools, and foundations, with tools for campaigns, events and auctions, and donor relationships.',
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

	// SEO guards (inc/schema-brand.php): drop the " • GiveSmart" suffix from titles over
	// 60 characters, and derive a meta description (excerpt, then first paragraph) where
	// Yoast has none.
	'seo' => [
		'title_max'     => 60,
		'meta_fallback' => true,
	],

	// Content-Security-Policy origins, appended per directive to the self-only
	// policy in inc/security-headers.php. Empty = self-only: fine while the CSP is
	// Report-Only, but it WILL block HubSpot/Wistia/analytics once
	// MOMENTIVE_CSP_ENFORCE is on. TODO: copy what GiveSmart actually uses from
	// config/profiles/momentive.php (HubSpot forms, Wistia, GTM/GA, consent tool…).
	'csp_sources' => [
		'script-src' => [
			'https://js.hs-scripts.com', 'https://js.hsforms.net', 'https://js.hs-analytics.net',
			'https://js.hs-banner.com', 'https://js.hscollectedforms.net', 'https://js.usemessages.com',
			'https://js.hubspotfeedback.com', 'https://forms.hsforms.com',
			'https://*.hubspot.com', // js.hubspot.com/web-interactives-embed.js and regional variants
			'https://fast.wistia.com', 'https://fast.wistia.net', 'https://embed-cloudfront.wistia.com',
			'https://www.googletagmanager.com', 'https://www.google-analytics.com',
			'https://cdn.jsdelivr.net',
			// Marketing/consent tags seen on staging (verify against the console).
			'https://www.clarity.ms', 'https://*.clarity.ms',
			'https://snap.licdn.com',
			'https://googleads.g.doubleclick.net', 'https://www.googleadservices.com', 'https://*.googletagmanager.com',
			'https://cmp.osano.com', 'https://*.osano.com',
			'https://*.chilipiper.com',
			// Loaded via Osano/GTM on staging.
			'https://script.crazyegg.com', 'https://tr.capterra.com', 'https://bat.bing.com', 'https://bzrcdn.openai.com',
			'https://browser.sentry-cdn.com', // loaded by the Wistia player
			'https://scripts.gravitate-nucleus.com', // Gravitate Nucleus iframe connector (nonprofit-trends-study)
			// Carried over from the legacy site's policy.
			'https://j.6sc.co',                                          // 6sense
			'https://js.zi-scripts.com', 'https://ws.zoominfo.com', 'https://ws-assets.zoominfo.com', // ZoomInfo
			'https://cdn.lgrckt-in.com',                                 // LogRocket
			'https://cdn.optimizely.com', 'https://*.cdn.optimizely.com', // Optimizely A/B testing (suspended on legacy; allowed in advance)
			'https://hb.wpmucdn.com', // Hummingbird (WPMU DEV) asset-optimization CDN
			'https://*.adsrvr.org',   // The Trade Desk universal pixel (js.adsrvr.org/up_loader…), loaded after consent
			'https://pi.pardot.com',  // Salesforce Account Engagement (Pardot) pd.js + analytics
			'https://tracking.g2crowd.com', // G2 buyer-intent conversion script
		],
		'style-src' => [
			'https://cdn.jsdelivr.net', 'https://fast.wistia.com',
			'https://fonts.googleapis.com', // requested by some HubSpot forms (Roboto) and the Chili Piper widget
			'https://hb.wpmucdn.com', // Hummingbird (WPMU DEV) asset-optimization CDN
			'https://clientapps.osano.com', // Osano
		],
		'font-src' => [
			'https://fast.wistia.net', 'https://fast.wistia.com', 'https://fonts.gstatic.com',
		],
		'media-src' => [
			'https://embed-ssl.wistia.com', 'https://*.wistia.com', 'https://*.wistia.net',
		],
		'connect-src' => [
			'https://*.hubspot.com', 'https://*.hsforms.com', 'https://*.hsforms.net', 'https://*.hs-analytics.net',
			'https://*.wistia.com', 'https://*.wistia.net',
			'https://www.google-analytics.com', 'https://*.google-analytics.com', 'https://www.googletagmanager.com', 'https://tracking.momentivesoftware.com', 'https://pagead2.googlesyndication.com', 'https://www.googleadservices.com',
			'https://*.doubleclick.net', 'https://www.google.com', 'https://*.clarity.ms',
			'https://px.ads.linkedin.com', 'https://*.linkedin.com', 'https://*.osano.com', 'https://*.chilipiper.com',
			'https://*.hscollectedforms.net',
			'https://*.clarity.ms', // r./i./z.clarity.ms/collect
			'https://analytics.google.com', 'https://*.analytics.google.com',
			'https://script.crazyegg.com', 'https://*.crazyegg.com',
			'https://tr.capterra.com', 'https://bat.bing.com',
			'https://bzrcdn.openai.com', 'https://bzr.openai.com',
			'https://*.sentry.io', 'https://*.ingest.sentry.io',
			'https://browser.sentry-cdn.com', // source maps fetched by the Wistia player's Sentry bundle
			// Legacy-policy tags: confirm exact endpoints in the console and tighten.
			'https://*.6sc.co', 'https://*.6sense.com', 'https://*.zoominfo.com', 'https://*.zi-scripts.com', 'https://*.lgrckt-in.com',
			'https://*.optimizely.com', // cdn.optimizely.com config + logx.optimizely.com event logging
			'https://*.adsrvr.org',     // The Trade Desk: insight.adsrvr.org/track/realtimeconversion
			'https://tracking-api.g2.com', // G2 attribution_tracking/conversions/assign
			// Visitor-identification tag seen on /demo/ (endpoints /c, /rls, /gfx). Confirm the vendor with Marketing before keeping these.
			'https://d3mdaitwv3kpaz.cloudfront.net',
			'https://anaksc24ff.execute-api.us-east-1.amazonaws.com',
			'https://pku6z4jfy9.execute-api.us-east-1.amazonaws.com',
		],
		'frame-src' => [
			'https://*.goconsensus.com', 'https://*.doubleclick.net', 'https://*.osano.com', 'https://*.chilipiper.com', 'https://*.linkedin.com', 'https://*.hubspot.com', 'https://*.hsforms.com', 'https://*.hsforms.net',
			'https://fast.wistia.net', 'https://fast.wistia.com', 'https://*.wistia.com',
			'https://www.youtube.com', 'https://www.youtube-nocookie.com', 'https://player.vimeo.com',
			'https://*.gravitate-nucleus.com', // Nucleus embed, e.g. momentivenonprofitstudy.gravitate-nucleus.com
			'https://scribehow.com',           // Scribe walkthrough embeds
			'https://open.spotify.com',        // Spotify podcast/playlist embeds
			'https://*.hs-sites.com',          // HubSpot-hosted pages embedded in an iframe
			'https://www.googletagmanager.com', // GTM <noscript> iframe
			'https://*.adsrvr.org',             // The Trade Desk: insight./match.adsrvr.org cookie-sync frames
		],
		'form-action' => [ 'https://*.hubspot.com', 'https://*.hsforms.com', 'https://*.hsforms.net' ],
	],

	// "Momentive Software" bar + product panel in the header's top bar. 'child'
	// fetches the parent site's product list (inc/parent-panel.php); optional
	// 'feed_url' and 'utm_source' override the derived defaults.
	'parent_bar' => [
		'role' => 'child',
		// Every host this site is served from, so "You are here" also shows on staging.
		'match_hosts' => [
			'givesmart.com',
			'givesmartstg.wpengine.com',
			'givesmartsite.wpengine.com',
		],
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
		'webinars'           => true,  // "Explore training" / on-demand webinars
		'recordings'         => true,
		'guides'             => true,  // "Fundraising Guides" resource cards
		'people'             => true,  // bylines + presenters (webinars/blog)
		'whitepapers'        => true,
		'solutions'          => true,

		// Off — Momentive-specific or not yet needed
		'products'           => false, // case-study-content pattern uses the linked-products block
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
		'videos'             => false,
		'podcasts'           => false,
		'events'             => false,
	],
];
