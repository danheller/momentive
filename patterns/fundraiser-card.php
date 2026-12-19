<?php
/**
 * Title: Fundraiser Card (internal)
 * Slug: momentive/fundraiser-card
 * Inserter: no
 *
 * Template Part: Fundraiser Card
 *
 * Renders a single fundraiser post as a card. Expected to run inside a
 * WP_Query loop (the_post() already called). Distinct from story-card.php:
 *
 *  - No permalink — the image and title link to the external `campaign_link` ACF field.
 *  - Organization type badge overlaid on the featured image (dark pill, top-left).
 *  - Fundraising feature pills below the image.
 *  - Organization name displayed as a sub-heading below the event title.
 *  - No date, no "Read more" link.
 *
 * @package Momentive
 */

// Pass the post ID explicitly: this runs inside the ACF block render
// (momentive/fundraiser-list), where get_field() without an ID resolves
// against the *block's* data context and returns empty.
$fundraiser_id     = get_the_ID();
$campaign_link     = (string) get_field( 'campaign_link', $fundraiser_id );
$organization_name = (string) get_field( 'organization_name', $fundraiser_id );
$title             = get_the_title();

// Organization type — show the first term as the badge.
$org_types = get_the_terms( get_the_ID(), 'organization_type' );
$org_badge = ( ! empty( $org_types ) && ! is_wp_error( $org_types ) )
	? $org_types[0]->name
	: '';

// Fundraising features — shown as pills below the image.
$features = get_the_terms( get_the_ID(), 'fundraising_features' );
if ( is_wp_error( $features ) ) {
	$features = [];
}

// Link target: external campaign URL only. Singular fundraiser posts redirect to
// the Ideas list (inc/fundraisers.php), so there's no permalink fallback — a card
// with no campaign link simply renders unlinked.
$card_href = $campaign_link;
?>
<div class="story-card fundraiser-card">

	<?php // ── Featured image with org-type badge overlay ─────────────────── ?>

	<figure class="fundraiser-card__image">
		<?php if ( $card_href ) : ?>
		<a href="<?php echo esc_url( $card_href ); ?>"
		   tabindex="-1"
		   aria-hidden="true"
		   target="_blank" rel="noopener noreferrer">
		<?php endif; ?>
			<?php if ( has_post_thumbnail() ) :
				the_post_thumbnail( 'large', [
					'style' => 'width:100%;height:100%;object-fit:cover;display:block;aspect-ratio:16/9;',
					'alt'   => '', // decorative — card heading link is the accessible label
				] );
			endif; ?>
		<?php if ( $card_href ) : ?>
		</a>
		<?php endif; ?>

		<?php if ( $org_badge ) : ?>
		<span class="fundraiser-card__org-badge">
			<?php echo esc_html( $org_badge ); ?>
		</span>
		<?php endif; ?>
	</figure>

	<?php // ── Feature pills ──────────────────────────────────────────────── ?>

	<?php if ( ! empty( $features ) ) : ?>
	<div class="fundraiser-card__features">
		<?php foreach ( $features as $feature ) : ?>
		<span class="fundraiser-card__feature-pill">
			<?php echo esc_html( $feature->name ); ?>
		</span>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<?php // ── Card body ──────────────────────────────────────────────────── ?>

	<div class="story-content">

		<h3 class="wp-block-post-title">
			<?php if ( $card_href ) : ?>
			<a href="<?php echo esc_url( $card_href ); ?>" target="_blank" rel="noopener noreferrer">
				<?php echo esc_html( $title ); ?>
			</a>
			<?php else : ?>
				<?php echo esc_html( $title ); ?>
			<?php endif; ?>
		</h3>

		<?php if ( $organization_name ) : ?>
		<p class="fundraiser-card__org-name">
			<?php echo esc_html( $organization_name ); ?>
		</p>
		<?php endif; ?>

		<div class="wp-block-post-excerpt">
			<p><?php echo wp_trim_words( get_the_excerpt(), 20, '…' ); ?></p>
		</div>

	</div>

</div>
