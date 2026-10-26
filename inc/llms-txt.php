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
 * summary, then H2 sections containing Markdown link lists.
 *
 * Extend without editing this file:
 *   add_filter( 'momentive_llms_txt_sections', fn( $sections ) => $sections );
 *   // $sections = [ 'Section name' => [ [ 'title' => '', 'url' => '', 'note' => '' ], ... ] ]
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

// Rebuild on the next request whenever indexed content changes.
add_action( 'save_post', function ( int $post_id, WP_Post $post ): void {
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( in_array( $post->post_type, [ 'solutions', 'product', 'who-we-serve', 'page' ], true ) ) {
		delete_transient( MOMENTIVE_LLMS_TRANSIENT );
	}
}, 10, 2 );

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
		$url   = $url_fn ? $url_fn( $p ) : get_permalink( $p );
		$note  = trim( wp_strip_all_tags( get_the_excerpt( $p ) ) );
		$items[] = [
			'title' => html_entity_decode( get_the_title( $p ), ENT_QUOTES ),
			'url'   => (string) $url,
			'note'  => $note,
		];
	}
	return $items;
}

function momentive_build_llms_txt(): string {
	$name = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$name = $name !== '' ? $name : (string) momentive_brand( 'name' );

	// Site-specific copy lives in the profile (config/profiles/*.php → brand).
	$summary = apply_filters(
		'momentive_llms_txt_summary',
		(string) momentive_brand( 'llms_summary' )
	);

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
		// Stub posts (empty content) 302 to the archive, so only list real pages.
		$sections['Who We Serve'] = array_values( array_filter(
			momentive_llms_collect( [ 'post_type' => 'who-we-serve' ] ),
			fn( $i ) => $i['url'] !== ''
		) );
	}

	$resources_url = get_post_type_archive_link( 'case-study' );
	$sections['Resources'] = array_filter( [
		[ 'title' => 'Blog',         'url' => get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/blog/' ), 'note' => (string) momentive_brand( 'llms_blog_note' ) ],
		[ 'title' => 'Newsroom',     'url' => get_post_type_archive_link( 'press-article' ) ?: '', 'note' => 'Press releases and company news.' ],
		[ 'title' => 'Case Studies', 'url' => $resources_url ?: '', 'note' => (string) momentive_brand( 'llms_case_studies_note' ) ],
		[ 'title' => 'Webinars',     'url' => get_post_type_archive_link( 'webinar' ) ?: '', 'note' => 'Upcoming and on-demand webinars.' ],
	], fn( $i ) => $i['url'] !== '' );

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

	foreach ( $sections as $heading => $items ) {
		if ( empty( $items ) ) {
			continue;
		}
		$out .= "## {$heading}\n\n";
		foreach ( $items as $item ) {
			$line = '- [' . str_replace( [ '[', ']' ], '', $item['title'] ) . '](' . $item['url'] . ')';
			if ( ! empty( $item['note'] ) ) {
				$note  = trim( preg_replace( '/\s+/', ' ', $item['note'] ) );
				$line .= ': ' . ( mb_strlen( $note ) > 160 ? mb_substr( $note, 0, 157 ) . '…' : $note );
			}
			$out .= $line . "\n";
		}
		$out .= "\n";
	}

	return rtrim( $out ) . "\n";
}
