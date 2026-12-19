<?php
/**
 * Title: Interactive demo (Consensus)
 * Slug: momentive/interactive-demo
 * Categories: momentive-page
 * Keywords: demo, video, consensus, interactive, watch
 * Description: Copy + looping preview that tells visitors what to expect before they open the Consensus demo (pick topics, share contact info, watch). The button opens the demo in a modal.
 */

$embed = 'https://play.goconsensus.com/bfeef288f?hideCookieBanner=true';
$video = content_url( '/uploads/2026/11/GS-Vision.webm' );
?>
<!-- wp:group {"align":"full","className":"consensus-demo-promo","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull consensus-demo-promo"><!-- wp:columns {"verticalAlignment":"center"} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Interactive demo</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">See GiveSmart built around what you care about</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Tell us your priorities and we&#8217;ll put together a demo just for you. It takes about 3 minutes.</p>
<!-- /wp:paragraph -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><!-- wp:list-item -->
<li>Pick the topics that matter most</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Tell us where to send it</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Watch your custom demo</li>
<!-- /wp:list-item --></ol>
<!-- /wp:list -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"js-consensus-demo"} -->
<div class="wp-block-button js-consensus-demo"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $embed ); ?>">Build my demo</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"className":"demo-fineprint","fontSize":"small"} -->
<p class="demo-fineprint has-small-font-size">You&#8217;ll share your name and email before the video starts.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:video {"autoplay":true,"loop":true,"muted":true,"playsInline":true,"className":"demo-loop"} -->
<figure class="wp-block-video demo-loop"><video autoplay loop muted src="<?php echo esc_url( $video ); ?>" playsinline></video></figure>
<!-- /wp:video --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
