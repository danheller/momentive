<?php
/**
 * Webinar / Event Promo Toast
 *
 * Registers a "Promo Toast" options sub-page under Settings in the WP admin
 * (same pattern as Announcement Bar) and renders a non-blocking promotional
 * toast on the front end for the selected webinar or event.
 *
 * Desktop: fixed card, bottom-left (right is occupied by chat widgets).
 * Mobile:  full-width bottom strip; tap to expand.
 *
 * Dismissal is stored in a per-post-ID cookie (30 days), so changing the
 * featured post automatically shows the toast again to previous dismissers.
 *
 * Fields (all stored as options, created via the ACF UI):
 *   promo_toast_enabled   — true/false toggle
 *   promo_toast_post      — post_object → webinar + event, return format: Post ID
 *   promo_toast_cta_text  — button label (default "Register")
 *   promo_toast_delay_ms  — ms before entry animation fires (default 600)
 */

defined( 'ABSPATH' ) || exit;

// ── Options sub-page ──────────────────────────────────────────────────────────

add_action( 'init', function () : void {
	if ( ! function_exists( 'acf_add_options_sub_page' ) ) return;

	acf_add_options_sub_page( [
		'page_title'  => 'Promo Toast',
		'menu_title'  => 'Promo Toast',
		'menu_slug'   => 'momentive-promo-toast',
		'parent_slug' => 'options-general.php',
		'capability'  => 'manage_options',
	] );
} );

// ── Asset enqueueing (must run during wp_enqueue_scripts so CSS lands in <head>) ──

add_action( 'wp_enqueue_scripts', 'momentive_enqueue_promo_toast_assets' );

function momentive_enqueue_promo_toast_assets() : void {
	// Quick bail — same conditions as the render function.
	if ( ! momentive_promo_toast_get_post() ) return;

	$css_path = get_template_directory() . '/assets/css/webinar-promo.css';
	$js_path  = get_template_directory() . '/assets/js/webinar-promo.js';

	wp_enqueue_style(
		'momentive-promo-toast',
		get_template_directory_uri() . '/assets/css/webinar-promo.css',
		[],
		file_exists( $css_path ) ? filemtime( $css_path ) : null
	);

	// Register only — wp_localize_script (called in wp_footer at priority 5)
	// must run before the script prints (wp_footer priority 20), so we defer
	// the enqueue there. Registering here pins the version string now.
	wp_register_script(
		'momentive-promo-toast',
		get_template_directory_uri() . '/assets/js/webinar-promo.js',
		[],
		file_exists( $js_path ) ? filemtime( $js_path ) : null,
		true
	);
}

// ── Shared helper: resolve the featured post (with all guards) ────────────────
// Returns a WP_Post on success, null if the toast should not show.
// ACF caches get_field() per request, so calling this from two hooks is free.

function momentive_promo_toast_get_post() : ?WP_Post {
	if ( ! function_exists( 'get_field' ) ) return null;
	if ( ! get_field( 'promo_toast_enabled', 'option' ) ) return null;

	$post_id = get_field( 'promo_toast_post', 'option' );

	// ACF returns a Post Object by default — accept either format.
	if ( $post_id instanceof WP_Post ) {
		$post = $post_id;
	} else {
		$post = get_post( (int) $post_id );
	}

	if ( ! $post || $post->post_status !== 'publish' ) return null;

	// Don't show the toast on the post it's promoting — redundant and annoying.
	if ( is_singular() && get_queried_object_id() === $post->ID ) return null;

	return $post;
}

// ── Frontend render ───────────────────────────────────────────────────────────

add_action( 'wp_footer', 'momentive_render_promo_toast', 5 );

function momentive_render_promo_toast() : void {
	$post = momentive_promo_toast_get_post();
	if ( ! $post ) return;

	$post_id   = $post->ID;
	$post_type = $post->post_type;
	$title     = get_the_title( $post );
	$url       = get_permalink( $post );
	$cta_text  = (string) get_field( 'promo_toast_cta_text', 'option' ) ?: 'Register';
	$delay     = absint( get_field( 'promo_toast_delay_ms', 'option' ) );
	if ( ! $delay ) $delay = 600;

	// ── Resolve label and formatted date/time ─────────────────────────────────

	$chip_label  = 'Webinar';
	$card_label  = 'Upcoming Webinar';
	$date_string = '';

	if ( $post_type === 'webinar' ) {
		$raw   = get_field( 'webinar_date', $post_id );        // Ymd
		$start = get_field( 'webinar_time_start', $post_id ); // H:i:s
		$tz    = (string) get_field( 'webinar_timezone', $post_id );

		if ( $raw ) {
			$d           = DateTime::createFromFormat( 'Ymd', $raw );
			$date_string = $d ? $d->format( 'M j, Y' ) : '';
		}
		if ( $date_string && $start ) {
			$t            = DateTime::createFromFormat( 'H:i:s', $start );
			$date_string .= ' · ' . ( $t ? $t->format( 'g:i A' ) : '' );
			if ( $tz ) $date_string .= ' ' . $tz;
		}

	} elseif ( $post_type === 'event' ) {
		$chip_label  = 'Event';
		$card_label  = 'Upcoming Event';
		// Events CPT has no structured date fields yet; fall back to post date.
		$date_string = get_the_date( 'M j, Y', $post );
	}

	// ── Enqueue + localize the script ─────────────────────────────────────────
	// The script was registered in wp_enqueue_scripts; enqueue it now and pass
	// config. wp_footer fires this at priority 5, footer scripts print at 20.

	wp_enqueue_script( 'momentive-promo-toast' );

	wp_localize_script( 'momentive-promo-toast', 'momentivePromo', [
		'delay'     => $delay,
		'cookieKey' => 'mswprom_' . $post_id,
	] );

	// ── Shared markup helpers ─────────────────────────────────────────────────

	// Calendar icon — inlined so it inherits currentColor in both themes.
	$cal = '<svg width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><path d="M224 64C241.7 64 256 78.3 256 96L256 128L384 128L384 96C384 78.3 398.3 64 416 64C433.7 64 448 78.3 448 96L448 128L480 128C515.3 128 544 156.7 544 192L544 480C544 515.3 515.3 544 480 544L160 544C124.7 544 96 515.3 96 480L96 192C96 156.7 124.7 128 160 128L192 128L192 96C192 78.3 206.3 64 224 64zM160 304L160 336C160 344.8 167.2 352 176 352L208 352C216.8 352 224 344.8 224 336L224 304C224 295.2 216.8 288 208 288L176 288C167.2 288 160 295.2 160 304zM288 304L288 336C288 344.8 295.2 352 304 352L336 352C344.8 352 352 344.8 352 336L352 304C352 295.2 344.8 288 336 288L304 288C295.2 288 288 295.2 288 304zM432 288C423.2 288 416 295.2 416 304L416 336C416 344.8 423.2 352 432 352L464 352C472.8 352 480 344.8 480 336L480 304C480 295.2 472.8 288 464 288L432 288zM160 432L160 464C160 472.8 167.2 480 176 480L208 480C216.8 480 224 472.8 224 464L224 432C224 423.2 216.8 416 208 416L176 416C167.2 416 160 423.2 160 432zM304 416C295.2 416 288 423.2 288 432L288 464C288 472.8 295.2 480 304 480L336 480C344.8 480 352 472.8 352 464L352 432C352 423.2 344.8 416 336 416L304 416zM416 432L416 464C416 472.8 423.2 480 432 480L464 480C472.8 480 480 472.8 480 464L480 432C480 423.2 472.8 416 464 416L432 416C423.2 416 416 423.2 416 432z" fill="currentColor"/></svg>';

	$date_html = $date_string
		? '<p class="promo-meta">' . $cal . esc_html( $date_string ) . '</p>'
		: '';

	?>
	<div id="promo-toast-root">

		<?php /* ── Desktop card (bottom-left) ── */ ?>
		<div class="promo-card"
		     id="promo-card"
		     role="complementary"
		     aria-label="<?php echo esc_attr( $card_label ); ?>">
			<div class="promo-card__inner">
				<div class="promo-card__header">
					<span class="promo-chip">
						<span class="promo-chip__dot" aria-hidden="true"></span>
						<?php echo esc_html( $card_label ); ?>
					</span>
					<button class="promo-close" data-promo-dismiss aria-label="Dismiss">✕</button>
				</div>
				<p class="promo-card__title"><?php echo esc_html( $title ); ?></p>
				<?php echo $date_html; // phpcs:ignore — already escaped above ?>
				<div class="promo-actions has-arrow">
					<a href="<?php echo esc_url( $url ); ?>" class="promo-btn-register"><?php echo esc_html( $cta_text ); ?></a>
					<button class="promo-btn-dismiss" data-promo-dismiss>Not interested</button>
				</div>
			</div>
		</div>

		<?php /* ── Mobile strip ── */ ?>
		<div class="promo-strip"
		     id="promo-strip"
		     role="complementary"
		     aria-label="<?php echo esc_attr( $card_label ); ?>">
			<div class="promo-strip__bar" data-promo-strip-toggle aria-expanded="false">
				<span class="promo-strip__chip"><?php echo esc_html( $chip_label ); ?></span>
				<span class="promo-strip__title"><?php echo esc_html( $title ); ?></span>
				<a href="<?php echo esc_url( $url ); ?>"
				   class="promo-strip__cta"
				   onclick="event.stopPropagation()"><?php echo esc_html( $cta_text ); ?></a>
			</div>
			<div class="promo-strip__expanded" hidden>
				<div class="promo-card__header">
					<span class="promo-chip">
						<span class="promo-chip__dot" aria-hidden="true"></span>
						<?php echo esc_html( $card_label ); ?>
					</span>
					<button class="promo-close" data-promo-dismiss aria-label="Dismiss">✕</button>
				</div>
				<p class="promo-card__title"><?php echo esc_html( $title ); ?></p>
				<?php echo $date_html; ?>
				<div class="promo-actions">
					<a href="<?php echo esc_url( $url ); ?>" class="promo-btn-register"><?php echo esc_html( $cta_text ); ?> →</a>
					<button class="promo-btn-dismiss" data-promo-dismiss>Not interested</button>
				</div>
			</div>
		</div>

	</div>
	<?php
}
