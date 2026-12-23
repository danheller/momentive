<?php
/**
 * Brand / parent-organization signals for search engines and LLMs.
 *
 * Everything here is driven by the site profile (config/profiles/{profile}.php),
 * so a profile that sets none of the keys below gets no extra output:
 *
 *   brand.parent             array  { name, url, sameAs[] } — emitted as parentOrganization
 *   brand.children           array  [ { name, url } ] — emitted as subOrganization (parent site's side)
 *   brand.same_as            array  social profile URLs for this site's own Organization
 *   brand.schema_logo        string file in assets/images/ (raster preferred) for Organization.logo
 *   brand.related_properties array  [ { name, url, note } ] — other domains of this brand
 *   brand.alt_rewrite        array  { match, replace } — image alt text rewrite (see below)
 *   seo.title_max            int    drop the " • Site name" suffix when a title exceeds this
 *   seo.meta_fallback        bool   derive a meta description when Yoast has none
 *
 * Pieces:
 *   1. Organization node (+ parentOrganization / subOrganization) in Yoast's graph.
 *   2. Event schema on webinar pages; VideoObject on webinar pages with a player and on /recordings/{slug} views.
 *   3. Title-length and meta-description fallbacks for Yoast.
 *   4. Alt-text rewrite so "GiveSmart" always reads "GiveSmart, Powered by Momentive Software".
 *   5. llms.txt additions (intro already comes from brand.llms_intro).
 *
 * Written without a PHP runtime; lint and check on staging (see CLAUDE.md).
 *
 * @package momentive
 */

defined( 'ABSPATH' ) || exit;

/* -----------------------------------------------------------------------------
   Helpers
----------------------------------------------------------------------------- */

function momentive_schema_org_id(): string {
	return home_url( '/#organization' ); // same @id Yoast uses, so pieces merge.
}

/**
 * parentOrganization node from the profile, or [] when not configured.
 */
function momentive_schema_parent_node(): array {
	$parent = momentive_brand( 'parent', [] );
	if ( ! is_array( $parent ) || empty( $parent['name'] ) ) {
		return [];
	}
	$node = [
		'@type' => 'Organization',
		'name'  => (string) $parent['name'],
	];
	if ( ! empty( $parent['url'] ) ) {
		$node['url'] = (string) $parent['url'];
		$node['@id'] = trailingslashit( (string) $parent['url'] ) . '#organization';
	}
	if ( ! empty( $parent['sameAs'] ) ) {
		$node['sameAs'] = array_values( (array) $parent['sameAs'] );
	}
	return $node;
}

/**
 * The Organization node for this site, built from the profile.
 */
function momentive_schema_build_org_node(): array {
	$node = [
		'@type' => 'Organization',
		'@id'   => momentive_schema_org_id(),
		'name'  => (string) momentive_brand( 'name' ),
		'url'   => home_url( '/' ),
	];

	$logo = (string) momentive_brand( 'schema_logo' );
	if ( $logo !== '' && file_exists( get_template_directory() . '/assets/images/' . $logo ) ) {
		$url          = get_template_directory_uri() . '/assets/images/' . $logo;
		$node['logo'] = [
			'@type'      => 'ImageObject',
			'@id'        => home_url( '/#/schema/logo/image/' ),
			'url'        => $url,
			'contentUrl' => $url,
			'caption'    => (string) momentive_brand( 'name' ),
		];
		$node['image'] = [ '@id' => home_url( '/#/schema/logo/image/' ) ];
	}

	$same = (array) momentive_brand( 'same_as', [] );
	if ( $same ) {
		$node['sameAs'] = array_values( $same );
	}
	return $node;
}

/* -----------------------------------------------------------------------------
   1. Organization + parent/child in Yoast's graph
----------------------------------------------------------------------------- */

add_filter( 'wpseo_schema_graph', function ( $graph ) {
	if ( ! is_array( $graph ) ) {
		return $graph;
	}

	$parent   = momentive_schema_parent_node();
	$children = array_filter( (array) momentive_brand( 'children', [] ), fn( $c ) => ! empty( $c['name'] ) );
	if ( ! $parent && ! $children ) {
		return $graph;
	}

	$org_id = momentive_schema_org_id();
	$index  = null;
	foreach ( $graph as $i => $piece ) {
		$types = isset( $piece['@type'] ) ? (array) $piece['@type'] : [];
		if ( ( $piece['@id'] ?? '' ) === $org_id || in_array( 'Organization', $types, true ) ) {
			$index  = $i;
			$org_id = $piece['@id'] ?? $org_id;
			break;
		}
	}

	if ( null === $index ) {
		// Only child sites (those that declare a parent) build the node themselves;
		// a parent site just augments the Organization Yoast already emits.
		if ( ! $parent ) {
			return $graph;
		}
		$graph[] = momentive_schema_build_org_node();
		$index   = array_key_last( $graph );

		// Make the WebSite's publisher point at it (Yoast omits it with no Org configured).
		foreach ( $graph as $i => $piece ) {
			if ( in_array( 'WebSite', (array) ( $piece['@type'] ?? [] ), true ) && empty( $piece['publisher'] ) ) {
				$graph[ $i ]['publisher'] = [ '@id' => $org_id ];
			}
		}
	}

	// Contact facts from the profile (address / phone / hours), so one node carries
	// everything and no tag-manager copy of the Organization is needed.
	$contact = (array) momentive_brand( 'contact', [] );
	if ( $contact ) {
		$a = (array) ( $contact['address'] ?? [] );
		if ( $a ) {
			$graph[ $index ]['address'] = array_filter( [
				'@type'           => 'PostalAddress',
				'streetAddress'   => $a['street'] ?? '',
				'addressLocality' => $a['city'] ?? '',
				'addressRegion'   => $a['region'] ?? '',
				'postalCode'      => $a['postal'] ?? '',
				'addressCountry'  => $a['country'] ?? '',
			] );
		}
		if ( ! empty( $contact['telephone'] ) ) {
			$graph[ $index ]['telephone']    = (string) $contact['telephone'];
			$graph[ $index ]['contactPoint'] = [
				'@type'       => 'ContactPoint',
				'telephone'   => (string) $contact['telephone'],
				'contactType' => 'customer support',
			];
		}
		// Optional list of contact points (support, sales, ...). Replaces the single
		// contactPoint above; the first one's number is the Organization telephone.
		if ( ! empty( $contact['points'] ) && is_array( $contact['points'] ) ) {
			$points = [];
			foreach ( $contact['points'] as $pt ) {
				if ( empty( $pt['phone'] ) ) {
					continue;
				}
				$points[] = array_filter( [
					'@type'       => 'ContactPoint',
					'telephone'   => (string) $pt['phone'],
					'contactType' => (string) ( $pt['type'] ?? 'customer support' ),
					'url'         => (string) ( $pt['url'] ?? '' ),
				] );
			}
			if ( $points ) {
				$graph[ $index ]['telephone']    = $points[0]['telephone'];
				$graph[ $index ]['contactPoint'] = $points;
			}
		}
		if ( ! empty( $contact['hours'] ) ) {
			$graph[ $index ]['openingHours'] = (string) $contact['hours'];
		}
	}

	if ( $parent ) {
		$graph[ $index ]['parentOrganization'] = $parent;
	}
	if ( $children ) {
		$graph[ $index ]['subOrganization'] = array_values( array_map( fn( $c ) => array_filter( [
			'@type' => 'Organization',
			'name'  => (string) $c['name'],
			'url'   => $c['url'] ?? '',
		] ), $children ) );
	}

	// Other domains of the brand: WebSite nodes published by this Organization.
	// Front page only — repeating them on every URL is noise.
	if ( $parent && is_front_page() ) {
		foreach ( (array) momentive_brand( 'related_properties', [] ) as $prop ) {
			if ( empty( $prop['url'] ) ) {
				continue;
			}
			$graph[] = [
				'@type'     => 'WebSite',
				'@id'       => trailingslashit( $prop['url'] ) . '#website',
				'url'       => $prop['url'],
				'name'      => $prop['name'] ?? $prop['url'],
				'publisher' => [ '@id' => $org_id ],
			];
		}
	}

	return $graph;
}, 30 );

/* -----------------------------------------------------------------------------
   2. Webinar Event + recording VideoObject
----------------------------------------------------------------------------- */

/**
 * ISO 8601 start/end for a webinar from its date/time fields, or [ '', '' ].
 */
function momentive_schema_webinar_times( int $post_id ): array {
	$fmt = function ( $date_raw, $clock_raw ) use ( $post_id ) {
		$digits = preg_replace( '/\D/', '', (string) $date_raw );
		if ( strlen( $digits ) !== 8 ) {
			return '';
		}
		$clock = function_exists( 'momentive_webinar_parse_clock' ) ? momentive_webinar_parse_clock( $clock_raw ) : '';
		$ymd   = substr( $digits, 0, 4 ) . '-' . substr( $digits, 4, 2 ) . '-' . substr( $digits, 6, 2 );
		if ( '' === $clock ) {
			return $ymd; // date-only is valid for schema.org.
		}
		try {
			$tz = function_exists( 'momentive_webinar_timezone' ) ? momentive_webinar_timezone( $post_id ) : wp_timezone();
			return ( new DateTime( $ymd . ' ' . $clock, $tz ) )->format( 'c' );
		} catch ( \Exception $e ) {
			return $ymd;
		}
	};

	$start = $fmt( get_field( 'webinar_date', $post_id ), get_field( 'webinar_time_start', $post_id ) );
	$end_d = get_field( 'webinar_end_date', $post_id ) ?: get_field( 'webinar_date', $post_id );
	$end   = $fmt( $end_d, get_field( 'webinar_time_end', $post_id ) );
	return [ $start, $end ];
}

/**
 * Plain-text description for a post: Yoast meta description, else excerpt, else title.
 */
function momentive_schema_post_description( int $post_id ): string {
	$desc = (string) get_post_meta( $post_id, '_yoast_wpseo_metadesc', true );
	if ( '' === trim( $desc ) ) {
		$desc = (string) get_post_field( 'post_excerpt', $post_id );
	}
	if ( '' === trim( $desc ) && function_exists( 'momentive_seo_derive_description' ) ) {
		$desc = momentive_seo_derive_description( $post_id );
	}
	return trim( wp_strip_all_tags( $desc ) ) ?: get_the_title( $post_id );
}

/**
 * Embed URL from a pasted Wistia / YouTube / Vimeo embed code, or ''.
 */
function momentive_schema_embed_url( string $embed ): string {
	if ( preg_match( '/media-id=["\']([a-z0-9]+)["\']/i', $embed, $m )
		|| preg_match( '/wistia_async_([a-z0-9]+)/i', $embed, $m )
		|| preg_match( '#wistia\.(?:net|com)/(?:embed/iframe|medias)/([a-z0-9]+)#i', $embed, $m ) ) {
		return 'https://fast.wistia.net/embed/iframe/' . $m[1];
	}
	if ( preg_match( '#youtube(?:-nocookie)?\.com/embed/([\w-]{6,})#i', $embed, $m ) ) {
		return 'https://www.youtube.com/embed/' . $m[1];
	}
	if ( preg_match( '#player\.vimeo\.com/video/(\d+)#i', $embed, $m ) ) {
		return 'https://player.vimeo.com/video/' . $m[1];
	}
	return '';
}

/**
 * Embed URL + thumbnail for a webinar's video: the video_embed_code field first,
 * else the first YouTube iframe in the content (legacy posts). [ '', '' ] if none.
 */
function momentive_schema_webinar_video_source( int $post_id, string $featured ): array {
	$embed = trim( (string) get_field( 'video_embed_code', $post_id ) );
	$url   = $embed ? momentive_schema_embed_url( $embed ) : '';
	if ( ! $url ) {
		$url = momentive_schema_embed_url( (string) get_post_field( 'post_content', $post_id ) );
	}
	if ( ! $url ) {
		return [ '', '' ];
	}
	$thumb = $featured;
	if ( ! $thumb && preg_match( '#youtube\.com/embed/([\w-]{6,})#', $url, $m ) ) {
		$thumb = 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg';
	}
	return [ $url, $thumb ];
}

/**
 * A "Month D, YYYY" date printed near the top of the content (legacy pages show the
 * original air date there). Y-m-d, or '' when there isn't one. Deliberately only the
 * first part of the text, so a deadline mentioned further down is never mistaken for it.
 */
function momentive_schema_webinar_printed_date( int $post_id ): string {
	$text = mb_substr( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ), 0, 1500 );
	if ( preg_match( '/\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Sept|Oct|Nov|Dec)[a-z]*\.? (\d{1,2}), (20\d{2})\b/', $text, $m ) ) {
		$ts = strtotime( $m[1] . ' ' . $m[2] . ' ' . $m[3] );
		if ( $ts ) {
			return gmdate( 'Y-m-d', $ts );
		}
	}
	return '';
}

/**
 * Best upload date: webinar date field, else the printed date, else the post's own
 * date (fine for uploadDate, where a publish date is a reasonable stand-in). ISO 8601.
 */
function momentive_schema_webinar_upload_date( int $post_id ): string {
	list( $start ) = momentive_schema_webinar_times( $post_id );
	return $start ?: ( momentive_schema_webinar_printed_date( $post_id ) ?: (string) get_post_time( 'c', false, $post_id ) );
}

/**
 * VideoObject for a webinar, or [] when there's no player or no thumbnail
 * (Google rejects a VideoObject without one).
 */
function momentive_schema_webinar_video( int $post_id, string $url, string $page_id, string $featured, ?array $org_ref ): array {
	list( $embed_url, $thumb ) = momentive_schema_webinar_video_source( $post_id, $featured );
	if ( ! $embed_url || ! $thumb ) {
		return [];
	}
	$video = [
		'@type'        => 'VideoObject',
		'@id'          => $url . '#video',
		'name'         => get_the_title( $post_id ),
		'description'  => momentive_schema_post_description( $post_id ),
		'thumbnailUrl' => [ $thumb ],
		'uploadDate'   => momentive_schema_webinar_upload_date( $post_id ),
		'embedUrl'     => $embed_url,
		'isPartOf'     => [ '@id' => $page_id ],
	];
	if ( $org_ref ) {
		$video['publisher'] = $org_ref;
	}
	return $video;
}

add_filter( 'wpseo_schema_graph', function ( $graph ) {
	if ( ! is_array( $graph ) || ! is_singular( 'webinar' ) || ! function_exists( 'get_field' ) ) {
		return $graph;
	}
	$post_id = get_queried_object_id();
	$url     = get_permalink( $post_id );
	$org_ref = momentive_brand( 'parent' ) || momentive_brand( 'children' ) ? [ '@id' => momentive_schema_org_id() ] : null;
	$image   = get_the_post_thumbnail_url( $post_id, 'large' );

	// The WebPage node Yoast emitted for this request (its @id differs between the
	// webinar page and the /recordings/ view), so isPartOf always points at a real node.
	$page_id = $url;
	foreach ( $graph as $piece ) {
		if ( in_array( 'WebPage', (array) ( $piece['@type'] ?? [] ), true ) && ! empty( $piece['@id'] ) ) {
			$page_id = $piece['@id'];
			break;
		}
	}

	$video = momentive_schema_webinar_video( $post_id, $url, $page_id, (string) $image, $org_ref );

	// Recording view: the video lives here, so this is where VideoObject belongs.
	if ( get_query_var( 'recording_view' ) ) {
		if ( $video ) {
			$graph[] = $video;
		}
		return $graph;
	}

	// Webinar page itself: on-demand pages with a player (field or legacy iframe in
	// the content) get the VideoObject too.
	if ( $video ) {
		$graph[] = $video;
	}

	list( $start, $end ) = momentive_schema_webinar_times( $post_id );
	if ( ! $start ) {
		// No date field: use a date printed on the page (real, visible data). Never the
		// post date, which says when it was published, not when the event happened.
		$start = momentive_schema_webinar_printed_date( $post_id );
	}
	if ( ! $start ) {
		return $graph;
	}

	$event = [
		'@type'               => 'Event',
		'@id'                 => $url . '#event',
		'name'                => get_the_title( $post_id ),
		'description'         => momentive_schema_post_description( $post_id ),
		'url'                 => $url,
		'startDate'           => $start,
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
		'location'            => [ '@type' => 'VirtualLocation', 'url' => $url ],
		'isAccessibleForFree' => true,
		'mainEntityOfPage'    => [ '@id' => $url ],
	];
	if ( $end ) {
		$event['endDate'] = $end;
	}
	if ( $image ) {
		$event['image'] = [ $image ];
	}
	if ( $org_ref ) {
		$event['organizer'] = $org_ref;
	}

	// Presenters → Person (reuses the byline Person builder from seo-author.php).
	if ( function_exists( 'momentive_seo_person_schema' ) ) {
		$performers = [];
		foreach ( (array) get_field( 'presenters', $post_id, false ) as $item ) {
			$pid = is_object( $item ) ? (int) $item->ID : (int) $item;
			if ( $pid && 'people' === get_post_type( $pid ) && 'publish' === get_post_status( $pid ) ) {
				$performers[] = momentive_seo_person_schema( $pid );
			}
		}
		if ( $performers ) {
			$event['performer'] = $performers;
		}
	}

	$graph[] = $event;
	return $graph;
}, 40 );

/* -----------------------------------------------------------------------------
   3. Title length + meta description fallbacks
----------------------------------------------------------------------------- */

/**
 * Drop the trailing " • Site name" from a title that is too long. The page's own
 * title is never touched, only the suffix Yoast's template adds.
 */
add_filter( 'wpseo_title', function ( $title ) {
	$max = (int) ( momentive_site_config_value( 'seo', [] )['title_max'] ?? 0 );
	if ( $max <= 0 || ! is_string( $title ) ) {
		return $title;
	}
	$decoded = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
	if ( mb_strlen( $decoded ) <= $max ) {
		return $title;
	}
	$name    = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	$trimmed = preg_replace( '/\s+[^\p{L}\p{N}\s]\s+' . preg_quote( $name, '/' ) . '$/u', '', $decoded, 1 );
	return ( null !== $trimmed && $trimmed !== $decoded ) ? $trimmed : $title;
}, 20 );

/**
 * A meta description derived from a post's own words: excerpt first, then the
 * first substantial paragraph of its content, cut at a word boundary.
 */
function momentive_seo_derive_description( int $post_id, int $max = 155 ): string {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	$text = trim( wp_strip_all_tags( (string) $post->post_excerpt ) );

	if ( '' === $text ) {
		$content = excerpt_remove_blocks( strip_shortcodes( (string) $post->post_content ) );
		$content = preg_replace( '#</(p|h[1-6]|li|div)>#i', "\n", $content );
		foreach ( preg_split( '/\R+/', wp_strip_all_tags( $content ) ) as $line ) {
			$line = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $line, ENT_QUOTES, 'UTF-8' ) ) );
			if ( mb_strlen( $line ) >= 60 ) { // skips eyebrows, button labels and "Add your description".
				$text = $line;
				break;
			}
		}
	}
	$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $max + 1 );
	$cut = preg_replace( '/\s+\S*$/u', '', $cut );
	return rtrim( $cut, " ,;:-" ) . '…';
}

add_filter( 'wpseo_metadesc', function ( $desc ) {
	if ( '' !== trim( (string) $desc ) || ! is_singular() ) {
		return $desc;
	}
	if ( empty( momentive_site_config_value( 'seo', [] )['meta_fallback'] ) ) {
		return $desc;
	}
	return momentive_seo_derive_description( get_queried_object_id() ) ?: $desc;
}, 20 );

/* -----------------------------------------------------------------------------
   4. Alt text: "GiveSmart" → "GiveSmart, Powered by Momentive Software"
   Applied at render time only (stored alt text is untouched, so it is reversible
   and works for images in blocks, templates and PHP-rendered output alike).
----------------------------------------------------------------------------- */

function momentive_brand_alt( string $alt ): string {
	$cfg = momentive_brand( 'alt_rewrite', [] );
	if ( empty( $cfg['match'] ) || empty( $cfg['replace'] ) || '' === $alt ) {
		return $alt;
	}
	if ( false !== stripos( $alt, (string) $cfg['replace'] ) ) {
		return $alt; // already done.
	}
	// First standalone mention; skip possessives ("GiveSmart's") that would read oddly.
	$re = '/\b' . preg_quote( (string) $cfg['match'], '/' ) . '\b(?![\'’]s)/iu';
	return preg_replace( $re, (string) $cfg['replace'], $alt, 1 ) ?? $alt;
}

add_filter( 'wp_get_attachment_image_attributes', function ( $attr ) {
	if ( isset( $attr['alt'] ) ) {
		$attr['alt'] = momentive_brand_alt( (string) $attr['alt'] );
	}
	return $attr;
}, 20 );

add_filter( 'render_block', function ( $content, $block ) {
	$cfg = momentive_brand( 'alt_rewrite', [] );
	if ( empty( $cfg['match'] ) || '' === $content || false === stripos( $content, '<img' ) || false === stripos( $content, (string) $cfg['match'] ) ) {
		return $content;
	}
	$p = new WP_HTML_Tag_Processor( $content );
	while ( $p->next_tag( 'img' ) ) {
		$alt = $p->get_attribute( 'alt' );
		if ( is_string( $alt ) && '' !== $alt ) {
			$new = momentive_brand_alt( $alt );
			if ( $new !== $alt ) {
				$p->set_attribute( 'alt', $new );
			}
		}
	}
	return $p->get_updated_html();
}, 20, 2 );

/* -----------------------------------------------------------------------------
   5. llms.txt: related properties
----------------------------------------------------------------------------- */

add_filter( 'momentive_llms_txt_sections', function ( $sections ) {
	$props = (array) momentive_brand( 'related_properties', [] );
	if ( ! $props || ! momentive_brand( 'parent' ) ) {
		return $sections;
	}
	$items = [];
	foreach ( $props as $prop ) {
		if ( empty( $prop['url'] ) ) {
			continue;
		}
		$items[] = [
			'title' => (string) ( $prop['name'] ?? $prop['url'] ),
			'url'   => (string) $prop['url'],
			'note'  => (string) ( $prop['note'] ?? '' ),
		];
	}
	if ( $items ) {
		$sections = (array) $sections;
		$sections[ 'Other ' . momentive_brand( 'name' ) . ' properties' ] = $items;
	}
	return $sections;
} );
