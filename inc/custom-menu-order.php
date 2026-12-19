<?php
/**
 * Reorganize the dashboard menu to make the order more logical
 */

/**
 * Move WP Activity Log to the end
 */

add_action( 'admin_menu', function() {
    global $menu;
    foreach ( $menu as $position => $item ) {
        if ( isset( $item[2] ) && $item[2] === 'wsal-auditlog' ) {
            $menu[999] = $item;
            unset( $menu[ $position ] );
            break;
        }
    }
}, 9999 );


// ─────────────────────────────────────────────────────────────────────────────
// Resources umbrella menu
//
// Moves resource-type CPTs (case-study, webinar, whitepaper, infographic,
// guide, video, event, product-overview) out of the top-level sidebar and
// nests them under a single "Resources" parent, each with their own
// "All [Type]" and "Add New" sublinks.
//
// Product Overviews is also added as a submenu under the Products CPT so it
// stays reachable from both places.
//
// Blog (edit.php) and Press Articles (press-article) are intentionally left
// at the top level — they're primary editorial workflows, not archive content.
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Resource-type CPTs the umbrella menu nests, in display order:
 * post_type => [ plural label, singular label ]. Types that aren't registered
 * on this site (feature switched off in the site profile) are dropped, so the
 * menu never links to a post type that doesn't exist.
 */
function momentive_resource_menu_types(): array {
	$resources = [
		'case-study'       => [ 'Case Studies',      'Case Study' ],
		'webinar'          => [ 'Webinars',           'Webinar' ],
		'whitepaper'       => [ 'Whitepapers',        'Whitepaper' ],
		'infographic'      => [ 'Infographics',       'Infographic' ],
		'guide'            => [ 'Guides & Research',  'Guide' ],
		'interactive-tool' => [ 'Interactive Tools',  'Interactive Tool' ],
		'toolkit'          => [ 'Toolkits',           'Toolkit' ],
		'event'            => [ 'Events',             'Event' ],
		'video'            => [ 'Videos',             'Video' ],
		'podcast-episode'  => [ 'Podcasts',           'Podcast' ],
		'product-overview' => [ 'Product Overviews',  'Product Overview' ],
	];
	return array_filter( $resources, 'post_type_exists', ARRAY_FILTER_USE_KEY );
}

/**
 * Post type the Resource Series term screen is anchored to (it only supplies
 * screen context): Webinars where it exists, otherwise the first nested type.
 */
function momentive_resource_series_anchor(): string {
	$types = momentive_resource_menu_types();
	if ( isset( $types['webinar'] ) ) {
		return 'webinar';
	}
	return (string) array_key_first( $types );
}

add_action( 'admin_menu', function() {

	$resources = momentive_resource_menu_types();
	if ( ! $resources ) {
		return; // No resource types on this site — no umbrella menu.
	}
	$first_type = (string) array_key_first( $resources );

	// Top-level "Resources" page. Clicking it redirects to the first resource
	// type (Case Studies on Momentive) so the URL is always meaningful; the
	// callback is never rendered directly.
	add_menu_page(
		__( 'Resources', 'momentive' ),
		__( 'Resources', 'momentive' ),
		'edit_posts',
		'momentive-resources',
		function() use ( $first_type ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=' . $first_type ) );
			exit;
		},
		'dashicons-archive',
		27
	);

	// WordPress auto-adds the parent as its own first submenu item — remove it
	// so we control exactly what appears in the dropdown.
	remove_submenu_page( 'momentive-resources', 'momentive-resources' );

	// Resource CPTs to nest, in display order (see momentive_resource_menu_types()).
	foreach ( $resources as $post_type => [ $plural ] ) {
		add_submenu_page(
			'momentive-resources',
			$plural,
			$plural,
			'edit_posts',
			"edit.php?post_type={$post_type}"
		);
		// Remove the original top-level menu item.
		remove_menu_page( "edit.php?post_type={$post_type}" );

		// Series (resource-series taxonomy, inc/resource-series.php) spans
		// every resource type, so it gets one entry here rather than one per
		// CPT. Placed right after Webinars, where most series items live.
		// Opens the term-management screen (add/rename series); post_type=webinar
		// only supplies the screen context.
		if ( momentive_resource_series_anchor() === $post_type ) {
			add_submenu_page(
				'momentive-resources',
				__( 'Resource Series', 'momentive' ),
				__( 'Resource Series', 'momentive' ),
				'edit_posts',
				'edit-tags.php?taxonomy=resource-series&post_type=' . $post_type
			);
		}
	}

	// Product Overviews also appears under Products so it is reachable from
	// both locations without duplicating the actual posts.
	// Remove the auto-generated "All Product Overviews" and "Add New Product
	// Overview" submenus (added by show_in_menu in product-overviews.php)
	// before adding our single, cleanly-labelled entry.
	if ( post_type_exists( 'product' ) && post_type_exists( 'product-overview' ) ) {
		remove_submenu_page( 'edit.php?post_type=product', 'edit.php?post_type=product-overview' );
		remove_submenu_page( 'edit.php?post_type=product', 'post-new.php?post_type=product-overview' );
		add_submenu_page(
			'edit.php?post_type=product',
			__( 'Product Overviews', 'momentive' ),
			__( 'Product Overviews', 'momentive' ),
			'edit_posts',
			'edit.php?post_type=product-overview'
		);
	}

}, 99 );


// Keep "Resources" expanded and "Resource Series" highlighted on the Series
// term screens (WP would otherwise look for a top-level Webinars menu, which
// the umbrella menu above removed).
add_filter( 'parent_file', function ( $parent_file ) {
	$screen = get_current_screen();
	if ( $screen && 'resource-series' === $screen->taxonomy ) {
		global $submenu_file;
		$submenu_file = 'edit-tags.php?taxonomy=resource-series&post_type=' . momentive_resource_series_anchor();
		return 'momentive-resources';
	}
	return $parent_file;
} );

// ─────────────────────────────────────────────────────────────────────────────
// WP Mail SMTP → Settings
//
// The plugin registers its own top-level sidebar item (slug `wp-mail-smtp`).
// It's a set-and-forget config screen, so nest it under Settings instead.
// To put it under Tools instead, change the two `options-general.php` strings
// (here and in the parent_file filter below) to `tools.php`.
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'admin_menu', function() {
	global $menu;

	// Only act if the plugin's top-level menu actually exists.
	$found = false;
	foreach ( (array) $menu as $item ) {
		if ( isset( $item[2] ) && 'wp-mail-smtp' === $item[2] ) {
			$found = true;
			break;
		}
	}
	if ( ! $found ) return;

	add_submenu_page(
		'options-general.php',
		__( 'WP Mail SMTP', 'momentive' ),
		__( 'WP Mail SMTP', 'momentive' ),
		'manage_options',
		'admin.php?page=wp-mail-smtp'
	);

	// Removes only the sidebar entry; the plugin's pages stay reachable by URL.
	remove_menu_page( 'wp-mail-smtp' );
}, 99 );

// Keep Settings expanded and the WP Mail SMTP link highlighted on the plugin's
// screens (otherwise WP looks for the removed top-level item).
add_filter( 'parent_file', function ( $parent_file ) {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 0 === strpos( $page, 'wp-mail-smtp' ) ) {
		global $submenu_file;
		$submenu_file = 'admin.php?page=wp-mail-smtp';
		return 'options-general.php';
	}
	return $parent_file;
} );

function momentive_custom_menu_order( $menu_ord ) {
	if ( ! $menu_ord ) return true;

	return array(
		'index.php',                          // Dashboard
		'wpengine-common',                    // WP Engine
		'separator1',                         // — separator —
		'edit.php',                           // Blog
		'edit.php?post_type=press-article',   // Newsroom
		'edit.php?post_type=page',            // Pages
		'edit.php?post_type=product',         // Products
		'edit.php?post_type=solutions',       // Solutions
		'momentive-resources',                // Resources (umbrella)
		'separator2',                         // — separator —
		'edit.php?post_type=people',          // People
		'edit.php?post_type=testimonial',     // Testimonials
		'edit.php?post_type=faq',             // FAQ
		'separator3',                         // — separator —
		'edit.php?post_type=wp_block',        // Patterns
		'upload.php',                         // Media
	);
}
add_filter( 'custom_menu_order', 'momentive_custom_menu_order', 10, 1 );
add_filter( 'menu_order', 'momentive_custom_menu_order', 10, 1 );

