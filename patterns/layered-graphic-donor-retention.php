<?php
/**
 * Title: Layered graphic — donor retention gauge
 * Slug: momentive/layered-graphic-donor-retention
 * Categories: momentive-card
 * Description: Woman using a tablet with a "Donor Retention Rate" card (title, "What is this?" button, divider, red-amber-green gauge at 23%) hanging off the left edge.
 */

$photo = esc_url_raw( get_theme_file_uri( 'assets/images/woman-uses-tablet.webp' ) );
?>
<!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $photo; ?>","mediaAlt":"A woman smiles at a tablet","mediaWidth":1200,"mediaHeight":869,"inset":"left"} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"left","anchorY":"top","offsetX":0,"offsetY":8,"width":44,"depth":-30,"enter":"fade-right","variant":"card"} -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"style":{"typography":{"fontWeight":"600"}}} -->
<p style="font-weight:600">Donor Retention Rate</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"is-style-graphic-button"} -->
<p class="is-style-graphic-button">What is this?</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:separator {"className":"is-style-wide"} -->
<hr class="wp-block-separator has-alpha-channel-opacity is-style-wide"/>
<!-- /wp:separator -->

<!-- wp:momentive/graphic-meter {"variant":"gauge","value":23} /-->
<!-- /wp:momentive/graphic-overlay -->

<!-- /wp:momentive/layered-graphic -->
