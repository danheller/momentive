<?php
/**
 * Last Modified Date editor controls.
 *
 * Adds a "Last Modified Date" panel in the block-editor sidebar.
 *
 * Default behaviour: the modified date is LOCKED — it will not auto-update on
 * save. This is the SEO-preferred state (minor edits don't push a fresh
 * "last modified" signal to search engines).
 *
 * Editors can toggle "Update on this save" to update the date — either to the
 * current time or to a specific date/time they choose. The toggle is
 * one-time: it resets to OFF automatically after each save.
 *
 * Implementation notes
 * --------------------
 * WordPress's block editor saves posts via the REST API. The save sequence is:
 *   1. wp_update_post()          — sets post_modified to "now"
 *   2. update_additional_fields  — saves REST-registered post meta
 *   3. rest_after_insert_{type}  — our hook, fires after meta is in the DB
 *
 * We capture the pre-save modified date in `pre_post_update` (step 0), then
 * use it in step 3 to either restore the locked date or write the custom one.
 * A direct $wpdb->update() is used because wp_update_post() would just set
 * modified to "now" again.
 */

class Momentive_Last_Modified_Editor {

	/** Keyed by post ID; stores the modified date captured before each save. */
	private static array $pre_save = [];

	public static function init(): void {
		// Late init so all CPTs are registered first.
		add_action( 'init', [ self::class, 'late_init' ], 99 );

		// Capture the existing modified date before WordPress overwrites it.
		add_action( 'pre_post_update', [ self::class, 'capture_pre_save' ], 5, 2 );

		// Enqueue the sidebar panel JS in the block editor.
		add_action( 'enqueue_block_editor_assets', [ self::class, 'enqueue_editor_assets' ] );
	}

	// -------------------------------------------------------------------------
	// Initialisation (runs late on init, after CPTs are registered)
	// -------------------------------------------------------------------------

	public static function late_init(): void {
		self::register_meta();
		self::hook_rest_after_insert();
	}

	/**
	 * Register the two one-time flag meta fields for REST API access.
	 * These are written by the block editor JS and read (then deleted) by PHP.
	 */
	public static function register_meta(): void {
		$types = get_post_types( [ 'show_in_rest' => true ], 'names' );
		foreach ( $types as $type ) {
			register_post_meta( $type, '_momentive_update_modified', [
				'show_in_rest'      => true,
				'single'            => true,
				'type'              => 'boolean',
				'default'           => false,
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
			] );
			register_post_meta( $type, '_momentive_custom_modified', [
				'show_in_rest'      => true,
				'single'            => true,
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
			] );
		}
	}

	/**
	 * Register rest_after_insert_{type} for every REST-enabled post type.
	 * This fires after both post data AND meta have been saved.
	 */
	public static function hook_rest_after_insert(): void {
		$types = get_post_types( [ 'show_in_rest' => true ], 'names' );
		foreach ( $types as $type ) {
			add_action(
				"rest_after_insert_{$type}",
				[ self::class, 'apply_after_rest_insert' ],
				10,
				3
			);
		}
	}

	// -------------------------------------------------------------------------
	// Save hooks
	// -------------------------------------------------------------------------

	/**
	 * Fired at the very start of wp_insert_post() for updates.
	 * We read the current modified date here before WP overwrites it.
	 */
	public static function capture_pre_save( int $post_id, array $data ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		$existing = get_post_field( 'post_modified', $post_id );
		if ( $existing && '0000-00-00 00:00:00' !== $existing ) {
			self::$pre_save[ $post_id ] = [
				'local' => $existing,
				'gmt'   => get_post_field( 'post_modified_gmt', $post_id ),
			];
		}
	}

	/**
	 * Fired after the REST API has saved both the post and its meta.
	 * Applies the lock (restore pre-save date) or the custom date override,
	 * then clears the one-time flags.
	 */
	public static function apply_after_rest_insert(
		WP_Post $post,
		WP_REST_Request $request,
		bool $creating
	): void {
		if ( $creating ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$post_id         = $post->ID;
		$update_modified = (bool) get_post_meta( $post_id, '_momentive_update_modified', true );
		$custom_modified = (string) get_post_meta( $post_id, '_momentive_custom_modified', true );

		self::write_modified( $post_id, $update_modified, $custom_modified );
	}

	/**
	 * Core logic: lock the date or apply the override, then clean up.
	 */
	private static function write_modified(
		int $post_id,
		bool $update_modified,
		string $custom_modified
	): void {
		global $wpdb;

		if ( $update_modified ) {
			// Editor requested an update.
			if ( $custom_modified ) {
				// Write the editor-chosen specific date.
				$ts = strtotime( $custom_modified );
				if ( $ts ) {
					$local = gmdate( 'Y-m-d H:i:s', $ts );
					$gmt   = get_gmt_from_date( $local );
					$wpdb->update(
						$wpdb->posts,
						[
							'post_modified'     => $local,
							'post_modified_gmt' => $gmt,
						],
						[ 'ID' => $post_id ]
					);
					clean_post_cache( $post_id );
				}
			}
			// If no custom date, WP already set modified to "now" — correct.

		} elseif ( isset( self::$pre_save[ $post_id ] ) ) {
			// Lock: restore the pre-save modified date.
			$wpdb->update(
				$wpdb->posts,
				[
					'post_modified'     => self::$pre_save[ $post_id ]['local'],
					'post_modified_gmt' => self::$pre_save[ $post_id ]['gmt'],
				],
				[ 'ID' => $post_id ]
			);
			clean_post_cache( $post_id );
		}

		// Clear one-time flags and static store.
		delete_post_meta( $post_id, '_momentive_update_modified' );
		delete_post_meta( $post_id, '_momentive_custom_modified' );
		unset( self::$pre_save[ $post_id ] );
	}

	// -------------------------------------------------------------------------
	// Editor assets
	// -------------------------------------------------------------------------

	public static function enqueue_editor_assets(): void {
		$file = get_template_directory() . '/assets/js/last-modified-editor.js';
		if ( ! file_exists( $file ) ) {
			return;
		}

		wp_enqueue_script(
			'momentive-last-modified-editor',
			get_template_directory_uri() . '/assets/js/last-modified-editor.js',
			[
				'wp-plugins',
				'wp-edit-post',
				'wp-element',
				'wp-components',
				'wp-data',
				'wp-i18n',
			],
			filemtime( $file ),
			true
		);

		// Push the panel to the top of the Document sidebar by applying a
		// negative flex order.  The sidebar panels live in a flex column, and
		// PluginDocumentSettingPanel forwards className to the panel's root node.
		wp_add_inline_style(
			'wp-edit-post',
			'.momentive-last-modified-panel { order: -1; }
			.momentive-last-modified-panel .components-panel__icon { order: -1; margin-right: .5rem; }'
		);
	}
}

Momentive_Last_Modified_Editor::init();
