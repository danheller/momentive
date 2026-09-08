<?php
/**
 * Resource Relevance Browser
 *
 * Two admin UI additions that make the `relevant_solutions` ACF field
 * (populated by inc/resource-relevance.php) browsable in the same way
 * native WordPress tags are:
 *
 * A) A "Resource Relevance" submenu page under Solutions — a table of every
 *    child Solution with a count of resources tagged to it, linking through to
 *    a filtered resource list.
 *
 * B) A "Tagged Solutions" column on each resource CPT's list table, plus a
 *    filter dropdown to narrow the list to resources tagged to a given
 *    Solution.
 *
 * Both read the `relevant_solutions` postmeta key (written by ACF for the
 * post_object/multiple field) rather than calling get_field(), so they work
 * without ACF being loaded and without loading each post individually.
 *
 * Storage note: ACF serializes a multi-value post_object field as a PHP
 * serialized array (e.g. `a:2:{i:0;i:1234;i:1;i:5678;}`). A field with only
 * one value may be stored as a plain integer string ("1234") or as a
 * single-element serialized array — both cases are handled via
 * maybe_unserialize() + (array) cast throughout.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =========================================================================
 * Shared data helpers
 * ========================================================================= */

/**
 * Return a map of solution_id => resource_count for every child Solution that
 * has at least one resource tagged to it (or all child Solutions when
 * $include_empty is true).
 *
 * Pulls from postmeta directly rather than loading individual posts so it's a
 * single DB query regardless of corpus size.
 *
 * @param bool $include_empty When true, merges in child Solutions with 0 resources.
 * @return array<int,int>  Keyed by solution post ID, value is the count.
 */
function momentive_relevance_browser_solution_counts( bool $include_empty = true ): array {
	global $wpdb;

	// Pull every relevant_solutions postmeta row across all resource post types.
	$resource_types_sql = momentive_relevance_browser_types_sql();

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results(
		"SELECT pm.meta_value
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = 'relevant_solutions'
		   AND pm.meta_value != ''
		   AND pm.meta_value != 'a:0:{}'
		   AND p.post_status = 'publish'
		   AND p.post_type IN ({$resource_types_sql})",
		ARRAY_A
	);
	// phpcs:enable

	$counts = [];
	foreach ( $rows as $row ) {
		$ids = (array) maybe_unserialize( $row['meta_value'] );
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id > 0 ) {
				$counts[ $id ] = ( $counts[ $id ] ?? 0 ) + 1;
			}
		}
	}

	if ( $include_empty ) {
		// Merge in all child Solutions so the page shows a complete picture.
		$all_child_ids = get_posts( [
			'post_type'      => 'solutions',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'post_parent__not_in' => [ 0 ],
		] );
		// get_posts doesn't support post_parent__not_in in older WP; use meta_query workaround:
		$all_child_ids = get_posts( [
			'post_type'      => 'solutions',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		] );
		foreach ( $all_child_ids as $child_id ) {
			if ( wp_get_post_parent_id( $child_id ) ) {
				$counts[ (int) $child_id ] = $counts[ (int) $child_id ] ?? 0;
			}
		}
	}

	return $counts;
}

/**
 * Return a SQL-safe IN() fragment for all currently registered resource post
 * types (single-quoted, comma-separated).
 */
function momentive_relevance_browser_types_sql(): string {
	global $wpdb;
	$types = momentive_get_resource_post_types();
	return implode( ',', array_map( function ( string $t ) use ( $wpdb ): string {
		return $wpdb->prepare( '%s', $t );
	}, $types ) );
}

/**
 * Return an array of resource post IDs that are tagged with a given solution.
 *
 * @param int $solution_id
 * @return int[]
 */
function momentive_relevance_browser_ids_for_solution( int $solution_id ): array {
	global $wpdb;

	$resource_types_sql = momentive_relevance_browser_types_sql();
	$like_plain         = '%' . $wpdb->esc_like( (string) $solution_id ) . '%';

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT pm.post_id
			 FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = 'relevant_solutions'
			   AND pm.meta_value LIKE %s
			   AND p.post_status = 'publish'
			   AND p.post_type IN ({$resource_types_sql})",
			$like_plain
		)
	);
	// phpcs:enable

	// The LIKE is a coarse filter (avoids full-table serialization parsing in
	// SQL); we refine here in PHP to avoid false positives (e.g. ID 12 matching
	// inside 123).
	return array_values( array_filter( array_map( 'intval', $ids ), function ( int $post_id ) use ( $solution_id ): bool {
		$raw = get_post_meta( $post_id, 'relevant_solutions', true );
		$ids = (array) maybe_unserialize( $raw );
		return in_array( $solution_id, array_map( 'intval', $ids ), true );
	} ) );
}

/* =========================================================================
 * A) Solutions submenu page
 * ========================================================================= */

add_action( 'admin_menu', function (): void {
	add_submenu_page(
		'edit.php?post_type=solutions',
		__( 'Resource Relevance', 'momentive' ),
		__( 'Resource Relevance', 'momentive' ),
		'edit_posts',
		'momentive-resource-relevance',
		'momentive_resource_relevance_page_render'
	);
} );

function momentive_resource_relevance_page_render(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'momentive' ) );
	}

	$counts = momentive_relevance_browser_solution_counts( true );

	// Build solution data for display: group by parent.
	$all_solutions = get_posts( [
		'post_type'      => 'solutions',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	] );

	// Separate hubs (no parent) from children.
	$hubs     = [];
	$children = []; // keyed by parent ID
	foreach ( $all_solutions as $sol ) {
		$parent = wp_get_post_parent_id( $sol->ID );
		if ( ! $parent ) {
			$hubs[ $sol->ID ] = $sol;
		} else {
			$children[ $parent ][] = $sol;
		}
	}

	// Sort param.
	$orderby = isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'title';
	$order   = isset( $_GET['order'] ) && 'asc' === strtolower( sanitize_key( $_GET['order'] ) ) ? 'asc' : 'desc';
	$toggle  = 'asc' === $order ? 'desc' : 'asc';

	// Flatten into rows, grouped under each hub.
	$rows = [];
	foreach ( $hubs as $hub_id => $hub ) {
		$hub_children = $children[ $hub_id ] ?? [];
		foreach ( $hub_children as $child ) {
			$rows[] = [
				'id'       => $child->ID,
				'title'    => get_the_title( $child->ID ),
				'family'   => get_the_title( $hub->ID ),
				'count'    => $counts[ $child->ID ] ?? 0,
				'edit_url' => get_edit_post_link( $child->ID ),
				'view_url' => get_permalink( $child->ID ),
			];
		}
	}
	// Child solutions with no matching hub (edge case).
	foreach ( $counts as $id => $count ) {
		if ( ! get_post( $id ) ) {
			continue;
		}
		$parent = wp_get_post_parent_id( $id );
		if ( $parent && ! isset( $hubs[ $parent ] ) ) {
			$rows[] = [
				'id'       => $id,
				'title'    => get_the_title( $id ),
				'family'   => '—',
				'count'    => $count,
				'edit_url' => get_edit_post_link( $id ),
				'view_url' => get_permalink( $id ),
			];
		}
	}

	// Sort rows.
	usort( $rows, function ( array $a, array $b ) use ( $orderby, $order ): int {
		if ( 'count' === $orderby ) {
			$cmp = $a['count'] <=> $b['count'];
		} elseif ( 'family' === $orderby ) {
			$cmp = strcmp( $a['family'], $b['family'] );
		} else {
			$cmp = strcmp( $a['title'], $b['title'] );
		}
		return 'asc' === $order ? $cmp : -$cmp;
	} );

	$base_url   = admin_url( 'edit.php?post_type=solutions&page=momentive-resource-relevance' );
	$col_url    = function ( string $col ) use ( $base_url, $orderby, $order, $toggle ): string {
		$o = ( $col === $orderby ) ? $toggle : 'asc';
		return esc_url( add_query_arg( [ 'orderby' => $col, 'order' => $o ], $base_url ) );
	};
	$sort_class = function ( string $col ) use ( $orderby, $order ): string {
		if ( $col !== $orderby ) {
			return 'sortable';
		}
		return 'sorted ' . ( 'asc' === $order ? 'asc' : 'desc' );
	};
	$sort_arrow = function ( string $col ) use ( $orderby, $order ): string {
		if ( $col !== $orderby ) {
			return '';
		}
		return 'asc' === $order ? ' ▲' : ' ▼';
	};

	$total_tagged   = count( array_filter( $rows, fn( $r ) => $r['count'] > 0 ) );
	$total_children = count( $rows );
	$total_resources = array_sum( array_column( $rows, 'count' ) );

	// Filter URL builder: links to the resource list tables filtered by solution.
	// We redirect through our own filter param on the `post` list table as a
	// catch-all; the column filter on individual CPTs is handled by (B) below.
	$filter_url = function ( int $solution_id ): string {
		return esc_url( add_query_arg( [
			'post_type'               => 'post',
			'relevant_solution_filter' => $solution_id,
		], admin_url( 'edit.php' ) ) );
	};

	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Resource Relevance', 'momentive' ); ?></h1>
		<p class="description" style="margin-bottom:1.5em;">
			<?php
			printf(
				/* translators: 1: tagged solutions count, 2: total child solutions, 3: total tagged resource count */
				esc_html__( '%1$d of %2$d child Solutions have at least one resource tagged to them (%3$d tags total). Tags are set automatically by the AI relevance tagger and can be edited on any resource post.', 'momentive' ),
				$total_tagged,
				$total_children,
				$total_resources
			);
			?>
		</p>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col" class="manage-column column-title <?php echo esc_attr( $sort_class( 'title' ) ); ?>">
						<a href="<?php echo $col_url( 'title' ); ?>">
							<?php esc_html_e( 'Solution', 'momentive' ); ?><?php echo $sort_arrow( 'title' ); ?>
						</a>
					</th>
					<th scope="col" class="manage-column column-family <?php echo esc_attr( $sort_class( 'family' ) ); ?>">
						<a href="<?php echo $col_url( 'family' ); ?>">
							<?php esc_html_e( 'Family', 'momentive' ); ?><?php echo $sort_arrow( 'family' ); ?>
						</a>
					</th>
					<th scope="col" class="manage-column column-count <?php echo esc_attr( $sort_class( 'count' ) ); ?>" style="width:120px;text-align:center;">
						<a href="<?php echo $col_url( 'count' ); ?>">
							<?php esc_html_e( 'Resources', 'momentive' ); ?><?php echo $sort_arrow( 'count' ); ?>
						</a>
					</th>
					<th scope="col" class="manage-column" style="width:80px;"><?php esc_html_e( 'Actions', 'momentive' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $rows ) ) : ?>
				<tr><td colspan="4"><?php esc_html_e( 'No child Solutions found.', 'momentive' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td class="column-title">
						<strong><a href="<?php echo esc_url( (string) $row['edit_url'] ); ?>"><?php echo esc_html( $row['title'] ); ?></a></strong>
					</td>
					<td class="column-family"><?php echo esc_html( $row['family'] ); ?></td>
					<td class="column-count" style="text-align:center;">
						<?php if ( $row['count'] > 0 ) : ?>
							<?php
							// Link to the Posts list filtered by this solution.
							$browse_url = esc_url( add_query_arg( [
								'post_type'                => 'post',
								'relevant_solution_filter' => $row['id'],
							], admin_url( 'edit.php' ) ) );
							?>
							<a href="<?php echo $browse_url; ?>" title="<?php esc_attr_e( 'Browse tagged resources', 'momentive' ); ?>">
								<?php echo (int) $row['count']; ?>
							</a>
						<?php else : ?>
							<span style="color:#888;">0</span>
						<?php endif; ?>
					</td>
					<td>
						<a href="<?php echo esc_url( (string) $row['view_url'] ); ?>" target="_blank" rel="noopener">
							<?php esc_html_e( 'View', 'momentive' ); ?>
						</a>
					</td>
				</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
			<tfoot>
				<tr>
					<th scope="col" class="manage-column">
						<a href="<?php echo $col_url( 'title' ); ?>"><?php esc_html_e( 'Solution', 'momentive' ); ?><?php echo $sort_arrow( 'title' ); ?></a>
					</th>
					<th scope="col" class="manage-column">
						<a href="<?php echo $col_url( 'family' ); ?>"><?php esc_html_e( 'Family', 'momentive' ); ?><?php echo $sort_arrow( 'family' ); ?></a>
					</th>
					<th scope="col" class="manage-column" style="text-align:center;">
						<a href="<?php echo $col_url( 'count' ); ?>"><?php esc_html_e( 'Resources', 'momentive' ); ?><?php echo $sort_arrow( 'count' ); ?></a>
					</th>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Actions', 'momentive' ); ?></th>
				</tr>
			</tfoot>
		</table>

		<p class="description" style="margin-top:1em;">
			<?php esc_html_e( 'Clicking a count links to the Blog (Posts) list filtered by that Solution. Use the filter dropdown on any resource post type\'s list to browse all types.', 'momentive' ); ?>
		</p>
	</div>
	<?php
}

/* =========================================================================
 * B) "Tagged Solutions" column + filter dropdown on each resource list table
 * ========================================================================= */

add_action( 'admin_init', function (): void {
	foreach ( momentive_get_resource_post_types() as $post_type ) {

		// --- Column header ---------------------------------------------------
		add_filter( "manage_{$post_type}_posts_columns", function ( array $columns ) use ( $post_type ): array {
			// Insert before the date column if it exists, otherwise append.
			$new = [];
			foreach ( $columns as $key => $label ) {
				if ( 'date' === $key ) {
					$new['relevant_solutions_col'] = __( 'Tagged Solutions', 'momentive' );
				}
				$new[ $key ] = $label;
			}
			if ( ! isset( $new['relevant_solutions_col'] ) ) {
				$new['relevant_solutions_col'] = __( 'Tagged Solutions', 'momentive' );
			}
			return $new;
		} );

		// --- Column cell -----------------------------------------------------
		add_action( "manage_{$post_type}_posts_custom_column", function ( string $column, int $post_id ): void {
			if ( 'relevant_solutions_col' !== $column ) {
				return;
			}

			$raw = get_post_meta( $post_id, 'relevant_solutions', true );
			if ( empty( $raw ) ) {
				echo '<span style="color:#888;">—</span>';
				return;
			}

			$ids = array_filter( array_map( 'intval', (array) maybe_unserialize( $raw ) ) );
			if ( empty( $ids ) ) {
				echo '<span style="color:#888;">—</span>';
				return;
			}

			$links = [];
			foreach ( $ids as $sol_id ) {
				$title = get_the_title( $sol_id );
				if ( ! $title ) {
					continue;
				}
				$current_post_type = get_current_screen()->post_type ?? '';
				$filter_url = add_query_arg( [
					'post_type'                => $current_post_type,
					'relevant_solution_filter' => $sol_id,
				], admin_url( 'edit.php' ) );
				$links[] = sprintf(
					'<a href="%s">%s</a>',
					esc_url( $filter_url ),
					esc_html( $title )
				);
			}

			if ( empty( $links ) ) {
				echo '<span style="color:#888;">—</span>';
			} else {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo implode( ', ', $links );
			}
		}, 10, 2 );

		// --- Filter dropdown -------------------------------------------------
		add_action( 'restrict_manage_posts', function ( string $post_type_ctx, string $which ) use ( $post_type ): void {
			if ( $post_type_ctx !== $post_type || 'top' !== $which ) {
				return;
			}

			// Build a sorted list of all child solutions for the dropdown.
			$solutions = get_posts( [
				'post_type'      => 'solutions',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			] );

			// Filter to children only, grouped under parent name.
			$hubs     = [];
			$by_hub   = [];
			foreach ( $solutions as $sol ) {
				$parent = wp_get_post_parent_id( $sol->ID );
				if ( ! $parent ) {
					$hubs[ $sol->ID ] = get_the_title( $sol->ID );
				} else {
					$by_hub[ $parent ][] = $sol;
				}
			}

			$selected = isset( $_GET['relevant_solution_filter'] )
				? (int) $_GET['relevant_solution_filter']
				: 0;

			echo '<select name="relevant_solution_filter" id="relevant_solution_filter">';
			echo '<option value="">' . esc_html__( 'All Solutions', 'momentive' ) . '</option>';
			foreach ( $hubs as $hub_id => $hub_title ) {
				if ( empty( $by_hub[ $hub_id ] ) ) {
					continue;
				}
				echo '<optgroup label="' . esc_attr( $hub_title ) . '">';
				foreach ( $by_hub[ $hub_id ] as $child ) {
					printf(
						'<option value="%d"%s>%s</option>',
						(int) $child->ID,
						selected( $selected, $child->ID, false ),
						esc_html( get_the_title( $child->ID ) )
					);
				}
				echo '</optgroup>';
			}
			echo '</select>';
		}, 10, 2 );

		// --- Apply the filter to the query -----------------------------------
		add_filter( 'pre_get_posts', function ( WP_Query $query ) use ( $post_type ): void {
			if ( ! is_admin() || ! $query->is_main_query() ) {
				return;
			}
			if ( $query->get( 'post_type' ) !== $post_type ) {
				return;
			}

			$solution_id = isset( $_GET['relevant_solution_filter'] )
				? (int) $_GET['relevant_solution_filter']
				: 0;

			if ( ! $solution_id ) {
				return;
			}

			// Fetch all post IDs tagged with this solution, then limit the
			// query to those IDs. This avoids fragile serialized-meta LIKE
			// queries and confirms exact ID match in PHP.
			$tagged_ids = momentive_relevance_browser_ids_for_solution( $solution_id );

			if ( empty( $tagged_ids ) ) {
				// No matches — force an empty result set.
				$query->set( 'post__in', [ 0 ] );
			} else {
				$query->set( 'post__in', $tagged_ids );
			}
		} );
	}
} );
