<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

/**
 * Return a cache version that changes with the attachment or its source file.
 */
function flexipostgridbuilder_get_image_cache_version( $attachment_id ) {
    $attachment_id = absint( $attachment_id );
    if ( ! $attachment_id ) { return ''; }

    $modified = (int) get_post_modified_time( 'U', true, $attachment_id );
    $file     = get_attached_file( $attachment_id, true );
    $filetime = ( $file && file_exists( $file ) ) ? (int) filemtime( $file ) : 0;

    return $attachment_id . '-' . max( $modified, $filetime );
}

/**
 * Add the attachment cache version without removing existing URL arguments.
 */
function flexipostgridbuilder_version_image_url( $url, $attachment_id ) {
    $version = flexipostgridbuilder_get_image_cache_version( $attachment_id );
    return ( $url && $version ) ? add_query_arg( 'fpgv', $version, $url ) : $url;
}

/**
 * Confirm that a cached JPEG is complete before it is returned to the browser.
 */
function flexipostgridbuilder_is_valid_cached_jpeg( $path ) {
    if ( ! $path || ! is_file( $path ) || ! is_readable( $path ) ) { return false; }

    $file_size = @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
    if ( false === $file_size || $file_size < 4 ) { return false; }

    $image_size = function_exists( 'wp_getimagesize' ) ? wp_getimagesize( $path ) : @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
    if ( false === $image_size || empty( $image_size[0] ) || empty( $image_size[1] ) || empty( $image_size[2] ) || IMAGETYPE_JPEG !== (int) $image_size[2] ) { return false; }

    $handle = @fopen( $path, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_fopen
    if ( ! $handle ) { return false; }

    $end = ( 0 === fseek( $handle, -2, SEEK_END ) ) ? fread( $handle, 2 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
    fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

    return "\xFF\xD9" === $end;
}

/**
 * Generate to a unique temporary JPEG, validate it and atomically publish it.
 */
function flexipostgridbuilder_generate_cached_image( $src_path, $dest_path, $dest_url, $width, $height ) {
    $width  = absint( $width );
    $height = absint( $height );
    if ( ! $src_path || ! file_exists( $src_path ) || ! $width || ! $height ) { return ''; }

    $dest_dir = dirname( $dest_path );
    if ( ! is_dir( $dest_dir ) ) { wp_mkdir_p( $dest_dir ); }
    if ( ! is_dir( $dest_dir ) || ! wp_is_writable( $dest_dir ) ) { return ''; }

    clearstatcache( true, $dest_path );
    if ( flexipostgridbuilder_is_valid_cached_jpeg( $dest_path ) ) {
        return esc_url_raw( add_query_arg( 'fpgv', (int) filemtime( $dest_path ), $dest_url ) );
    }

    $tmp_name   = wp_unique_filename( $dest_dir, pathinfo( $dest_path, PATHINFO_FILENAME ) . '-tmp.jpg' );
    $tmp_path   = trailingslashit( $dest_dir ) . $tmp_name;
    $saved_path = '';
    $editor     = wp_get_image_editor( $src_path );

    if ( ! is_wp_error( $editor ) ) {
        if ( method_exists( $editor, 'set_quality' ) ) { $editor->set_quality( 90 ); }
        $resized = $editor->resize( $width, $height, true );

        if ( ! is_wp_error( $resized ) ) {
            $saved = $editor->save( $tmp_path, 'image/jpeg' );

            if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) && flexipostgridbuilder_is_valid_cached_jpeg( $saved['path'] ) ) {
                $saved_path = $saved['path'];

                if ( ! @rename( $saved_path, $dest_path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.rename_rename
                    clearstatcache( true, $dest_path );

                    if ( ! flexipostgridbuilder_is_valid_cached_jpeg( $dest_path ) ) {
                        if ( file_exists( $dest_path ) ) { wp_delete_file( $dest_path ); }
                        @rename( $saved_path, $dest_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.rename_rename
                    }
                }
            }
        }
    }

    foreach ( array_unique( array_filter( array( $tmp_path, $saved_path ) ) ) as $temporary_path ) {
        if ( $temporary_path !== $dest_path && file_exists( $temporary_path ) ) { wp_delete_file( $temporary_path ); }
    }

    clearstatcache( true, $dest_path );

    return flexipostgridbuilder_is_valid_cached_jpeg( $dest_path )
        ? esc_url_raw( add_query_arg( 'fpgv', (int) filemtime( $dest_path ), $dest_url ) )
        : '';
}

// Load posts (already prefixed)
add_action( 'wp_ajax_flexipostgridbuilder_load_posts', 'flexipostgridbuilder_load_posts' );
add_action( 'wp_ajax_nopriv_flexipostgridbuilder_load_posts', 'flexipostgridbuilder_load_posts' ); // For non-logged-in users

function flexipostgridbuilder_load_posts() {
    $fpg_buffer_level = ob_get_level();
    ob_start();

    // Nonce – put first so the sniff sees it
    check_ajax_referer( 'flexipostgridbuilder_grid_nonce', 'security' );

    // Work from a local copy (never touch $_POST again)
    $req = ! empty( $_POST ) ? wp_unslash( $_POST ) : array();

    // Small helper for yes/true/1 flags
    $yn = static function( $key ) use ( $req ) {
        return isset( $req[ $key ] ) && in_array( $req[ $key ], array( 'yes', 'true', '1' ), true );
    };

    // -------- Inputs (sanitized & validated) --------
    $unique_id = isset( $req['unique_id'] ) ? sanitize_text_field( $req['unique_id'] ) : '';

    /** Category: allow 'all' or a slug */
    $raw_category = isset( $req['category'] ) ? sanitize_text_field( $req['category'] ) : 'all';
    $category     = ( 'all' === $raw_category ) ? 'all' : sanitize_title( $raw_category );

    /** Post type: must exist */
    $post_type = isset( $req['post_type'] ) ? sanitize_key( $req['post_type'] ) : 'post';
    if ( ! post_type_exists( $post_type ) ) {
        $post_type = 'post';
    }

    /** Pagination & page size: clamp for safety */
    $paged          = isset( $req['paged'] ) ? max( 1, absint( $req['paged'] ) ) : 1;
    $posts_per_page = isset( $req['posts_per_page'] ) ? absint( $req['posts_per_page'] ) : 6;
    $posts_per_page = min( max( $posts_per_page, 1 ), 50 ); // 1..50

    /** Grid style */
    $grid_style = isset( $req['grid_style'] ) ? sanitize_text_field( $req['grid_style'] ) : 'grid-layout';

    /** Meta controls */
    $show_meta = $yn( 'show_meta' );

    /** Meta options: allowlist ONLY */
    $meta_options = array();
    if ( isset( $req['meta_options'] ) ) {
        $decoded = is_string( $req['meta_options'] ) ? json_decode( $req['meta_options'], true ) : (array) $req['meta_options'];
        $decoded = is_array( $decoded ) ? array_map( 'sanitize_key', $decoded ) : array();
        $allowed_meta = array( 'date', 'author', 'category', 'tags', 'comments' );
        $meta_options = array_values( array_intersect( $decoded, $allowed_meta ) );
    }

    // -------- Images (inputs & helpers) --------
    $image_resolution = isset( $req['image_resolution'] ) ? sanitize_text_field( $req['image_resolution'] ) : 'medium';

    $__fpg_allowed_sizes = array( 'thumbnail', 'medium', 'large', 'full', 'custom', 'custom size', 'custom_size', 'custom-size', 'custom_500', '500x500' );
    if ( ! in_array( strtolower( $image_resolution ), $__fpg_allowed_sizes, true ) ) {
        $image_resolution = 'medium';
    }

    $custom_width     = isset( $req['custom_image_width'] )  ? absint( $req['custom_image_width'] )  : 0;
    $custom_height    = isset( $req['custom_image_height'] ) ? absint( $req['custom_image_height'] ) : 0;

    $ir_raw = (string) $image_resolution;
    $ir     = strtolower( trim( $ir_raw ) );

    $is_custom     = in_array( $ir, array( 'custom', 'custom size', 'custom_size', 'custom-size' ), true );
    $is_custom_500 = ( 'custom_500' === $ir || '500x500' === $ir );

    $show_pagination = $yn( 'show_pagination' );
    $show_filter     = $yn( 'show_filter' );

    $show_image = true;
    if ( isset( $req['show_image'] ) ) {
        $show_image = $yn( 'show_image' );
    } elseif ( isset( $req['show_image_hidden'] ) ) {
        $show_image = $yn( 'show_image_hidden' );
    }

    $hover_animation = isset( $req['hover_animation'] ) ? sanitize_text_field( $req['hover_animation'] ) : '';

    /** Sorting: whitelist */
    $allowed_sort  = array( 'date', 'title', 'modified', 'comment_count', 'menu_order', 'rand' );
    $allowed_order = array( 'ASC', 'DESC' );

    $sort_by = isset( $req['sort_by'] ) ? strtolower( sanitize_key( $req['sort_by'] ) ) : 'date';
    $sort_by = in_array( $sort_by, $allowed_sort, true ) ? $sort_by : 'date';

    $post_order = isset( $req['post_order'] ) ? strtoupper( sanitize_text_field( $req['post_order'] ) ) : 'DESC';
    $post_order = in_array( $post_order, $allowed_order, true ) ? $post_order : 'DESC';

    $random_seed = isset( $req['random_seed'] ) ? absint( $req['random_seed'] ) : 0;
    if ( $random_seed < 1 || $random_seed > 2147483646 ) {
        $random_seed = max( 1, (int) hexdec( substr( md5( $unique_id . '|' . $post_type . '|' . $category ), 0, 7 ) ) );
    }

    // -------- Read more (two UI variants) --------
    if ( in_array( $grid_style, array( 'news-grid-layout-2', 'news-grid-layout' ), true ) ) {
        $show_read_more      = $yn( 'show_read_more_button2' );
        $read_more_text      = isset( $req['read_more_button_text'] )  ? sanitize_text_field( $req['read_more_button_text'] )  : esc_html__( 'Read More', 'flexi-post-grid' );
        $show_read_more_icon = $yn( 'show_read_more_icon2' );
        $read_more_icon      = isset( $req['read_more_button_icon2'] ) ? $req['read_more_button_icon2'] : '';
        $show_read_more_text = $yn( 'show_read_more_text2' );
        $icon_position       = isset( $req['read_more_icon_position2'] ) ? sanitize_text_field( $req['read_more_icon_position2'] ) : 'before';
    } else {
        $show_read_more      = $yn( 'show_read_more_button' );
        $read_more_text      = isset( $req['read_more_button_text2'] ) ? sanitize_text_field( $req['read_more_button_text2'] ) : esc_html__( 'Read More', 'flexi-post-grid' );
        $show_read_more_icon = $yn( 'show_read_more_icon' );
        $read_more_icon      = isset( $req['read_more_button_icon'] )  ? $req['read_more_button_icon']  : '';
        $show_read_more_text = $yn( 'show_read_more_text' );
        $icon_position       = isset( $req['read_more_icon_position'] ) ? sanitize_text_field( $req['read_more_icon_position'] ) : 'before';
    }

    // Normalize both icon inputs (optional but helpful if your UI uses both)
    $icon1_raw = isset( $req['read_more_icon'] )  ? $req['read_more_icon']  : '';
    $icon2_raw = isset( $req['read_more_icon2'] ) ? $req['read_more_icon2'] : '';

    $sanitize_icon_payload = static function( $raw ) {
        if ( is_array( $raw ) ) {
            return array(
                'value'   => isset( $raw['value'] )   ? sanitize_text_field( $raw['value'] )   : '',
                'library' => isset( $raw['library'] ) ? sanitize_text_field( $raw['library'] ) : '',
            );
        }
        return sanitize_text_field( (string) $raw );
    };

    $icon_payload_active = $sanitize_icon_payload( $read_more_icon ); // active icon (from branch)
    $icon_payload_1      = $sanitize_icon_payload( $icon1_raw );
    $icon_payload_2      = $sanitize_icon_payload( $icon2_raw );

    // Icon HTML (escape on output)
    $icon_html = '';
    if ( $show_read_more_icon && ! empty( $read_more_icon ) ) {
        if ( is_array( $read_more_icon ) && ! empty( $read_more_icon['value'] ) ) {
            $icon_arr = array(
                'value'   => sanitize_text_field( $read_more_icon['value'] ),
                'library' => sanitize_text_field( $read_more_icon['library'] ?? '' ),
            );
            $icon_html = \Elementor\Icons_Manager::render_icon( $icon_arr, array( 'aria-hidden' => 'true' ) );
        } elseif ( is_string( $read_more_icon ) ) {
            $icon_html = '<i class="' . esc_attr( sanitize_text_field( $read_more_icon ) ) . '"></i>';
        }
    }
    $icon_html_safe = wp_kses_post( $icon_html );

    // (Global) read more template (link injected per post)
    $read_more_html = '';
    if ( $show_read_more ) {
        $text_html = $show_read_more_text ? esc_html( $read_more_text ) : '';
        if ( 'before' === $icon_position ) {
            $read_more_html = '<a href="%s" class="read-more ' . esc_attr( $hover_animation ) . '" data-hover-animation="' . esc_attr( $hover_animation ) . '">' . $icon_html_safe . ' ' . $text_html . '</a>';
        } else {
            $read_more_html = '<a href="%s" class="read-more ' . esc_attr( $hover_animation ) . '" data-hover-animation="' . esc_attr( $hover_animation ) . '">' . $text_html . ' ' . $icon_html_safe . '</a>';
        }
    }

    // Gutter
    $special_styles = array( 'news-grid-layout-2' );
    $default_gutter = 20;
    $user_gutter    = isset( $req['gutter'] ) ? absint( $req['gutter'] ) : $default_gutter;
    $gutter_raw     = ( in_array( $grid_style, $special_styles, true ) && $user_gutter === $default_gutter ) ? 0 : $user_gutter;
    $gutter         = max( 0, $gutter_raw );

    // Title & excerpt controls
    $show_title     = $yn( 'show_title' );
    $title_tag      = isset( $req['title_tag'] ) ? sanitize_key( $req['title_tag'] ) : 'h3';
    $allowed_title_tags = array( 'h1','h2','h3','h4','h5','h6','p','span','div' );
    if ( ! in_array( $title_tag, $allowed_title_tags, true ) ) { $title_tag = 'h3'; }

    $show_excerpt   = $yn( 'show_excerpt' );
    $excerpt_length = isset( $req['excerpt_length'] ) ? max( 0, absint( $req['excerpt_length'] ) ) : 20;

    // Include / exclude categories can be array or JSON string
    $include_categories = isset( $req['include_categories'] ) ? flexipostgridbuilder_to_int_array( $req['include_categories'] ) : array();
    $exclude_categories = isset( $req['exclude_categories'] ) ? flexipostgridbuilder_to_int_array( $req['exclude_categories'] ) : array();
    $category_ids       = isset( $req['categories'] )         ? flexipostgridbuilder_to_int_array( $req['categories'] )         : array();

    // Include / Exclude posts (IDs) + Offset
    $include_posts = isset( $req['include_posts'] ) ? flexipostgridbuilder_to_int_array( $req['include_posts'] ) : array();
    $exclude_posts = isset( $req['exclude_posts'] ) ? flexipostgridbuilder_to_int_array( $req['exclude_posts'] ) : array();
    $post_offset   = isset( $req['post_offset'] )   ? max( 0, absint( $req['post_offset'] ) ) : 0;


    // ----- Taxonomy detection (use the *real* CPT taxonomy) -----
    $taxonomy = 'category';
    if ( 'post' !== $post_type ) {
        $taxes    = get_object_taxonomies( $post_type, 'names' );
        $taxonomy = ( ! empty( $taxes ) ) ? reset( $taxes ) : '';
    }

    // -------- Query args --------
    $args = array(
        'post_type'           => $post_type,
        'post_status'         => 'publish',
        'ignore_sticky_posts' => true,
        'posts_per_page'      => $posts_per_page,
        'paged'               => $paged,
        'order'               => $post_order,
        'orderby'             => $sort_by,
    );

    if ( 'rand' === $sort_by ) {
        $args['orderby'] = 'RAND(' . $random_seed . ')';
    } else {
        $args['orderby'] = array( $sort_by => $post_order, 'ID' => $post_order );
    }

    // Exclude posts - limit IDs to avoid heavy WP_Query NOT IN performance issue.
    if ( ! empty( $exclude_posts ) ) {
        $exclude_posts = array_slice( array_unique( array_map( 'absint', $exclude_posts ) ), 0, 50 );

        if ( ! empty( $exclude_posts ) ) {
            $args['post__not_in'] = $exclude_posts; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
        }
    }

    // Include posts (Manual) — if set, ONLY these posts
    if ( ! empty( $include_posts ) ) {
        $args['post__in'] = $include_posts;

        // Optional: keep manual order (IDs order)
        $args['orderby'] = 'post__in';
        $args['order']   = 'ASC';
    }

    if ( ! empty( $include_posts ) ) {
        $taxonomy = ''; // disables taxonomy filtering
    }

    // Build optimized tax_query only when taxonomy filters are actually used.
    $tax_query = array();

    if ( $taxonomy && taxonomy_exists( $taxonomy ) ) {

        $include_categories = array_slice( array_unique( array_map( 'absint', $include_categories ) ), 0, 50 );
        $exclude_categories = array_slice( array_unique( array_map( 'absint', $exclude_categories ) ), 0, 50 );
        $category_ids       = array_slice( array_unique( array_map( 'absint', $category_ids ) ), 0, 50 );

        if ( ! empty( $include_categories ) ) {
            $tax_query[] = array(
                'taxonomy'         => $taxonomy,
                'field'            => 'term_id',
                'terms'            => $include_categories,
                'operator'         => 'IN',
                'include_children' => false,
            );
        }

        if ( ! empty( $exclude_categories ) ) {
            $tax_query[] = array(
                'taxonomy'         => $taxonomy,
                'field'            => 'term_id',
                'terms'            => $exclude_categories,
                'operator'         => 'NOT IN',
                'include_children' => false,
            );
        }

        if ( 'all' !== $category ) {
            $category_term = get_term_by( 'slug', $category, $taxonomy );

            if ( $category_term && ! is_wp_error( $category_term ) ) {
                $tax_query[] = array(
                    'taxonomy'         => $taxonomy,
                    'field'            => 'term_id',
                    'terms'            => array( absint( $category_term->term_id ) ),
                    'operator'         => 'IN',
                    'include_children' => false,
                );
            }
        }

        if ( ! empty( $category_ids ) ) {
            $tax_query[] = array(
                'taxonomy'         => $taxonomy,
                'field'            => 'term_id',
                'terms'            => $category_ids,
                'operator'         => 'IN',
                'include_children' => false,
            );
        }
    }

    if ( ! empty( $tax_query ) ) {
        $args['tax_query'] = ( count( $tax_query ) > 1 ) ? array_merge( array( 'relation' => 'AND' ), $tax_query ) : $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
    }


    // ✅ 1) If Include Posts is set, DO NOT disable taxonomy filtering.
    // ❌ REMOVE this from your code (it breaks category filter):
    // if ( ! empty( $include_posts ) ) { $taxonomy = ''; }

    // ✅ Default
    $total_pages = 1;

    /**
     * ✅ Include Posts + Exclude Posts + Category Filter + Offset + Pagination
     * Runs BEFORE WP_Query so final $args are actually used.
     */
    if ( ! empty( $include_posts ) ) {

        // Remove excluded IDs from included list
        if ( ! empty( $exclude_posts ) ) {
            $include_posts = array_values( array_diff( $include_posts, $exclude_posts ) );
        }

        // If you want category filter to work with Include Posts:
        // We must filter the included IDs by tax_query/category, then slice.
        $ids_source = $include_posts;

        if ( ! empty( $args['tax_query'] ) || ( isset( $category ) && 'all' !== $category ) ) {

            $id_args = $args;

            $id_args['fields']         = 'ids';
            $id_args['posts_per_page'] = -1;
            $id_args['paged']          = 1;
            $id_args['no_found_rows']  = true;

            $id_args['post__in'] = $include_posts;
            $id_args['orderby']  = 'post__in';
            $id_args['order']    = 'ASC';

            $matched_ids = get_posts( $id_args );
            $ids_source  = is_array( $matched_ids ) ? array_values( $matched_ids ) : array();
        }

        // Apply OFFSET + PAGED slicing on final IDs list
        $start    = $post_offset + ( ( $paged - 1 ) * $posts_per_page );
        $page_ids = array_slice( $ids_source, $start, $posts_per_page );

        // Total pages based on available IDs AFTER offset
        $available   = max( 0, count( $ids_source ) - $post_offset );
        $total_pages = ( $posts_per_page > 0 ) ? (int) ceil( $available / $posts_per_page ) : 1;
        if ( $total_pages < 1 ) { $total_pages = 1; }

        // Build final query args for this page
        if ( empty( $page_ids ) ) {
            $args['post__in']        = array( 0 ); // return empty
            $args['posts_per_page']  = $posts_per_page;
            $args['paged']           = 1;
        } else {
            $args['post__in']        = $page_ids;
            $args['orderby']         = 'post__in';
            $args['order']           = 'ASC';
            $args['posts_per_page']  = count( $page_ids ); // exact
            $args['paged']           = 1;
        }

        // Important: never use offset in include mode
        unset( $args['offset'] );

    } else {

        // ✅ Normal mode offset with pagination support
        if ( $post_offset > 0 ) {
            $args['offset'] = ( ( $paged - 1 ) * $posts_per_page ) + $post_offset;
            $args['paged']  = 1;
        }
    }

    // ✅ NOW run WP_Query (final $args are ready)
    $query = new WP_Query( $args );

    // ✅ Total pages for NORMAL mode (include mode already computed above)
    if ( empty( $include_posts ) ) {
        $total_pages = intval( $query->max_num_pages );

        if ( $post_offset > 0 ) {
            $found = max( 0, intval( $query->found_posts ) - $post_offset );
            $total_pages = ( $posts_per_page > 0 ) ? (int) ceil( $found / $posts_per_page ) : 1;
            if ( $total_pages < 1 ) { $total_pages = 1; }
        }
    }


    // -------- Response scaffold --------
    $response = array(
        'unique_id'        => $unique_id,
        'posts'            => array(),
        //'total_pages'      => intval( $query->max_num_pages ),
        'total_pages' => $total_pages,
        'current_page'     => $paged,
        'grid_style'       => $grid_style,
        'read_more'        => '', // set per post
        'pagination'       => $show_pagination,
        'filter'           => $show_filter,

        // icon flags & payloads — keep both if your UI uses them
        'show_read_more_icon'  => $show_read_more_icon ? 'yes' : 'no',
        'read_more_icon'       => $icon_payload_active, // active one (from branch)
        'read_more_icon1'      => $icon_payload_1,      // optional: raw #1
        'read_more_icon2'      => $icon_payload_2,      // optional: raw #2
    );

    // -------- Images: defaults --------
    $default_image_full_path = defined( 'FLEXIPOSTGRIDBUILDER_PLACEHOLDER_PATH' ) ? FLEXIPOSTGRIDBUILDER_PLACEHOLDER_PATH : '';
    $default_image_url       = defined( 'FLEXIPOSTGRIDBUILDER_PLACEHOLDER_URL' )  ? FLEXIPOSTGRIDBUILDER_PLACEHOLDER_URL  : '';

    $fallback_image = isset( $req['fallback_image'] ) ? esc_url_raw( $req['fallback_image'] ) : '';

    // -------- Loop --------
    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $post_id = get_the_ID();

            // Build thumbnail URL (normal sizes + Custom Size + 500x500)
            $image_url = '';
            if ( $show_image ) {
                $image_id = get_post_thumbnail_id( $post_id );

                // re-normalize (in case changed earlier)
                $ir_raw = (string) $image_resolution;
                $ir     = strtolower( trim( $ir_raw ) );
                $is_custom     = in_array( $ir, array( 'custom', 'custom size', 'custom_size', 'custom-size' ), true );
                $is_custom_500 = ( 'custom_500' === $ir || '500x500' === $ir );

                if ( $image_id ) {
                    if ( $is_custom_500 || ( $is_custom && ( $custom_width || $custom_height ) ) ) {
                        $w = $is_custom_500 ? 500 : max( 1, (int) $custom_width );
                        $h = $is_custom_500 ? 500 : max( 1, (int) $custom_height );
                        if ( $w && ! $h ) { $h = $w; }
                        if ( $h && ! $w ) { $w = $h; }

                        $src_path = get_attached_file( $image_id, true );

                        if ( $src_path && file_exists( $src_path ) ) {
                            $uploads = wp_upload_dir();

                            if ( empty( $uploads['error'] ) && ! empty( $uploads['path'] ) && ! empty( $uploads['url'] ) ) {
                                $version   = flexipostgridbuilder_get_image_cache_version( $image_id );
                                $dest_name = 'wppostgrid-' . (int) $post_id . '-' . $w . 'x' . $h . '-' . sanitize_file_name( $version ) . '.jpg';
                                $dest_path = trailingslashit( $uploads['path'] ) . $dest_name;
                                $dest_url  = trailingslashit( $uploads['url'] ) . $dest_name;
                                $image_url = flexipostgridbuilder_generate_cached_image( $src_path, $dest_path, $dest_url, $w, $h );
                            }
                        }
                    } else {
                        // Normal registered sizes (thumbnail/medium/large/full)
                        $image_url = get_the_post_thumbnail_url( $post_id, $image_resolution );
                        $image_url = flexipostgridbuilder_version_image_url( $image_url, $image_id );
                    }

                    // Fall back to the original attachment if a requested size cannot be generated.
                    if ( ! $image_url ) {
                        $image_url = wp_get_attachment_image_url( $image_id, 'full' );
                        $image_url = flexipostgridbuilder_version_image_url( $image_url, $image_id );
                    }
                }

                // Fallback URL (user-provided) — don’t try to resize remote URLs
                if ( ! $image_url && $fallback_image ) {
                    $image_url = esc_url( $fallback_image );
                }

                // Last resort: plugin placeholder (also saved as a real file for custom)
                if ( ! $image_url ) {

                    // If user set a custom fallback image in the widget, prefer that directly
                    if ( ! empty( $fallback_image ) ) {
                        $image_url = esc_url_raw( $fallback_image );

                    } elseif ( $default_image_full_path && file_exists( $default_image_full_path ) ) {

                        $uploads = wp_upload_dir();
                        if ( ! empty( $uploads['path'] ) && ! file_exists( $uploads['path'] ) ) {
                            wp_mkdir_p( $uploads['path'] );
                        }

                        // ----- Decide target size for placeholder (you wanted this block) -----
                        $wph = 0;
                        $hph = 0;

                        switch ( $ir ) {
                            case 'thumbnail':
                                $wph = 150;
                                $hph = 150;
                                break;

                            case 'medium':
                                $wph = 300;
                                $hph = 300;
                                break;

                            case 'large':
                                $wph = 1024;
                                $hph = 1024;
                                break;

                            case 'custom_500':
                            case '500x500':
                                $wph = 500;
                                $hph = 500;
                                break;

                            case 'custom':
                            case 'custom size':
                            case 'custom_size':
                            case 'custom-size':
                                $wph = max( 1, (int) $custom_width );
                                $hph = max( 1, (int) $custom_height );
                                if ( $wph && ! $hph ) {
                                    $hph = $wph;
                                }
                                if ( $hph && ! $wph ) {
                                    $wph = $hph;
                                }
                                break;

                            case 'full':
                            default:
                                // no resize, use original placeholder
                                break;
                        }

                        // If no resize requested (full or invalid) → use original placeholder directly
                        if ( ! $wph || ! $hph ) {
                            $image_url = esc_url_raw( $default_image_url );
                        } elseif ( empty( $uploads['error'] ) && ! empty( $uploads['path'] ) && ! empty( $uploads['url'] ) ) {
                            $placeholder_version = (int) filemtime( $default_image_full_path );
                            $dest_name = 'wppostgrid-ph-' . $wph . 'x' . $hph . '-' . $placeholder_version . '.jpg';
                            $dest_path = trailingslashit( $uploads['path'] ) . $dest_name;
                            $dest_url  = trailingslashit( $uploads['url'] ) . $dest_name;
                            $image_url = flexipostgridbuilder_generate_cached_image( $default_image_full_path, $dest_path, $dest_url, $wph, $hph );

                            if ( ! $image_url ) { $image_url = esc_url_raw( $default_image_url ); }
                        } else {
                            $image_url = esc_url_raw( $default_image_url );
                        }

                    } else {
                        // If default placeholder file is missing, still send a safe URL value
                        $image_url = esc_url_raw( $default_image_url );
                    }
                }
            }

            // Meta
            $meta_data = array();
            if ( $show_meta && ! empty( $meta_options ) ) {
                if ( in_array( 'date', $meta_options, true ) )    { $meta_data['date']    = get_the_date(); }
                if ( in_array( 'author', $meta_options, true ) )  { $meta_data['author']  = get_the_author(); }
                if ( in_array( 'category', $meta_options, true ) && $taxonomy ) {
                    $categories = get_the_terms( $post_id, ( 'post' === $post_type ) ? 'category' : $taxonomy );
                    if ( $categories && ! is_wp_error( $categories ) ) {
                        $links = array_map( static function( $cat ) {
                            return '<a href="' . esc_url( get_term_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>';
                        }, $categories );
                        $meta_data['category'] = implode( ', ', $links );
                    } else {
                        $meta_data['category'] = esc_html__( 'Uncategorized', 'flexi-post-grid' );
                    }
                }
                if ( in_array( 'tags', $meta_options, true ) ) { $meta_data['tags'] = wp_kses_post( get_the_tag_list( '', ', ' ) ); }
                if ( in_array( 'comments', $meta_options, true ) ) {
                    $count = get_comments_number( $post_id );
                    /* translators: %s: number of comments. */
                    $comments_text = _n( '%s Comment', '%s Comments', $count, 'flexi-post-grid' );
                    $meta_data['comments'] = esc_html( sprintf( $comments_text, number_format_i18n( $count ) ) );
                }
            }

            // Decode title first (fix &amp;)
            $clean_title = html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' );
            // Title HTML
            $title_html = '';
            if ( $show_title ) {
                $title_html = "<{$title_tag} class='post-title'><a href='" . esc_url( get_permalink() ) . "'>" . esc_html( $clean_title ) . "</a></{$title_tag}>";
            }

            // per-post read-more (inject link)
            $post_read_more = $read_more_html ? sprintf( $read_more_html, esc_url( get_permalink() ) ) : '';

            // Collect
            $response['posts'][] = array(
                'id' => $post_id,
                'title' => $clean_title,
                'title_html'     => $title_html,
                'excerpt'        => $show_excerpt ? wp_trim_words( get_the_excerpt(), $excerpt_length ) : '',
                'link'           => get_permalink(),
                'gutter'         => $gutter,
                'show_read_more' => $show_read_more,
                'read_more_text' => $read_more_text,
                'read_more_html' => $post_read_more,
                'thumbnail'      => $image_url,
                'meta'           => $meta_data,
            );
        }
        wp_reset_postdata();
    } else {
        $response['error'] = esc_html__( 'No posts found.', 'flexi-post-grid' );
    }

    // Editor flag for Elementor
    if ( defined( 'ELEMENTOR_EDITOR' ) && ELEMENTOR_EDITOR ) {
        $response['editor_mode'] = true;
    }

    while ( ob_get_level() > $fpg_buffer_level ) { ob_end_clean(); }
    wp_send_json( $response ); // keep original contract (no extra wrapper)
    wp_die();
}

/**
 * Accept array, JSON string, or comma string and return int array.
 */
function flexipostgridbuilder_to_int_array( $v ) {
    if ( is_string( $v ) ) {
        $d = json_decode( $v, true );
        $v = is_array( $d ) ? $d : explode( ',', $v );
    }
    return array_values( array_filter( array_map( 'intval', (array) $v ) ) );
}

/* ------------------------------------------------------------------------- */
/* Fetch categories (prefix + sanitization)                                  */
/* ------------------------------------------------------------------------- */

// New, prefixed actions (preferred)
add_action( 'wp_ajax_flexipostgridbuilder_fetch_categories', 'flexipostgridbuilder_fetch_categories' );
add_action( 'wp_ajax_nopriv_flexipostgridbuilder_fetch_categories', 'flexipostgridbuilder_fetch_categories' );

function flexipostgridbuilder_fetch_categories() {
    // Nonce
    check_ajax_referer( 'flexipostgridbuilder_grid_nonce', 'security' );

    $req = ! empty( $_POST ) ? wp_unslash( $_POST ) : array();

    if ( empty( $req['post_type'] ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'No post type specified', 'flexi-post-grid' ) ) );
        wp_die();
    }

    $post_type = sanitize_key( $req['post_type'] );
    if ( ! post_type_exists( $post_type ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'Invalid post type', 'flexi-post-grid' ) ) );
        wp_die();
    }

    // Determine taxonomy (prefer hierarchical like categories).
    $taxonomy = '';

    $tax_objects = get_object_taxonomies( $post_type, 'objects' );

    if ( ! empty( $tax_objects ) ) {
        foreach ( $tax_objects as $tax_obj ) {
            if ( ! empty( $tax_obj->hierarchical ) && ! empty( $tax_obj->name ) && taxonomy_exists( $tax_obj->name ) ) {
                $taxonomy = $tax_obj->name;
                break;
            }
        }
    }

    // If selected post type has no hierarchical taxonomy, return empty options.
    // Example: pages usually do not have categories.
    if ( empty( $taxonomy ) ) {
        wp_send_json_success( array() );
        wp_die();
    }


    // Retrieve terms
    $terms = get_terms( array(
        'taxonomy'   => $taxonomy,
        'hide_empty' => false,
    ) );

    $options = array();
    if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
        foreach ( $terms as $term ) {
            $options[ (int) $term->term_id ] = sanitize_text_field( $term->name ); // escape again when outputting HTML
        }
    }

    wp_send_json_success( $options );
    wp_die();
}


// Refresh AJAX nonce after login/session restore.
add_action( 'wp_ajax_flexipostgridbuilder_refresh_nonce', 'flexipostgridbuilder_refresh_nonce' );

function flexipostgridbuilder_refresh_nonce() {
    wp_send_json_success(
        array(
            'security' => wp_create_nonce( 'flexipostgridbuilder_grid_nonce' ),
        )
    );
}

/**
 * Clear only the affected post cache when its featured-image relationship changes.
 */
add_action( 'added_post_meta', 'flexipostgridbuilder_clear_thumbnail_cache', 10, 4 );
add_action( 'updated_post_meta', 'flexipostgridbuilder_clear_thumbnail_cache', 10, 4 );
add_action( 'deleted_post_meta', 'flexipostgridbuilder_clear_thumbnail_cache', 10, 4 );

function flexipostgridbuilder_clear_thumbnail_cache( $meta_id, $post_id, $meta_key ) {
    if ( '_thumbnail_id' !== $meta_key || ! $post_id ) { return; }

    clean_post_cache( $post_id );
    wp_cache_delete( $post_id, 'post_meta' );
}