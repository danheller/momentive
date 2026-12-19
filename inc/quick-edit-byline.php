<?php
/**
 * Quick Edit for the byline (`post_author_ref`) on Blog and Newsroom posts.
 *
 * `post_author_ref` is a single-value ACF Post Object (return format: ID)
 * pointing at a People profile with the `author` person_role. This is the
 * canonical byline; `post_author` is only provenance (see CLAUDE.md, "Byline
 * architecture").
 *
 * What this adds on the `post` and `press-article` list tables:
 *   1. Hooks onto the existing "Byline" column (`author_ref`, defined in
 *      inc/blog-and-newsroom.php, which also swaps out core's Author column).
 *      WP only renders custom Quick/Bulk Edit fields for columns that exist.
 *   2. A dropdown in Quick Edit and Bulk Edit, pre-selected from the row's byline.
 *   3. A save handler (nonce + capability checked) that writes the field via
 *      its field key so ACF also stores the `_post_author_ref` reference.
 *
 * An empty selection is ignored: the ACF field has allow_null off, so Quick
 * Edit can change a byline but never clear it.
 *
 * Not verified in a running WordPress (no PHP runtime available when written).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const MOMENTIVE_BYLINE_FIELD_KEY = 'field_6a105ef5e1b71';

/** Post types that carry the byline field. */
function momentive_byline_post_types(): array {
	return array_values( array_filter(
		[ 'post', 'press-article' ],
		'post_type_exists'
	) );
}

/** Normalise a stored post_author_ref value (ID / array / object) to an int ID. */
function momentive_byline_resolve( $value ): int {
	if ( empty( $value ) ) {
		return 0;
	}
	if ( is_array( $value ) ) {
		$value = reset( $value );
	}
	return is_object( $value ) ? (int) $value->ID : (int) $value;
}

/**
 * [ id => name ] of people who can be a byline (person_role: author), cached for
 * the request. Includes drafts so a not-yet-published profile still shows.
 */
function momentive_byline_choices(): array {
	static $choices = null;
	if ( null !== $choices ) {
		return $choices;
	}
	$people = get_posts( [
		'post_type'        => 'people',
		'post_status'      => [ 'publish', 'draft', 'private' ],
		'posts_per_page'   => -1,
		'orderby'          => 'title',
		'order'            => 'ASC',
		'no_found_rows'    => true,
		'suppress_filters' => false,
		'tax_query'        => [ [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'taxonomy' => 'person_role',
			'field'    => 'slug',
			'terms'    => 'author',
		] ],
	] );
	$choices = [];
	foreach ( $people as $p ) {
		$choices[ $p->ID ] = get_the_title( $p );
	}
	return $choices;
}

/* ---------------------------------------------------------------- Column */

// The visible "Byline" column (key `author_ref`) is owned by inc/blog-and-newsroom.php.
// We only prepend a hidden node to its cells so Quick Edit can pre-select the dropdown.
const MOMENTIVE_BYLINE_COLUMN = 'author_ref';

add_action( 'manage_posts_custom_column', function ( string $column, int $post_id ): void {
	if ( MOMENTIVE_BYLINE_COLUMN !== $column || ! in_array( get_post_type( $post_id ), momentive_byline_post_types(), true ) ) {
		return;
	}
	$person_id = momentive_byline_resolve( get_field( 'post_author_ref', $post_id, false ) );
	printf( '<span class="momentive-byline-value hidden" data-person="%d"></span>', $person_id );
}, 5, 2 ); // priority 5: before the column's own renderer at 10

/* ------------------------------------------------------------ Quick Edit */

/** Print the byline dropdown (shared by Quick Edit and Bulk Edit). */
function momentive_byline_render_box( string $nonce_id ): void {
	wp_nonce_field( 'momentive_byline_quick_edit', 'momentive_byline_nonce', false );
	?>
	<fieldset class="inline-edit-col-right momentive-byline-qe">
		<div class="inline-edit-col">
			<label class="inline-edit-group">
				<span class="title"><?php esc_html_e( 'Byline', 'momentive' ); ?></span>
				<select name="momentive_byline_person" class="momentive-byline-select">
					<option value=""><?php esc_html_e( '— No change —', 'momentive' ); ?></option>
					<?php foreach ( momentive_byline_choices() as $id => $name ) : ?>
						<option value="<?php echo (int) $id; ?>"><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</div>
	</fieldset>
	<?php
}

foreach ( [ 'quick_edit_custom_box' => 'quick', 'bulk_edit_custom_box' => 'bulk' ] as $hook => $mode ) {
	add_action( $hook, function ( string $column, string $post_type ) use ( $mode ): void {
		static $printed = []; // WP calls this once per custom column; print once per type and mode.
		if ( MOMENTIVE_BYLINE_COLUMN !== $column || ! in_array( $post_type, momentive_byline_post_types(), true ) || isset( $printed[ $mode . $post_type ] ) ) {
			return;
		}
		$printed[ $mode . $post_type ] = true;
		momentive_byline_render_box( $mode );
	}, 10, 2 );
}

/**
 * Save. Runs for the full editor, Quick Edit (AJAX POST) and Bulk Edit (a GET
 * form submit, so read $_REQUEST, not $_POST). Only acts when our nonce is
 * present; bulk_edit_posts() fires save_post once per selected post.
 */
add_action( 'save_post', function ( int $post_id, WP_Post $post ): void {
	if ( ! isset( $_REQUEST['momentive_byline_nonce'], $_REQUEST['momentive_byline_person'] ) ) {
		return;
	}
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_type, momentive_byline_post_types(), true ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['momentive_byline_nonce'] ) ), 'momentive_byline_quick_edit' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$person_id = absint( wp_unslash( $_REQUEST['momentive_byline_person'] ) );
	if ( ! $person_id || get_post_type( $person_id ) !== 'people' ) {
		return; // blank = "No change"; never clears the byline.
	}
	update_field( MOMENTIVE_BYLINE_FIELD_KEY, $person_id, $post_id );
}, 10, 2 );

/** Wire the dropdown to the row's current value when Quick Edit opens. */
add_action( 'admin_print_footer_scripts-edit.php', function (): void {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, momentive_byline_post_types(), true ) ) {
		return;
	}
	?>
	<script>
	(function ($) {
		if (typeof inlineEditPost === 'undefined') { return; }
		var origEdit = inlineEditPost.edit;
		inlineEditPost.edit = function (id) {
			origEdit.apply(this, arguments);
			var postId = typeof id === 'object' ? this.getId(id) : id;
			var person = $('#post-' + postId + ' .momentive-byline-value').data('person') || '';
			$('#edit-' + postId + ' .momentive-byline-select').val(String(person));
		};
	})(jQuery);
	</script>
	<?php
} );
