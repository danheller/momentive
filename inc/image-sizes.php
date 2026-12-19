<?php
/**
 * On-demand image sizes.
 *
 * For sizes only one block uses, so WordPress doesn't generate a useless copy
 * on every upload (add_image_size() does that). The file is created the first
 * time it's requested, then recorded in the attachment's metadata so every
 * later call is a lookup, and so core deletes it with the attachment and
 * includes it in srcset when the aspect ratio matches.
 *
 * Also in this file: a render_block filter that gives Media & Text images
 * mid-size srcset candidates and a layout-aware `sizes` (see below).
 *
 * Differences from the older pulpfree_image_resize() this replaces:
 *  - Lookup is by the *requested* size (stored under a stable key). The old
 *    version compared requested vs. stored dimensions, which never match for
 *    non-cropped sizes (the stored size is the fitted result), so it
 *    regenerated the file on every request.
 *  - Failures (SVG, source already smaller than the target, no image editor)
 *    are remembered in post meta, not retried per request. They are NOT stored
 *    in metadata 'sizes': core iterates that array and expects every entry to
 *    have a real 'file'/'width'/'height'.
 *  - Returns url + dimensions, so callers can emit width/height attributes.
 *  - URL comes from wp_get_attachment_url(), so CDN/offload filters apply.
 *  - Returns null on failure instead of the original URL; the caller decides
 *    its own fallback (and knows it didn't get a resized file).
 */

if ( ! function_exists( 'momentive_image_size' ) ) {
	/**
	 * @param int  $attachment_id
	 * @param int  $width   Max width (exact width when $crop).
	 * @param int  $height  Max height (exact height when $crop).
	 * @param bool|array $crop true = centred crop; a [ 'center', 'top' ]-style pair = positioned
	 *                         crop (x: left|center|right, y: top|center|bottom), e.g. the top of a tall image
	 * @param bool $throttle When true, stop generating new files once the per-request
	 *                       budget (filter `momentive_image_size_max_per_request`,
	 *                       default 3) is spent. Already-generated sizes are always
	 *                       returned; the rest fill in on later views. Use it where
	 *                       one page may need many sizes at once (post content).
	 * @return array{url:string,width:int,height:int}|null
	 */
	function momentive_image_size( int $attachment_id, int $width, int $height, bool|array $crop = false, bool $throttle = false ): ?array {
		if ( $attachment_id <= 0 || $width <= 0 || $height <= 0 ) {
			return null;
		}

		$mime = get_post_mime_type( $attachment_id );
		if ( ! in_array( $mime, [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif' ], true ) ) {
			return null; // SVG, PDF, missing attachment, etc.
		}

		// Plain `true` keeps its original key ('...c'), so already-generated sizes still match;
		// a positioned crop adds its position so 'top' and 'center' crops don't collide.
		$crop_key = $crop ? ( is_array( $crop ) ? 'c-' . implode( '-', array_map( 'sanitize_key', $crop ) ) : 'c' ) : '';
		$key      = sprintf( 'momentive-%dx%d%s', $width, $height, $crop_key );
		$meta = wp_get_attachment_metadata( $attachment_id );
		if ( ! is_array( $meta ) ) {
			return null;
		}

		$build = static function ( array $size ) use ( $attachment_id ): ?array {
			$full = wp_get_attachment_url( $attachment_id );
			if ( ! $full || empty( $size['file'] ) ) {
				return null;
			}
			return [
				'url'    => trailingslashit( dirname( $full ) ) . $size['file'],
				'width'  => (int) $size['width'],
				'height' => (int) $size['height'],
			];
		};

		// Already generated (and the file still exists).
		if ( ! empty( $meta['sizes'][ $key ]['file'] ) ) {
			$path = get_attached_file( $attachment_id );
			if ( $path && file_exists( trailingslashit( dirname( $path ) ) . $meta['sizes'][ $key ]['file'] ) ) {
				return $build( $meta['sizes'][ $key ] );
			}
		}

		// Previously failed or not needed (e.g. source smaller than target).
		$failed = get_post_meta( $attachment_id, '_momentive_size_failed', true );
		if ( is_array( $failed ) && in_array( $key, $failed, true ) ) {
			return null;
		}

		$remember_failure = static function () use ( $attachment_id, $key, $failed ): void {
			$failed   = is_array( $failed ) ? $failed : [];
			$failed[] = $key;
			update_post_meta( $attachment_id, '_momentive_size_failed', array_values( array_unique( $failed ) ) );
		};

		$path = get_attached_file( $attachment_id );
		if ( ! $path || ! file_exists( $path ) ) {
			return null; // transient: don't remember
		}

		// Nothing to gain if the original already fits the target box.
		if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] )
			&& $meta['width'] <= $width && $meta['height'] <= $height ) {
			$remember_failure();
			return null;
		}

		if ( $throttle ) {
			static $made = 0;
			if ( $made >= (int) apply_filters( 'momentive_image_size_max_per_request', 3 ) ) {
				return null; // over budget: not a failure, don't remember
			}
			$made++;
		}

		$resized = image_make_intermediate_size( $path, $width, $height, $crop );
		if ( ! $resized || is_wp_error( $resized ) || empty( $resized['file'] ) ) {
			$remember_failure();
			return null;
		}

		// Re-read right before writing to shrink the window for a concurrent
		// request (e.g. another size being generated) overwriting our entry.
		$meta = wp_get_attachment_metadata( $attachment_id );
		if ( ! is_array( $meta ) ) {
			return null;
		}
		unset( $resized['path'] );
		$meta['sizes'][ $key ] = $resized;
		wp_update_attachment_metadata( $attachment_id, $meta );

		return $build( $resized );
	}
}

/**
 * Media & Text: mid-size srcset candidates + a layout-aware `sizes`.
 *
 * Core builds `sizes` from the image's width attribute alone
 * ("(max-width: 858px) 100vw, 858px"), ignoring that the image sits in a column
 * (mediaWidth %, default 50) and stacks below 600px. And its srcset only has
 * core's registered sizes (300 / 768 / 1024 / full), so a ~440px slot jumps
 * straight to the 768w file. This filter, for the image inside
 * figure.wp-block-media-text__media only:
 *
 *  1. generates mid-size copies on demand (momentive_image_size()) — default
 *     480w and 640w, filterable via `momentive_media_text_image_widths`; 480
 *     fits a ~440px desktop column at 1x, 640 fits a stacked phone layout at
 *     PSI's 1.75x. Core adds them to srcset itself (same aspect ratio), or they
 *     are appended here if the markup already carries a srcset;
 *  2. sets `sizes` from the block's mediaWidth / isStackedOnMobile, unless the
 *     markup already has a `sizes` (hand-set values are respected).
 *
 * The column estimate uses vw (capped at the theme's wideSize), so it
 * overestimates for a Media & Text nested in something narrower, such as a tab
 * panel. That errs toward a larger file, never a blurry one. Override per case
 * with the `momentive_media_text_sizes` filter.
 *
 * Only the first media figure in the block's HTML is touched, so a Media & Text
 * with video media can't pick up a nested block's image.
 */
add_filter( 'render_block_core/media-text', 'momentive_media_text_responsive_image', 10, 2 );

function momentive_media_text_responsive_image( string $content, array $block ): string {
	if ( '' === $content || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $content;
	}

	$p = new WP_HTML_Tag_Processor( $content );

	if ( ! $p->next_tag( [ 'tag_name' => 'figure', 'class_name' => 'wp-block-media-text__media' ] ) ) {
		return $content;
	}
	// The media figure's first child is the media itself. Image only (not video).
	if ( ! $p->next_tag() || 'IMG' !== $p->get_tag() ) {
		return $content;
	}

	if ( ! preg_match( '/(?:^|\s)wp-image-(\d+)(?:\s|$)/', (string) $p->get_attribute( 'class' ), $m ) ) {
		return $content; // no attachment ID: nothing to resize
	}
	$attachment_id = (int) $m[1];

	$widths = array_filter( array_map( 'intval', (array) apply_filters( 'momentive_media_text_image_widths', [ 480, 640 ] ) ) );
	$sized  = [];
	foreach ( $widths as $w ) {
		// Height is effectively unbounded: the size is width-driven.
		$s = function_exists( 'momentive_image_size' ) ? momentive_image_size( $attachment_id, $w, 4000, false, true ) : null;
		if ( $s ) {
			$sized[ $s['width'] ] = $s['url'];
		}
	}

	// If the markup already has a srcset, core won't rebuild it: append ours.
	$srcset = (string) $p->get_attribute( 'srcset' );
	if ( '' !== $srcset && $sized ) {
		foreach ( $sized as $w => $url ) {
			if ( false === strpos( $srcset, ' ' . $w . 'w' ) ) {
				$srcset .= ', ' . esc_url( $url ) . ' ' . $w . 'w';
			}
		}
		$p->set_attribute( 'srcset', $srcset );
	}

	if ( null === $p->get_attribute( 'sizes' ) ) {
		$media_width = (float) ( $block['attrs']['mediaWidth'] ?? 50 );
		$media_width = $media_width > 0 && $media_width <= 100 ? $media_width : 50;
		$stacks      = $block['attrs']['isStackedOnMobile'] ?? true;

		$wide = 1200;
		$ws   = function_exists( 'wp_get_global_settings' ) ? wp_get_global_settings( [ 'layout', 'wideSize' ] ) : '';
		if ( is_string( $ws ) && preg_match( '/^(\d+(?:\.\d+)?)px$/', $ws, $wm ) ) {
			$wide = (float) $wm[1];
		}

		$vw  = rtrim( rtrim( number_format( $media_width, 2, '.', '' ), '0' ), '.' );
		$cap = (int) round( $wide * $media_width / 100 );
		$col = sprintf( 'min(%svw, %dpx)', $vw, $cap );

		// Core stacks Media & Text at 600px; allow ~2rem of page gutter when stacked.
		$sizes = $stacks ? sprintf( '(max-width: 600px) calc(100vw - 32px), %s', $col ) : $col;
		$sizes = (string) apply_filters( 'momentive_media_text_sizes', $sizes, $block, $attachment_id );

		if ( '' !== $sizes ) {
			$p->set_attribute( 'sizes', $sizes );
		}
	}

	return $p->get_updated_html();
}

/**
 * Any image in post content: add mid-size srcset candidates.
 *
 * With sizes="auto" (WordPress 6.7+ adds it to lazy-loaded images) the browser
 * measures the real slot and picks the closest srcset entry, so extra
 * candidates between core's 300 / 768 / 1024 / full directly cut over-delivery
 * in any layout. Non-lazy images still depend on `sizes` being right (see the
 * Media & Text filter above); candidates alone don't change what they pick.
 *
 * `wp_content_img_tag` runs after core has built the srcset, so a size
 * generated on this view is appended here; on later views core already lists
 * it and the dedupe below makes this a no-op.
 *
 * Filters:
 *   momentive_content_image_widths     int[]  default [480, 640]
 *   momentive_content_image_candidates bool   return false to skip an image
 *                                             ( $enabled, $attachment_id )
 *   momentive_image_size_max_per_request int  new files per request, default 3
 */
add_filter( 'wp_content_img_tag', 'momentive_content_image_candidates', 20, 3 );

function momentive_content_image_candidates( string $image, string $context, int $attachment_id ): string {
	if ( 'the_content' !== $context || $attachment_id <= 0 || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $image;
	}
	if ( ! apply_filters( 'momentive_content_image_candidates', true, $attachment_id ) ) {
		return $image;
	}

	$p = new WP_HTML_Tag_Processor( $image );
	if ( ! $p->next_tag( 'img' ) ) {
		return $image;
	}
	$srcset = (string) $p->get_attribute( 'srcset' );
	if ( '' === $srcset ) {
		return $image; // core couldn't build one (e.g. missing metadata): leave it
	}

	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( ! is_array( $meta ) || empty( $meta['width'] ) ) {
		return $image;
	}
	$img_w = (int) $p->get_attribute( 'width' );
	$img_h = (int) $p->get_attribute( 'height' );

	$widths  = array_filter( array_map( 'intval', (array) apply_filters( 'momentive_content_image_widths', [ 480, 640 ] ) ) );
	$changed = false;

	foreach ( $widths as $w ) {
		// Marginal gain if the original is barely bigger than the candidate.
		if ( $meta['width'] < $w * 1.25 ) {
			continue;
		}
		$s = momentive_image_size( $attachment_id, $w, 4000, false, true );
		if ( ! $s ) {
			continue;
		}
		// Core only lists sizes sharing the displayed image's aspect ratio; a
		// cropped <img> (e.g. a cropped thumbnail size) must not get a
		// full-ratio candidate.
		if ( $img_w && $img_h && $s['height'] && abs( $img_w / $img_h - $s['width'] / $s['height'] ) > 0.02 ) {
			continue;
		}
		if ( false === strpos( $srcset, ' ' . $s['width'] . 'w' ) ) {
			$srcset .= ', ' . esc_url( $s['url'] ) . ' ' . $s['width'] . 'w';
			$changed = true;
		}
	}

	if ( ! $changed ) {
		return $image;
	}
	$p->set_attribute( 'srcset', $srcset );
	return $p->get_updated_html();
}
