<?php
/**
 * GiveSmart third-party tag snippets, for the Code Snippets plugin.
 *
 * NOT a theme file: paste each numbered block into its own snippet
 * (Code Snippets > Add New > PHP, "Run snippet everywhere"). Omit the
 * opening <?php tag when pasting. Keeping them as separate snippets lets
 * marketing switch one off without touching the others.
 *
 * Values come from the current givesmart.com homepage (captured 2026-12-18).
 * Items marked TODO could not be found in that HTML.
 *
 * Origins are already allowed in config/profiles/givesmart.php csp_sources
 * (Osano, GTM, HubSpot, LinkedIn, Chili Piper).
 * The Osano and GTM preconnects are already printed at wp_head priority 1 by
 * the theme (functions.php), so they are not repeated here.
 */


/* =====================================================================
 * SNIPPET 1: Osano consent manager
 * Title: GiveSmart: Osano
 *
 * Must stay SYNCHRONOUS and print before the first stylesheet, so
 * priority 2 (the theme's preconnects are at 1, styles come later).
 * The old site loaded it at the bottom of <body>; do not copy that.
 * Osano IDs are GiveSmart's own, not Momentive's.
 * ===================================================================== */
add_action( 'wp_head', function () {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}
	echo '<script src="https://cmp.osano.com/16BetWTVxvf7jEBbA/5cc668b0-79b6-4145-96b1-7d9eb2f1911e/osano.js"></script>' . "\n";
}, 2 );


/* =====================================================================
 * SNIPPET 2: Google Tag Manager (GTM-PX53P32)
 * Title: GiveSmart: GTM
 *
 * Head script right after Osano (priority 3), noscript iframe straight
 * after <body> via wp_body_open.
 * ===================================================================== */
add_action( 'wp_head', function () {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}
	?>
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-PX53P32');</script>
<!-- End Google Tag Manager -->
	<?php
}, 3 );

add_action( 'wp_body_open', function () {
	?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-PX53P32"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
	<?php
}, 1 );


/* =====================================================================
 * SNIPPET 3: HubSpot tracking code (portal 46621835)
 * Title: GiveSmart: HubSpot tracking
 *
 * Async + defer, footer. Forms are NOT loaded here: the hubspot-form
 * block loads hsforms itself, so the old global v2.js is not needed.
 * Do not add the second analytics ID (2238654) from the old page until
 * someone confirms it belongs to a live HubSpot account.
 * ===================================================================== */
add_action( 'wp_footer', function () {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}
	?>
<!-- Start of HubSpot Embed Code -->
<script type="text/javascript" id="hs-script-loader" async defer src="//js.hs-scripts.com/46621835.js"></script>
<!-- End of HubSpot Embed Code -->
	<?php
}, 20 );


/* =====================================================================
 * SNIPPET 4: LinkedIn Insight Tag (partner 938818)
 * Title: GiveSmart: LinkedIn Insight (OPTIONAL)
 *
 * PREFERRED: add this as a tag inside the GTM container so it follows
 * Osano consent, and leave this snippet INACTIVE. The old page loaded it
 * twice, so only ever run one copy (GTM *or* this snippet, never both).
 * Activate only if the GTM container does not already contain it.
 * ===================================================================== */
add_action( 'wp_footer', function () {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}
	?>
<script type="text/javascript">
_linkedin_partner_id = "938818";
window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
window._linkedin_data_partner_ids.push(_linkedin_partner_id);
</script>
<script type="text/javascript">
(function(l) {
if (!l){window.lintrk = function(a,b){window.lintrk.q.push([a,b])};
window.lintrk.q=[]}
var s = document.getElementsByTagName("script")[0];
var b = document.createElement("script");
b.type = "text/javascript";b.async = true;
b.src = "https://snap.licdn.com/li.lms-analytics/insight.min.js";
s.parentNode.insertBefore(b, s);})(window.lintrk);
</script>
<noscript>
<img height="1" width="1" style="display:none;" alt="" src="https://px.ads.linkedin.com/collect/?pid=938818&fmt=gif" />
</noscript>
	<?php
}, 30 );


/* =====================================================================
 * SNIPPET 5: Chili Piper loader (TEMPLATE, DO NOT ACTIVATE AS-IS)
 * Title: GiveSmart: Chili Piper (TODO)
 *
 * Chili Piper was NOT in the captured homepage HTML. First check whether
 * the GTM container (GTM-PX53P32) already delivers it, or whether it only
 * loads on /request-demo/. If it needs its own snippet, paste Chili
 * Piper's real embed URL below and activate.
 *
 * Pattern copied from Momentive: load on first scroll / click / key /
 * touch, or after 12 s, so it stays off the critical path.
 * ===================================================================== */
add_action( 'wp_footer', function () {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}
	$src = ''; // TODO: Chili Piper script URL for GiveSmart (from the GTM tag or Chili Piper admin).
	if ( '' === $src ) {
		return;
	}
	?>
<script>
(function () {
	var loaded = false;
	function load() {
		if (loaded) return;
		loaded = true;
		var s = document.createElement('script');
		s.type = 'module';
		s.src = <?php echo wp_json_encode( $src ); ?>;
		document.head.appendChild(s);
	}
	['scroll', 'click', 'keydown', 'touchstart'].forEach(function (e) {
		window.addEventListener(e, load, { once: true, passive: true });
	});
	setTimeout(load, 12000);
})();
</script>
	<?php
}, 40 );
