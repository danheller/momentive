<?php
/**
 * Block: momentive/resource-series ("In This Series")
 *
 * A "field block" with no fields of its own: it reads the host post's
 * `resource-series` term (inc/resource-series.php) and lists every item in
 * that series, numbered, with the current post highlighted. Published items
 * link; draft/scheduled items render as a non-linked "Coming Soon" row.
 *
 * Renders nothing on the front end unless the post is in a series with at
 * least two items. In the editor preview a placeholder explains why.
 */

if ( ! function_exists( 'momentive_register_resource_series_block' ) ) {

	add_action( 'init', 'momentive_register_resource_series_block' );

	function momentive_register_resource_series_block(): void {
		// Style handle is referenced from block.json ("style"), so WP loads it
		// only when the block is on the page — and in the editor canvas.
		wp_register_style(
			'momentive-resource-series',
			get_template_directory_uri() . '/blocks/resource-series/resource-series.css',
			[],
			filemtime( get_template_directory() . '/blocks/resource-series/resource-series.css' )
		);
		register_block_type( __DIR__ );
	}
}

// ── Render template (ACF renderTemplate target) ──────────────────────────────

if ( ! isset( $block ) ) {
	return;
}

// $post_id is passed in by ACF — don't use get_the_ID() (FSE gotcha).
$series = momentive_get_series_items( (int) $post_id );
$items  = $series['items'];

if ( count( $items ) < 2 ) {
	if ( ! empty( $is_preview ) ) {
		echo '<div class="is-placeholder">'
			. esc_html__( 'In This Series: assign this post to a Series (and at least one other post) to show the list.', 'momentive' )
			. '</div>';
	}
	return;
}

$heading_id = 'resource-series-' . (int) $post_id;
?>
<nav <?php echo get_block_wrapper_attributes( [ 'class' => 'resource-series', 'aria-labelledby' => $heading_id ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<h2 class="resource-series__heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'In this series', 'momentive' ); ?></h2>
	<ol class="resource-series__list">
		<?php foreach ( $items as $item ) :
			$classes = 'resource-series__item';
			if ( $item['is_current'] )     { $classes .= ' is-current'; }
			if ( $item['is_coming_soon'] ) { $classes .= ' is-coming-soon'; }

			$title = get_the_title( $item['post'] );
			$inner = static function () use ( $item, $title ): void { ?>
				<span class="resource-series__number"><?php echo (int) $item['number']; ?></span>
				<span class="resource-series__body">
					<?php if ( $item['is_coming_soon'] ) : ?>
						<span class="resource-series__pill"><?php esc_html_e( 'Coming Soon', 'momentive' ); ?></span>
					<?php endif; ?>
					<?php if ( $item['label'] ) : ?>
						<span class="resource-series__type"><?php echo esc_html( $item['label'] ); ?></span>
					<?php endif; ?>
					<span class="resource-series__title"><?php echo esc_html( $title ); ?></span>
				</span>
			<?php };
		?>
		<li class="<?php echo esc_attr( $classes ); ?>">
			<?php if ( $item['is_current'] ) : ?>
				<?php // Current item: jump link back to the top of this page (core's skip-link target on <main>). ?>
				<a class="resource-series__link" href="#wp--skip-link--target" aria-current="page"><?php $inner(); ?></a>
			<?php elseif ( $item['url'] ) : ?>
				<a class="resource-series__link" href="<?php echo esc_url( $item['url'] ); ?>"><?php $inner(); ?></a>
			<?php else : ?>
				<span class="resource-series__link"<?php echo $item['is_current'] ? ' aria-current="page"' : ''; ?>><?php $inner(); ?></span>
			<?php endif; ?>
		</li>
		<?php endforeach; ?>
	</ol>
</nav>
