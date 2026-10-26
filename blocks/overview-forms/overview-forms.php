<?php
/**
 * Overview Forms block — render template.
 *
 * Product Overview registration, driven entirely by the overview's live state:
 *
 *   upcoming + earlier recorded overview → two modal buttons: register for this
 *                                          live overview, then watch the
 *                                          previous one on-demand
 *   upcoming, no earlier overview        → this overview's upcoming form, inline
 *   on-demand with recording             → this overview's on-demand form, inline
 *   on-demand, no recording yet (limbo)  → holding message, plus the earlier
 *                                          overview's watch button if one exists
 *
 * "Earlier recorded overview" = momentive_get_previous_ondemand_overview().
 * Each button carries the same data attributes and markup as the hubspot-form
 * block's button-modal mode, so hubspot.js / style.css handle it unchanged.
 *
 * Variables provided by ACF's block renderer: $block, $is_preview, $post_id.
 */

$is_preview = $is_preview ?? false;
$post_id    = $post_id ?? get_queried_object_id();

if ( $is_preview ) {
	echo '<div class="momentive-block-placeholder"><strong>Overview Forms</strong><p>Shows the live-overview form and, when available, the previous on-demand overview — automatically.</p></div>';
	return;
}

if ( ! $post_id || ! function_exists( 'momentive_webinar_status' ) ) {
	return;
}

// Pull portalId / formId out of an embed script (same parsing as hubspot-form).
$parse_embed = function ( string $embed ): array {
	preg_match( '/portalId:\s*["\']?(\d+)["\']?/', $embed, $p );
	preg_match( '/formId:\s*["\']?([\w-]+)["\']?/', $embed, $f );
	return [ $p[1] ?? '', $f[1] ?? '' ];
};

// Modal-button markup, identical in shape to hubspot-form's button_modal branch.
$modal_button = function ( string $embed, string $label ) use ( $parse_embed ): string {
	[ $portal_id, $form_id ] = $parse_embed( $embed );
	if ( ! $portal_id || ! $form_id ) {
		return '';
	}
	$uid = 'hs-modal-' . uniqid();
	ob_start(); ?>
	<div class="wp-block-acf-hubspot-form" data-two-step="false" data-button-modal="true" data-portal-id="<?php echo esc_attr( $portal_id ); ?>" data-form-id="<?php echo esc_attr( $form_id ); ?>" data-redirect-to-thank-you="false">
		<button class="hubspot-form__modal-btn wp-block-button__link" type="button"><?php echo esc_html( $label ); ?></button>
		<div id="<?php echo esc_attr( $uid ); ?>" class="hubspot-form__modal" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $label ); ?>" hidden>
			<div class="hubspot-form__modal-panel">
				<button class="hubspot-form__modal-close" type="button" aria-label="<?php esc_attr_e( 'Close', 'momentive' ); ?>">&times;</button>
				<div class="hubspot-form__modal-body"></div>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
};

// Plain inline embed (single-form states).
$inline_embed = function ( string $embed ): string {
	$embed = preg_replace( '/<br\s*\/?>/', "\n", $embed );
	if ( str_contains( $embed, 'hbspt.forms.create' ) && ! str_contains( $embed, 'js.hsforms.net' ) ) {
		$embed = '<script charset="utf-8" type="text/javascript" src="//js.hsforms.net/forms/embed/v2.js"></script>' . "\n" . $embed;
	}
	return '<div class="wp-block-acf-hubspot-form">' . $embed . '</div>';
};

$ondemand_label = trim( (string) get_field( 'ondemand_button_text' ) ) ?: __( 'Watch this demo on-demand', 'momentive' );

// Second button: the earlier overview's on-demand form, if there is one.
$watch_html = '';
$previous   = momentive_get_previous_ondemand_overview( (int) $post_id );
if ( $previous ) {
	$watch_html = $modal_button( (string) get_field( 'form_ondemand', $previous ), $ondemand_label );
}

$status   = momentive_webinar_status( (int) $post_id );
$recorded = function_exists( 'momentive_recording_is_available' ) && momentive_recording_is_available( (int) $post_id );

if ( 'upcoming' === $status ) {

	$upcoming_embed = (string) get_field( 'form_upcoming', $post_id );

	if ( $watch_html ) {
		$label = trim( (string) get_field( 'upcoming_button_text' ) );
		if ( ! $label ) {
			$dt    = DateTime::createFromFormat( 'Ymd', (string) get_field( 'webinar_date', $post_id ) );
			$label = $dt
				/* translators: %s: event date, e.g. "October 8" */
				? sprintf( __( 'Register for our live overview on %s', 'momentive' ), $dt->format( 'F j' ) )
				: __( 'Register for our live overview', 'momentive' );
		}
		echo $modal_button( $upcoming_embed, $label ) . $watch_html; // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( $upcoming_embed ) {
		echo $inline_embed( $upcoming_embed ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

} elseif ( $recorded ) {

	$ondemand_embed = (string) get_field( 'form_ondemand', $post_id );
	if ( $ondemand_embed ) {
		echo $inline_embed( $ondemand_embed ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

} else {

	// Limbo: event over, recording not ready.
	printf(
		'<p class="hubspot-form__limbo-message">%s</p>',
		esc_html( apply_filters(
			'momentive_webinar_limbo_message',
			__( 'This live event has concluded. Check back here soon for the on-demand version.', 'momentive' )
		) )
	);
	echo $watch_html; // phpcs:ignore WordPress.Security.EscapeOutput

}
