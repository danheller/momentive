<?php
/**
 * Title: Layered graphic — donation card
 * Slug: momentive/layered-graphic-donation
 * Categories: momentive-card
 * Description: Photo with a live donation card (count-up total, progress bar, badge) and a "just gave" toast. Replaces the pre-composed GiveSmart donation image.
 */

$photo = esc_url_raw( get_theme_file_uri( 'assets/images/woman-smiling-at-her-phone.webp' ) );
$drive = esc_url( get_theme_file_uri( 'assets/images/clothing-drive.webp' ) );
?>
<!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $photo; ?>","mediaAlt":"A woman smiles at her phone","mediaWidth":890,"mediaHeight":864,"inset":"right"} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"right","anchorY":"bottom","offsetX":0,"offsetY":12,"width":40,"depth":-38,"enter":"fade-up","variant":"card"} -->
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

<!-- wp:momentive/graphic-meter {"variant":"bar","value":71} /-->

<!-- wp:paragraph {"className":"is-style-graphic-label"} -->
<p class="is-style-graphic-label">Goal: $150,000</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"is-style-graphic-button"} -->
<p class="is-style-graphic-button">Make a Donation</p>
<!-- /wp:paragraph -->
<!-- /wp:momentive/graphic-overlay -->

<!-- wp:momentive/graphic-overlay {"anchorX":"left","anchorY":"top","offsetX":-3,"offsetY":8,"width":0,"depth":-60,"enter":"fade-left","delay":1600,"variant":"pill"} -->
<!-- wp:paragraph -->
<p><strong>Maria S.</strong> just gave <strong>$250</strong></p>
<!-- /wp:paragraph -->
<!-- /wp:momentive/graphic-overlay -->

<!-- /wp:momentive/layered-graphic -->
