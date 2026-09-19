<?php
/**
 * AMS Quiz — two-step form page at /find-your-ideal-ams-fit/.
 *
 * Injects a tiny <style> block into <head> to hide the wrong step
 * before the page paints — no JS, no flash of wrong content.
 *
 * Step logic (mirrors the legacy three-post funnel):
 *   No ?submissionGuid in URL → show #step-2 (personal info form), hide #step-3.
 *   ?submissionGuid present   → hide #step-2, show #step-3 (quiz questions form).
 *
 * The submissionGuid is HubSpot's mechanism for linking the two form
 * submissions to one contact record. It is present in the redirect URL
 * that HubSpot sends the visitor to after they submit the personal info
 * form, and it is carried through by the Redirection plugin's passthrough
 * rule on /interactive-tools/membership-management-software-quiz-3/.
 *
 * Editor setup required:
 *   - Personal info group:  HTML anchor = "step-2" (already set).
 *   - Quiz questions group: HTML anchor = "step-3" (set via Advanced panel).
 */

add_action( 'wp_head', function () : void {
	if ( ! is_page( 'find-your-ideal-ams-fit' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$show_quiz = ! empty( $_GET['submissionGuid'] );
	?>
	<style id="ams-quiz-step-visibility">
		<?php if ( $show_quiz ) : ?>
			#step-2 { display: none !important; }
		<?php else : ?>
			#step-3 { display: none !important; }
		<?php endif; ?>
	</style>
	<?php
}, 20 );
