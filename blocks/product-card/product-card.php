<?php
/**
 * Render template: acf/product-card
 *
 * Variables provided by ACF:
 *   $block   — block attributes array (includes 'className')
 *   $post_id — the ID of the post being rendered (reliable in FSE / Query Loop context)
 *
 * Logo variant:
 *   Default: product_logo_unendorsed
 *   Add the class 'endorsed' to the block (Advanced panel) → product_logo_endorsed
 *
 * Header variant:
 *   Add the class 'icon-title' to the block → brand-color icon tile (product_icon
 *   on an accent_color background) + product name as text, instead of the logo.
 *   Falls back to the logo layout if the product has no icon.
 *
 * Summary resolution order:
 *   1. card_summary block-level ACF field (set per block instance)
 *   2. summary post-level ACF field on the product
 *   3. post_excerpt fallback
 */

// ── Data ─────────────────────────────────────────────────────────────────────

$title         = get_the_title( $post_id );
$permalink     = momentive_get_product_link( $post_id );
$accent_color  = get_field( 'accent_color', $post_id );
$icon_slug     = get_field( 'product_icon', $post_id );

// Logo variant: 'endorsed' class on the block switches from unendorsed default.
$block_classes = $block['className'] ?? '';
$use_endorsed  = str_contains( $block_classes, 'endorsed' );
$logo_field    = $use_endorsed ? 'product_logo_endorsed' : 'product_logo_unendorsed';
$logo          = get_field( $logo_field, $post_id );

// Summary: block-level override → product summary field → excerpt.
$summary = get_field( 'card_summary' ) // block-level field; ACF reads from $block context automatically
	?: get_field( 'summary', $post_id )
	?: get_the_excerpt( $post_id );

// ── Styles ───────────────────────────────────────────────────────────────────

$style = $accent_color ? '--product:' . esc_attr( sanitize_hex_color( $accent_color ) ) . ';' : '';

// ── Logo / icon markup ────────────────────────────────────────────────────────

// Icon + title variant: 'icon-title' class on the block → brand-color icon tile
// with the product name as live text beside it. Needs a product_icon; without
// one the card falls back to the logo layout below.
$use_icon_title = str_contains( $block_classes, 'icon-title' ) && $icon_slug;

if ( $use_icon_title ) {
	momentive_use_icon( $icon_slug );
	$media_html = sprintf(
		'<div class="product-card__header"><span class="product-card__icon-tile" aria-hidden="true"><svg focusable="false"><use href="#icon-%s"></use></svg></span><h3 class="product-card__title">%s</h3></div>',
		esc_attr( $icon_slug ),
		esc_html( $title )
	);
} elseif ( $logo && is_array( $logo ) && ! empty( $logo['url'] ) ) {
	$alt        = ! empty( $logo['alt'] ) ? $logo['alt'] : $title;
	$width      = ! empty( $logo['width'] )  ? (int) $logo['width']  : 0;
	$height     = ! empty( $logo['height'] ) ? (int) $logo['height'] : 0;
	$size_attrs = ( $width && $height )
		? sprintf( ' width="%d" height="%d"', $width, $height )
		: '';

	$media_html = sprintf(
		'<div class="product-card__logo-wrap"><img class="product-card__logo" src="%s" alt="%s"%s loading="lazy" /></div>',
		esc_url( $logo['url'] ),
		esc_attr( $alt ),
		$size_attrs
	);
} elseif ( $icon_slug ) {
	// Fallback: SVG icon from the sprite system.
	momentive_use_icon( $icon_slug );
	$media_html = sprintf(
		'<div class="product-card__icon-wrap" aria-hidden="true"><svg focusable="false"><use href="#icon-%s"></use></svg></div>',
		esc_attr( $icon_slug )
	);
} else {
	$media_html = '';
}

// ── Output ────────────────────────────────────────────────────────────────────

if ( $is_preview ) : ?>
	<div class="is-placeholder" style="padding:1rem;background:#f0f0f0;border-radius:4px;">
		<strong><?php echo esc_html( $title ?: 'Product Card' ); ?></strong>
		<?php if ( $summary ) : ?>
			<p style="margin:.5em 0 0;font-size:.85em;color:#666;"><?php echo esc_html( $summary ); ?></p>
		<?php endif; ?>
	</div>
<?php else : ?>
	<div class="product-card wp-block-acf-product-card"<?php echo $style ? ' style="' . $style . '"' : ''; ?>>
		<a class="product-card__link" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( $title ); ?>"></a>
		<?php echo $media_html; ?>
		<div class="product-card__body">
			<?php if ( ! $use_icon_title ) : ?>
				<h3 class="product-card__title"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>
			<?php if ( $summary ) : ?>
				<p class="product-card__summary"><?php echo esc_html( $summary ); ?></p>
			<?php endif; ?>
		</div>
	</div>
<?php endif;
