<?php
/**
 * Title: Comparison Hub: Competitor Grid
 * Slug: momentive/comparison-hub-grid
 * Description: Section heading plus a responsive grid of cards, one per published
 *              "vs" comparison for this hub's product (A–Z): competitor logo,
 *              "X vs. Y" title link, and the comparison's excerpt (optional).
 *              The Post Template carries the class comparison-card-query, which
 *              scopes the loop automatically (inc/comparisons.php) — leave that
 *              class on the Post Template, and keep each comparison's logo,
 *              name and excerpt filled in on its own post.
 * Categories: momentive-section
 * Keywords: comparison, alternatives, competitors, hub, grid
 * Post Types: comparison
 * Inserter: true
 */
?>
<!-- wp:group {"className":"to-edge","backgroundColor":"neutral","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group to-edge has-neutral-background-color has-background" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:var(--wp--preset--spacing--large)"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">Compare the Leading Alternatives</h2>
<!-- /wp:heading -->

<!-- wp:query {"queryId":0,"query":{"perPage":12,"pages":0,"offset":0,"postType":"comparison","order":"asc","orderBy":"title","author":"","search":"","exclude":[],"sticky":"","inherit":false},"layout":{"type":"default"}} -->
<div class="wp-block-query"><!-- wp:post-template {"className":"comparison-card-query","layout":{"type":"grid","columnCount":null,"minimumColumnWidth":"16rem"}} -->
<!-- wp:group {"className":"comparison-card","layout":{"type":"flex","orientation":"vertical","justifyContent":"stretch"}} -->
<div class="wp-block-group comparison-card"><!-- wp:momentive/competitor-logo {"name":"momentive/competitor-logo","mode":"preview"} /-->

<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"large"} /-->

<!-- wp:post-excerpt {"showMoreOnNewLine":false,"excerptLength":22} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
