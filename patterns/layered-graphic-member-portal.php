<?php
/**
 * Title: Layered graphic — member portal
 * Slug: momentive/layered-graphic-member-portal
 * Categories: momentive-card
 * Description: Laptop screenshot with a donut-chart card, a "My Memberships" pill and a portal-links card, replacing the pre-composed member portal image.
 */

$photo = esc_url_raw( get_theme_file_uri( 'assets/images/user-profile.webp' ) );
?>
<!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $photo; ?>","mediaAlt":"A member portal profile page on a laptop","mediaWidth":1625,"mediaHeight":908,"photoParallax":false,"style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"left","anchorY":"top","offsetX":2,"offsetY":2,"width":22,"depth":-30,"enter":"fade-right","variant":"card"} -->
<!-- wp:momentive/graphic-meter {"variant":"donut","segments":"50, 17, 17, 16"} /-->
<!-- /wp:momentive/graphic-overlay -->

<!-- wp:momentive/graphic-pill {"icon":"bx-pencil","text":"My Memberships","look":"chip","anchorX":"left","anchorY":"bottom","offsetX":6,"offsetY":8,"depth":-45,"enter":"fade-up","delay":600} /-->

<!-- wp:momentive/graphic-overlay {"anchorX":"right","anchorY":"top","offsetX":1,"offsetY":40,"width":0,"depth":-50,"enter":"fade-left","delay":300,"variant":"card"} -->
<!-- wp:momentive/icon-list {"showHeading":false,"items":[{"iconSlug":"bx-user-pin","text":"My Chapters"},{"iconSlug":"bx-community","text":"My Committees"},{"iconSlug":"bx-folder","text":"My Transactions"}]} /-->
<!-- /wp:momentive/graphic-overlay -->

<!-- /wp:momentive/layered-graphic -->
