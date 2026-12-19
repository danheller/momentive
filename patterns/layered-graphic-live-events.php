<?php
/**
 * Title: Layered graphic — live events card
 * Slug: momentive/layered-graphic-live-events
 * Categories: momentive-card
 * Description: Conference check-in photo with a "Live Events" stat card (178, Aug - Sep) and a two-tone stacked bar chart with a dashed target line, replacing the pre-composed events image.
 */

$photo = esc_url_raw( get_theme_file_uri( 'assets/images/conference-check-in.webp' ) );
?>
<!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $photo; ?>","mediaAlt":"A smiling attendee wearing a lanyard at a conference check-in","mediaWidth":1068,"mediaHeight":840,"inset":"left"} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"left","anchorY":"bottom","offsetX":0,"offsetY":9,"width":47,"depth":-30,"enter":"fade-up","variant":"card"} -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"style":{"typography":{"fontWeight":"600"}}} -->
<p style="font-weight:600">Live Events</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"textColor":"foreground"} -->
<p class="has-foreground-color has-text-color">⋮</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
<div class="wp-block-group"><!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"is-style-graphic-stat"} -->
<p class="is-style-graphic-stat">178</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"is-style-graphic-label"} -->
<p class="is-style-graphic-label">Aug - Sep</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:momentive/graphic-meter {"variant":"bars","values":"64/41, 80, 57/42, 72/42, 100/80","line":52} /--></div>
<!-- /wp:group -->
<!-- /wp:momentive/graphic-overlay -->

<!-- /wp:momentive/layered-graphic -->
