<?php

/**
 * Icon System
 *
 * SVG sprites loaded from /assets/icons/*.svg files in the theme directory.
 * Add or remove icons by adding/removing files from that folder.
 *
 * Also registers the momentive/icon-block standalone block and the
 * Media & Text icon overlay feature (editor.js).
 */


// ---------------------------------------------------------------------------
// Icon discovery
// ---------------------------------------------------------------------------

/**
 * Scan /assets/icons/ directory and return [ slug => label ] pairs.
 * Label is derived from the filename: "dollar-sign.svg" → "Dollar Sign".
 */
function momentive_get_available_icons(): array {
	$icon_dir = get_stylesheet_directory() . '/assets/icons/';
	$files    = glob( $icon_dir . '*.svg' );

	if ( empty( $files ) ) {
		return [];
	}

	$icons = [];
	foreach ( $files as $file ) {
		$slug          = basename( $file, '.svg' );
		$icons[ $slug ] = ucwords( str_replace( '-', ' ', $slug ) );
	}

	ksort( $icons );
	return $icons;
}

/**
 * Get the SVG file path for a given icon slug.
 */
function momentive_get_icon_path( string $slug ): string {
	return get_stylesheet_directory() . '/assets/icons/' . sanitize_file_name( $slug ) . '.svg';
}

/**
 * Read an SVG file and return the inner markup (paths, etc.) and its viewBox.
 * Returns null if the file doesn't exist or can't be parsed.
 *
 * @return array{ viewBox: string, inner: string }|null
 */
function momentive_parse_svg_file( string $slug ): ?array {
	$file = momentive_get_icon_path( $slug );
	if ( ! file_exists( $file ) ) {
		return null;
	}

	$raw = file_get_contents( $file );
	if ( ! $raw ) {
		return null;
	}

	// Suppress XML errors for slightly-malformed SVGs from design tools.
	libxml_use_internal_errors( true );
	$xml = simplexml_load_string( $raw );
	libxml_clear_errors();

	if ( ! $xml ) {
		return null;
	}

	$attrs   = $xml->attributes();
	$viewBox = isset( $attrs['viewBox'] ) ? (string) $attrs['viewBox'] : '0 0 24 24';

	// Strip the outer <svg>…</svg> wrapper; keep everything inside.
	$inner = preg_replace( '/<\/?svg[^>]*>/i', '', $raw );
	$inner = trim( $inner );

	return [
		'viewBox' => $viewBox,
		'inner'   => $inner,
	];
}


// ---------------------------------------------------------------------------
// SVG sprite output
// ---------------------------------------------------------------------------

/**
 * Output hidden <svg><symbol>…</symbol></svg> sprite markup.
 *
 * @param string[]|null $slugs  Specific slugs to output, or null for all.
 */
function momentive_output_svg_symbols( ?array $slugs = null ): void {
	$all_icons = momentive_get_available_icons();

	if ( $slugs === null ) {
		$slugs = array_keys( $all_icons );
	} else {
		// Only output slugs that actually exist.
		$slugs = array_intersect( $slugs, array_keys( $all_icons ) );
	}

	if ( empty( $slugs ) ) {
		return;
	}

	echo '<svg style="display:none" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">' . "\n";

	foreach ( $slugs as $slug ) {
		$parsed = momentive_parse_svg_file( $slug );
		if ( ! $parsed ) {
			continue;
		}
		printf(
			'<symbol id="icon-%s" viewBox="%s">%s</symbol>' . "\n",
			esc_attr( $slug ),
			esc_attr( $parsed['viewBox'] ),
			$parsed['inner'] // Already sanitized SVG from our own theme directory.
		);
	}

	echo '</svg>' . "\n";
}


// ---------------------------------------------------------------------------
// Frontend sprite injection
//
// Currently outputs all icons. The commented-out selective version below is
// the upgrade path once the icon-link block and other consumers are stable.
// ---------------------------------------------------------------------------


// Selective output — requires all icon consumers to call momentive_use_icon().

add_action( 'wp_footer', function () {
	$slugs = momentive_get_used_icons();
	momentive_output_svg_symbols( $slugs ?: null );
}, 20 );

/**
 * Register an icon slug as needed on this page.
 * Call from render callbacks so the footer sprite only includes what's used.
 */
function momentive_use_icon( string $slug ): void {
	global $momentive_icons_used;
	if ( ! isset( $momentive_icons_used ) ) {
		$momentive_icons_used = [];
	}
	$momentive_icons_used[] = $slug;
}

function momentive_get_used_icons(): array {
	global $momentive_icons_used;
	return array_unique( $momentive_icons_used ?? [] );
}

/**
 * Render a single icon's <svg><use> markup and register it for the
 * footer sprite in one call.
 *
 * @param string $slug       Icon slug (matches a file in /assets/icons/).
 * @param string $extra_attrs Optional extra attributes for the <svg> tag,
 *                             e.g. 'class="tab-icon"'. Passed through as-is —
 *                             callers are responsible for escaping any
 *                             dynamic values included here.
 * @return string SVG markup, or '' if the slug is empty.
 */
function momentive_render_icon( string $slug, string $extra_attrs = '' ): string {
	if ( ! $slug ) {
		return '';
	}
 
	momentive_use_icon( $slug );
 
	return sprintf(
		'<svg aria-hidden="true" focusable="false"%s><use href="#icon-%s"></use></svg>',
		$extra_attrs ? ' ' . $extra_attrs : '',
		esc_attr( $slug )
	);
}

// ---------------------------------------------------------------------------
// Icon block registration  (momentive/icon-block)
// ---------------------------------------------------------------------------

add_action( 'init', 'momentive_register_icon_block' );

function momentive_register_icon_block(): void {
	wp_register_script(
		'momentive-icon-picker',
		get_stylesheet_directory_uri() . '/assets/js/icon-picker.js',
		[ 'wp-element', 'wp-components', 'wp-i18n' ],
		wp_get_theme()->get( 'Version' )
	);

	wp_register_script(
		'momentive-icon-block',
		get_stylesheet_directory_uri() . '/blocks/icon-block/block.js',
		[ 'momentive-icon-picker', 'wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-i18n' ],
		wp_get_theme()->get( 'Version' )
	);

	wp_register_style(
		'momentive-icon-block-editor',
		get_stylesheet_directory_uri() . '/blocks/icon-block/editor.css',
		[ 'wp-edit-blocks' ],
		wp_get_theme()->get( 'Version' )
	);

	wp_register_style(
		'momentive-icon-block-style',
		get_stylesheet_directory_uri() . '/blocks/icon-block/style.css',
		[],
		wp_get_theme()->get( 'Version' )
	);

	register_block_type(
		get_template_directory() . '/blocks/icon-block',
		[
			'render_callback' => 'momentive_render_icon_block',
			'editor_script'   => 'momentive-icon-block',
			'editor_style'    => 'momentive-icon-block-editor',
			'style'           => 'momentive-icon-block-style',
		]
	);
}

function momentive_render_icon_block( array $attributes ): string {
	$icon_id      = sanitize_key( $attributes['iconId']          ?? '' );
	$shape        = sanitize_key( $attributes['shape']           ?? 'circle' );
	$bg_color     = sanitize_key( $attributes['backgroundColor'] ?? 'light' );
	$icon_color   = sanitize_key( $attributes['iconColor']       ?? 'accent' );
	// className can hold several space-separated classes ("Additional CSS
	// class(es)"). sanitize_html_class() strips spaces, so sanitize each class
	// separately or they get glued together.
	$custom_classes = array_filter( array_map(
		'sanitize_html_class',
		preg_split( '/\s+/', trim( (string) ( $attributes['className'] ?? '' ) ) )
	) );

	if ( empty( $icon_id ) ) {
		return '';
	}

	momentive_use_icon( $icon_id );

	$classes = [
		'svg-icon',
		'shape-' . $shape,
		'bg-' . $bg_color,
		'is-color-' . $icon_color,
		$icon_id . '-icon',
	];

	$classes = array_merge( $classes, $custom_classes );

	// Optional per-block accent override (only meaningful when color = accent).
	$style        = '';
	$accent_color = sanitize_hex_color( $attributes['accentColor'] ?? '' );
	if ( 'accent' === $icon_color && $accent_color ) {
		$style = sprintf( ' style="--accent-color:%s"', esc_attr( $accent_color ) );
	}

	return sprintf(
		'<span class="%s"%s><svg aria-hidden="true" focusable="false"><use href="#icon-%s"></use></svg></span>',
		esc_attr( implode( ' ', $classes ) ),
		$style,
		esc_attr( $icon_id )
	);
}

add_action( 'init', 'momentive_register_icon_link_block' );

function momentive_register_icon_link_block(): void {
	wp_register_script(
		'momentive-icon-link-block',
		get_stylesheet_directory_uri() . '/blocks/icon-link/block.js',
		[ 'momentive-icon-picker', 'wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-i18n' ],
		filemtime( get_template_directory() . '/blocks/icon-link/block.js' )
	);

	wp_register_style(
		'momentive-icon-link-style',
		get_stylesheet_directory_uri() . '/assets/css/icon-link.css',
		[],
		filemtime( get_template_directory() . '/assets/css/icon-link.css' )
	);

	register_block_type(
		get_template_directory() . '/blocks/icon-link',
		[
			'render_callback' => 'momentive_render_icon_link_block',
			'editor_script'   => 'momentive-icon-link-block',
			'style'           => 'momentive-icon-link-style',
			'editor_style'    => 'momentive-icon-link-style',
		]
	);
}

function momentive_render_icon_link_block( array $attributes ): string {
	$url          = esc_url( $attributes['url']   ?? '' );
	$title        = esc_html( $attributes['title'] ?? '' );
	$tagline      = esc_html( $attributes['tagline'] ?? '' );
	$icon_slug    = sanitize_key( $attributes['iconSlug'] ?? '' );
	$icon_size    = in_array( $attributes['iconSize'] ?? '', [ 'x-small', 'small', 'large' ], true )
					? $attributes['iconSize']
					: 'small';
	$accent_color = sanitize_hex_color( $attributes['accentColor'] ?? '' );

	// If no manual override, try to resolve from the linked post
	if ( ! $accent_color && ! empty( $attributes['url'] ) ) {
		$post_id = url_to_postid( $attributes['url'] );
		if ( $post_id ) {
			$accent_color = sanitize_hex_color( get_field( 'accent_color', $post_id ) ?: '' );
		}
	}

	// Nothing useful to render without at least a title or URL.
	if ( ! $title && ! $url ) {
		return '';
	}

	// Register this icon for the footer sprite.
	if ( $icon_slug ) {
		momentive_use_icon( $icon_slug );
	}

	// get_block_wrapper_attributes() merges WP-managed attrs onto the wrapper —
	// including any value from the Advanced → "Additional CSS class(es)" field.
	// Pass the accent color as a default style so it's included in the same
	// style attribute WP outputs (rather than a separate hardcoded one).
	$wrapper_extra = $accent_color
		? [ 'style' => '--icon-link-accent:' . esc_attr( $accent_color ) ]
		: [];
	$wrapper_attrs = get_block_wrapper_attributes( $wrapper_extra );

	// Icon markup
	$icon_html = '';
	if ( $icon_slug ) {
		$icon_html = sprintf(
			'<span class="icon-link__icon" aria-hidden="true">' .
			'<svg focusable="false"><use href="#icon-%s"></use></svg>' .
			'</span>',
			esc_attr( $icon_slug )
		);
	}

	// Tagline markup
	$tagline_html = $tagline
		? '<span class="icon-link__tagline">' . $tagline . '</span>'
		: '';

	return sprintf(
		'<div %s>' .
		'<a class="icon-link icon-link--%s" href="%s">' .
		'%s' .
		'<span class="icon-link__text">' .
		'<span class="icon-link__title">%s</span>' .
		'%s' .
		'</span>' .
		'</a>' .
		'</div>',
		$wrapper_attrs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_attr( $icon_size ),
		$url,
		$icon_html,
		$title,
		$tagline_html
	);
}


// ---------------------------------------------------------------------------
// Editor: pass icon list to block.js + output sprite in editor footer
// ---------------------------------------------------------------------------

add_action( 'enqueue_block_editor_assets', 'momentive_icon_block_editor_assets' );

function momentive_icon_block_editor_assets(): void {
	wp_enqueue_script( 'momentive-icon-picker' );

	$available = momentive_get_available_icons(); // [ slug => label ]
	$icons_data = [];

	foreach ( $available as $slug => $label ) {
		$parsed = momentive_parse_svg_file( $slug );
		$icons_data[ $slug ] = [
			'label'   => $label,
			'viewBox' => $parsed ? $parsed['viewBox'] : '0 0 24 24',
			'inner'   => $parsed ? $parsed['inner']   : '',
		];
	}

	wp_localize_script( 'momentive-icon-picker', 'momentiveIcons', [
		'available' => $available,   // keep for backward compat (icon-picker uses this)
		'svgData'   => $icons_data,  // new: full SVG data for inline rendering
	] );
}

// Output the SVG sprite inside the block editor.

// Outer admin document — serves the sidebar icon picker.
add_action( 'admin_footer', function () {
	if ( ! get_current_screen()?->is_block_editor() ) {
		return;
	}
	momentive_output_svg_symbols();
} );

// Editor iframe canvas — serves block previews.
add_action( 'enqueue_block_editor_assets', 'momentive_inject_svg_sprite_into_editor' );

function momentive_inject_svg_sprite_into_editor(): void {
	// Capture the sprite markup as a string.
	ob_start();
	momentive_output_svg_symbols();
	$sprite = ob_get_clean();

	// Escape for use inside a JS string.
	$sprite_js = wp_json_encode( $sprite );

	// Inject into the editor iframe's document once it's ready.
	wp_add_inline_script( 'momentive-icon-picker', <<<JS
		( function () {
			function injectSprite( doc ) {
				if ( doc.getElementById( 'momentive-svg-sprite' ) ) return;
				var div = doc.createElement( 'div' );
				div.id = 'momentive-svg-sprite';
				div.innerHTML = $sprite_js;
				doc.body.insertBefore( div, doc.body.firstChild );
			}

			// The iframe canvas isn't available immediately — poll for it.
			function tryInject() {
				var iframe = document.querySelector( 'iframe[name="editor-canvas"]' );
				if ( iframe && iframe.contentDocument && iframe.contentDocument.body ) {
					injectSprite( iframe.contentDocument );
				} else {
					setTimeout( tryInject, 100 );
				}
			}

			if ( document.readyState === 'loading' ) {
				document.addEventListener( 'DOMContentLoaded', tryInject );
			} else {
				tryInject();
			}
		} )();
		JS
	);
}

// ---------------------------------------------------------------------------
// Admin: Icons gallery page (Appearance → Icons)
// ---------------------------------------------------------------------------

add_action( 'admin_menu', 'momentive_register_icons_admin_page' );

function momentive_register_icons_admin_page(): void {
	add_theme_page(
		__( 'Icons', 'momentive' ),
		__( 'Icons', 'momentive' ),
		'edit_posts',
		'momentive-icons',
		'momentive_render_icons_admin_page'
	);
}

/**
 * Handle icon upload form submission.
 *
 * @return array{ type: 'success'|'error', message: string, slug: string }|null
 *   Null when no submission. Array with result when processed.
 */
function momentive_handle_icon_upload(): ?array {
	if ( empty( $_POST['momentive_upload_icon_nonce'] ) ) {
		return null;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return [ 'type' => 'error', 'message' => __( 'You do not have permission to upload icons.', 'momentive' ), 'slug' => '' ];
	}

	if ( ! wp_verify_nonce( sanitize_key( $_POST['momentive_upload_icon_nonce'] ), 'momentive_upload_icon' ) ) {
		return [ 'type' => 'error', 'message' => __( 'Security check failed. Please try again.', 'momentive' ), 'slug' => '' ];
	}

	if ( empty( $_FILES['icon_svg']['tmp_name'] ) || $_FILES['icon_svg']['error'] !== UPLOAD_ERR_OK ) {
		return [ 'type' => 'error', 'message' => __( 'No file uploaded or upload error.', 'momentive' ), 'slug' => '' ];
	}

	$file = $_FILES['icon_svg'];
	$raw  = file_get_contents( $file['tmp_name'] );

	if ( ! $raw || stripos( $raw, '<svg' ) === false ) {
		return [ 'type' => 'error', 'message' => __( 'File does not appear to be a valid SVG.', 'momentive' ), 'slug' => '' ];
	}

	// Determine slug from the form field, falling back to the uploaded filename.
	$slug = sanitize_key( trim( $_POST['icon_slug'] ?? '' ) );
	if ( ! $slug ) {
		$slug = sanitize_key( pathinfo( $file['name'], PATHINFO_FILENAME ) );
	}
	if ( ! $slug ) {
		return [ 'type' => 'error', 'message' => __( 'Could not determine an icon slug. Enter one manually.', 'momentive' ), 'slug' => '' ];
	}

	// Process: sanitize + normalize fills.
	$result = momentive_process_icon_svg( $raw );
	if ( is_wp_error( $result ) ) {
		return [ 'type' => 'error', 'message' => $result->get_error_message(), 'slug' => $slug ];
	}

	$icon_dir = get_stylesheet_directory() . '/assets/icons/';
	$dest     = $icon_dir . $slug . '.svg';

	if ( file_exists( $dest ) && empty( $_POST['icon_overwrite'] ) ) {
		return [
			'type'    => 'error',
			/* translators: %s: icon slug */
			'message' => sprintf( __( 'An icon with slug "%s" already exists. Check "Overwrite existing" and re-upload to replace it.', 'momentive' ), $slug ),
			'slug'    => $slug,
		];
	}

	if ( file_put_contents( $dest, $result ) === false ) {
		return [ 'type' => 'error', 'message' => __( 'Could not write the icon file. Check directory permissions.', 'momentive' ), 'slug' => $slug ];
	}

	return [
		'type'    => 'success',
		/* translators: %s: icon slug */
		'message' => sprintf( __( 'Icon "%s" uploaded successfully.', 'momentive' ), $slug ),
		'slug'    => $slug,
	];
}

/**
 * Sanitize an uploaded SVG and normalize all fills to currentColor.
 *
 * - Strips dangerous elements (script, foreignObject, …).
 * - Strips event-handler attributes (onclick, onload, …).
 * - Strips external href / xlink:href references.
 * - Converts any explicit fill color (not "none" or "currentColor") to currentColor,
 *   both as attributes and inside style="" declarations.
 *
 * @return string|WP_Error  Processed SVG markup, or WP_Error on failure.
 */
function momentive_process_icon_svg( string $raw ): string|WP_Error {
	libxml_use_internal_errors( true );
	$dom = new DOMDocument();
	$dom->loadXML( $raw );
	libxml_clear_errors();

	$svg_el = $dom->documentElement;
	if ( ! $svg_el || strtolower( $svg_el->nodeName ) !== 'svg' ) {
		return new WP_Error( 'invalid_svg', __( 'File does not contain a valid <svg> root element.', 'momentive' ) );
	}

	// Tags that must be removed entirely.
	$strip_tags = [ 'script', 'foreignObject', 'iframe', 'video', 'audio', 'canvas', 'animate', 'animateMotion', 'animateTransform' ];
	foreach ( $strip_tags as $tag ) {
		$nodes = iterator_to_array( $dom->getElementsByTagName( $tag ) );
		foreach ( $nodes as $node ) {
			$node->parentNode?->removeChild( $node );
		}
	}

	// Walk every element: strip dangerous attrs + normalize fills.
	momentive_sanitize_svg_el( $svg_el );

	// Return just the <svg>…</svg> string (no XML declaration).
	$out = $dom->saveXML( $svg_el );
	if ( $out === false ) {
		return new WP_Error( 'save_failed', __( 'Could not serialize processed SVG.', 'momentive' ) );
	}

	return $out;
}

/**
 * Recursively sanitize a single SVG DOMElement:
 *   - Remove event-handler and dangerous link attributes.
 *   - Normalize fill to currentColor (skip "none").
 *   - Strip fill out of style="" and promote to an attribute.
 */
function momentive_sanitize_svg_el( DOMElement $el ): void {
	$remove_attrs = [];

	foreach ( $el->attributes as $attr ) {
		$name = strtolower( $attr->name );

		// Strip all event handlers.
		if ( str_starts_with( $name, 'on' ) ) {
			$remove_attrs[] = $attr->name;
			continue;
		}

		// Strip external href / xlink:href (keep internal #fragment refs).
		if ( in_array( $name, [ 'href', 'xlink:href' ], true ) ) {
			if ( ! str_starts_with( trim( $attr->value ), '#' ) ) {
				$remove_attrs[] = $attr->name;
			}
			continue;
		}

		// Normalize fill attribute: anything that isn't "none" or already "currentColor"
		// gets replaced with currentColor.
		if ( $name === 'fill' ) {
			$val = trim( $attr->value );
			if ( $val !== '' && $val !== 'none' && strtolower( $val ) !== 'currentcolor' ) {
				// Set after the loop to avoid modifying during iteration.
				$remove_attrs[] = '__set_fill_current__'; // sentinel
			}
		}
	}

	// Apply removals.
	foreach ( $remove_attrs as $name ) {
		if ( $name === '__set_fill_current__' ) {
			$el->setAttribute( 'fill', 'currentColor' );
		} else {
			$el->removeAttribute( $name );
		}
	}

	// Process fill inside style="…" — extract it, strip from style, add as attribute.
	$style = $el->getAttribute( 'style' );
	if ( $style && preg_match( '/\bfill\s*:\s*([^;]+)/i', $style, $m ) ) {
		$fill_val    = trim( $m[1] );
		$style_clean = preg_replace( '/\bfill\s*:[^;]+;?\s*/i', '', $style );
		$style_clean = trim( $style_clean, " \t\n\r\0\x0B;" );

		if ( $style_clean ) {
			$el->setAttribute( 'style', $style_clean );
		} else {
			$el->removeAttribute( 'style' );
		}

		if ( strtolower( $fill_val ) !== 'none' && strtolower( $fill_val ) !== 'currentcolor' ) {
			$el->setAttribute( 'fill', 'currentColor' );
		}
	}

	// Recurse into child elements.
	foreach ( $el->childNodes as $child ) {
		if ( $child instanceof DOMElement ) {
			momentive_sanitize_svg_el( $child );
		}
	}
}

function momentive_render_icons_admin_page(): void {
	// Handle upload before any output.
	$upload_result = momentive_handle_icon_upload();

	$icons    = momentive_get_available_icons();
	$icon_dir = get_stylesheet_directory() . '/assets/icons/';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Icons', 'momentive' ); ?></h1>

		<?php if ( $upload_result ) : ?>
			<div class="notice notice-<?php echo $upload_result['type'] === 'success' ? 'success' : 'error'; ?> is-dismissible">
				<p><?php echo esc_html( $upload_result['message'] ); ?></p>
			</div>
		<?php endif; ?>

		<!-- Upload form -->
		<div style="background:#fff;border:1px solid #ddd;border-radius:4px;padding:20px 24px;margin:20px 0;max-width:600px;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Upload a new icon', 'momentive' ); ?></h2>
			<p style="color:#50575e;margin-top:-4px;">
				<?php esc_html_e( 'Upload an SVG file. Fills will be automatically normalized to currentColor so the icon inherits its color from CSS. Dangerous content (scripts, external references, event handlers) is stripped.', 'momentive' ); ?>
			</p>
			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'momentive_upload_icon', 'momentive_upload_icon_nonce' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="icon_svg"><?php esc_html_e( 'SVG file', 'momentive' ); ?></label></th>
						<td><input type="file" id="icon_svg" name="icon_svg" accept=".svg,image/svg+xml" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="icon_slug"><?php esc_html_e( 'Slug', 'momentive' ); ?></label></th>
						<td>
							<input
								type="text"
								id="icon_slug"
								name="icon_slug"
								class="regular-text"
								placeholder="<?php esc_attr_e( 'e.g. bx-star (leave blank to use filename)', 'momentive' ); ?>"
								value="<?php echo esc_attr( $upload_result['slug'] ?? '' ); ?>"
								pattern="[a-z0-9\-_]+"
							>
							<p class="description"><?php esc_html_e( 'Lowercase letters, numbers, hyphens, and underscores only.', 'momentive' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Options', 'momentive' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="icon_overwrite" value="1">
								<?php esc_html_e( 'Overwrite existing icon with the same slug', 'momentive' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Upload icon', 'momentive' ), 'primary', 'submit', false ); ?>
			</form>
		</div>

		<!-- Directory note -->
		<p>
			<?php
			printf(
				/* translators: %s: path to icons directory */
				esc_html__( 'Icons are stored as SVG files in %s. You can also add files to that directory directly (e.g. via SSH or FTP).', 'momentive' ),
				'<code>' . esc_html( str_replace( ABSPATH, '/', $icon_dir ) ) . '</code>'
			);
			?>
		</p>

		<?php if ( empty( $icons ) ) : ?>
			<p><?php esc_html_e( 'No icons found.', 'momentive' ); ?></p>
		<?php else : ?>
			<style>
				.momentive-icon-gallery {
					display: grid;
					grid-template-columns: repeat( auto-fill, minmax( 120px, 1fr ) );
					gap: 16px;
					margin-top: 20px;
				}
				.momentive-icon-gallery__item {
					display: flex;
					flex-direction: column;
					align-items: center;
					gap: 8px;
					padding: 16px 8px;
					background: #fff;
					border: 1px solid #ddd;
					border-radius: 4px;
					text-align: center;
				}
				.momentive-icon-gallery__item--new {
					border-color: #00a32a;
					box-shadow: 0 0 0 1px #00a32a;
				}
				.momentive-icon-gallery__item svg {
					width: 40px;
					height: 40px;
					fill: #1d2327;
				}
				.momentive-icon-gallery__slug {
					font-family: monospace;
					font-size: 11px;
					color: #50575e;
					word-break: break-all;
				}
			</style>

			<!-- Inline the sprite so icons render on this page -->
			<?php momentive_output_svg_symbols(); ?>

			<h2><?php printf( esc_html__( 'All icons (%d)', 'momentive' ), count( $icons ) ); ?></h2>
			<div class="momentive-icon-gallery">
				<?php
				$new_slug = ( $upload_result && $upload_result['type'] === 'success' ) ? $upload_result['slug'] : '';
				foreach ( $icons as $slug => $label ) :
					$is_new = $new_slug && $slug === $new_slug;
					?>
					<div class="momentive-icon-gallery__item<?php echo $is_new ? ' momentive-icon-gallery__item--new' : ''; ?>">
						<svg aria-hidden="true" focusable="false">
							<use href="#icon-<?php echo esc_attr( $slug ); ?>"></use>
						</svg>
						<span class="momentive-icon-gallery__label"><?php echo esc_html( $label ); ?></span>
						<span class="momentive-icon-gallery__slug"><?php echo esc_html( $slug ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}