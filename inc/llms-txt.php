<?php
/**
 * /llms.txt — a Markdown index of the site for LLMs and AI agents.
 *
 * Served dynamically (no physical file) from `parse_request`, i.e. after CPTs
 * are registered but before WP runs the main query or loads a template. That
 * keeps it fast: a missing llms.txt used to fall through to the full 404
 * template, which is what made PageSpeed's "Fetch of llms.txt failed: Timed out"
 * audit fail. The built output is cached in a transient.
 *
 * Format (https://llmstxt.org): one H1 (site name), an optional blockquote
 * summary, optional paragraphs, then H2 sections containing Markdown link lists.
 *
 * Two modes, chosen by the site profile:
 *
 *   1. CURATED (profile has an `llms` array with `sections`; Momentive):
 *      editors/web team own the structure, titles and descriptions in
 *      config/profiles/{profile}.llms.php; the site owns everything factual.
 *      Each listed entry is resolved against live content (see
 *      momentive_llms_resolve_item()), so unpublished/deleted pages drop out,
 *      permalinks and product redirect-to-solution aliases are followed, and
 *      published solutions / active products / who-we-serve pages nobody has
 *      placed yet are appended automatically (see `leftovers`).
 *
 *   2. GENERATED (no `llms` config; GiveSmart, MIP): sections built purely from
 *      the content types — Solutions, Products, Who We Serve, Resources.
 *
 * Extend either mode without editing this file:
 *   add_filter( 'momentive_llms_txt_sections', fn( $sections ) => $sections );
 *   // $sections = [ 'Section name' => [ [ 'title' => '', 'url' => '', 'note' => '' ], ... ] ]
 *   add_filter( 'momentive_llms_txt_summary', fn( $summary ) => $summary );
 *
 * Flush the cache by saving any solution/product/who-we-serve/page post, or
 * with: wp transient delete momentive_llms_txt
 */

const MOMENTIVE_LLMS_TRANSIENT = 'momentive_llms_txt';

add_action( 'parse_request', function ( WP $wp ): void {
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( $path !== 'llms.txt' ) {
		return;
	}

	$body = get_transient( MOMENTIVE_LLMS_TRANSIENT );
	if ( ! is_string( $body ) || $body === '' ) {
		$body = momentive_build_llms_txt();
		set_transient( MOMENTIVE_LLMS_TRANSIENT, $body, 12 * HOUR_IN_SECONDS );
	}

	status_header( 200 );
	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'X-Robots-Tag: noindex' );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text Markdown, not HTML.
	exit;
} );

// Rebuild on the next request whenever indexed content changes. Curated entries
// can point at blog posts and research studies, so a published post/guide that
// might be listed also clears it (only on publish-state changes, below).
add_action( 'save_post', function ( int $post_id, WP_Post $post ): void {
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( in_array( $post->post_type, [ 'solutions', 'product', 'who-we-serve', 'page' ], true ) ) {
		delete_transient( MOMENTIVE_LLMS_TRANSIENT );
	}
}, 10, 2 );

// Blog posts / guides: only publish-state changes can add or drop a curated link.
add_action( 'transition_post_status', function ( string $new, string $old, WP_Post $post ): void {
	if ( $new !== $old && ( 'publish' === $new || 'publish' === $old ) ) {
		delete_transient( MOMENTIVE_LLMS_TRANSIENT );
	}
}, 10, 3 );

/* -----------------------------------------------------------------------------
   Shared helpers
----------------------------------------------------------------------------- */

/**
 * One-line, 160-character note taken from a post's excerpt. Only used when no
 * hand-written note exists, so a long editorial note is never cut short.
 */
function momentive_llms_excerpt_note( WP_Post $p ): string {
	$note = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( get_the_excerpt( $p ) ) ) );
	return mb_strlen( $note ) > 160 ? mb_substr( $note, 0, 157 ) . '…' : $note;
}

/**
 * Whether a who-we-serve post is a stub. Mirrors the template_redirect in
 * inc/who-we-serve.php: empty content (or only the blank-paragraph block) 302s
 * to the archive, so it has no page of its own worth listing.
 */
function momentive_llms_is_stub( WP_Post $p ): bool {
	if ( 'who-we-serve' !== $p->post_type ) {
		return false;
	}
	$content = trim( $p->post_content );
	return '' === $content || '<!-- wp:paragraph --><p></p><!-- /wp:paragraph -->' === $content;
}

/**
 * Markdown link-list entries for published posts of a type.
 *
 * @return array<int, array{title:string,url:string,note:string}>
 */
function momentive_llms_collect( array $query_args, ?callable $url_fn = null ): array {
	$posts = get_posts( array_merge( [
		'post_status'            => 'publish',
		'posts_per_page'         => 100,
		'orderby'                => 'menu_order title',
		'order'                  => 'ASC',
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
	], $query_args ) );

	$items = [];
	foreach ( $posts as $p ) {
		if ( momentive_llms_is_stub( $p ) ) {
			continue;
		}
		$url   = $url_fn ? $url_fn( $p ) : get_permalink( $p );
		$items[] = [
			'title' => html_entity_decode( get_the_title( $p ), ENT_QUOTES ),
			'url'   => (string) $url,
			'note'  => momentive_llms_excerpt_note( $p ),
		];
	}
	return $items;
}

/**
 * Canonical key for de-duplicating URLs across sections (a product that aliases
 * to a solution, or the same page listed twice).
 */
function momentive_llms_url_key( string $url ): string {
	return strtolower( untrailingslashit( preg_replace( '/[?#].*$/', '', $url ) ) );
}

/* -----------------------------------------------------------------------------
   Curated mode
----------------------------------------------------------------------------- */

/**
 * Find the published-or-not post a curated `path` points at.
 *
 * solutions/…, products/… and who-we-serve/… are looked up by their CPT slug
 * path; anything else (blog posts, research studies, pages) goes through the
 * rewrite rules so the dual-prefix guides and the blog base keep working.
 */
function momentive_llms_find_post( string $path ): ?WP_Post {
	// Curated profile paths may say products/… even when the site's product base differs (e.g. /product/).
	$types = [ 'solutions' => 'solutions', 'products' => 'product', 'who-we-serve' => 'who-we-serve' ];
	$types[ momentive_product_base() ] = 'product';
	$parts = explode( '/', $path, 2 );

	if ( isset( $types[ $parts[0] ], $parts[1] ) ) {
		$post = get_page_by_path( $parts[1], OBJECT, $types[ $parts[0] ] );
		return $post instanceof WP_Post ? $post : null;
	}

	$id = url_to_postid( home_url( '/' . $path . '/' ) );
	return $id ? get_post( $id ) : null;
}

/**
 * Resolve one curated entry to [ title, url, note ], or null to drop it.
 *
 * Entry shapes (see config/profiles/{profile}.llms.php):
 *   [ 'path'    => 'solutions/foo', 'title' => '…', 'note' => '…' ]
 *   [ 'archive' => 'case-study',    'title' => '…', 'note' => '…' ]  // post type archive; 'post' = blog page
 * `title` and `note` are optional for posts (post title / excerpt are used).
 *
 * @return array{title:string,url:string,note:string}|null
 */
function momentive_llms_resolve_item( array $item ): ?array {
	$title = trim( (string) ( $item['title'] ?? '' ) );
	$note  = trim( (string) ( $item['note'] ?? '' ) );

	// Post type archives.
	if ( ! empty( $item['archive'] ) ) {
		$type = (string) $item['archive'];
		if ( 'post' === $type ) {
			$page_id = (int) get_option( 'page_for_posts' );
			$url     = $page_id ? get_permalink( $page_id ) : home_url( '/blog/' );
		} elseif ( post_type_exists( $type ) ) {
			$url = get_post_type_archive_link( $type );
		} else {
			return null; // Feature switched off on this site.
		}
		if ( ! $url ) {
			return null;
		}
		if ( '' === $title ) {
			$object = get_post_type_object( $type );
			$title  = $object ? (string) $object->labels->name : '';
		}
		return '' === $title ? null : [ 'title' => $title, 'url' => (string) $url, 'note' => $note ];
	}

	// Posts and pages.
	$path = trim( (string) ( $item['path'] ?? '' ), '/' );
	if ( '' === $path ) {
		return null;
	}

	$post = momentive_llms_find_post( $path );
	if ( $post ) {
		if ( 'publish' !== $post->post_status || momentive_llms_is_stub( $post ) ) {
			return null;
		}
		$url = ( 'product' === $post->post_type && function_exists( 'momentive_get_product_link' ) )
			? momentive_get_product_link( $post->ID )
			: get_permalink( $post );
		return [
			'title' => '' !== $title ? $title : html_entity_decode( get_the_title( $post ), ENT_QUOTES ),
			'url'   => (string) $url,
			'note'  => '' !== $note ? $note : momentive_llms_excerpt_note( $post ),
		];
	}

	// A CPT-backed path that no longer resolves is a dead link: drop it.
	$cpt_prefixes = [ 'solutions', 'products', momentive_product_base(), 'who-we-serve' ];
	if ( in_array( explode( '/', $path, 2 )[0], $cpt_prefixes, true ) ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( "[llms.txt] curated entry '{$path}' no longer resolves to a post; skipped." ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		return null;
	}

	// Not a post (a hand-routed page or non-post archive): keep as written.
	return '' === $title ? null : [ 'title' => $title, 'url' => home_url( '/' . $path . '/' ), 'note' => $note ];
}

/**
 * Published, unlisted posts of a leftover type, as section entries.
 *
 * @param array<string,bool> $seen URL keys already listed.
 * @return array<int, array{title:string,url:string,note:string}>
 */
function momentive_llms_leftovers( string $type, string $exclude_title_re, array $seen ): array {
	if ( ! post_type_exists( $type ) ) {
		return [];
	}

	$args = [ 'post_type' => $type ];
	if ( 'solutions' === $type ) {
		$args['post_parent'] = 0; // Top-level families only; children are reached from their parent.
	}
	if ( 'product' === $type ) {
		$args['post_parent'] = 0;
		$args['tax_query']   = [ [ 'taxonomy' => 'product_type', 'field' => 'slug', 'terms' => [ 'active-product' ] ] ];
	}

	$url_fn = ( 'product' === $type && function_exists( 'momentive_get_product_link' ) )
		? fn( $p ) => momentive_get_product_link( $p->ID )
		: null;

	$out = [];
	foreach ( momentive_llms_collect( $args, $url_fn ) as $item ) {
		if ( '' !== $exclude_title_re && @preg_match( $exclude_title_re, $item['title'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			continue;
		}
		if ( isset( $seen[ momentive_llms_url_key( $item['url'] ) ] ) ) {
			continue;
		}
		$out[] = $item;
	}
	return $out;
}

/**
 * Sections for a profile with a curated `llms` config.
 *
 * @param array<string,mixed> $llms
 * @return array<string, array<int, array{title:string,url:string,note:string}>>
 */
function momentive_llms_curated_sections( array $llms ): array {
	$sections = [];
	$seen     = [];

	foreach ( (array) $llms['sections'] as $heading => $entries ) {
		$sections[ $heading ] = [];
		foreach ( (array) $entries as $entry ) {
			$item = momentive_llms_resolve_item( (array) $entry );
			if ( ! $item ) {
				continue;
			}
			$key = momentive_llms_url_key( $item['url'] );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ]           = true;
			$sections[ $heading ][] = $item;
		}
	}

	// Anything published that the curated list doesn't mention yet.
	$exclude = (string) ( $llms['leftover_exclude_title'] ?? '' );
	foreach ( (array) ( $llms['leftovers'] ?? [] ) as $type => $heading ) {
		foreach ( momentive_llms_leftovers( (string) $type, $exclude, $seen ) as $item ) {
			$key = momentive_llms_url_key( $item['url'] );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ]                         = true;
			$sections[ (string) $heading ][]      = $item;
		}
	}

	// llmstxt.org: "Optional" is skippable by clients, so it always comes last.
	if ( isset( $sections['Optional'] ) ) {
		$optional = $sections['Optional'];
		unset( $sections['Optional'] );
		$sections['Optional'] = $optional;
	}

	return $sections;
}

/* -----------------------------------------------------------------------------
   Generated mode (profiles without a curated `llms` config)
----------------------------------------------------------------------------- */

/**
 * @return array<string, array<int, array{title:string,url:string,note:string}>>
 */
function momentive_llms_generated_sections(): array {
	$sections = [];

	if ( post_type_exists( 'solutions' ) ) {
		$sections['Solutions'] = momentive_llms_collect( [
			'post_type'   => 'solutions',
			'post_parent' => 0,
		] );
	}

	if ( post_type_exists( 'product' ) ) {
		$sections['Products'] = momentive_llms_collect(
			[
				'post_type' => 'product',
				'tax_query' => [ [
					'taxonomy' => 'product_type',
					'field'    => 'slug',
					'terms'    => [ 'active-product' ],
				] ],
			],
			function_exists( 'momentive_get_product_link' )
				? fn( $p ) => momentive_get_product_link( $p->ID )
				: null
		);
	}

	if ( post_type_exists( 'who-we-serve' ) ) {
		// Stub posts (empty content) 302 to the archive; momentive_llms_collect() skips them.
		$sections['Who We Serve'] = momentive_llms_collect( [ 'post_type' => 'who-we-serve' ] );
	}

	$resources_url = get_post_type_archive_link( 'case-study' );
	$sections['Resources'] = array_filter( [
		[ 'title' => 'Blog',         'url' => get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/blog/' ), 'note' => (string) momentive_brand( 'llms_blog_note' ) ],
		[ 'title' => 'Newsroom',     'url' => get_post_type_archive_link( 'press-article' ) ?: '', 'note' => 'Press releases and company news.' ],
		[ 'title' => 'Case Studies', 'url' => $resources_url ?: '', 'note' => (string) momentive_brand( 'llms_case_studies_note' ) ],
		[ 'title' => 'Webinars',     'url' => get_post_type_archive_link( 'webinar' ) ?: '', 'note' => 'Upcoming and on-demand webinars.' ],
	], fn( $i ) => $i['url'] !== '' );

	return $sections;
}

/* -----------------------------------------------------------------------------
   Build
----------------------------------------------------------------------------- */

function momentive_build_llms_txt(): string {
	$name = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$name = $name !== '' ? $name : (string) momentive_brand( 'name' );

	$llms    = momentive_site_config_value( 'llms', [] );
	$curated = is_array( $llms ) && ! empty( $llms['sections'] );

	// Site-specific copy lives in the profile: the curated `llms` file wins over
	// the older brand keys when both exist.
	$summary = (string) ( $curated && ! empty( $llms['summary'] ) ? $llms['summary'] : momentive_brand( 'llms_summary' ) );
	$summary = apply_filters( 'momentive_llms_txt_summary', $summary );
	$intro   = (string) ( $curated ? ( $llms['intro'] ?? '' ) : momentive_brand( 'llms_intro' ) );

	$sections = $curated ? momentive_llms_curated_sections( $llms ) : momentive_llms_generated_sections();

	/**
	 * Filter the llms.txt sections.
	 *
	 * @param array<string, array<int, array{title:string,url:string,note:string}>> $sections
	 */
	$sections = apply_filters( 'momentive_llms_txt_sections', $sections );

	$out = "# {$name}\n\n";
	if ( $summary ) {
		$out .= '> ' . trim( preg_replace( '/\s+/', ' ', $summary ) ) . "\n\n";
	}
	if ( $intro ) {
		$out .= trim( preg_replace( '/\s+/', ' ', $intro ) ) . "\n\n";
	}

	foreach ( $sections as $heading => $items ) {
		if ( empty( $items ) ) {
			continue;
		}
		$out .= "## {$heading}\n\n";
		foreach ( $items as $item ) {
			$line = '- [' . str_replace( [ '[', ']' ], '', $item['title'] ) . '](' . $item['url'] . ')';
			if ( ! empty( $item['note'] ) ) {
				$line .= ': ' . trim( preg_replace( '/\s+/', ' ', $item['note'] ) );
			}
			$out .= $line . "\n";
		}
		$out .= "\n";
	}

	return rtrim( $out ) . "\n";
}
