<?php

/**
 * Custom Post Type: People
 *
 * Unified profile type for leadership, blog authors, and webinar presenters.
 * Differentiated by the non-exclusive 'person_role' taxonomy. A profile may
 * optionally be linked to a WP user (see linked_user field) for self-publishing.
 */

function momentive_people_setup() {
	$labels = array(
		'name'               => _x( 'People', 'Post type general name', 'momentive' ),
		'singular_name'      => _x( 'Person', 'Post type singular name', 'momentive' ),
		'menu_name'          => _x( 'People', 'Admin Menu text', 'momentive' ),
		'name_admin_bar'     => _x( 'Person', 'Add New on Toolbar', 'momentive' ),
		'add_new'            => __( 'Add Person', 'momentive' ),
		'add_new_item'       => __( 'Add a Person', 'momentive' ),
		'new_item'           => __( 'New Person', 'momentive' ),
		'edit_item'          => __( 'Edit Person', 'momentive' ),
		'view_item'          => __( 'View Person', 'momentive' ),
		'all_items'          => __( 'All People', 'momentive' ),
		'search_items'       => __( 'Search People', 'momentive' ),
		'parent_item_colon'  => __( 'Parent Person:', 'momentive' ),
		'not_found'          => __( 'No people found.', 'momentive' ),
		'not_found_in_trash' => __( 'No people found in Trash.', 'momentive' ),
	);
	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'hierarchical'       => false,
		'menu_icon'          => 'dashicons-groups',
		'menu_position'      => 50,
		'show_in_rest'       => true,
		'taxonomies'         => array( 'person_role' ),
		'supports'           => array(
			'title',
			'editor',
			'excerpt',
			'thumbnail',
			'revisions',
			'page-attributes', // enables Template selector in editor sidebar
		),
		// URL structure
		'rewrite'            => array(
			'slug'       => 'people',
			'with_front' => false,
		),

		// Admin + visibility
		'has_archive'        => false,
		'show_in_nav_menus'  => true,
		'publicly_queryable' => true,
		'capability_type'    => 'post',
		'template'           => array(),
		'template_lock'      => false,
	);
	register_post_type( 'people', $args );
}
add_action( 'init', 'momentive_people_setup' );


/**
 * Taxonomy: Person Role
 *
 * Non-exclusive classification (leader / author / presenter). A single person
 * may hold several roles, so templates must not assume one term per person.
 */
function momentive_person_role_setup() {
	$labels = array(
		'name'              => _x( 'Roles', 'taxonomy general name', 'momentive' ),
		'singular_name'     => _x( 'Role', 'taxonomy singular name', 'momentive' ),
		'menu_name'         => __( 'Roles', 'momentive' ),
		'all_items'         => __( 'All Roles', 'momentive' ),
		'edit_item'         => __( 'Edit Role', 'momentive' ),
		'view_item'         => __( 'View Role', 'momentive' ),
		'update_item'       => __( 'Update Role', 'momentive' ),
		'add_new_item'      => __( 'Add New Role', 'momentive' ),
		'new_item_name'     => __( 'New Role Name', 'momentive' ),
		'search_items'      => __( 'Search Roles', 'momentive' ),
		'not_found'         => __( 'No roles found.', 'momentive' ),
	);
	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'hierarchical'       => false, // tag-like, as you intended
		'show_in_rest'       => true,
		'show_admin_column'  => true,  // surfaces role in the People list table
		'show_in_nav_menus'  => true,
		'rewrite'            => array(
			'slug'       => 'role',
			'with_front' => false,
		),
	);
	register_taxonomy( 'person_role', array( 'people' ), $args );
}
add_action( 'init', 'momentive_person_role_setup' );


/**
 * Seed the fixed Person Role vocabulary and lock it.
 *
 * The role taxonomy is a closed set (leader / author / presenter). We insert
 * the canonical terms once and remove the UI for adding or deleting terms so
 * editors can only assign existing roles, never invent new ones.
 */
function momentive_seed_person_roles() {
	$roles = array(
		'leader'    => 'Leader',
		'author'    => 'Author',
		'presenter' => 'Presenter',
	);

	foreach ( $roles as $slug => $name ) {
		if ( ! term_exists( $slug, 'person_role' ) ) {
			wp_insert_term( $name, 'person_role', array( 'slug' => $slug ) );
		}
	}
}
add_action( 'init', 'momentive_seed_person_roles', 20 ); // after taxonomy registration



/**
 * Backstop: when a post is saved with an empty byline, default post_author_ref
 * to the current user's linked People profile (read from their user meta).
 *
 * Seeds only when empty, so it never overrides a byline set deliberately. This
 * is the save-time safety net; the load_value filter below is what makes the
 * default visible in the editor.
 */
add_action( 'acf/save_post', function ( $post_id ) {
	if ( get_post_type( $post_id ) !== 'post' ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	// Only seed when the byline is currently empty.
	$existing = get_field( 'post_author_ref', $post_id );
	if ( ! empty( $existing ) ) {
		return;
	}

	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return; // WP-CLI / import context — nothing to seed from.
	}

	$person_id = msw_resolve_linked_person( $user_id );
	if ( $person_id ) {
		update_field( 'post_author_ref', array( $person_id ), $post_id );
	}
}, 20 );

/**
 * Add a "Linked Accounts" column to the People list table, showing every WP
 * user whose linked_person points at this profile. For a shared byline like
 * "Momentive Software" this lists all the developer accounts that post as it.
 */
add_filter( 'manage_people_posts_columns', function ( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['linked_accounts'] = __( 'Linked Accounts', 'momentive' );
		}
	}
	if ( ! isset( $new['linked_accounts'] ) ) {
		$new['linked_accounts'] = __( 'Linked Accounts', 'momentive' );
	}
	return $new;
} );

add_action( 'manage_people_posts_custom_column', function ( $column, $post_id ) {
	if ( 'linked_accounts' !== $column ) {
		return;
	}

	$users = get_users( array(
		'meta_key'   => 'linked_person',
		'meta_value' => $post_id,
		'fields'     => array( 'ID', 'display_name', 'user_login' ),
	) );

	if ( empty( $users ) ) {
		echo '<span aria-hidden="true">—</span><span class="screen-reader-text">' .
			esc_html__( 'No linked accounts', 'momentive' ) . '</span>';
		return;
	}

	$links = array();
	foreach ( $users as $u ) {
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( get_edit_user_link( $u->ID ) ),
			esc_html( $u->display_name )
		);
	}
	echo wp_kses_post( implode( ', ', $links ) );
}, 10, 2 );

/**
 * Add a "Linked Person" column to the Users list table, showing the People
 * profile this user posts as (their byline identity). Multiple users may share
 * one person (e.g. several developers posting as "Momentive Software").
 */
add_filter( 'manage_users_columns', function ( $columns ) {
	$columns['linked_person'] = __( 'Linked Person', 'momentive' );
	return $columns;
} );

add_filter( 'manage_users_custom_column', function ( $output, $column, $user_id ) {
	if ( 'linked_person' !== $column ) {
		return $output;
	}

	$person_id = msw_resolve_linked_person( $user_id );

	if ( ! $person_id ) {
		return '<span aria-hidden="true">—</span><span class="screen-reader-text">' .
			esc_html__( 'No linked person', 'momentive' ) . '</span>';
	}

	// Flag a stale link: the stored person no longer exists or isn't a person.
	if ( get_post_type( $person_id ) !== 'people' ) {
		return sprintf(
			'<span style="color:#b32d2e;">%s</span>',
			esc_html( sprintf( __( '⚠ Missing person (#%d)', 'momentive' ), $person_id ) )
		);
	}

	return sprintf(
		'<a href="%s">%s</a>',
		esc_url( get_edit_post_link( $person_id ) ),
		esc_html( get_the_title( $person_id ) )
	);
}, 10, 3 );

/**
 * Prefill post_author_ref with the current user's linked People profile when
 * they open a NEW post, so the byline default is visible in the editor rather
 * than only applied silently on save.
 *
 * Only fires when there is no saved value yet (new post / never set). Existing
 * posts return their stored value unchanged, so this never overrides a byline
 * a developer set deliberately.
 */
add_filter( 'acf/load_value/name=post_author_ref', function ( $value, $post_id, $field ) {
	if ( ! is_admin() ) {
		return $value;
	}
	if ( ! empty( $value ) ) {
		return $value;
	}
	if ( ! is_numeric( $post_id ) ) {
		return $value;
	}
	// Only default on genuinely new posts (auto-draft).
	if ( 'auto-draft' !== get_post_status( $post_id ) ) {
		return $value;
	}
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return $value;
	}
	$person_id = msw_resolve_linked_person( $user_id );
	if ( $person_id ) {
		return array( $person_id );
	}
	return $value;
}, 10, 3 );

/**
 * Resolve a linked_person field value to a plain post ID, regardless of whether
 * the field returns an ID, a WP_Post object, or an array (post-object multiple).
 */
function msw_resolve_linked_person( $user_id ) {
	$raw = get_field( 'linked_person', 'user_' . (int) $user_id );

	if ( empty( $raw ) ) {
		return 0;
	}
	if ( is_object( $raw ) ) {
		return (int) $raw->ID;          // post-object, return format = object
	}
	if ( is_array( $raw ) ) {
		$first = reset( $raw );
		return is_object( $first ) ? (int) $first->ID : (int) $first; // multiple
	}
	return (int) $raw;                   // already an ID
}

/**
 * Add a "Filter by role" dropdown above the People list table.
 */
add_action( 'restrict_manage_posts', function ( $post_type ) {
	if ( 'people' !== $post_type ) {
		return;
	}

	$tax   = 'person_role';
	$terms = get_terms( array(
		'taxonomy'   => $tax,
		'hide_empty' => false,
	) );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return;
	}

	$current = isset( $_GET[ $tax ] ) ? sanitize_text_field( wp_unslash( $_GET[ $tax ] ) ) : '';

	printf( '<select name="%s" id="%s">', esc_attr( $tax ), esc_attr( $tax ) );
	printf( '<option value="">%s</option>', esc_html__( 'All roles', 'momentive' ) );
	foreach ( $terms as $term ) {
		printf(
			'<option value="%s"%s>%s</option>',
			esc_attr( $term->slug ),
			selected( $current, $term->slug, false ),
			esc_html( $term->name )
		);
	}
	echo '</select>';
} );

/**
 * "Meet other presenters" Query Loop.
 *
 * Apply class "other-presenters-loop" to a Query Loop block to show published
 * People posts with the presenter role, excluding the current person.
 * Counterpart to "other-writers-loop" for presenter-role profiles.
 */
add_filter( 'query_loop_block_query_vars', function ( array $query, WP_Block $block ): array {
	$class = $block->parsed_block['attrs']['className'] ?? '';
	if ( ! str_contains( $class, 'other-presenters-loop' ) ) {
		return $query;
	}

	$query['post_type'] = 'people';
	$query['orderby']   = 'rand';
	$query['tax_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		'relation' => 'AND',
		[
			'taxonomy' => 'person_role',
			'field'    => 'slug',
			'terms'    => 'presenter',
		],
		[
			'taxonomy' => 'person_role',
			'field'    => 'slug',
			'terms'    => 'organization',
			'operator' => 'NOT IN',
		],
	];

	$person_id = get_queried_object_id();
	if ( $person_id ) {
		$query['post__not_in'] = [ $person_id ];
	}

	return $query;
}, 10, 2 );


/**
 * "Posts by this author" Query Loop.
 *
 * Apply class "author-posts-loop" to a Query Loop block to restrict it to
 * published posts where post_author_ref equals the current queried person.
 * Only fires for people who have the 'author' person_role term — returns
 * nothing for pure presenters/leaders so the no-results block is a safe
 * fallback even if the block is accidentally included on the wrong profile.
 */
add_filter( 'query_loop_block_query_vars', function ( array $query, WP_Block $block ): array {
	$class = $block->parsed_block['attrs']['className'] ?? '';
	if ( ! str_contains( $class, 'author-posts-loop' ) ) {
		return $query;
	}

	$person_id = get_queried_object_id();
	if ( ! $person_id || ! has_term( 'author', 'person_role', $person_id ) ) {
		$query['post__in'] = [ 0 ]; // returns nothing cleanly
		return $query;
	}

	$query['post_type']  = [ 'post', 'press-article' ];
	$query['meta_query'] = [ [ 'key' => 'post_author_ref', 'value' => $person_id ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	return $query;
}, 10, 2 );


/**
 * "Presentations" Query Loop.
 *
 * Apply class "presenter-webinars-loop" to a Query Loop block to show webinars
 * where the current person appears in the 'presenters' ACF field. Only fires
 * for people with the 'presenter' person_role term.
 *
 * ACF stores a multi-value post_object field as a serialized PHP array of
 * integer IDs (e.g. a:2:{i:0;i:123;i:1;i:456;}). A REGEXP match on the
 * literal pattern i:{id}[;] safely finds the person ID inside that string
 * without false-positives from IDs that are numeric substrings of one another.
 */
add_filter( 'query_loop_block_query_vars', function ( array $query, WP_Block $block ): array {
	$class = $block->parsed_block['attrs']['className'] ?? '';
	if ( ! str_contains( $class, 'presenter-webinars-loop' ) ) {
		return $query;
	}

	$person_id = (int) get_queried_object_id();
	if ( ! $person_id || ! has_term( 'presenter', 'person_role', $person_id ) ) {
		$query['post__in'] = [ 0 ];
		return $query;
	}

	global $wpdb;
	// ACF stores the multi-value post_object field as a JSON-encoded array of
	// quoted string IDs: ["10548","12580"]. Matching on "10548" (with both
	// surrounding quotes) is safe — it won't false-positive against "105481"
	// since the closing quote anchors the match.
	$ids = $wpdb->get_col( $wpdb->prepare(
		"SELECT post_id FROM {$wpdb->postmeta}
		 WHERE meta_key = 'presenters'
		 AND meta_value LIKE %s",
		'%' . $wpdb->esc_like( '"' . $person_id . '"' ) . '%'
	) );

	$query['post_type'] = 'webinar';
	$query['post__in']  = $ids ?: [ 0 ];
	$query['orderby']   = 'date';
	$query['order']     = 'DESC';

	return $query;
}, 10, 2 );


/**
 * "Meet other writers" Query Loop.
 *
 * Apply class "other-writers-loop" to a Query Loop block to show published
 * People posts with the author role, excluding the current person.
 * Used on the single-people template to surface other contributors.
 */
add_filter( 'query_loop_block_query_vars', function ( array $query, WP_Block $block ): array {
	$class = $block->parsed_block['attrs']['className'] ?? '';
	if ( ! str_contains( $class, 'other-writers-loop' ) ) {
		return $query;
	}

	$query['post_type'] = 'people';
	$query['orderby']   = 'rand';
	$query['tax_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		'relation' => 'AND',
		[
			'taxonomy' => 'person_role',
			'field'    => 'slug',
			'terms'    => 'author',
		],
		[
			'taxonomy' => 'person_role',
			'field'    => 'slug',
			'terms'    => 'organization',
			'operator' => 'NOT IN',
		],
	];

	$person_id = get_queried_object_id();
	if ( $person_id ) {
		$query['post__not_in'] = [ $person_id ];
	}

	return $query;
}, 10, 2 );


/**
 * Block Bindings: momentive/person-section-heading
 *
 * Generates a heading like "Webinars by Tirrah Switzer" from the queried
 * person's post title. Use in a heading block with a "prefix" source arg:
 *
 *   <!-- wp:heading {"metadata":{"bindings":{"content":{"source":"momentive/person-section-heading","args":{"prefix":"Webinars by"}}}}} -->
 *   <h2 class="wp-block-heading">Webinars by Tirrah Switzer</h2>
 *   <!-- /wp:heading -->
 *
 * The static inner HTML acts as the editor display / fallback; the binding
 * replaces it on the front end.
 */
add_action( 'init', function (): void {
	if ( ! function_exists( 'register_block_bindings_source' ) ) {
		return; // WP < 6.5 — degrade gracefully to static text
	}

	register_block_bindings_source( 'momentive/person-section-heading', [
		'label'              => __( 'Person Section Heading', 'momentive' ),
		'get_value_callback' => function ( array $source_args ): string {
			$name   = get_the_title( get_queried_object_id() );
			$prefix = trim( $source_args['prefix'] ?? '' );
			return $prefix ? "$prefix $name" : $name;
		},
		'uses_context' => [],
	] );
} );


/**
 * Register "Author Profile (Full Layout)" as a selectable page template for
 * the people CPT. Editors choose it from the Template dropdown in the editor
 * sidebar; it uses templates/single-people-author.html, which renders only
 * header + post-content + footer so the post_content owns the full layout.
 */
add_filter( 'theme_people_templates', function ( array $templates ): array {
	$templates['single-people-author'] = __( 'Author Profile (Full Layout)', 'momentive' );
	return $templates;
} );


/**
 * Lightbox bio HTML for a person (used by the Person block and the Post Byline).
 *
 * People with a full-layout profile page have a post_content that IS that page
 * layout (hero, Query Loops…), which can't live in a modal — they use the
 * optional `simple_profile` field instead. Everyone else uses post_content.
 * The `did_you_know` field is appended as the tinted "Did you know?" box.
 * Returns '' when there is nothing to show.
 */
function momentive_person_profile_html( int $person_id ): string {
	$simple_profile = trim( (string) get_field( 'simple_profile', $person_id ) );
	$raw_content    = (string) get_post_field( 'post_content', $person_id );

	if ( '' !== $simple_profile ) {
		$html = $simple_profile;
	} elseif ( false !== strpos( $raw_content, 'person-hero' ) ) {
		$html = ''; // full-layout page with no simple profile: never dump the layout into the modal.
	} else {
		// Ignore the lone empty paragraph block the editor adds to a blank post.
		$has_content = '' !== trim( wp_strip_all_tags( momentive_strip_block_comments( $raw_content ) ) );
		$html        = $has_content ? apply_filters( 'the_content', $raw_content ) : '';
	}

	$did_you_know = trim( (string) get_field( 'did_you_know', $person_id ) );
	if ( '' !== $did_you_know ) {
		$html .= '<div class="wp-block-group round has-superlight-accent-background-color has-background has-global-padding is-layout-constrained wp-block-group-is-layout-constrained" style="padding:var(--wp--preset--spacing--x-small);">'
			. '<span class="svg-icon shape-none bg-none is-color-secondary bx-bulb-icon inline-block"><svg aria-hidden="true" focusable="false"><use href="#icon-bx-bulb"></use></svg></span><p class="has-medium-font-size"><strong>' . esc_html__( 'Did you know?', 'momentive' ) . '</strong></p>'
			. wp_kses_post( wpautop( $did_you_know ) )
			. '</div>';
	}

	return $html;
}

/** Strip block comments so "is there real text?" checks ignore markup scaffolding. */
function momentive_strip_block_comments( string $content ): string {
	return preg_replace( '/<!--.*?-->/s', '', $content );
}

/**
 * How a person should be linked from a byline.
 *
 * 'page'     — published and using the "Author Profile (Full Layout)" template:
 *              link to the profile itself.
 * 'lightbox' — published, has a bio (or "Did you know?") but no full profile:
 *              open the Person-block lightbox.
 * 'none'     — no content: show the name unlinked.
 */
function momentive_person_link_mode( int $person_id ): string {
	if ( 'people' !== get_post_type( $person_id ) || 'publish' !== get_post_status( $person_id ) ) {
		return 'none';
	}
	if ( 'single-people-author' === get_page_template_slug( $person_id ) ) {
		return 'page';
	}
	return '' !== momentive_person_profile_html( $person_id ) ? 'lightbox' : 'none';
}

/**
 * Lightbox <dialog> markup (hidden until view.js opens it).
 * Shared by the Person block and the Post Byline; styled by person.css.
 */
function momentive_person_dialog_html( int $person_id, string $dom_id, string $profile_html = '' ): string {
	$name              = get_the_title( $person_id );
	$position          = (string) get_field( 'job_position', $person_id );
	$organization      = (string) get_field( 'organization', $person_id );
	$show_organization = (bool) get_field( 'show_organization' ); // block-level field; false outside the Person block
	$position_display  = $position . ( ( $show_organization && $organization ) ? ', ' . $organization : '' );
	$linkedin          = (string) get_field( 'linkedin_url', $person_id );
	if ( '' === $profile_html ) {
		$profile_html = momentive_person_profile_html( $person_id );
	}

	ob_start();
	printf(
		'<dialog class="momentive-person__dialog" id="%s-dialog" aria-label="%s">',
		esc_attr( $dom_id ),
		esc_attr( $name )
	);
	echo '<div class="momentive-person__dialog-inner">';
	printf(
		'<button type="button" class="momentive-person__close" aria-label="%s">&times;</button>',
		esc_attr__( 'Close profile', 'momentive' )
	);
	echo '<div class="momentive-person__profile">';
	echo '<div class="momentive-person__profile-photo">'
		. get_the_post_thumbnail( $person_id, 'large', [ 'alt' => esc_attr( $name ) ] )
		. '</div>';
	echo '<div class="momentive-person__profile-body">';
	echo '<h2 class="momentive-person__profile-name">' . esc_html( $name ) . '</h2>';
	if ( $position_display ) {
		echo '<p class="momentive-person__profile-position">' . esc_html( $position_display ) . '</p>';
	}
	if ( $linkedin ) {
		printf(
			'<a class="momentive-person__linkedin" href="%s" target="_blank" rel="noopener noreferrer" aria-label="%s">%s</a>',
			esc_url( $linkedin ),
			esc_attr( sprintf( /* translators: %s: person name */ __( '%s on LinkedIn', 'momentive' ), $name ) ),
			momentive_render_icon( 'linkedin', 'class="momentive-person__linkedin-icon"' )
		);
	}
	echo '<div class="momentive-person__profile-content">' . $profile_html . '</div>';
	echo '</div></div></div></dialog>';
	return ob_get_clean();
}


/**
 * Apply the role filter to the People query.
 */
add_filter( 'parse_query', function ( $query ) {
	global $pagenow;

	if ( ! is_admin() || 'edit.php' !== $pagenow ) {
		return $query;
	}
	if ( empty( $query->query_vars['post_type'] ) || 'people' !== $query->query_vars['post_type'] ) {
		return $query;
	}

	$tax = 'person_role';
	if ( ! empty( $_GET[ $tax ] ) ) {
		$slug = sanitize_text_field( wp_unslash( $_GET[ $tax ] ) );
		$query->query_vars['tax_query'] = array(
			array(
				'taxonomy' => $tax,
				'field'    => 'slug',
				'terms'    => $slug,
			),
		);
	}

	return $query;
} );
