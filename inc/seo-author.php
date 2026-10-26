<?php
/**
 * Yoast SEO: use the People byline (post_author_ref) as the author.
 *
 * Yoast derives the <meta name="author"> tag and the Article/Person schema from
 * the WP `post_author` user, which on this site is often a developer who
 * imported the post (see "Byline architecture" in CLAUDE.md). This overrides
 * both outputs with the People profile(s) in `post_author_ref` whenever set;
 * posts with no byline fall through to Yoast's default untouched.
 *
 * @package momentive
 */

/**
 * People post IDs in the post's byline field (empty array if none/invalid).
 */
function momentive_seo_byline_person_ids( int $post_id ): array {
	if ( ! $post_id || ! function_exists( 'get_field' ) ) {
		return array();
	}
	$value = get_field( 'post_author_ref', $post_id, false ); // raw: IDs, no formatting.
	$ids   = array();
	foreach ( (array) $value as $item ) {
		$pid = is_object( $item ) ? (int) $item->ID : (int) $item;
		if ( $pid && 'people' === get_post_type( $pid ) && 'publish' === get_post_status( $pid ) ) {
			$ids[] = $pid;
		}
	}
	return $ids;
}

/**
 * Stable schema @id for a People profile.
 */
function momentive_seo_person_schema_id( int $person_id ): string {
	return get_permalink( $person_id ) . '#person';
}

/**
 * Person schema node for a People profile.
 */
function momentive_seo_person_schema( int $person_id ): array {
	$node = array(
		'@type' => 'Person',
		'@id'   => momentive_seo_person_schema_id( $person_id ),
		'name'  => get_the_title( $person_id ),
		'url'   => get_permalink( $person_id ),
	);

	$image = get_the_post_thumbnail_url( $person_id, 'medium' );
	if ( $image ) {
		$node['image'] = array(
			'@type' => 'ImageObject',
			'url'   => $image,
		);
	}

	$job = get_field( 'job_position', $person_id );
	if ( $job ) {
		$node['jobTitle'] = wp_strip_all_tags( $job );
	}

	$linkedin = get_field( 'linkedin_url', $person_id );
	if ( $linkedin ) {
		$node['sameAs'] = array( esc_url_raw( $linkedin ) );
	}

	return $node;
}

/**
 * Yoast only emits Article schema (and thus an author) for `post` by default.
 * Press articles are news content too, so opt them in.
 */
add_filter( 'wpseo_schema_article_post_types', function ( $types ) {
	$types   = (array) $types;
	$types[] = 'press-article';
	return array_values( array_unique( $types ) );
} );

/**
 * Yoast also only prints <meta name="author"> for `post`; print it for press
 * articles from the same byline.
 */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'press-article' ) ) {
		return;
	}
	$ids = momentive_seo_byline_person_ids( get_queried_object_id() );
	if ( $ids ) {
		printf(
			'<meta name="author" content="%s" />' . "\n",
			esc_attr( implode( ', ', array_map( 'get_the_title', $ids ) ) )
		);
	}
}, 6 );

/**
 * <meta name="author"> — use the byline name(s).
 */
add_filter( 'wpseo_meta_author', function ( $author ) {
	if ( ! is_singular() ) {
		return $author;
	}
	$ids = momentive_seo_byline_person_ids( get_queried_object_id() );
	if ( ! $ids ) {
		return $author;
	}
	return implode( ', ', array_map( 'get_the_title', $ids ) );
} );

/**
 * Schema graph — repoint Article.author at the People profile(s) and swap
 * Yoast's user-derived Person piece for ours.
 */
add_filter( 'wpseo_schema_graph', function ( $graph ) {
	if ( ! is_singular() || ! is_array( $graph ) ) {
		return $graph;
	}
	$ids = momentive_seo_byline_person_ids( get_queried_object_id() );
	if ( ! $ids ) {
		return $graph;
	}

	// Find the Article piece and the author @id(s) Yoast chose.
	$old_author_ids = array();
	$has_article    = false;
	foreach ( $graph as $i => $piece ) {
		if ( isset( $piece['@type'] ) && in_array( 'Article', (array) $piece['@type'], true ) ) {
			$has_article = true;
			$existing = $piece['author'] ?? array();
			if ( isset( $existing['@id'] ) ) {
				$old_author_ids[] = $existing['@id'];
			}

			$refs = array();
			foreach ( $ids as $pid ) {
				$refs[] = array(
					'@id'  => momentive_seo_person_schema_id( $pid ),
				);
			}
			$graph[ $i ]['author'] = 1 === count( $refs ) ? $refs[0] : $refs;
		}
	}

	// No Article piece means nothing references the author; don't add an orphan.
	if ( ! $has_article ) {
		return $graph;
	}

	// Drop Yoast's user-derived Person node(s), but never the site Organization.
	$graph = array_values( array_filter( $graph, function ( $piece ) use ( $old_author_ids ) {
		return ! (
			isset( $piece['@type'], $piece['@id'] )
			&& 'Person' === $piece['@type']
			&& in_array( $piece['@id'], $old_author_ids, true )
		);
	} ) );

	foreach ( $ids as $pid ) {
		$graph[] = momentive_seo_person_schema( $pid );
	}

	return $graph;
}, 20 );
