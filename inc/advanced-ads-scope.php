<?php
/**
 * Limit Advanced Ads front-end assets to the pages that actually show ads.
 *
 * The plugin enqueues its own JS/CSS (and, through them, jQuery + jQuery
 * Migrate) on every page, but ads currently only appear on Blog posts, and
 * today only in the volunteer-management category. On every other page those
 * assets are pure cost (render-blocking jQuery in the head, extra requests).
 *
 * This runs late on wp_enqueue_scripts and dequeues every script/style whose
 * handle starts with "advanced-ads" / "advanced_ads" / "advads" when the
 * current request isn't an eligible page. jQuery and jQuery Migrate then drop
 * out too, unless something else on the page depends on them.
 *
 * Does not stop the plugin from rendering ads, it only withholds its assets,
 * so on an ineligible page any ad that did render would lose its JS features
 * (cache-busting, click tracking). Keep the eligibility rule in step with
 * wherever ads are actually placed.
 *
 * Configure:
 *   - Eligible post types:  filter `momentive_advanced_ads_post_types` (default ['post']).
 *   - Optional category limit: filter `momentive_advanced_ads_category_slugs`
 *     (default [] = every post of an eligible type loads the assets). Set to
 *     ['volunteer-management'] to load them only on posts in that category.
 *   - Extra handles that don't match the prefixes: `momentive_advanced_ads_extra_handles`.
 *
 * If ads stop working after a change here, check the handle names under
 * Plugins > Advanced Ads against the prefix list below.
 */

function momentive_advanced_ads_assets_needed(): bool {
	if ( is_admin() ) {
		return true; // never interfere with wp-admin / the editor
	}

	$post_types = (array) apply_filters( 'momentive_advanced_ads_post_types', [ 'post' ] );
	if ( ! is_singular( $post_types ) ) {
		return false;
	}

	$categories = (array) apply_filters( 'momentive_advanced_ads_category_slugs', [] );
	if ( empty( $categories ) ) {
		return true;
	}

	return has_category( $categories, get_queried_object_id() );
}

function momentive_advanced_ads_dequeue_assets(): void {
	if ( momentive_advanced_ads_assets_needed() ) {
		return;
	}

	$prefixes = [ 'advanced-ads', 'advanced_ads', 'advads' ];
	$extra    = (array) apply_filters( 'momentive_advanced_ads_extra_handles', [] );

	foreach ( [ wp_scripts(), wp_styles() ] as $registry ) {
		foreach ( array_keys( $registry->registered ) as $handle ) {
			$match = in_array( $handle, $extra, true );
			foreach ( $prefixes as $prefix ) {
				if ( str_starts_with( $handle, $prefix ) ) {
					$match = true;
					break;
				}
			}
			if ( $match ) {
				$registry->dequeue( $handle );
			}
		}
	}
}

// Late enough to run after the plugin's own enqueue; the second hook catches
// anything it adds at print time.
add_action( 'wp_enqueue_scripts', 'momentive_advanced_ads_dequeue_assets', 100 );
add_action( 'wp_print_scripts', 'momentive_advanced_ads_dequeue_assets', 1 );

/**
 * Remove Advanced Ads' dated promotional banner from the admin.
 *
 * The plugin (AdvancedAds\Admin\Promotion_Banner, views/admin/promotion-banner.php)
 * prints a campaign banner on the WP Dashboard and Advanced Ads screens inside a
 * date window. It registers `[ $this, 'render' ]` / `[ $this, 'enqueue' ]` on
 * `in_admin_header` and `admin_enqueue_scripts` as an object instance, so a plain
 * remove_action() can't name it. This walks the hook's callbacks and removes any
 * whose object is that class. Matching by class (not by campaign dates) means
 * future promos built on the same class are removed too.
 *
 * Runs on admin_init: after the plugin has registered its hooks, before either
 * hook fires. If a plugin update renames the class, the banner returns; look for
 * the new one with: grep -rn "in_admin_header" wp-content/plugins/advanced-ads
 */
function momentive_remove_advanced_ads_promo_banner(): void {
	$class = 'AdvancedAds\\Admin\\Promotion_Banner';
	if ( ! class_exists( $class ) ) {
		return;
	}

	foreach ( [ 'in_admin_header', 'admin_enqueue_scripts' ] as $hook_name ) {
		global $wp_filter;
		if ( empty( $wp_filter[ $hook_name ] ) ) {
			continue;
		}
		foreach ( $wp_filter[ $hook_name ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$fn = $callback['function'] ?? null;
				if ( is_array( $fn ) && isset( $fn[0] ) && $fn[0] instanceof $class ) {
					remove_action( $hook_name, $fn, $priority );
				}
			}
		}
	}
}
add_action( 'admin_init', 'momentive_remove_advanced_ads_promo_banner' );
