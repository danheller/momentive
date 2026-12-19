<?php
/**
 * Site profile: Momentive Software (momentivesoftware.com).
 *
 * Selected by default; another site picks its own profile with
 *   define( 'MOMENTIVE_SITE_PROFILE', 'givesmart' );
 * in wp-config.php, which loads config/profiles/givesmart.php instead.
 *
 * Any key omitted here falls back to momentive_site_config_defaults()
 * (inc/site-config.php). A feature that is not listed under 'features' is
 * ENABLED, so adding a new module to the registry never silently switches it
 * off on an existing site.
 *
 * @package momentive
 */

return [

	// Slug of the "Solutions" parent term in the shared `category` taxonomy.
	// Products, testimonials, FAQs, case studies, etc. scope their category
	// pickers to this term's children. See momentive_get_scope_parent_term().
	'scope_term_slug' => 'solutions',

	// Brand copy used by shared templates, patterns and llms.txt. Read via
	// momentive_brand(); a key left out renders neutral output.
	'brand' => [
		'name'                   => 'Momentive Software',
		'short_name'             => 'Momentive',

		// Sister brands. Emitted as schema.org subOrganization on the Organization node
		// Yoast already builds for this site (inc/schema-brand.php).
		'children' => [
			[ 'name' => 'GiveSmart', 'url' => 'https://givesmart.com/' ],
		],
		'llms_summary'           => 'Momentive Software provides cloud-based software and services for associations, nonprofits, and other mission-driven organizations, including membership, fundraising, events, learning, and accounting solutions.',
		'llms_blog_note'         => 'Articles and guidance for association and nonprofit leaders.',
		'llms_case_studies_note' => 'How customers use Momentive Software.',
		'footer' => [
			// {year} is replaced with the current year.
			'copyright'    => '© {year} Momentive Software Holdco, LLC. All rights reserved. Momentive Software™ and all respective logos are trademarks or registered trademarks of Momentive Software Holdco, LLC, and its affiliates.',
			'policy_links' => [
				[ 'label' => 'Privacy Policy',  'url' => 'https://momentivesoftware.com/privacy-policy/' ],
				[ 'label' => 'Terms of Service', 'url' => 'https://momentivesoftware.com/terms-of-service/' ],
				[ 'label' => 'Accessibility',   'url' => 'https://momentivesoftware.com/accessibility-statement/' ],
				[ 'label' => 'Cookie Policy',   'url' => 'https://momentivesoftware.com/cookie-policy/' ],
			],
			// Service slugs are core/social-link services.
			'social'       => [
				[ 'service' => 'linkedin', 'url' => 'https://www.linkedin.com/company/momentivesoftware/' ],
				[ 'service' => 'youtube',  'url' => 'https://www.youtube.com/@Momentive_Software' ],
			],
		],
	],

	// Curated llms.txt layer (sections, titles, AI-facing descriptions). The site
	// still drives liveness, URLs and new content; see inc/llms-txt.php.
	'llms' => require __DIR__ . '/momentive.llms.php',

	// Content-Security-Policy origins, appended per directive to the structural
	// policy in inc/security-headers.php. Everything vendor-specific lives here.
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
		],
		'form-action' => [ 'https://*.hubspot.com', 'https://*.hsforms.com' ],
	],

	// Podcast sync sources (inc/podcast-sync.php). Only `feed_url` is required;
	// the rest enrich each episode with platform links and the 16:9 thumbnail.
	// `apple_id` is the numeric id in the Apple Podcasts URL; `youtube_playlist_id`
	// is the `list=` value of the show's playlist; `spotify_show_url` is the
	// fallback "listen on Spotify" link (Spotify has no keyless per-episode API).
	'podcast' => [
		'feed_url'            => 'https://api.riverside.com/hosting/x3LqPDU0.rss',
		'apple_id'            => '6790864952',
		'youtube_playlist_id' => 'PLCGpJYCfBoE5UqhQnkJIlMxhAScBTx3lr',
		'spotify_show_url'    => 'https://open.spotify.com/show/033PrBpd9KrrYkO2i4Pe2h',
		'apple_show_url'      => 'https://podcasts.apple.com/us/podcast/bring-on-better-by-momentive-software/id6790864952',
		'youtube_show_url'    => 'https://www.youtube.com/playlist?list=PLCGpJYCfBoE5UqhQnkJIlMxhAScBTx3lr',
	],

	// This site edits the Momentive Software panel (Settings → Parent Panel) and
	// publishes it at /wp-json/momentive/v1/parent-panel for the child sites.
	'parent_bar' => [
		'role' => 'source',
	],

	// Module switches. Keys match the registry in momentive_module_registry().
	'features' => [
		'solutions'          => true,
		'who-we-serve'       => true,
		'products'           => true,
		'product-overviews'  => true,
		'webinars'           => true,
		'recordings'         => true,
		'events'             => true,
		'case-studies'       => true,
		'whitepapers'        => true,
		'guides'             => true,
		'infographics'       => true,
		'toolkits'           => true,
		'videos'             => true,
		'podcasts'           => true,
		'interactive-tools'  => true,
		'integrations'       => true,
		'fundraisers'        => true,
		'award-recipients'   => true,
		'testimonials'       => true,
		'faq'                => true,
		'clients'            => true,
		'people'             => true,
		'resource-relevance' => true,
		'ams-quiz'           => true,
	],
];
