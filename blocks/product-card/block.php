<?php
/**
 * Block: acf/product-card
 *
 * A single product card for use inside a Query Loop. Renders the product logo
 * (unendorsed by default; add the class 'endorsed' to the block via the
 * Advanced panel to switch to the endorsed logo variant), product name, and
 * a summary line (block-level override → product 'summary' ACF field →
 * post excerpt fallback).
 *
 * Permalink resolution goes through momentive_get_product_link() so
 * redirect-to-solution aliases route correctly without a 301 hop.
 *
 * To exclude Orphan products from the enclosing Query Loop, add the class
 * 'product-card-query' to the inner Post Template block (not the outer Query
 * block). A query_loop_block_query_vars filter in inc/products.php intercepts
 * that class and applies the active-product tax_query automatically.
 */

add_action( 'init', function (): void {
	register_block_type( __DIR__ );

	wp_register_style(
		'momentive-product-card',
		get_template_directory_uri() . '/assets/css/product-card.css',
		[],
		filemtime( get_template_directory() . '/assets/css/product-card.css' )
	);
} );

add_action( 'enqueue_block_assets', function (): void {
	$on_singular = momentive_content_has_block( 'acf/product-card' );
	$on_archive  = is_post_type_archive( 'product' );
	if ( ! $on_singular && ! $on_archive ) {
		return;
	}
	wp_enqueue_style( 'momentive-product-card' );
} );
