<?php
/**
 * Block: momentive/case-accordion
 *
 * Horizontal accordion of customer stories (logo, quote, two stats, link).
 * Built for the MIP homepage, where the full case studies live on another site
 * (momentivesoftware.com), so each panel carries its own link and nothing here
 * queries case-study posts.
 *
 * Data: ACF repeater `panels` (see acf-json/group_6b5a0c3e0001.json):
 *   org, logo (image) / logo_url (fallback URL), color, stat_1/2 value+label,
 *   testimonial (post object -> `testimonials` CPT), quote + attribution
 *   (optional overrides; they win over the testimonial), link, link_label.
 *
 * Quote source: the override text if set, else the linked testimonial's
 * `testimonial_content` / `testimonial_author_name` / `testimonial_author_description`.
 *
 * Progressive enhancement: without JS every panel is shown open, stacked. JS adds
 * .ca--js (accordion behaviour). The editor preview has no JS, so it shows the
 * stacked version.
 */

if ( ! function_exists( 'momentive_register_case_accordion_block' ) ) {

	add_action( 'init', 'momentive_register_case_accordion_block' );

	function momentive_register_case_accordion_block(): void {
		$dir = get_template_directory();
		$uri = get_template_directory_uri();

		wp_register_style(
			'momentive-case-accordion',
			$uri . '/blocks/case-accordion/case-accordion.css',
			[],
			(string) filemtime( $dir . '/blocks/case-accordion/case-accordion.css' )
		);
		wp_register_script(
			'momentive-case-accordion',
			$uri . '/blocks/case-accordion/case-accordion.js',
			[],
			(string) filemtime( $dir . '/blocks/case-accordion/case-accordion.js' ),
			[ 'in_footer' => true, 'strategy' => 'defer' ]
		);

		register_block_type( __DIR__ . '/block.json' );
	}
}

// Guard: this file is required at theme boot (registration above) AND included
// by ACF at render time. Only run the render code on the second inclusion.
if ( ! isset( $block ) ) {
	return;
}

$panels = get_field( 'panels' );
$rows   = [];
$colors = [ 'teal', 'navy', 'amber', 'purple', 'sky' ];

if ( is_array( $panels ) ) {
	foreach ( $panels as $p ) {
		$org = trim( (string) ( $p['org'] ?? '' ) );

		// Testimonial (post object; id or WP_Post depending on field config).
		$tid = $p['testimonial'] ?? 0;
		if ( $tid instanceof WP_Post ) {
			$tid = $tid->ID;
		}
		$tid = (int) $tid;
		if ( $tid && ! $is_preview && get_post_status( $tid ) !== 'publish' ) {
			$tid = 0; // never show an unpublished testimonial on the front end
		}

		$quote = trim( (string) ( $p['quote'] ?? '' ) );
		$attr  = trim( (string) ( $p['attribution'] ?? '' ) );
		if ( $tid ) {
			if ( $quote === '' ) {
				$quote = trim( wp_strip_all_tags( (string) get_field( 'testimonial_content', $tid ) ) );
			}
			if ( $attr === '' ) {
				$name = trim( (string) get_field( 'testimonial_author_name', $tid ) );
				$desc = trim( (string) get_field( 'testimonial_author_description', $tid ) );
				$attr = trim( $name . ( $desc !== '' ? ', ' . $desc : '' ) );
			}
		}
		$attr = trim( preg_replace( '/\s+/', ' ', $attr ) );

		$logo_id = $p['logo'] ?? 0;
		if ( is_array( $logo_id ) ) {
			$logo_id = $logo_id['ID'] ?? 0;
		}
		$logo_id  = (int) $logo_id;
		$logo_url = esc_url( (string) ( $p['logo_url'] ?? '' ) );

		if ( $org === '' && $quote === '' && ! $logo_id && $logo_url === '' ) {
			continue;
		}

		$color = (string) ( $p['color'] ?? 'teal' );
		if ( ! in_array( $color, $colors, true ) ) {
			$color = 'teal';
		}

		$stats = [];
		foreach ( [ 1, 2 ] as $n ) {
			$v = trim( (string) ( $p[ "stat_{$n}_value" ] ?? '' ) );
			$l = trim( (string) ( $p[ "stat_{$n}_label" ] ?? '' ) );
			if ( $v !== '' || $l !== '' ) {
				$stats[] = [ $v, $l ];
			}
		}

		$rows[] = [
			'org'       => $org,
			'logo_id'   => $logo_id,
			'logo_url'  => $logo_url,
			'color'     => $color,
			'stats'     => $stats,
			'quote'     => $quote,
			'attr'      => $attr,
			'link'      => esc_url( (string) ( $p['link'] ?? '' ) ),
			'link_text' => trim( (string) ( $p['link_label'] ?? '' ) ) ?: __( 'Read the story', 'momentive' ),
		];
	}
}

if ( empty( $rows ) ) {
	if ( ! empty( $is_preview ) ) {
		echo '<div class="momentive-block-placeholder"><strong>Case Study Accordion</strong><p>Add one or more panels.</p></div>';
	}
	return;
}

$uid    = wp_unique_id( 'ca-' );
$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';

printf( '<div class="case-accordion" data-count="%d"%s>', count( $rows ), $anchor );

foreach ( $rows as $i => $r ) {
	$open   = ( 0 === $i );
	$tab_id = "{$uid}-tab-{$i}";
	$bod_id = "{$uid}-body-{$i}";

	printf(
		'<div class="case-panel ca-color--%s%s">',
		esc_attr( $r['color'] ),
		$open ? ' is-open' : ''
	);

	printf(
		'<button type="button" class="ca-tab" id="%s" aria-expanded="%s" aria-controls="%s">',
		esc_attr( $tab_id ),
		$open ? 'true' : 'false',
		esc_attr( $bod_id )
	);
	if ( $r['logo_id'] ) {
		echo wp_get_attachment_image( $r['logo_id'], 'medium', false, [ 'class' => 'ca-logo', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ] );
	} elseif ( $r['logo_url'] !== '' ) {
		printf( '<img class="ca-logo" src="%s" alt="" loading="lazy" decoding="async">', $r['logo_url'] );
	} else {
		echo '<span class="ca-logo-text" aria-hidden="true">' . esc_html( $r['org'] ) . '</span>';
	}
	if ( $r['org'] !== '' ) {
		echo '<span class="ca-sr">' . esc_html( $r['org'] ) . '</span>';
	}
	echo '<span class="ca-chevron" aria-hidden="true"></span></button>';

	printf(
		'<div class="ca-body" id="%s" role="region" aria-labelledby="%s"%s><div class="ca-body__inner">',
		esc_attr( $bod_id ),
		esc_attr( $tab_id ),
		$open ? '' : ' inert'
	);

	if ( $r['quote'] !== '' ) {
		echo '<blockquote class="ca-quote"><p>' . esc_html( $r['quote'] ) . '</p>';
		if ( $r['attr'] !== '' ) {
			echo '<footer>' . esc_html( $r['attr'] ) . '</footer>';
		}
		echo '</blockquote>';
	}

	if ( $r['stats'] || $r['link'] !== '' ) {
		echo '<div class="ca-foot">';
		if ( $r['stats'] ) {
			echo '<ul class="ca-stats">';
			foreach ( $r['stats'] as $s ) {
				echo '<li>';
				if ( $s[0] !== '' ) {
					echo '<strong class="ca-stat__v">' . esc_html( $s[0] ) . '</strong>';
				}
				if ( $s[1] !== '' ) {
					echo '<span class="ca-stat__l">' . esc_html( $s[1] ) . '</span>';
				}
				echo '</li>';
			}
			echo '</ul>';
		}
		if ( $r['link'] !== '' ) {
			printf(
				'<a class="ca-link" href="%s">%s <span aria-hidden="true">&#8599;</span><span class="ca-sr"> (%s)</span></a>',
				$r['link'],
				esc_html( $r['link_text'] ),
				esc_html( $r['org'] )
			);
		}
		echo '</div>';
	}

	echo '</div></div></div>';
}

echo '</div>';
