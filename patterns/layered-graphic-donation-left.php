<?php
/**
 * Title: Layered graphic — donation card (card on left)
 * Slug: momentive/layered-graphic-donation-left
 * Categories: momentive-card
 * Description: Photo on the right with a donation card hanging off its left edge (cover image, donor badge, total raised, goal, button). No progress bar and no toast, matching the GiveSmart "Make a Donation" graphic.
 */

$photo = esc_url_raw( get_theme_file_uri( 'assets/images/woman-smiling-at-her-phone.webp' ) );
$drive = esc_url( get_theme_file_uri( 'assets/images/clothing-drive.webp' ) );
?>
<!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $photo; ?>","mediaAlt":"A woman smiles at her phone","mediaWidth":890,"mediaHeight":864,"inset":"left"} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"left","anchorY":"top","offsetX":2,"offsetY":6,"width":42,"depth":-30,"enter":"fade-up","variant":"card"} -->
<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="<?php echo $drive; ?>" alt=""/></figure>
<!-- /wp:image -->

<!-- wp:paragraph {"className":"is-style-graphic-badge"} -->
<p class="is-style-graphic-badge">416 Donors</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"is-style-graphic-stat"} -->
<p class="is-style-graphic-stat">$106,464.90</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"is-style-graphic-label"} -->
<p class="is-style-graphic-label">Total Raised</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"is-style-graphic-label"} -->
<p class="is-style-graphic-label"><strong>Goal: $150,000</strong></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"is-style-graphic-button"} -->
<p class="is-style-graphic-button">Make a Donation</p>
<!-- /wp:paragraph -->
<!-- /wp:momentive/graphic-overlay -->

<!-- /wp:momentive/layered-graphic -->
