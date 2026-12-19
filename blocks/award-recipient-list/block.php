<?php
/**
 * Award Recipient List block — registration + PHP render callback.
 *
 * JS-registered block (editor.js handles the Gutenberg canvas placeholder).
 * PHP provides the full front-end render: filter bar (award category checkboxes +
 * year select) and the card grid. All filtering is client-side via
 * award-recipient-list.js — no AJAX, no REST. The full result set is rendered
 * at page load with data-award and data-year attributes on each card.
 *
 * @package Momentive
 */

// ──────────────────────────────────────────────────────────────────────────────
// Registration
// ──────────────────────────────────────────────────────────────────────────────

if ( ! function_exists( 'momentive_register_award_recipient_list_block' ) ) {
	function momentive_register_award_recipient_list_block(): void {
		wp_register_style(
			'momentive-award-recipient-list',
			get_template_directory_uri() . '/blocks/award-recipient-list/award-recipient-list.css',
			[],
			filemtime( get_template_directory() . '/blocks/award-recipient-list/award-recipient-list.css' )
		);

		wp_register_script(
			'momentive-award-recipient-list',
			get_template_directory_uri() . '/blocks/award-recipient-list/award-recipient-list.js',
			[],
			wp_get_theme()->get( 'Version' ),
			true
		);

		wp_register_script(
			'momentive-award-recipient-list-editor',
			get_template_directory_uri() . '/blocks/award-recipient-list/editor.js',
			[ 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-components' ],
			wp_get_theme()->get( 'Version' ),
			true
		);

		register_block_type(
			__DIR__,
			[
				'render_callback' => 'momentive_award_recipient_list_render',
				'editor_script'   => 'momentive-award-recipient-list-editor',
			]
		);
	}
}
add_action( 'init', 'momentive_register_award_recipient_list_block' );

add_action( 'enqueue_block_assets', function (): void {
	if ( is_admin() ) return;
	if ( ! momentive_content_has_block( 'momentive/award-recipient-list' ) ) return;
	wp_enqueue_style( 'momentive-award-recipient-list' );
	wp_enqueue_script( 'momentive-award-recipient-list' );
} );

// ──────────────────────────────────────────────────────────────────────────────
// Render callback
// ──────────────────────────────────────────────────────────────────────────────

/**
 * Stack layout: one full-width card per recipient (image left, award pill +
 * name + description right). No filter bar. Mirrors the hand-built 2026 markup.
 * People get a round headshot; organizations get a fixed-width logo.
 */
if ( ! function_exists( 'momentive_award_recipient_list_render_stack' ) ) {
	function momentive_award_recipient_list_render_stack( array $recipients, array $attributes ): string {
		$id_attr = ! empty( $attributes['anchor'] ) ? ' id="' . esc_attr( $attributes['anchor'] ) . '"' : '';
		$class   = 'award-recipient-list award-recipient-list--stack' . ( ! empty( $attributes['className'] ) ? ' ' . esc_attr( $attributes['className'] ) : '' );
		if ( ! empty( $attributes['align'] ) ) {
			$class .= ' align' . esc_attr( $attributes['align'] );
		}

		ob_start();
		?>
		<div<?php echo $id_attr; ?> class="<?php echo esc_attr( $class ); ?>">
			<?php foreach ( $recipients as $recipient ) :
				$award     = get_field( 'award_received', $recipient->ID );
				$is_person = (bool) get_field( 'individual_recipient', $recipient->ID );
				$desc      = get_field( 'award_recipient_description', $recipient->ID );

				if ( $is_person ) {
					$image_field = get_field( 'individual_photo', $recipient->ID );
					$name        = (string) get_field( 'individual_name', $recipient->ID );
					$org         = (string) get_field( 'organization_name', $recipient->ID );
					// "Person, Organization" heading when both are present.
					if ( $name && $org ) {
						$name .= ', ' . $org;
					}
				} else {
					$image_field = get_field( 'organization_logo', $recipient->ID );
					$name        = (string) get_field( 'organization_name', $recipient->ID );
				}
				if ( ! $name ) {
					$name = $recipient->post_title;
				}

				$image_id = is_array( $image_field ) ? (int) ( $image_field['id'] ?? 0 ) : (int) $image_field;
				$image    = $image_id ? wp_get_attachment_image( $image_id, 'large', false, [ 'loading' => 'lazy', 'alt' => $name ] ) : '';

				$blog_post = get_field( 'related_blog_post', $recipient->ID );
				$url       = $blog_post ? get_permalink( is_object( $blog_post ) ? $blog_post->ID : (int) $blog_post ) : '';
			?>
			<article class="arl-stack-card">
				<div class="arl-stack-card__media<?php echo $is_person ? ' is-person' : ' is-logo'; ?>">
					<?php echo $image; ?>
				</div>
				<div class="arl-stack-card__content">
					<?php if ( $award ) : ?>
					<p class="is-style-eyebrow shape-pill"><?php echo esc_html( 'Bring on Better™ ' . $award ); ?></p>
					<?php endif; ?>
					<h3 class="arl-stack-card__name"><?php echo esc_html( $name ); ?></h3>
					<?php if ( $desc ) : ?>
					<div class="arl-stack-card__description"><?php echo $desc; ?></div>
					<?php endif; ?>
					<?php if ( $url ) : ?>
					<div class="read-more chevron"><a href="<?php echo esc_url( $url ); ?>">Read the spotlight</a></div>
					<?php endif; ?>
				</div>
			</article>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'momentive_award_recipient_list_render' ) ) {
	function momentive_award_recipient_list_render( array $attributes ): string {

		// 1. Fetch all published award recipients, newest year first then title.
		$layout       = ( $attributes['layout'] ?? 'grid' ) === 'stack' ? 'stack' : 'grid';
		$year_f       = (int) ( $attributes['year'] ?? 0 );
		$show_filters = ! empty( $attributes['showFilters'] );

		// Within a year, menu_order (page-attributes) sets winner order; ties fall back to title.
		$query = [
			'post_type'      => 'award-recipient',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_key'       => 'year_awarded',
			'orderby'        => [ 'meta_value_num' => 'DESC', 'menu_order' => 'ASC', 'title' => 'ASC' ],
			'no_found_rows'  => true,
		];
		if ( $year_f ) {
			$query['meta_query'] = [ [ 'key' => 'year_awarded', 'value' => $year_f, 'type' => 'NUMERIC' ] ];
		}
		$recipients = get_posts( $query );

		if ( empty( $recipients ) ) {
			return '';
		}

		if ( 'stack' === $layout ) {
			return momentive_award_recipient_list_render_stack( $recipients, $attributes );
		}

		// 2. Collect unique filter options from the result set.
		// award_received is an ACF select — get_field() returns the label.
		$available_awards = []; // slug => label
		$available_years  = []; // year (int) => year (string)

		foreach ( $recipients as $recipient ) {
			$award = get_field( 'award_received', $recipient->ID );
			if ( $award ) {
				$slug                    = sanitize_title( $award );
				$available_awards[$slug] = $award;
			}

			$year = (int) get_field( 'year_awarded', $recipient->ID );
			if ( $year ) {
				$available_years[$year] = (string) $year;
			}
		}

		// Sort awards alphabetically; years already DESC from query but sort key numerically.
		asort( $available_awards );
		krsort( $available_years );

		// 3. Block wrapper.
		$id_attr     = ! empty( $attributes['anchor'] ) ? ' id="' . esc_attr( $attributes['anchor'] ) . '"' : '';
		$block_class = 'award-recipient-list' . ( ! empty( $attributes['className'] ) ? ' ' . esc_attr( $attributes['className'] ) : '' );
		if ( ! empty( $attributes['align'] ) ) {
			$block_class .= ' align' . esc_attr( $attributes['align'] );
		}

		ob_start();
		?>
		<div<?php echo $id_attr; ?> class="<?php echo esc_attr( $block_class ); ?>">

			<?php if ( $show_filters ) : ?>
			<!-- Filter bar -->
			<div class="arl-filters" role="group" aria-label="<?php esc_attr_e( 'Filter award recipients', 'momentive' ); ?>">

				<?php if ( ! empty( $available_awards ) ) : ?>
				<div class="arl-filter arl-filter--categories">
					<button
						type="button"
						class="arl-filter__toggle"
						aria-expanded="false"
						aria-controls="arl-categories-panel"
					>
						<svg class="arl-filter__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
							<path d="M4 6h16M7 12h10M10 18h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
						</svg>
						<span class="arl-filter__label">Filter by Category</span>
						<svg class="arl-filter__chevron" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
							<path d="M2 4l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</button>
					<div class="arl-filter__panel" id="arl-categories-panel" hidden>
						<div class="arl-filter__panel-inner">
							<p class="arl-filter__panel-heading">Solutions</p>
							<label class="arl-filter__option">
								<input type="checkbox" class="arl-category-checkbox arl-category-all" value="" checked>
								All
							</label>
							<?php foreach ( $available_awards as $slug => $label ) : ?>
							<label class="arl-filter__option">
								<input type="checkbox" class="arl-category-checkbox" value="<?php echo esc_attr( $slug ); ?>">
								<?php echo esc_html( $label ); ?>
							</label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
				<?php endif; ?>

				<?php if ( ! empty( $available_years ) ) : ?>
				<div class="arl-filter arl-filter--year">
					<select class="arl-year-select" aria-label="<?php esc_attr_e( 'Filter by year', 'momentive' ); ?>">
						<option value="">Year</option>
						<?php foreach ( $available_years as $year => $label ) : ?>
						<option value="<?php echo esc_attr( $year ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<svg class="arl-year-select__chevron" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
						<path d="M2 4l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</div>
				<?php endif; ?>

			</div><!-- .arl-filters -->
			<?php endif; ?>

			<!-- Card grid -->
			<div class="arl-grid">
				<?php foreach ( $recipients as $recipient ) :
					$award       = get_field( 'award_received', $recipient->ID );
					$award_slug  = $award ? sanitize_title( $award ) : '';
					$year        = (int) get_field( 'year_awarded', $recipient->ID );
					$is_person   = (bool) get_field( 'individual_recipient', $recipient->ID );
					$description = get_field( 'award_recipient_description', $recipient->ID );

					// Logo or photo.
					if ( $is_person ) {
						$image_field = get_field( 'individual_photo', $recipient->ID );
						$name        = (string) get_field( 'individual_name', $recipient->ID );
					} else {
						$image_field = get_field( 'organization_logo', $recipient->ID );
						$name        = (string) get_field( 'organization_name', $recipient->ID );
					}
					// Fallback name to post title.
					if ( ! $name ) {
						$name = $recipient->post_title;
					}

					// Image src (ACF returns array when return_format = array, or ID).
					$image_html = '';
					if ( ! empty( $image_field ) ) {
						if ( is_array( $image_field ) && ! empty( $image_field['id'] ) ) {
							$image_html = wp_get_attachment_image(
								(int) $image_field['id'],
								'medium',
								false,
								[ 'loading' => 'lazy', 'alt' => esc_attr( $name ) ]
							);
						} elseif ( is_numeric( $image_field ) ) {
							$image_html = wp_get_attachment_image(
								(int) $image_field,
								'medium',
								false,
								[ 'loading' => 'lazy', 'alt' => esc_attr( $name ) ]
							);
						}
					}

					// Read more link — only when a related blog post is set.
					$blog_post = get_field( 'related_blog_post', $recipient->ID );
					$read_more_url = '';
					if ( $blog_post ) {
						$blog_id       = is_object( $blog_post ) ? $blog_post->ID : (int) $blog_post;
						$read_more_url = get_permalink( $blog_id );
					}
				?>
				<article
					class="arl-card<?php echo $read_more_url ? ' arl-card--linked' : ''; ?>"
					data-award="<?php echo esc_attr( $award_slug ); ?>"
					data-year="<?php echo esc_attr( $year ); ?>"
				>
					<!-- Badge row -->
					<?php if ( $award || $year ) : ?>
					<div class="arl-card__badges">
						<?php if ( $award ) : ?>
						<span class="arl-card__award-badge"><?php echo esc_html( 'Bring on Better™ ' . $award ); ?></span>
						<?php endif; ?>
						<?php if ( $year ) : ?>
						<span class="arl-card__year-badge"><?php echo esc_html( $year ); ?></span>
						<?php endif; ?>
					</div>
					<?php endif; ?>

					<!-- Image area -->
					<div class="arl-card__image-area">
						<?php if ( $image_html ) : ?>
						<?php echo $image_html; ?>
						<?php endif; ?>
					</div>

					<!-- Card body -->
					<div class="arl-card__body">
						<h3 class="arl-card__name"><?php echo esc_html( $name ); ?></h3>

						<?php if ( $description ) : ?>
						<div class="arl-card__description">
							<?php echo $description; /* wp_trim_words( wp_strip_all_tags( $description ), 30, '…' );*/ ?>
						</div>
						<?php endif; ?>

						<?php if ( $read_more_url ) : ?><div class="read-more chevron">
						<a href="<?php echo esc_url( $read_more_url ); ?>">
							Read the spotlight
						</a></div>
						<?php endif; ?>
					</div>
				</article>
				<?php endforeach; ?>
			</div><!-- .arl-grid -->

			<p class="arl-no-results" aria-live="polite" hidden>
				No recipients match the selected filters.
			</p>

		</div><!-- .award-recipient-list -->
		<?php
		return ob_get_clean();
	}
}
