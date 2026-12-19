<?php
/**
 * Last Modified Date editor controls.
 *
 * Adds a "Last Modified Date" panel to the block-editor sidebar.
 *
 * Default: the modified date is LOCKED — saving from the editor does not change it
 * (SEO-friendly: minor edits don't signal a fresh "last modified"). In the panel an
 * editor can, for ONE save, either set it to "now" or pick any specific date/time
 * (including earlier ones). The choice is never persisted: the next save re-locks.
 *
 * How it works
 * ------------
 * - `rest_request_before_callbacks` spots every REST update of a single post
 *   (PUT/POST/PATCH /wp/v2/{type}/{id}), reads the transient panel flags from the request
 *   (absent unless the panel was touched), and stashes them. This is route-based rather
 *   than per-post-type so it covers every post type regardless of when it was registered.
 * - `wp_insert_post_data` then sets post_modified to the chosen date, or restores the
 *   stored one (lock). It also covers the block editor's follow-up meta-box save
 *   (POST post.php?meta-box-loader=1, sent whenever ACF meta boxes exist).
 * - A `shutdown` safety net re-checks the DB row and restores the intended value if some
 *   later wp_update_post() call in the same request bumped it.
 * - The transient meta is deleted after the REST request.
 */

class Momentive_Last_Modified_Editor {

	/** post_id => [ 'update' => bool, 'custom' => string ] for the REST save in flight. */
	private static array $pending = [];

	/** post_id => [ 'local' => string, 'gmt' => string ] the value this request intends to leave in the DB. */
	private static array $intended = [];

	public static function init(): void {
		add_action( 'init', [ self::class, 'register_meta' ] );
		add_filter( 'rest_request_before_callbacks', [ self::class, 'stash_request' ], 10, 3 );
		add_filter( 'rest_request_after_callbacks', [ self::class, 'cleanup' ], 10, 3 );
		add_filter( 'wp_insert_post_data', [ self::class, 'filter_post_data' ], 99, 4 );
		add_action( 'shutdown', [ self::class, 'enforce_at_shutdown' ], 0 );
		add_action( 'enqueue_block_editor_assets', [ self::class, 'enqueue_editor_assets' ] );
	}

	/** One-shot flags the panel sends with a save. Empty post type = every post type. */
	public static function register_meta(): void {
		register_post_meta( '', '_momentive_update_modified', [
			'show_in_rest'  => true,
			'single'        => true,
			'type'          => 'boolean',
			'default'       => false,
			'auth_callback' => fn() => current_user_can( 'edit_posts' ),
		] );
		register_post_meta( '', '_momentive_custom_modified', [
			'show_in_rest'      => true,
			'single'            => true,
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
		] );
	}

	/** Is this REST request an update of a single existing post? Returns the post ID or 0. */
	private static function updated_post_id( WP_REST_Request $request ): int {
		if ( ! in_array( $request->get_method(), [ 'PUT', 'POST', 'PATCH' ], true ) ) {
			return 0;
		}
		if ( ! preg_match( '#^/wp/v2/[^/]+/(\d+)$#', $request->get_route(), $m ) ) {
			return 0;
		}
		$post = get_post( (int) $m[1] );
		if ( ! $post || in_array( $post->post_type, [ 'attachment', 'revision' ], true ) ) {
			return 0;
		}
		return (int) $post->ID;
	}

	/** Read the transient flags from the REST request before the post is written. */
	public static function stash_request( $response, $handler, WP_REST_Request $request ) {
		$post_id = self::updated_post_id( $request );
		if ( $post_id ) {
			// The editor only sends `meta` when the panel was touched, so a plain save has no
			// flags — and must still be locked.
			$meta = $request->get_param( 'meta' );
			$meta = is_array( $meta ) ? $meta : [];
			self::$pending[ $post_id ] = [
				'update' => ! empty( $meta['_momentive_update_modified'] ),
				'custom' => (string) ( $meta['_momentive_custom_modified'] ?? '' ),
			];
		}
		return $response;
	}

	/** The flags are one-shot: drop them once the REST request has finished. */
	public static function cleanup( $response, $handler, WP_REST_Request $request ) {
		$post_id = self::updated_post_id( $request );
		if ( $post_id ) {
			delete_post_meta( $post_id, '_momentive_update_modified' );
			delete_post_meta( $post_id, '_momentive_custom_modified' );
			unset( self::$pending[ $post_id ] );
		}
		return $response;
	}

	/** Set or lock post_modified as the post row is written. */
	public static function filter_post_data( array $data, array $postarr, array $unsanitized = [], bool $update = false ): array {
		$post_id = (int) ( $postarr['ID'] ?? 0 );

		// Autosave revisions inherit the parent's (locked) modified date. Otherwise they get "now",
		// always look newer than the locked post, and the editor shows its "more recent autosave" notice.
		if ( 'revision' === ( $data['post_type'] ?? '' ) && preg_match( '/-autosave-v\d+$/', (string) ( $data['post_name'] ?? '' ) ) ) {
			$parent_id = (int) ( $data['post_parent'] ?? 0 );
			$parent    = $parent_id ? get_post( $parent_id ) : null;
			if ( $parent && $parent->post_modified && '0000-00-00 00:00:00' !== $parent->post_modified ) {
				$data['post_modified']     = $parent->post_modified;
				$data['post_modified_gmt'] = $parent->post_modified_gmt;
			}
			return $data;
		}

		if ( ! $post_id ) {
			return $data;
		}
		if ( in_array( $data['post_type'] ?? '', [ 'revision', 'auto-draft' ], true ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return $data;
		}

		$is_rest_save = isset( self::$pending[ $post_id ] );
		// The block editor's follow-up meta-box save (post.php?meta-box-loader=1) or a classic editor save.
		$action          = $_POST['action'] ?? $_REQUEST['action'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification
		$is_metabox_save = is_admin() && ( 'editpost' === $action || isset( $_REQUEST['meta-box-loader'] ) ); // phpcs:ignore WordPress.Security.NonceVerification

		if ( ! $is_rest_save && ! $is_metabox_save ) {
			return $data; // Programmatic / WP-CLI / quick edit saves behave as normal.
		}

		$local = '';
		if ( $is_rest_save && self::$pending[ $post_id ]['update'] ) {
			$custom = self::$pending[ $post_id ]['custom'];
			$local  = $custom ? self::parse_local_date( $custom ) : current_time( 'mysql' );
		}

		if ( $local ) {
			$data['post_modified']     = $local;
			$data['post_modified_gmt'] = get_gmt_from_date( $local );
		} else {
			// Lock: keep whatever is stored.
			$existing = get_post_field( 'post_modified', $post_id, 'raw' );
			if ( $existing && '0000-00-00 00:00:00' !== $existing ) {
				$data['post_modified']     = $existing;
				$data['post_modified_gmt'] = get_post_field( 'post_modified_gmt', $post_id, 'raw' );
			}
		}

		self::$intended[ $post_id ] = [
			'local' => $data['post_modified'],
			'gmt'   => $data['post_modified_gmt'],
		];
		return $data;
	}

	/**
	 * Safety net: if anything later in this request bumped post_modified again, put it back.
	 */
	public static function enforce_at_shutdown(): void {
		global $wpdb;
		foreach ( self::$intended as $post_id => $want ) {
			$have = $wpdb->get_var( $wpdb->prepare( "SELECT post_modified FROM {$wpdb->posts} WHERE ID = %d", $post_id ) );
			if ( $have && $have !== $want['local'] ) {
				$wpdb->update(
					$wpdb->posts,
					[ 'post_modified' => $want['local'], 'post_modified_gmt' => $want['gmt'] ],
					[ 'ID' => $post_id ]
				);
				clean_post_cache( $post_id );
			}
		}
	}

	/** Parse a date string (site-local if it has no offset) into 'Y-m-d H:i:s' in the site timezone. */
	private static function parse_local_date( string $str ): string {
		try {
			$dt = new DateTime( $str, wp_timezone() );
			$dt->setTimezone( wp_timezone() );
			return $dt->format( 'Y-m-d H:i:s' );
		} catch ( Exception $e ) {
			return '';
		}
	}

	public static function enqueue_editor_assets(): void {
		$file = get_template_directory() . '/assets/js/last-modified-editor.js';
		if ( ! file_exists( $file ) ) {
			return;
		}
		wp_enqueue_script(
			'momentive-last-modified-editor',
			get_template_directory_uri() . '/assets/js/last-modified-editor.js',
			[ 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n' ],
			filemtime( $file ),
			true
		);

		// Keep the panel above "Layout tools", and put its icon before the title.
		wp_add_inline_style(
			'wp-edit-post',
			'.momentive-last-modified-panel { order: -1; }
			.momentive-last-modified-panel .components-panel__icon { order: -1; margin-right: .5rem; }'
		);
	}
}

Momentive_Last_Modified_Editor::init();
