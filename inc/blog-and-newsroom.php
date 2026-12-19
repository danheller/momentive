<?php

/**
 * Custom Post Type: Newsroom
 */

function momentive_newsroom_setup() {
	$labels = array(
		'name'                  => _x( 'Newsroom', 'Post type general name', 'momentive' ),
		'singular_name'         => _x( 'News', 'Post type singular name', 'momentive' ),
		'menu_name'             => _x( 'Newsroom', 'Admin Menu text', 'momentive' ),
		'name_admin_bar'        => _x( 'Newsroom', 'Add New on Toolbar', 'momentive' ),
		'add_new'               => __( 'Add News', 'momentive' ),
		'add_new_item'          => __( 'Add a News Item', 'momentive' ),
		'new_item'              => __( 'New News', 'momentive' ),
		'edit_item'             => __( 'Edit News', 'momentive' ),
		'view_item'             => __( 'View News Item', 'momentive' ),
		'all_items'             => __( 'All News Items', 'momentive' ),
		'search_items'          => __( 'Search Newsroom', 'momentive' ),
		'parent_item_colon'     => __( 'Parent News Items:', 'momentive' ),
		'not_found'             => __( 'No news found.', 'momentive' ),
		'not_found_in_trash'    => __( 'No news found in Trash.', 'momentive' ),
	);
	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'hierarchical'       => false,
		'menu_icon'          => 'dashicons-media-document',
		'menu_position'      => 6, // right after Posts
		// Gutenberg + FSE friendly
		'show_in_rest'       => true,
		'taxonomies'   => array( 'category' ),
		'supports'           => array(
			'title',
			'editor',
			'excerpt',
			'thumbnail',
			'revisions',
		),
		// URL structure
		'rewrite'            => array(
			'slug'       => 'press-releases',
			'with_front' => false,
		),

		// Admin + visibility
		'has_archive'        => 'newsroom' , // the archive slug
		'show_in_nav_menus'  => true,
		'publicly_queryable' => true,

		// Capabilities (page-like behavior)
		'capability_type'    => 'post',

		// Template support (important for FSE )
		'template'           => array(),
		'template_lock'      => false,
	);
	register_post_type( 'press-article', $args ); // individual post slug
}
add_action( 'init', 'momentive_newsroom_setup' );


// ─────────────────────────────────────────────────────────────────────────────
// Category-scoped permalink prefix: /{press-releases|in-the-news|momentive-in-action}/{slug}/
// ─────────────────────────────────────────────────────────────────────────────
//
// The legacy site gives every press-article a permalink prefixed by its news
// category rather than a single fixed CPT slug, confirmed against the legacy
// export's <link> values (see notes/press-article-reference-sheet.md):
//   /press-releases/{slug}/     — "Press Release" category
//   /in-the-news/{slug}/        — "In the News" category
//   /momentive-in-action/{slug}/ — "Momentive in Action" category
// Requesting the wrong prefix for a post's actual category (or the generic
// /newsroom/ or /press-articles/ prefixes) 301-redirects to the correct one.
//
// This is the same "one CPT, several permalink prefixes" pattern already
// used in inc/guides.php for /guides/ vs /research-study/, generalized from
// a single field to a taxonomy lookup. register_post_type()'s own `rewrite`
// above only understands the CPT's default 'press-releases' prefix (which
// conveniently doubles as the Press Release category's prefix); everything
// below adds the other prefixes on top of it.
//
// Term slug → URL prefix is a deliberate explicit map, not a 1:1 read of the
// term's own slug — the "Press Release" category's actual term slug is the
// singular `press-release` (confirmed on rebuilt posts 10265 and 7810), but
// the legacy URL prefix is plural `press-releases`. The other two terms'
// slugs (`in-the-news`, `momentive-in-action`) do happen to match their URL
// prefix exactly, but mapping all three explicitly avoids relying on that
// coincidence holding if a term is ever renamed in the admin.
const MOMENTIVE_PRESS_ARTICLE_CATEGORY_PREFIXES = array(
	'press-release'      => 'press-releases',
	'in-the-news'         => 'in-the-news',
	'momentive-in-action' => 'momentive-in-action',
);

// Default prefix when a press-article has none of the three mapped category
// terms (e.g. a post whose categorization hasn't been set yet). Matches the
// CPT's own registered rewrite slug, so an uncategorized post's permalink is
// unaffected by any of this — same "does nothing until the mapped condition
// is met" posture as the guide.php research-study filter.
const MOMENTIVE_PRESS_ARTICLE_DEFAULT_PREFIX = 'press-releases';

/**
 * Resolve the URL prefix for a press-article post from its assigned
 * category terms. Returns the default prefix when no mapped term is found
 * (uncategorized posts, or a term slug outside the known three).
 */
function momentive_press_article_url_prefix( int $post_id ): string {
	$terms = get_the_terms( $post_id, 'category' );
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return MOMENTIVE_PRESS_ARTICLE_DEFAULT_PREFIX;
	}

	foreach ( $terms as $term ) {
		if ( isset( MOMENTIVE_PRESS_ARTICLE_CATEGORY_PREFIXES[ $term->slug ] ) ) {
			return MOMENTIVE_PRESS_ARTICLE_CATEGORY_PREFIXES[ $term->slug ];
		}
	}

	return MOMENTIVE_PRESS_ARTICLE_DEFAULT_PREFIX;
}

// Incoming-request side: route the two non-default prefixes, plus the two
// generic/legacy prefixes readers might still land on (old links, bookmarks,
// search-engine-indexed URLs), back to the press-article query var. The
// default 'press-releases' prefix already resolves via the CPT's own
// `rewrite` above and needs no rule here.
add_action( 'init', function() {
	add_rewrite_rule(
		'^(in-the-news|momentive-in-action|newsroom|press-articles)/([^/]+)/?$',
		'index.php?press-article=$matches[2]',
		'top'
	);
}, 10 );

// Outgoing-link side: rewrites the GENERATED permalink (get_permalink(),
// the_permalink(), etc.) to use the post's actual category prefix instead of
// the CPT's default. No-ops for anything that isn't a press-article, and for
// press-articles that resolve to the default prefix (nothing to swap).
//
// Once this is in place, WordPress's own redirect_canonical() (core
// behavior — no extra code needed here, same as inc/guides.php's dual
// prefix) compares every incoming singular request to get_permalink() and
// 301s any mismatch to the canonical URL. That's what makes the wrong-prefix
// and /newsroom//press-articles/ cases redirect correctly: the rewrite rule
// above lets WordPress resolve the post at all, then core notices the
// resolved permalink doesn't match the requested URL and redirects.
add_filter( 'post_type_link', function( string $link, WP_Post $post ): string {
	if ( 'press-article' !== $post->post_type ) {
		return $link;
	}

	$prefix = momentive_press_article_url_prefix( $post->ID );
	if ( MOMENTIVE_PRESS_ARTICLE_DEFAULT_PREFIX === $prefix ) {
		return $link;
	}

	return str_replace( '/' . MOMENTIVE_PRESS_ARTICLE_DEFAULT_PREFIX . '/', "/{$prefix}/", $link );
}, 10, 2 );

// One-time rewrite flush — same version-stamped convention as guides.php,
// people.php, whitepapers.php, infographics.php. WordPress only compiles the
// rewrite rule added above after a flush; bump the stamp to re-trigger one
// after any further change to these rules.
add_action( 'init', function() {
	$stamp = '2026-07-27.1';
	if ( get_option( 'momentive_press_article_rewrite_stamp' ) !== $stamp ) {
		flush_rewrite_rules( false ); // false = skip .htaccess rewrite (WP Engine manages it)
		update_option( 'momentive_press_article_rewrite_stamp', $stamp );
	}
}, 11 ); // after register_post_type + the rewrite rule above (both priority 10)


/**
 * Use the name "Blog" in place of "Posts" in admin screens
 */

add_action( 'admin_menu', 'momentive_change_post_labels' );
function momentive_change_post_labels() {
	global $menu, $submenu;
	$menu[5][0] = 'Blog';
	$submenu['edit.php'][5][0]  = 'Blog Posts';
	$submenu['edit.php'][10][0] = 'Add Blog Post';
	$submenu['edit.php'][16][0] = 'Tags';
}

add_action( 'init', function () {
    if ( ! function_exists( 'acf_add_options_sub_page' ) ) return;

    acf_add_options_sub_page( [
        'page_title'  => 'Blog Settings',
        'menu_title'  => 'Blog Settings',
        'menu_slug'   => 'momentive-blog-settings',
        'parent_slug' => 'edit.php',
        'capability'  => 'manage_options',
    ] );
} );

add_action( 'init', 'momentive_change_post_object' );
function momentive_change_post_object() {
	$post_type = get_post_type_object( 'post' );
	$labels = $post_type->labels;
	$labels->name               = 'Blog';
	$labels->singular_name      = 'Blog';
	$labels->add_new            = 'Add Blog Post';
	$labels->add_new_item       = 'Add Blog Post';
	$labels->edit_item          = 'Edit Blog Post';
	$labels->new_item           = 'Blog Post';
	$labels->view_item          = 'View Blog Post';
	$labels->search_items       = 'Search Blog Posts';
	$labels->not_found          = 'No blog posts found';
	$labels->not_found_in_trash = 'No blog posts found in Trash';
	$labels->all_items          = 'Blog Posts';
	$labels->menu_name          = 'Blog';
	$labels->name_admin_bar     = 'Blog Post';
}

/* Give the single template in either the "post" or "press-article" post type the 
 * "single-article" body class 
 */

add_filter( 'body_class', function( $classes ) {

	if ( is_singular( array( 'post', 'press-article' ) ) ) {
		$classes[] = 'single-article';
	}
	return $classes;

} );

function momentive_blocks_to_cpt_template( array $blocks ): array {
	$template = [];
	foreach ( $blocks as $block ) {
		if ( empty( $block['blockName'] ) ) {
			continue; // skip whitespace nodes between blocks
		}
		$template[] = [
			$block['blockName'],
			$block['attrs'] ?? [],
			momentive_blocks_to_cpt_template( $block['innerBlocks'] ?? [] ),
		];
	}
	return $template;
}

/* For new press-article posts, use "patterns/press-article-content.php" pattern. */

add_action( 'init', function() {

	$cpt = get_post_type_object( 'press-article' );
	if ( ! $cpt ) return;

	$registry = WP_Block_Patterns_Registry::get_instance();
	$pattern  = $registry->get_registered( 'momentive/press-article-content' );

	if ( $pattern && ! empty( $pattern['content'] ) ) {
		$cpt->template = momentive_blocks_to_cpt_template(
			parse_blocks( $pattern['content'] )
		);
	}

	$cpt->template_lock = false;

}, 30 ); // priority 30 ensures theme file patterns are registered first


/* For new 'post' posts, use "patterns/blog-article-content.php" pattern. */

add_action( 'init', function() {

	$pt = get_post_type_object( 'post' );
	if ( ! $pt ) return;

	$registry = WP_Block_Patterns_Registry::get_instance();
	$pattern  = $registry->get_registered( 'momentive/blog-article-content' );

	if ( $pattern && ! empty( $pattern['content'] ) ) {
		$pt->template = momentive_blocks_to_cpt_template(
			parse_blocks( $pattern['content'] )
		);
	}

	$pt->template_lock = false;

}, 30 ); // priority 30 ensures theme file patterns are registered first


/* Block editor JS to handle interactions with ACF. */


add_action( 'enqueue_block_editor_assets', function() {
	$screen = get_current_screen();
	if ( ! $screen ) return;

	$post_type = $screen->post_type;

	$pattern_name = match( $post_type ) {
		'press-article' => 'momentive/press-article-content',
		'post'          => 'momentive/blog-article-content',
		default         => null,
	};

	if ( ! $pattern_name ) return;

	$registry = WP_Block_Patterns_Registry::get_instance();
	$pattern  = $registry->get_registered( $pattern_name );
	if ( ! $pattern ) return;

	wp_enqueue_script(
		'momentive-press-article-editor',
		get_theme_file_uri( 'assets/js/press-article-editor.js' ),
		[ 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-blocks', 'momentive-last-modified-editor' ],
		filemtime( get_theme_file_path( 'assets/js/press-article-editor.js' ) ),
		true
	);

	wp_localize_script( 'momentive-press-article-editor', 'momentivePressArticle', [
		'patternContent' => $pattern['content'],
		'resetLabel'     => $post_type === 'press-article'
								? 'Reset to default press article layout'
								: 'Reset to default article layout',
	] );
} );

/* Swap featured image if it's changed using ACF hero_image field. */

add_filter( 'render_block', function( $block_content, $block ) {

	if ( $block['blockName'] !== 'core/post-featured-image' ) return $block_content;
	if ( ! is_singular( [ 'post', 'press-article', 'webinar', 'whitepaper', 'infographic', 'guide', 'product-overview' ] ) ) return $block_content;

	$hero_image = get_field( 'hero_image' );
	if ( ! $hero_image ) return $block_content;

	$replacement = wp_get_attachment_image(
		$hero_image['ID'],
		'full',
		false,
		[ 'style' => 'width:100%;height:100%;object-fit:cover;' ]
	);

	$block_content = preg_replace( '/<img[^>]+>/', $replacement, $block_content, 1 );

	// Mark the wrapper so CSS can distinguish hero_image from the post thumbnail.
	$block_content = preg_replace( '/class="([^"]*wp-block-post-featured-image[^"]*)"/', 'class="$1 has-hero-image"', $block_content, 1 );

	return $block_content;

}, 10, 2 );


/* When showing the modified date with
 * <!-- wp:post-date {"displayType":"modified"} /-->
 * show a publish date if it matches the modified date
 */
 
add_filter( 'render_block', function ( string $html, array $block, WP_Block $instance ): string {
	if ( 'core/post-date' !== ( $block['blockName'] ?? '' ) ) {
		return $html;
	}
	if ( 'modified' !== ( $block['attrs']['displayType'] ?? '' ) ) {
		return $html;
	}
	// Core already rendered something (modified != published) — leave it.
	if ( '' !== trim( $html ) ) {
		return $html;
	}

	$post_id = $instance->context['postId'] ?? get_the_ID();
	if ( ! $post_id ) {
		return $html;
	}

	$format    = $block['attrs']['format'] ?? get_option( 'date_format' );
	$datetime  = get_the_date( 'c', $post_id );
	$formatted = get_the_date( $format, $post_id );

	$class = 'wp-block-post-date';
	if ( ! empty( $block['attrs']['textAlign'] ) ) {
		$class .= ' has-text-align-' . $block['attrs']['textAlign'];
	}

	return sprintf(
		'<div class="%s"><time datetime="%s">%s</time></div>',
		esc_attr( $class ),
		esc_attr( $datetime ),
		esc_html( $formatted )
	);
}, 10, 3 );

/**
 * Shared renderer: output the post_author_ref byline (People) for a post.
 */
function msw_render_author_ref_column( $post_id ) {
	$people = get_field( 'post_author_ref', $post_id );

	if ( empty( $people ) ) {
		echo '<span aria-hidden="true">—</span><span class="screen-reader-text">' .
			esc_html__( 'No byline set', 'momentive' ) . '</span>';
		return;
	}

	// Relationship field returns an array (of IDs, per our pinned return format).
	$links = array();
	foreach ( (array) $people as $person ) {
		$pid = is_object( $person ) ? $person->ID : (int) $person;
		if ( ! $pid ) {
			continue;
		}
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( get_edit_post_link( $pid ) ),
			esc_html( get_the_title( $pid ) )
		);
	}

	echo $links ? wp_kses_post( implode( ', ', $links ) ) : '—';
}

/**
 * Column header swap: remove native Author, add People byline in its place.
 * Applied to both 'post' and 'press-article'.
 */
function msw_swap_author_column( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		if ( 'author' === $key ) {
			// Replace the native author column position with ours.
			$new['author_ref'] = __( 'Byline', 'momentive' );
			continue;
		}
		$new[ $key ] = $label;
	}
	// If there was no native author column, append ours.
	if ( ! isset( $new['author_ref'] ) ) {
		$new['author_ref'] = __( 'Byline', 'momentive' );
	}
	return $new;
}

add_filter( 'manage_posts_columns', function ( $columns, $post_type ) {
	if ( in_array( $post_type, array( 'post', 'press-article' ), true ) ) {
		return msw_swap_author_column( $columns );
	}
	return $columns;
}, 10, 2 );

add_action( 'manage_posts_custom_column', function ( $column, $post_id ) {
	if ( 'author_ref' === $column ) {
		msw_render_author_ref_column( $post_id );
	}
}, 10, 2 );

/**
 * Increase the default excerpt length.
 */

function momentive_excerpt_length( $length ) {
	return 256;
}

add_filter( 'excerpt_length', 'momentive_excerpt_length', 999 );

/**
 * Primary category (set via Yoast SEO's "Make primary" control).
 *
 * Yoast stores the choice in `_yoast_wpseo_primary_category` as a term ID.
 * Returns 0 when none is set, or when the stored term is no longer assigned
 * to the post.
 */
function momentive_get_primary_category_id( int $post_id ): int {
	$primary = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_category', true );
	if ( ! $primary || ! has_term( $primary, 'category', $post_id ) ) {
		return 0;
	}
	return $primary;
}

/**
 * Front end: list the primary category first wherever a post's categories are
 * read (core/post-terms block, get_the_category(), related-posts.php, etc.).
 * Other categories keep their existing order. Skipped in admin so list tables
 * and the term picker are unaffected.
 */
add_filter( 'get_the_terms', function ( $terms, $post_id, $taxonomy ) {
	if ( 'category' !== $taxonomy || is_admin() || ! is_array( $terms ) || count( $terms ) < 2 ) {
		return $terms;
	}
	$primary = momentive_get_primary_category_id( (int) $post_id );
	if ( ! $primary ) {
		return $terms;
	}
	$first = [];
	$rest  = [];
	foreach ( $terms as $term ) {
		if ( $term->term_id === $primary ) {
			$first[] = $term;
		} else {
			$rest[] = $term;
		}
	}
	return array_merge( $first, $rest );
}, 10, 3 );