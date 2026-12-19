<?php
/**
 * Title: Review badge
 * Slug: momentive/review-badge
 * Categories: momentive-card
 * Description: Pill with a review-site logo, score, star rating and "from N reviews" caption (e.g. G2, Capterra). Replace the logo, then edit the score, stars (select the star block → Rating) and caption.
 */
?>
<!-- wp:group {"className":"review-badge","layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"center"}} -->
<div class="wp-block-group review-badge"><!-- wp:image {"className":"is-style-round review-badge__logo"} -->
<figure class="wp-block-image is-style-round review-badge__logo"><img alt=""/></figure>
<!-- /wp:image -->

<!-- wp:group {"className":"review-badge__body","layout":{"type":"default"}} -->
<div class="wp-block-group review-badge__body"><!-- wp:group {"className":"review-badge__rating","layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"center"}} -->
<div class="wp-block-group review-badge__rating"><!-- wp:paragraph {"className":"review-badge__score"} -->
<p class="review-badge__score">4.5</p>
<!-- /wp:paragraph -->

<!-- wp:momentive/star-rating {"rating":4.5} /--></div>
<!-- /wp:group -->

<!-- wp:paragraph {"className":"review-badge__caption"} -->
<p class="review-badge__caption">on G2 from 157 reviews</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
