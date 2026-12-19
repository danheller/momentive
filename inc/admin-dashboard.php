<?php
/**
 * inc/admin-dashboard.php
 *
 * Admin dashboard widgets for the Momentive theme.
 *
 * Replaces inc/rebuild-progress.php (which is no longer needed now that the
 * rebuild is complete). Registers four widgets:
 *
 *  1. Content Overview  — post-type counts, no bar chart
 *  2. Featured Content  — pinned Featured Resources (up to 3) + "Featured"-tagged blog posts + latest resources
 *  3. Quick Links       — one-click shortcuts to common tasks
 *  4. Duplicate Images  — AJAX-powered media-library deduplication tool
 */

if ( ! is_admin() ) return;

// ── Bootstrap ─────────────────────────────────────────────────────────────────

add_action( 'wp_dashboard_setup', 'msw_dash_register_widgets' );
add_action( 'wp_ajax_msw_scan_duplicates', 'msw_dash_ajax_scan_duplicates' );

// ── Widget registration ───────────────────────────────────────────────────────

function msw_dash_register_widgets(): void {
    wp_add_dashboard_widget(
        'msw_content_overview',
        'Content Overview',
        'msw_dash_content_overview_cb',
        null, null, 'side', 'high'
    );
    wp_add_dashboard_widget(
        'msw_featured_content',
        'Featured Content',
        'msw_dash_featured_content_cb',
        null, null, 'normal', 'high'
    );
    wp_add_dashboard_widget(
        'msw_quick_links',
        'Quick Actions',
        'msw_dash_quick_links_cb',
        null, null, 'side', 'high'
    );
    wp_add_dashboard_widget(
        'msw_dup_images',
        'Duplicate Image Finder',
        'msw_dash_dup_images_cb',
        null, null, 'normal', 'default'
    );

    // "Your Recent Posts" — only for users whose account has a linked Person
    // (the byline architecture's definition of an "author"). Registered last
    // with 'high' priority on the normal column so it lands at the top.
    $linked_person_id = msw_dash_current_user_person_id();
    if ( $linked_person_id ) {
        // Titled by the linked Person, not the logged-in user — the two aren't
        // always the same human (e.g. a developer on a shared byline).
        wp_add_dashboard_widget(
            'msw_my_recent_posts',
            'Recent Posts by ' . wp_strip_all_tags( get_the_title( $linked_person_id ) ),
            'msw_dash_my_recent_posts_cb',
            null, null, 'normal', 'high'
        );
    }
}

/**
 * The People post ID linked to the current user (0 if none / not available).
 */
function msw_dash_current_user_person_id(): int {
    if ( ! function_exists( 'msw_resolve_linked_person' ) ) return 0;
    $person_id = (int) msw_resolve_linked_person( get_current_user_id() );
    return ( $person_id && 'people' === get_post_type( $person_id ) ) ? $person_id : 0;
}

// ── Shared styles (injected once via the first widget that runs) ──────────────

$msw_dash_styles_printed = false;

function msw_dash_styles(): void {
    global $msw_dash_styles_printed;
    if ( $msw_dash_styles_printed ) return;
    $msw_dash_styles_printed = true;
    ?>
    <style>
    /* ── shared ── */
    .msw-widget h4 { margin: 0 0 10px; font-size: 12px; text-transform: uppercase;
                     letter-spacing: .06em; color: #888; font-weight: 600; }

    /* ── content overview ── */
    .msw-cpt-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .msw-cpt-table td { padding: 5px 6px; border-bottom: 1px solid #f0f0f0; }
    .msw-cpt-table td:last-child { text-align: right; font-variant-numeric: tabular-nums;
                                   color: #555; white-space: nowrap; }
    .msw-cpt-table tr:last-child td { border-bottom: none; }
    .msw-cpt-table a { text-decoration: none; color: inherit; }
    .msw-cpt-table a:hover { text-decoration: underline; color: #2271b1; }

    /* ── featured content ── */
    .msw-featured-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    @media (max-width: 900px) { .msw-featured-cols { grid-template-columns: 1fr; } }
    .msw-featured-list { list-style: none; margin: 0; padding: 0; }
    .msw-featured-list li { padding: 7px 0; border-bottom: 1px solid #f0f0f0; display: flex;
                            align-items: flex-start; gap: 8px; font-size: 13px; }
    .msw-featured-list li:last-child { border-bottom: none; }
    .msw-featured-list img { width: 48px; height: 36px; object-fit: cover;
                             border-radius: 3px; flex-shrink: 0; }
    .msw-featured-list .msw-no-thumb { width: 48px; height: 36px; background: #f0f0f0;
                                       border-radius: 3px; flex-shrink: 0; }
    .msw-featured-list .msw-post-title { font-weight: 600; display: block;
                                         line-height: 1.3; margin-bottom: 2px; }
    .msw-featured-list .msw-post-meta { color: #888; font-size: 11px; }
    .msw-featured-list a { text-decoration: none; color: inherit; }
    .msw-featured-list a:hover .msw-post-title { text-decoration: underline; color: #2271b1; }
    .msw-empty-note { color: #888; font-size: 12px; font-style: italic; padding: 6px 0; }

    /* ── quick links ── */
    .msw-quick-links { list-style: none; margin: 0; padding: 0; }
    .msw-quick-links li { margin-bottom: 6px; }
    .msw-quick-links a { display: flex; align-items: center; gap: 8px;
                         text-decoration: none; padding: 7px 10px; border-radius: 5px;
                         font-size: 13px; font-weight: 500; color: #1d2327;
                         background: #f6f7f7; transition: background .15s; }
    .msw-quick-links a:hover { background: #e9ecef; color: #2271b1; }
    .msw-quick-links .dashicons { font-size: 16px; width: 16px; height: 16px; color: #888; }

    /* ── duplicate images ── */
    #msw-dup-ui { }
    .msw-dup-controls { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
    .msw-dup-controls .button { }
    #msw-dup-status { font-size: 12px; color: #888; }
    .msw-dup-groups { }
    .msw-dup-group { margin-bottom: 20px; padding-bottom: 16px;
                     border-bottom: 1px solid #e5e5e5; }
    .msw-dup-group:last-child { border-bottom: none; }
    .msw-dup-group-label { font-size: 12px; font-weight: 600; color: #555;
                           margin-bottom: 8px; }
    .msw-dup-items { display: flex; flex-wrap: wrap; gap: 12px; }
    .msw-dup-item { text-align: center; font-size: 11px; }
    .msw-dup-item img { width: 80px; height: 60px; object-fit: cover;
                        border-radius: 4px; display: block; margin-bottom: 4px;
                        border: 2px solid transparent; }
    .msw-dup-item img.msw-dup-first { border-color: #2271b1; }
    .msw-dup-item a { color: #2271b1; text-decoration: none; }
    .msw-dup-item a:hover { text-decoration: underline; }
    .msw-dup-item .msw-dup-size { color: #888; display: block; }
    .msw-dup-item .msw-dup-file { max-width: 80px; overflow: hidden;
                                   text-overflow: ellipsis; white-space: nowrap;
                                   display: block; }
    .msw-dup-none { color: #888; font-size: 13px; font-style: italic; padding: 8px 0; }
    </style>
    <?php
}

// ── Widget 1: Content Overview ────────────────────────────────────────────────

function msw_dash_content_overview_cb(): void {
    msw_dash_styles();

    $cpts = [
        'post'            => 'Blog Posts',
        'page'            => 'Pages',
        'solutions'       => 'Solutions',
        'product'         => 'Products',
        'case-study'      => 'Case Studies',
        'webinar'         => 'Webinars',
        'whitepaper'      => 'Whitepapers',
        'press-article'   => 'Press Articles',
        'guide'           => 'Guides',
        'infographic'     => 'Infographics',
        'event'           => 'Events',
        'video'           => 'Videos',
        'podcast-episode' => 'Podcast Episodes',
        'toolkit'         => 'Toolkits',
        'people'          => 'People',
        'client'          => 'Clients',
        'who-we-serve'    => 'Who We Serve',
        'testimonials'    => 'Testimonials',
        'faq'             => 'FAQs',
    ];

    // One grouped query for every published count, instead of one
    // wp_count_posts() call (= one query) per post type.
    global $wpdb;
    $existing_types = array_keys( array_filter( $cpts, 'post_type_exists', ARRAY_FILTER_USE_KEY ) );
    $counts         = [];
    if ( $existing_types ) {
        $placeholders = implode( ',', array_fill( 0, count( $existing_types ), '%s' ) );
        $results      = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT post_type, COUNT(*) AS n FROM {$wpdb->posts}
                 WHERE post_status = 'publish' AND post_type IN ($placeholders)
                 GROUP BY post_type",
                $existing_types
            ),
            OBJECT_K
        );
        foreach ( (array) $results as $type => $row ) {
            $counts[ $type ] = (int) $row->n;
        }
    }

    $rows = [];
    foreach ( $cpts as $type => $label ) {
        if ( ! post_type_exists( $type ) ) continue;
        $count = $counts[ $type ] ?? 0;
        $obj   = get_post_type_object( $type );
        $rows[] = [
            'label' => $label,
            'count' => (int) $count,
            'link'  => $obj && $obj->show_ui
                ? admin_url( "edit.php?post_type={$type}&post_status=publish" )
                : '',
        ];
    }

    echo '<div class="msw-widget">';
    echo '<table class="msw-cpt-table">';
    foreach ( $rows as $row ) {
        echo '<tr><td>';
        if ( $row['link'] ) {
            echo '<a href="' . esc_url( $row['link'] ) . '">' . esc_html( $row['label'] ) . '</a>';
        } else {
            echo esc_html( $row['label'] );
        }
        echo '</td><td>' . number_format_i18n( $row['count'] ) . '</td></tr>';
    }
    echo '</table></div>';
}

// ── Widget 2: Featured Content ────────────────────────────────────────────────

function msw_dash_featured_content_cb(): void {
    msw_dash_styles();

    // ── Featured Resources (Settings → Featured Content) ─────────────────────
    // Up to three, in display order. Slot 1 is the lead (Resources archive +
    // large homepage card). Slots not pinned by hand are filled from the
    // "featured" tag; anything still empty is topped up with the newest
    // resources by the homepage block (when its "fill" option is on).
    $settings_url = admin_url( 'options-general.php?page=momentive-featured-content' );
    $pinned_ids   = function_exists( 'momentive_get_pinned_resources' )
        ? array_slice( momentive_get_pinned_resources(), 0, 3 )
        : [];
    $featured_ids = function_exists( 'momentive_get_featured_resources' )
        ? momentive_get_featured_resources( 3 )
        : [];

    echo '<div class="msw-widget" style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid #e5e5e5">';
    echo '<h4 style="display:flex;justify-content:space-between;align-items:center">'
        . 'Featured Resources'
        . ' <a href="' . esc_url( $settings_url ) . '" style="font-weight:400;text-transform:none;letter-spacing:0;font-size:11px">Change →</a>'
        . '</h4>';

    if ( $featured_ids ) {
        echo '<ul class="msw-featured-list">';
        foreach ( $featured_ids as $i => $fid ) {
            $type_obj  = get_post_type_object( get_post_type( $fid ) );
            $type_lbl  = $type_obj->labels->singular_name ?? get_post_type( $fid );
            $thumb_url = get_the_post_thumbnail_url( $fid, 'thumbnail' );
            $slot      = $i === 0 ? 'Lead' : (string) ( $i + 1 );
            $source    = in_array( $fid, $pinned_ids, true ) ? 'Pinned' : 'Auto (tagged "featured")';
            echo '<li>';
            if ( $thumb_url ) {
                echo '<img src="' . esc_url( $thumb_url ) . '" alt="" loading="lazy">';
            } else {
                echo '<div class="msw-no-thumb"></div>';
            }
            echo '<div>'
                . '<a href="' . esc_url( get_edit_post_link( $fid, 'raw' ) ) . '">'
                . '<span class="msw-post-title">' . esc_html( get_the_title( $fid ) ) . '</span>'
                . '</a>'
                . '<span class="msw-post-meta">'
                . esc_html( $slot ) . ' &middot; ' . esc_html( $source ) . ' &middot; '
                . esc_html( $type_lbl ) . ' &middot; ' . esc_html( get_the_date( 'M j, Y', $fid ) )
                . ' &middot; <a href="' . esc_url( get_permalink( $fid ) ) . '" target="_blank" rel="noopener">View ↗</a>'
                . '</span>'
                . '</div>';
            echo '</li>';
        }
        echo '</ul>';
    }

    $open_slots = 3 - count( $featured_ids );
    if ( $open_slots > 0 ) {
        echo '<p class="msw-empty-note">'
            . ( $featured_ids ? esc_html( $open_slots ) . ' open slot' . ( $open_slots > 1 ? 's' : '' ) . ' — ' : 'Nothing pinned — ' )
            . 'the homepage tops up with the newest resources. '
            . '<a href="' . esc_url( $settings_url ) . '">Pin up to three →</a></p>';
    }
    echo '</div>';

    // ── Columns: Featured Blog Posts + Latest Resources ───────────────────────
    echo '<div class="msw-widget msw-featured-cols">';

    // ── Section A: Featured Blog Posts (tag: featured) ──────────────────────
    echo '<div>';
    echo '<h4>Featured Blog Posts</h4>';

    $featured_posts = new WP_Query( [
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'tag'            => 'featured',
        'posts_per_page' => 4,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ] );

    // Prime all thumbnail attachments (+ their meta) in one batch, rather than
    // get_the_post_thumbnail_url() fetching them one post at a time in the loop.
    update_post_thumbnail_cache( $featured_posts );

    if ( $featured_posts->have_posts() ) {
        echo '<ul class="msw-featured-list">';
        while ( $featured_posts->have_posts() ) {
            $featured_posts->the_post();
            $thumb_url = get_the_post_thumbnail_url( null, 'thumbnail' );
            $edit_url  = get_edit_post_link( get_the_ID(), 'raw' );
            $view_url  = get_permalink();
            ?>
            <li>
                <?php if ( $thumb_url ) : ?>
                    <img src="<?php echo esc_url( $thumb_url ); ?>" alt="" loading="lazy">
                <?php else : ?>
                    <div class="msw-no-thumb"></div>
                <?php endif; ?>
                <div>
                    <a href="<?php echo esc_url( $edit_url ); ?>">
                        <span class="msw-post-title"><?php the_title(); ?></span>
                    </a>
                    <span class="msw-post-meta">
                        <?php echo get_the_date(); ?> ·
                        <a href="<?php echo esc_url( $view_url ); ?>" target="_blank" rel="noopener">View ↗</a>
                    </span>
                </div>
            </li>
            <?php
        }
        echo '</ul>';

        // Link to manage the "featured" tag
        $tag = get_term_by( 'slug', 'featured', 'post_tag' );
        if ( $tag ) {
            $tag_url = admin_url( 'edit.php?tag=featured' );
            echo '<p style="margin:8px 0 0;font-size:11px"><a href="' . esc_url( $tag_url ) . '">Manage all featured posts →</a></p>';
        }
    } else {
        echo '<p class="msw-empty-note">No posts tagged "featured" found.</p>';
    }
    wp_reset_postdata();
    echo '</div>';

    // ── Section B: Latest Resources (most recently modified across resource CPTs) ─
    echo '<div>';
    echo '<h4>Latest Resources</h4>';

    $resource_types = function_exists( 'momentive_get_resource_post_types' )
        ? momentive_get_resource_post_types()
        : [ 'post', 'case-study', 'webinar', 'whitepaper', 'guide', 'infographic' ];

    // Filter to only registered types
    $resource_types = array_filter( $resource_types, 'post_type_exists' );

    if ( $resource_types ) {
        $latest_resources = new WP_Query( [
            'post_type'      => array_values( $resource_types ),
            'post_status'    => 'publish',
            'posts_per_page' => 5,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        ] );

        update_post_thumbnail_cache( $latest_resources ); // batch-prime thumbnails

        if ( $latest_resources->have_posts() ) {
            $type_labels = [];
            foreach ( array_values( $resource_types ) as $rtype ) {
                $obj = get_post_type_object( $rtype );
                if ( $obj ) $type_labels[ $rtype ] = $obj->labels->singular_name ?? $rtype;
            }

            echo '<ul class="msw-featured-list">';
            while ( $latest_resources->have_posts() ) {
                $latest_resources->the_post();
                $ptype    = get_post_type();
                $type_lbl = $type_labels[ $ptype ] ?? $ptype;
                $edit_url  = get_edit_post_link( get_the_ID(), 'raw' );
                $view_url  = get_permalink();
                $thumb_url = get_the_post_thumbnail_url( null, 'thumbnail' );
                ?>
                <li>
                    <?php if ( $thumb_url ) : ?>
                        <img src="<?php echo esc_url( $thumb_url ); ?>" alt="" loading="lazy">
                    <?php else : ?>
                        <div class="msw-no-thumb"></div>
                    <?php endif; ?>
                    <div>
                        <a href="<?php echo esc_url( $edit_url ); ?>">
                            <span class="msw-post-title"><?php the_title(); ?></span>
                        </a>
                        <span class="msw-post-meta">
                            <?php echo esc_html( $type_lbl ); ?> · Modified <?php echo esc_html( get_the_modified_date() ); ?> ·
                            <a href="<?php echo esc_url( $view_url ); ?>" target="_blank" rel="noopener">View ↗</a>
                        </span>
                    </div>
                </li>
                <?php
            }
            echo '</ul>';
        } else {
            echo '<p class="msw-empty-note">No resources found.</p>';
        }
        wp_reset_postdata();
    } else {
        echo '<p class="msw-empty-note">No resource post types registered.</p>';
    }

    echo '</div>';
    echo '</div>'; // .msw-featured-cols
}

// ── Widget: Your Recent Posts (linked-person authors) ─────────────────────────

/**
 * Lists the most recent posts bylined to the current user's linked Person
 * (widget title: "Recent Posts by {Person name}").
 *
 * "Bylined" means the `post_author_ref` ACF field (NOT post_author — see the
 * byline architecture notes in inc/people.php). The field is a Post Object that
 * may be stored as a bare ID (single) or a serialized array of ID strings
 * (multiple), so both storage shapes are matched.
 */
function msw_dash_my_recent_posts_cb(): void {
    msw_dash_styles();

    $person_id = msw_dash_current_user_person_id();
    if ( ! $person_id ) {
        echo '<p class="msw-empty-note">Your account isn\'t linked to a Person profile yet.</p>';
        return;
    }

    $query = new WP_Query( [
        'post_type'      => array_values( array_filter( [ 'post', 'press-article' ], 'post_type_exists' ) ),
        'post_status'    => [ 'publish', 'future', 'pending', 'draft', 'private' ],
        'posts_per_page' => 8,
        'orderby'        => 'modified',
        'order'          => 'DESC',
        'no_found_rows'  => true,
        'meta_query'     => [
            'relation' => 'OR',
            [ 'key' => 'post_author_ref', 'value' => $person_id,                 'compare' => '=' ],
            [ 'key' => 'post_author_ref', 'value' => '"' . $person_id . '"',     'compare' => 'LIKE' ],
        ],
    ] );

    update_post_thumbnail_cache( $query );

    echo '<div class="msw-widget">';

    if ( $query->have_posts() ) {
        $status_labels = [
            'publish' => 'Published',
            'future'  => 'Scheduled',
            'pending' => 'Pending review',
            'draft'   => 'Draft',
            'private' => 'Private',
        ];

        echo '<ul class="msw-featured-list">';
        while ( $query->have_posts() ) {
            $query->the_post();
            $id        = get_the_ID();
            $status    = get_post_status( $id );
            $thumb_url = get_the_post_thumbnail_url( $id, 'thumbnail' );
            $edit_url  = get_edit_post_link( $id, 'raw' ); // null if user can't edit
            $title     = get_the_title() ?: '(no title)';

            echo '<li>';
            if ( $thumb_url ) {
                echo '<img src="' . esc_url( $thumb_url ) . '" alt="" loading="lazy">';
            } else {
                echo '<div class="msw-no-thumb"></div>';
            }
            echo '<div>';
            if ( $edit_url ) {
                echo '<a href="' . esc_url( $edit_url ) . '"><span class="msw-post-title">' . esc_html( $title ) . '</span></a>';
            } else {
                echo '<span class="msw-post-title">' . esc_html( $title ) . '</span>';
            }
            $type_obj = get_post_type_object( get_post_type( $id ) );
            echo '<span class="msw-post-meta">'
                . esc_html( $type_obj->labels->singular_name ?? '' ) . ' &middot; '
                . esc_html( $status_labels[ $status ] ?? ucfirst( $status ) )
                . ' &middot; ' . esc_html( get_the_modified_date( 'M j, Y', $id ) );
            if ( 'publish' === $status ) {
                echo ' &middot; <a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank" rel="noopener">View ↗</a>';
            } elseif ( $edit_url ) {
                echo ' &middot; <a href="' . esc_url( get_preview_post_link( $id ) ) . '" target="_blank" rel="noopener">Preview ↗</a>';
            }
            echo '</span></div></li>';
        }
        echo '</ul>';

        $all_url = admin_url( 'edit.php?post_type=post' );
        echo '<p style="margin:10px 0 0;font-size:11px"><a href="' . esc_url( $all_url ) . '">All posts →</a>'
            . ' &nbsp;&middot;&nbsp; <a href="' . esc_url( admin_url( 'post-new.php' ) ) . '">Write a new post →</a></p>';
    } else {
        echo '<p class="msw-empty-note">No posts are bylined to ' . esc_html( get_the_title( $person_id ) ) . ' yet. '
            . '<a href="' . esc_url( admin_url( 'post-new.php' ) ) . '">Write one →</a></p>';
    }
    wp_reset_postdata();

    echo '</div>';
}

// ── Widget 3: Quick Links ─────────────────────────────────────────────────────

function msw_dash_quick_links_cb(): void {
    msw_dash_styles();

    $links = [
        [
            'label' => 'Add a Blog Post',
            'icon'  => 'dashicons-edit',
            'url'   => admin_url( 'post-new.php?post_type=post' ),
        ],
        [
            'label' => 'Add a Webinar',
            'type'  => 'webinar', // omitted from the list when this post type isn't registered
            'icon'  => 'dashicons-video-alt2',
            'url'   => admin_url( 'post-new.php?post_type=webinar' ),
        ],
        [
            'label' => 'Add a Case Study',
            'type'  => 'case-study', // omitted from the list when this post type isn't registered
            'icon'  => 'dashicons-businessperson',
            'url'   => admin_url( 'post-new.php?post_type=case-study' ),
        ],
        [
            'label' => 'Add a Whitepaper',
            'type'  => 'whitepaper', // omitted from the list when this post type isn't registered
            'icon'  => 'dashicons-media-document',
            'url'   => admin_url( 'post-new.php?post_type=whitepaper' ),
        ],
        [
            'label' => 'Add a Person',
            'type'  => 'people', // omitted from the list when this post type isn't registered
            'icon'  => 'dashicons-admin-users',
            'url'   => admin_url( 'post-new.php?post_type=people' ),
        ],
        [
            'label' => 'Media Library',
            'icon'  => 'dashicons-format-image',
            'url'   => admin_url( 'upload.php' ),
        ],
        [
            'label' => 'Blog Settings',
            'icon'  => 'dashicons-admin-settings',
            'url'   => admin_url( 'edit.php?page=momentive-blog-settings' ),
        ],
        [
            'label' => 'Featured Content',
            'icon'  => 'dashicons-star-filled',
            'url'   => admin_url( 'options-general.php?page=momentive-featured-content' ),
        ],
        [
            'label' => 'Site Editor',
            'icon'  => 'dashicons-layout',
            'url'   => admin_url( 'site-editor.php' ),
        ],
    ];

    // Drop shortcuts for post types this site doesn't register (feature switched off).
    $links = array_filter( $links, fn( $l ) => empty( $l['type'] ) || post_type_exists( $l['type'] ) );

    echo '<div class="msw-widget"><ul class="msw-quick-links">';
    foreach ( $links as $link ) {
        printf(
            '<li><a href="%s"><span class="dashicons %s"></span>%s</a></li>',
            esc_url( $link['url'] ),
            esc_attr( $link['icon'] ),
            esc_html( $link['label'] )
        );
    }
    echo '</ul></div>';
}

// ── Widget 4: Duplicate Image Finder ─────────────────────────────────────────

function msw_dash_dup_images_cb(): void {
    msw_dash_styles();
    $nonce = wp_create_nonce( 'msw_scan_duplicates' );
    ?>
    <div class="msw-widget" id="msw-dup-ui">
        <p style="font-size:13px;color:#555;margin:0 0 12px">
            Scans the media library for images that appear to be duplicates —
            same file content or visually identical. Blue border = the oldest copy.
        </p>
        <div class="msw-dup-controls">
            <button class="button button-primary" id="msw-dup-scan-btn">Scan for Duplicates</button>
            <span id="msw-dup-status"></span>
        </div>
        <div id="msw-dup-results"></div>
    </div>

    <script>
    (function () {
        var btn    = document.getElementById('msw-dup-scan-btn');
        var status = document.getElementById('msw-dup-status');
        var results= document.getElementById('msw-dup-results');

        btn.addEventListener('click', function () {
            btn.disabled = true;
            btn.textContent = 'Scanning…';
            status.textContent = 'Loading image list…';
            results.innerHTML = '';
            runScan(0, []);
        });

        function runScan(offset, accumulated) {
            var data = new URLSearchParams({
                action: 'msw_scan_duplicates',
                nonce:  <?php echo wp_json_encode( $nonce ); ?>,
                offset: offset
            });

            fetch(ajaxurl, { method: 'POST', body: data })
                .then(function(r){ return r.json(); })
                .then(function(res) {
                    if (!res.success) {
                        status.textContent = 'Error: ' + (res.data || 'unknown');
                        btn.disabled = false;
                        btn.textContent = 'Scan for Duplicates';
                        return;
                    }
                    var d = res.data;
                    // Merge new groups into accumulated
                    accumulated = accumulated.concat(d.groups || []);

                    if (d.done) {
                        status.textContent = 'Done — checked ' + d.total_checked + ' images.';
                        btn.disabled = false;
                        btn.textContent = 'Scan Again';
                        renderResults(accumulated);
                    } else {
                        status.textContent = 'Checked ' + d.checked_so_far + ' of ' + d.total + ' images…';
                        runScan(d.next_offset, accumulated);
                    }
                })
                .catch(function(e) {
                    status.textContent = 'Request failed: ' + e.message;
                    btn.disabled = false;
                    btn.textContent = 'Scan for Duplicates';
                });
        }

        function renderResults(groups) {
            if (!groups.length) {
                results.innerHTML = '<p class="msw-dup-none">✓ No duplicates found.</p>';
                return;
            }
            var html = '<div class="msw-dup-groups">';
            groups.forEach(function(group, gi) {
                html += '<div class="msw-dup-group">';
                html += '<div class="msw-dup-group-label">Group ' + (gi+1) + ' — ' + group.items.length + ' matching images';
                if (group.reason) html += ' <span style="font-weight:400;color:#888">(' + escHtml(group.reason) + ')</span>';
                html += '</div>';
                html += '<div class="msw-dup-items">';
                group.items.forEach(function(item, idx) {
                    html += '<div class="msw-dup-item">';
                    html += '<a href="' + escHtml(item.edit_url) + '" target="_blank">';
                    html += '<img src="' + escHtml(item.thumb) + '" class="' + (idx === 0 ? 'msw-dup-first' : '') + '" loading="lazy">';
                    html += '</a>';
                    html += '<a href="' + escHtml(item.edit_url) + '" target="_blank" class="msw-dup-file" title="' + escHtml(item.filename) + '">' + escHtml(item.filename) + '</a>';
                    html += '<span class="msw-dup-size">' + escHtml(item.size) + '</span>';
                    if (idx === 0) html += '<span style="font-size:10px;color:#2271b1;font-weight:600">oldest</span>';
                    html += '</div>';
                });
                html += '</div></div>';
            });
            html += '</div>';
            results.innerHTML = html;
        }

        function escHtml(str) {
            return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }
    })();
    </script>
    <?php
}

// ── AJAX: Duplicate scanner ───────────────────────────────────────────────────

/**
 * Processes a batch of images from the media library and returns duplicate groups.
 *
 * Strategy (no external API needed):
 *  1. Exact match: same MD5 hash of file contents → guaranteed duplicate
 *  2. Perceptual match: difference hash (dHash) via GD → visually similar images
 *
 * Runs in batches to avoid PHP timeouts. The JS client re-calls until done=true.
 *
 * Response shape:
 *  { done: bool, checked_so_far: int, total: int, total_checked: int,
 *    next_offset: int, groups: [ { reason, items: [{id,thumb,edit_url,filename,size}] } ] }
 */
function msw_dash_ajax_scan_duplicates(): void {
    check_ajax_referer( 'msw_scan_duplicates', 'nonce' );
    if ( ! current_user_can( 'upload_files' ) ) {
        wp_send_json_error( 'Insufficient permissions.' );
    }

    $batch_size  = 100;
    $offset      = max( 0, (int) ( $_POST['offset'] ?? 0 ) );
    $gd_available = function_exists( 'imagecreatefromstring' );

    // ── Fetch batch of image attachments ──────────────────────────────────────
    $query = new WP_Query( [
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'post_mime_type' => 'image',
        'posts_per_page' => $batch_size,
        'offset'         => $offset,
        'orderby'        => 'date',
        'order'          => 'ASC',
        'fields'         => 'ids',
        'no_found_rows'  => false,
    ] );

    $total    = $query->found_posts;
    $ids      = $query->posts;
    $new_offset = $offset + count( $ids );
    $done     = $new_offset >= $total;

    // ── Load existing hash state from a transient ─────────────────────────────
    // We accumulate across batches in a session-like transient keyed by offset.
    // When offset=0, we start fresh.
    $state_key = 'msw_dup_state_' . get_current_user_id();
    if ( $offset === 0 ) {
        delete_transient( $state_key );
        $state = [ 'md5_map' => [], 'dhash_map' => [] ];
    } else {
        $state = get_transient( $state_key ) ?: [ 'md5_map' => [], 'dhash_map' => [] ];
    }

    $md5_map   = &$state['md5_map'];   // md5  → [ id, ... ]
    $dhash_map = &$state['dhash_map']; // dhash → [ id, ... ]

    // ── Process this batch ────────────────────────────────────────────────────
    foreach ( $ids as $id ) {
        $file = get_attached_file( $id );
        if ( ! $file || ! file_exists( $file ) ) continue;

        // 1. MD5 exact match
        $md5 = @md5_file( $file );
        if ( $md5 ) {
            if ( ! isset( $md5_map[ $md5 ] ) ) $md5_map[ $md5 ] = [];
            $md5_map[ $md5 ][] = $id;
        }

        // 2. Perceptual hash (dHash) — only for JPEG/PNG, only if GD is available
        if ( $gd_available ) {
            $dhash = msw_dash_dhash( $file );
            if ( $dhash !== null ) {
                // Group visually-similar hashes (Hamming distance ≤ 6)
                $matched = false;
                foreach ( $dhash_map as $existing_hash => $group_ids ) {
                    if ( msw_dash_hamming( $dhash, $existing_hash ) <= 6 ) {
                        $dhash_map[ $existing_hash ][] = $id;
                        $matched = true;
                        break;
                    }
                }
                if ( ! $matched ) {
                    $dhash_map[ $dhash ] = [ $id ];
                }
            }
        }
    }

    // ── Build groups for this response ────────────────────────────────────────
    $groups = [];

    // Exact duplicates (same MD5 with >1 file)
    foreach ( $md5_map as $md5 => $group_ids ) {
        if ( count( $group_ids ) < 2 ) continue;
        $groups[ 'md5_' . $md5 ] = [
            'reason' => 'identical file',
            'ids'    => $group_ids,
        ];
    }

    // Visual duplicates (same perceptual hash with >1 file, not already caught by MD5)
    $md5_groups_ids = [];
    foreach ( $groups as $g ) {
        foreach ( $g['ids'] as $gid ) $md5_groups_ids[ $gid ] = true;
    }
    foreach ( $dhash_map as $dhash => $group_ids ) {
        if ( count( $group_ids ) < 2 ) continue;
        // Skip if all IDs already appear in an MD5 group
        $new_ids = array_filter( $group_ids, fn( $gid ) => ! isset( $md5_groups_ids[ $gid ] ) );
        if ( count( $new_ids ) < 2 ) continue;
        $groups[ 'dhash_' . $dhash ] = [
            'reason' => 'visually similar',
            'ids'    => array_values( $group_ids ),
        ];
    }

    // ── Format items for the response ─────────────────────────────────────────
    $formatted_groups = [];
    foreach ( $groups as $group ) {
        $items = [];
        foreach ( $group['ids'] as $gid ) {
            $thumb    = wp_get_attachment_image_url( $gid, 'thumbnail' ) ?: '';
            $edit_url = get_edit_post_link( $gid, 'raw' );
            $meta     = wp_get_attachment_metadata( $gid );
            $file_path = get_attached_file( $gid );
            $filesize  = $file_path && file_exists( $file_path )
                ? size_format( filesize( $file_path ) )
                : '?';
            $filename  = basename( $file_path ?: '' );
            $items[] = [
                'id'       => $gid,
                'thumb'    => $thumb,
                'edit_url' => $edit_url,
                'filename' => $filename,
                'size'     => $filesize,
            ];
        }
        if ( count( $items ) >= 2 ) {
            $formatted_groups[] = [
                'reason' => $group['reason'],
                'items'  => $items,
            ];
        }
    }

    // ── Save state and respond ────────────────────────────────────────────────
    if ( ! $done ) {
        set_transient( $state_key, $state, 10 * MINUTE_IN_SECONDS );
    } else {
        delete_transient( $state_key );
    }

    wp_send_json_success( [
        'done'          => $done,
        'total'         => $total,
        'checked_so_far'=> $new_offset,
        'total_checked' => $done ? $total : $new_offset,
        'next_offset'   => $new_offset,
        'groups'        => $done ? $formatted_groups : [], // only send groups on final batch
    ] );
}

// ── Perceptual hashing helpers ────────────────────────────────────────────────

/**
 * Computes a 64-bit difference hash (dHash) for an image file.
 * Returns a hex string, or null if the image can't be processed.
 *
 * dHash works by:
 *  1. Resize to 9×8 pixels (grayscale)
 *  2. For each row, compare adjacent pixels → 64 bits
 *  3. Encode as 16-char hex string
 *
 * Similar images produce hashes with low Hamming distance.
 */
function msw_dash_dhash( string $file ): ?string {
    $mime = mime_content_type( $file );
    $img  = null;

    if ( $mime === 'image/jpeg' || $mime === 'image/jpg' ) {
        $img = @imagecreatefromjpeg( $file );
    } elseif ( $mime === 'image/png' ) {
        $img = @imagecreatefrompng( $file );
    } elseif ( $mime === 'image/gif' ) {
        $img = @imagecreatefromgif( $file );
    } elseif ( $mime === 'image/webp' && function_exists( 'imagecreatefromwebp' ) ) {
        $img = @imagecreatefromwebp( $file );
    }

    if ( ! $img ) return null;

    // Resize to 9×8 grayscale
    $small = imagecreatetruecolor( 9, 8 );
    imagecopyresampled( $small, $img, 0, 0, 0, 0, 9, 8, imagesx( $img ), imagesy( $img ) );
    imagedestroy( $img );

    // Compute dHash: compare adjacent pixels in each row
    $bits = '';
    for ( $y = 0; $y < 8; $y++ ) {
        for ( $x = 0; $x < 8; $x++ ) {
            $left  = imagecolorat( $small, $x,     $y );
            $right = imagecolorat( $small, $x + 1, $y );
            // Luminance approximation from RGB
            $lum_l = msw_dash_luminance( $left );
            $lum_r = msw_dash_luminance( $right );
            $bits .= $lum_l < $lum_r ? '1' : '0';
        }
    }
    imagedestroy( $small );

    // Pack 64 bits → 16 hex chars
    $hex = '';
    for ( $i = 0; $i < 64; $i += 4 ) {
        $hex .= dechex( bindec( substr( $bits, $i, 4 ) ) );
    }
    return $hex;
}

function msw_dash_luminance( int $rgb ): float {
    $r = ( $rgb >> 16 ) & 0xFF;
    $g = ( $rgb >>  8 ) & 0xFF;
    $b =   $rgb         & 0xFF;
    return 0.299 * $r + 0.587 * $g + 0.114 * $b;
}

/**
 * Hamming distance between two hex-encoded hash strings.
 * Lower = more similar. Identical hashes → 0.
 */
function msw_dash_hamming( string $a, string $b ): int {
    if ( strlen( $a ) !== strlen( $b ) ) return PHP_INT_MAX;
    $distance = 0;
    for ( $i = 0, $len = strlen( $a ); $i < $len; $i++ ) {
        $xor   = hexdec( $a[ $i ] ) ^ hexdec( $b[ $i ] );
        // Count bits in nibble
        $distance += substr_count( decbin( $xor ), '1' );
    }
    return $distance;
}
