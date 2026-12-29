<?php
/**
 * momentive/comparison-table block
 * Registration + ACF render template.
 *
 * ACF field group: group_6b1a2c3d4e5f6 (Comparison Table Settings)
 * Location rule: block == momentive/comparison-table
 */

// ── Registration ──────────────────────────────────────────────────────────────

add_action( 'init', function (): void {
    register_block_type( __DIR__ );

    wp_register_style(
        'momentive-comparison-table',
        get_template_directory_uri() . '/blocks/comparison-table/comparison-table.css',
        [],
        filemtime( get_template_directory() . '/blocks/comparison-table/comparison-table.css' ),
    );

    wp_register_script(
        'momentive-comparison-table',
        get_template_directory_uri() . '/blocks/comparison-table/comparison-table.js',
        [],
        filemtime( get_template_directory() . '/blocks/comparison-table/comparison-table.js' ),
        true
    );
} );

add_action( 'enqueue_block_assets', function (): void {
    if ( is_admin() ) {
        return;
    }
    if ( momentive_content_has_block( 'momentive/comparison-table' ) ) {
        wp_enqueue_style( 'momentive-comparison-table' );
        wp_enqueue_script( 'momentive-comparison-table' );
    }
} );

// ── Render template ───────────────────────────────────────────────────────────
// ACF calls this file as renderTemplate. Guard against direct require() calls
// outside ACF context (e.g. from functions.php include scan).
if ( ! isset( $block ) ) {
    return;
}

$competitors  = get_field( 'competitors' )   ?: [];
$rows         = get_field( 'rows' )          ?: [];
$mobile_style = get_field( 'mobile_style' )  ?: 'side-by-side';
$table_style  = get_field( 'table_style' )   ?: 'icons';
$footnote     = (string) ( get_field( 'footnote' ) ?: '' );

// Escape text, then turn [label](url) into a link. Only http(s), mailto: and
// site-relative URLs are accepted; anything else stays as plain text.
$ct_linkify = function ( string $text ): string {
    $html = esc_html( $text );
    return preg_replace_callback(
        '/\[([^\]]+)\]\(\s*((?:https?:\/\/|mailto:|\/)[^\s)]*)\s*\)/i',
        function ( array $m ): string {
            $url = esc_url( html_entity_decode( $m[2], ENT_QUOTES ) );
            if ( ! $url ) {
                return $m[0];
            }
            $ext = preg_match( '#^https?://#i', $url ) && ! str_starts_with( $url, home_url() );
            return '<a href="' . $url . '"' . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>' . $m[1] . '</a>';
        },
        $html
    );
};

// ── Editor placeholder ────────────────────────────────────────────────────────
if ( $is_preview && empty( $competitors ) ) : ?>
<div class="is-placeholder" style="padding:2rem;text-align:center;border:2px dashed #ccc;border-radius:.5rem;">
    <p style="margin:0;font-weight:600;font-size:1rem;">Comparison Table</p>
    <p style="margin:.5rem 0 0;font-size:.875rem;color:#666;">Add competitors in the block settings panel to get started.</p>
</div>
<?php return;
endif;

// ── Resolve featured column index (1-indexed, matches JS expectation) ─────────
$featured_col = 0;
foreach ( $competitors as $i => $comp ) {
    if ( ! empty( $comp['is_featured'] ) ) {
        $featured_col = $i + 1;
        break;
    }
}

// Side by side gives each competitor half the screen, which only reads well
// for one or two. Anything wider falls back to the column picker.
if ( $mobile_style === 'side-by-side' && count( $competitors ) > 2 ) {
    $mobile_style = 'column-picker';
}

// Side by side re-lays the table out with CSS grid, which makes some browsers
// drop the native table semantics, so restore them explicitly in that mode.
$aria = function ( string $role ) use ( $mobile_style ): string {
    return $mobile_style === 'side-by-side' ? ' role="' . $role . '"' : '';
};

$col_count    = count( $competitors ) + 1; // +1 for row-header column
$mobile_class = 'mobile-' . esc_attr( $mobile_style );

$wrapper_classes = 'momentive-ct-wrapper ' . $mobile_class;
if ( $table_style === 'text' ) {
    $wrapper_classes .= ' is-style-text';
}
if ( ! empty( $block['className'] ) ) {
    $wrapper_classes .= ' ' . esc_attr( $block['className'] );
}

if ( ! empty( $block['anchor'] ) ) {
    printf( '<div id="%s"></div>', esc_attr( $block['anchor'] ) );
}
?>
<div class="<?php echo esc_attr( $wrapper_classes ); ?>">

    <?php if ( $mobile_style === 'column-picker' ) : ?>
    <div class="momentive-ct-picker" aria-hidden="true">
        <button class="momentive-ct-picker-prev" type="button" disabled>&larr;</button>
        <span class="momentive-ct-picker-label"></span>
        <button class="momentive-ct-picker-next" type="button">&rarr;</button>
    </div>
    <?php endif; ?>

    <div class="momentive-ct-scroll">
        <table
            class="momentive-comparison-table"
            data-column-count="<?php echo esc_attr( $col_count ); ?>"
            data-featured-column="<?php echo esc_attr( $featured_col ); ?>"
            data-mobile-style="<?php echo esc_attr( $mobile_style ); ?>"<?php echo $aria( 'table' ); ?>>

            <thead<?php echo $aria( 'rowgroup' ); ?>>
                <tr class="is-header-row"<?php echo $aria( 'row' ); ?>>
                    <th class="momentive-ct-cell is-empty-cell" aria-hidden="true"></th>
                    <?php foreach ( $competitors as $comp ) :
                        $logo = $comp['logo'] ?? [];
                        $name = $comp['name'] ?? '';
                    ?>
                    <th class="momentive-ct-cell is-header-cell" scope="col"<?php echo $aria( 'columnheader' ); ?>>
                        <?php if ( ! empty( $logo['url'] ) ) : ?>
                        <img
                            src="<?php echo esc_url( $logo['url'] ); ?>"
                            alt="<?php echo esc_attr( $name ); ?>"
                            class="momentive-ct-logo"
                            width="<?php echo esc_attr( $logo['width'] ?? 200 ); ?>"
                            height="<?php echo esc_attr( $logo['height'] ?? 60 ); ?>">
                        <?php else : ?>
                        <span><?php echo esc_html( $name ); ?></span>
                        <?php endif; ?>
                    </th>
                    <?php endforeach; ?>
                </tr>
            </thead>

            <tbody<?php echo $aria( 'rowgroup' ); ?>>
                <?php foreach ( $rows as $row ) :
                    $label  = $row['label']  ?? '';
                    $values = $row['values'] ?? [];
                ?>
                <tr<?php echo $aria( 'row' ); ?>>
                    <th class="momentive-ct-cell momentive-ct-row-header" scope="row"<?php echo $aria( 'rowheader' ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </th>
                    <?php
                    $comp_count = count( $competitors );
                    for ( $vi = 0; $vi < $comp_count; $vi++ ) :
                        $val   = $values[ $vi ] ?? [];
                        $state = $val['state'] ?? 'yes';
                        $note  = $val['note']  ?? '';
                    ?>
                    <td class="momentive-ct-cell" data-state="<?php echo esc_attr( $state ); ?>"<?php echo $aria( 'cell' ); ?>>
                        <?php
                        if ( $table_style === 'text' ) {
                            $state = 'text'; // Text style: always show the custom text.
                        }
                        switch ( $state ) {
                            case 'yes':
                                echo '<span class="momentive-ct-icon is-yes" aria-label="Yes" role="img">'
                                   . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>'
                                   . '</span>';
                                break;
                            case 'no':
                                echo '<span class="momentive-ct-icon is-no" aria-label="No" role="img">'
                                   . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>'
                                   . '</span>';
                                break;
                            case 'partial':
                                echo '<span class="momentive-ct-icon is-partial" aria-label="Partial" role="img">'
                                   . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 13H5v-2h14v2z"/></svg>'
                                   . '</span>';
                                break;
                            case 'text':
                                echo '<span class="momentive-ct-text">' . $ct_linkify( (string) ( $val['custom_text'] ?? '' ) ) . '</span>';
                                break;
                        }
                        if ( $note ) :
                            echo '<span class="momentive-ct-note">' . esc_html( $note ) . '</span>';
                        endif;
                        ?>
                    </td>
                    <?php endfor; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>

        </table>
    </div><!-- .momentive-ct-scroll -->

    <?php if ( $footnote !== '' ) : ?>
    <p class="momentive-ct-footnote"><?php echo $ct_linkify( $footnote ); ?></p>
    <?php endif; ?>

</div><!-- .momentive-ct-wrapper -->
