<?php
/**
 * Title: Landing page footer — minimal.
 * Slug: momentive/footer-landing
 * Categories: footer
 * Block Types: core/template-part/footer
 *
 * Used automatically when a post has `landing_footer` set (inc/landing-page.php).
 * Edit this pattern in the Site Editor to customise the landing footer.
 */

// Copy, policy links and social profiles come from the site profile
// (config/profiles/*.php → brand.footer), so each site supplies its own.
$momentive_footer = (array) momentive_brand( 'footer', [] );
$momentive_policy = (array) ( $momentive_footer['policy_links'] ?? [] );
$momentive_social = (array) ( $momentive_footer['social'] ?? [] );
$momentive_legal  = str_replace( '{year}', gmdate( 'Y' ), (string) ( $momentive_footer['copyright'] ?? '' ) );
?>


<!-- wp:group {"tagName":"footer","align":"full","className":"site-footer simple","layout":{"type":"flex","justifyContent":"center"}} -->
<footer class="wp-block-group alignfull site-footer simple">

<!-- wp:group {"className":"footer-stack","style":{"spacing":{"padding":{"top":"var:preset|spacing|small","bottom":"var:preset|spacing|small"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group footer-stack" style="padding-top:var(--wp--preset--spacing--small);padding-bottom:var(--wp--preset--spacing--small)">

<!-- wp:group {"align":"full","layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-group alignfull">
		<!-- wp:site-title /-->
</div>
<!-- /wp:group -->

<!-- wp:columns {"align":"wide","className":"fine-print","style":{"elements":{"link":{"color":[]}}}} -->
<div class="wp-block-columns alignwide fine-print has-link-color"><!-- wp:column {"width":"","className":"copyright"} -->
<div class="wp-block-column copyright"><!-- wp:paragraph -->
<p><?php echo esc_html( $momentive_legal ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"","className":"compliance"} -->
<div class="wp-block-column compliance"><!-- wp:list -->
<ul class="wp-block-list"><?php foreach ( $momentive_policy as $momentive_link ) : ?>
<!-- wp:list-item -->
<li><a href="<?php echo esc_url( $momentive_link['url'] ?? '' ); ?>"><?php echo esc_html( $momentive_link['label'] ?? '' ); ?></a></li>
<!-- /wp:list-item -->
<?php endforeach; ?></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"","className":"social"} -->
<div class="wp-block-column social"><!-- wp:social-links -->
<ul class="wp-block-social-links"><?php foreach ( $momentive_social as $momentive_s ) : ?>
<!-- wp:social-link <?php echo wp_json_encode( [ 'url' => $momentive_s['url'] ?? '', 'service' => $momentive_s['service'] ?? '' ], JSON_UNESCAPED_SLASHES ); ?> /-->

<?php endforeach; ?></ul>
<!-- /wp:social-links --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

</footer>
<!-- /wp:group -->
