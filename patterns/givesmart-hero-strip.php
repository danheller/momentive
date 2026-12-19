<?php
/**
 * Title: GiveSmart hero — product strip
 * Slug: momentive/givesmart-hero-strip
 * Categories: momentive-page
 * Keywords: hero, home, product, screenshots, strip, lightbox
 * Description: White hero with a purple wash, headline, two buttons and a tilted, drifting strip of product screenshots that open in a lightbox.
 */

$img = static function ( string $file ): string {
	return esc_url_raw( get_theme_file_uri( 'assets/images/hero-strip/' . $file ) );
};

// [ file, width, height, alt, phone?, cursor label, kicker, title, bullets[] ]
$slides = [
	[
		'crm-dashboard.webp', 1800, 896,
		'GiveSmart Donor CRM dashboard showing year-to-date giving, key statistics and donor retention gauges', false,
		'See the CRM', 'Donor CRM', 'Know where you stand the day you log in',
		[ 'Year-to-date giving front and center', 'Retention gauges show whether donors are coming back', 'Average gift, lifetime value and donor counts without building a report' ],
	],
	[
		'event-site.webp', 1800, 1127,
		'A branded GiveSmart event site with the donation form open beside it', false,
		'See event sites', 'Event sites', 'Give donors a place to register and give',
		[ 'Branded event page with Register, Donate and Become a Fundraiser buttons', 'The donation form opens beside the page, so donors don&#8217;t lose their place', 'One-time, weekly, monthly or quarterly gifts' ],
	],
	[
		'campaign-dashboard.webp', 1800, 958,
		'GiveSmart Fundraise dashboard showing total donations, subscribers and campaign progress bars', false,
		'See campaigns', 'Online giving', 'Every campaign, one dashboard',
		[ 'Collected, offline and pending donations in a single view', 'Progress toward each campaign&#8217;s goal at a glance', 'Unique donors, gift counts and text subscribers alongside' ],
	],
	[
		'phone-donation-form.webp', 438, 788,
		'GiveSmart donation form on a phone with preset gift amounts and recurring options', true,
		'See mobile giving', 'Mobile giving', 'A donation form built for a phone',
		[ 'Preset gift amounts, or donors choose their own', 'Employer matching and honor or memory gifts built in', 'Make any gift recurring with one tap' ],
	],
	[
		'auction-items.webp', 1800, 889,
		'GiveSmart auction item shop with photos, prices and a click-to-donate tile', false,
		'See auctions', 'Auctions', 'An item shop donors actually want to browse',
		[ 'Silent, live and donation items in one catalog', 'Photos, prices and bid status on every item', 'A &#8220;Click to donate&#8221; tile for gifts without an item' ],
	],
	[
		'donor-profile.webp', 1800, 965,
		'GiveSmart donor profile with Smart Donor Score, giving over time and lifetime giving', false,
		'See donor profiles', 'Donor profiles', 'See the whole donor in one place',
		[ 'Smart Donor Score and DonorSearch rating on every profile', 'Giving over time, compared year to year', 'Last gift, total gifts, average gift and lifetime giving at a glance' ],
	],
	[
		'gala-dashboard.webp', 1800, 923,
		'GiveSmart event dashboard with total revenue, users, items, payments and tickets', false,
		'See event tools', 'Event management', 'Run the whole event from one screen',
		[ 'Users, items, tickets, payments and revenue on a single dashboard', 'Live check-in counts as guests arrive', 'Run unpaid cards right from the payments panel' ],
	],
];
?>
<!-- wp:group {"align":"full","className":"ps-hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull ps-hero" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:0"><!-- wp:group {"className":"ps-hero-copy","layout":{"type":"constrained"}} -->
<div class="wp-block-group ps-hero-copy"><!-- wp:paragraph {"align":"center","className":"is-style-eyebrow"} -->
<p class="has-text-align-center is-style-eyebrow">Fundraising software + donor management</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"textAlign":"center","level":1} -->
<h1 class="wp-block-heading has-text-align-center">Every gift. Every donor. <strong>One platform.</strong></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","className":"ps-lede"} -->
<p class="has-text-align-center ps-lede">Run campaigns, online donations, peer-to-peer fundraisers, events, and auctions, and manage every donor relationship, all with tools designed to work together.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Request a Demo</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline has-new-tag"} -->
<div class="wp-block-button is-style-outline has-new-tag"><a class="wp-block-button__link wp-element-button" href="#pricing">Flexible pricing from $0</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:momentive/product-strip {"align":"full","label":"GiveSmart product highlights"} -->
<?php foreach ( $slides as $s ) :
	list( $file, $w, $h, $alt, $phone, $cta, $kicker, $title, $bullets ) = $s;
	$attrs = [
		'mediaUrl'    => $img( $file ),
		'mediaAlt'    => $alt,
		'mediaWidth'  => $w,
		'mediaHeight' => $h,
	];
	if ( $phone ) {
		$attrs['phone'] = true;
	}
	$attrs += [ 'kicker' => $kicker, 'title' => $title, 'cta' => $cta ];
	?>
<!-- wp:momentive/product-strip-item <?php echo wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); ?> -->
<!-- wp:list -->
<ul class="wp-block-list"><?php foreach ( $bullets as $b ) : ?><!-- wp:list-item -->
<li><?php echo $b; // phpcs:ignore WordPress.Security.EscapeOutput -- literal entities in this file. ?></li>
<!-- /wp:list-item --><?php endforeach; ?></ul>
<!-- /wp:list -->
<!-- /wp:momentive/product-strip-item -->

<?php endforeach; ?>
<!-- /wp:momentive/product-strip --></div>
<!-- /wp:group -->
