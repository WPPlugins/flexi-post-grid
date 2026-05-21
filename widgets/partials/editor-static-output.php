<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
// Query for static preview inside Elementor editor
$query = new WP_Query( [
    'post_type'      => $post_type,
    'posts_per_page' => $posts_per_page,
] );

// Fallback image URL
$fallback_image = isset( $settings['fallback_image']['url'] )
    ? esc_url( $settings['fallback_image']['url'] )
    : esc_url( defined( 'FLEXIPOSTGRIDBUILDER_PLACEHOLDER_URL' ) ? FLEXIPOSTGRIDBUILDER_PLACEHOLDER_URL : '' );

// Gutter defaults
$default_gutter = 20;
$user_gutter    = isset( $settings['gutter'] ) ? intval( $settings['gutter'] ) : $default_gutter;

// Clamp user-provided columns (allow 1..12) and build per-instance CSS vars.
$cols        = isset($columns)        ? max(1, min(12, absint($columns)))         : 3;
$cols_tablet = isset($tablet_columns) ? max(1, min(12, absint($tablet_columns)))  : 2;
$cols_mobile = isset($mobile_columns) ? max(1, min(12, absint($mobile_columns)))  : 1;

$gap_px = max(0, (int) $user_gutter);

// If parent already built $style_vars, keep it; otherwise build it here.
if (empty($style_vars)) {
    $style_vars = sprintf(
        '--fpg-cols:%d;--fpg-cols-tablet:%d;--fpg-cols-mobile:%d;gap:%dpx;',
        $cols, $cols_tablet, $cols_mobile, $gap_px
    );
}

// Primary icon: output empty string unless a real icon with value exists AND toggle is on.
$__icon1_arr  = $settings['read_more_button_icon'] ?? [];
$__icon1_json = '';
if ( isset( $settings['show_read_more_icon'] ) && $settings['show_read_more_icon'] === 'yes' ) {
    if ( is_array( $__icon1_arr ) && ! empty( $__icon1_arr['value'] ) ) {
        $__icon1_json = wp_json_encode( $__icon1_arr );
    }
}

// Decide effective mode based on Show Pagination
$__show_pagination = isset( $settings['show_pagination'] ) && $settings['show_pagination'] === 'yes';
$__pagination_mode = $__show_pagination
    ? ( isset( $settings['pagination_mode'] ) ? $settings['pagination_mode'] : 'pagination' )
    : 'none'; // disable all pagination UIs when switch is off
$__load_label = ! empty( $settings['load_more_text'] )
    ? $settings['load_more_text']
    : esc_html__( 'Load More', 'flexi-post-grid' );

// Container with data attributes
echo '<div id="' . esc_attr( $unique_id ) . '" class="blog-posts-container ' . esc_attr( $grid_style ) . '" 
        data-unique-id="' . esc_attr( $unique_id ) . '"
        data-posts-per-page="' . esc_attr( $posts_per_page ) . '" 
        data-post-type="' . esc_attr( $post_type ) . '" 
        data-post-order="' . esc_attr( isset( $settings['post_order'] ) ? $settings['post_order'] : '' ) . '" 
        data-sort-by="' . esc_attr( isset( $settings['sort_by'] ) ? $settings['sort_by'] : '' ) . '"
        data-grid-style="' . esc_attr( $grid_style ) . '" 
        data-title-alignment="' . esc_attr( $title_alignment ) . '"
        data-description-alignment="' . esc_attr( $description_alignment ) . '"
        data-image-resolution="' . esc_attr( isset( $settings['image_resolution'] ) ? $settings['image_resolution'] : '' ) . '" 
        data-custom-image-width="' . esc_attr( isset( $settings['custom_image_width'] ) ? $settings['custom_image_width'] : '' ) . '" 
        data-custom-image-height="' . esc_attr( isset( $settings['custom_image_height'] ) ? $settings['custom_image_height'] : '' ) . '"
        data-show-excerpt="' . esc_attr( $show_excerpt ) . '" 
        data-excerpt-length="' . esc_attr( $excerpt_length ) . '"
        data-pagination-mode="' . esc_attr( $__pagination_mode ) . '"
        data-load-more-text="' . esc_attr( $__load_label ) . '" 
        data-show-meta="' . esc_attr( isset( $settings['show_meta'] ) ? $settings['show_meta'] : '' ) . '"
        data-show-pagination="' . esc_attr( isset( $settings['show_pagination'] ) ? $settings['show_pagination'] : '' ) . '" 
        data-show-filter="' . esc_attr( isset( $settings['show_filter'] ) ? $settings['show_filter'] : '' ) . '"
        data-show-image="' . esc_attr( isset( $settings['show_image'] ) ? $settings['show_image'] : ( isset( $settings['show_image_hidden'] ) ? $settings['show_image_hidden'] : 'yes' ) ) . '"
        data-gutter="' . esc_attr( $user_gutter ) . '"
        data-center-last-row="' . esc_attr( $settings['center_last_row'] ?? '' ) . '"
        
        data-show-read-more="' . esc_attr( isset( $settings['show_read_more_button'] ) ? $settings['show_read_more_button'] : '' ) . '"
        data-read-more-text="' . esc_attr( isset( $settings['read_more_button_text'] ) ? $settings['read_more_button_text'] : '' ) . '"
        data-show-read-more-icon="' . esc_attr( isset( $settings['show_read_more_icon'] ) ? $settings['show_read_more_icon'] : '' ) . '"
        data-show-read-more-text="' . esc_attr( isset( $settings['show_read_more_text'] ) ? $settings['show_read_more_text'] : '' ) . '"
        data-read-more-icon-position="' . esc_attr( isset( $settings['read_more_icon_position'] ) ? $settings['read_more_icon_position'] : '' ) . '"
        data-read-more-icon=\'' . esc_attr( $__icon1_json ) . '\'
        data-show-read-more2="' . esc_attr( isset( $settings['show_read_more_button2'] ) ? $settings['show_read_more_button2'] : '' ) . '"
        data-read-more-text2="' . esc_attr( isset( $settings['read_more_button_text2'] ) ? $settings['read_more_button_text2'] : '' ) . '"
        data-show-read-more-icon2="' . esc_attr( isset( $settings['show_read_more_icon2'] ) ? $settings['show_read_more_icon2'] : '' ) . '"
        data-show-read-more-text2="' . esc_attr( isset( $settings['show_read_more_text2'] ) ? $settings['show_read_more_text2'] : '' ) . '"
        data-read-more-icon-position2="' . esc_attr( isset( $settings['read_more_icon_position2'] ) ? $settings['read_more_icon_position2'] : '' ) . '"
        data-read-more-icon2=\'' . esc_attr( wp_json_encode( $settings['read_more_button_icon2'] ?? array() ) ) . '\'
        data-show-title="' . esc_attr( isset( $settings['show_title'] ) ? $settings['show_title'] : '' ) . '"
        data-title-tag="' . esc_attr( isset( $settings['title_tag'] ) ? $settings['title_tag'] : '' ) . '"
        data-fallback-image="' . esc_url( isset( $settings['fallback_image']['url'] ) ? $settings['fallback_image']['url'] : '' ) . '"
        data-include-categories=\'' . esc_attr( wp_json_encode( $include_categories ) ) . '\'
        data-exclude-categories=\'' . esc_attr( wp_json_encode( $exclude_categories ) ) . '\'
        data-selected-categories=\'' . esc_attr( wp_json_encode( $include_categories ) ) . '\'
        
        data-include-posts="' . esc_attr( isset($settings['include_posts']) ? $settings['include_posts'] : '' ) . '"
        data-exclude-posts="' . esc_attr( isset($settings['exclude_posts']) ? $settings['exclude_posts'] : '' ) . '"
        data-post-offset="' . esc_attr( isset($settings['post_offset']) ? absint($settings['post_offset']) : 0 ) . '"

        data-column="' . esc_attr( $cols ) . '"
        data-column-tablet="' . esc_attr( $cols_tablet ) . '"
        data-column-mobile="' . esc_attr( $cols_mobile ) . '"
        data-show-date-separator="' . esc_attr( isset( $settings['show_date_separator'] ) ? $settings['show_date_separator'] : '' ) . '"
        data-show-category-separator="' . esc_attr( isset( $settings['show_categroy_separator'] ) ? $settings['show_categroy_separator'] : '' ) . '"
        data-hover-animation="' . esc_attr( $hover_animation_class ) . '"
        data-disable-heading-click="' . esc_attr( isset( $settings['disable_heading_click'] ) ? $settings['disable_heading_click'] : '' ) . '"
        data-disable-thumbnail-click="' . esc_attr( isset( $settings['disable_thumbnail_click'] ) ? $settings['disable_thumbnail_click'] : '' ) . '"
        data-disable-meta-click="' . esc_attr( isset( $settings['disable_meta_click'] ) ? $settings['disable_meta_click'] : '' ) . '"
        data-meta-options=\'' . esc_attr( wp_json_encode( is_array( $meta_options ) ? $meta_options : [] ) ) . '\''. ' style="' . esc_attr( $style_vars ) . '">'; 

if ( $query->have_posts() ) {
    while ( $query->have_posts() ) {
        $query->the_post();
        echo '<div class="blog-post">';

        // Title with link
        $allowed_title_tags = array('h1','h2','h3','h4','h5','h6','div','p','span');
        $tag = in_array( $title_tag ?? 'h3', $allowed_title_tags, true ) ? $title_tag : 'h3';
        
        printf(
            '<%1$s class="post-title"><a href="%2$s">%3$s</a></%1$s>',
            esc_attr( $tag ),
            esc_url( get_permalink() ),
            esc_html( get_the_title() )
        );

        // Excerpt (allow basic inline HTML)
        echo '<p>' . wp_kses_post( get_the_excerpt() ) . '</p>';

        // Meta group
        if ( ( $show_meta === 'yes' || $show_meta === true ) && ! empty( $meta_options ) ) {
            echo '<div class="post-meta">';

            if ( in_array( 'date', $meta_options, true ) ) {
                echo '<span class="meta-date">' . esc_html( get_the_date() ) . '</span>';
            }
            if ( in_array( 'author', $meta_options, true ) ) {
                echo '<span class="meta-author">' . esc_html__( 'By', 'flexi-post-grid' ) . ' ' . esc_html( get_the_author() ) . '</span>';
            }
            if ( in_array( 'category', $meta_options, true ) ) {
                echo '<span class="meta-category">' . wp_kses_post( get_the_category_list( ', ' ) ) . '</span>';
            }
            if ( in_array( 'tags', $meta_options, true ) ) {
                echo '<span class="meta-tags">' . wp_kses_post( get_the_tag_list( '', ', ' ) ) . '</span>';
            }
            if ( in_array( 'comments', $meta_options, true ) ) {
                $c = get_comments_number();
                /* translators: %s: number of comments. */
                $comments_i18n = _n( '%s Comment', '%s Comments', $c, 'flexi-post-grid' );
                $comments_text = sprintf( $comments_i18n, number_format_i18n( $c ) );
                echo '<span class="meta-comments">' . esc_html( $comments_text ) . '</span>';
            }

            echo '</div>';
        }

        echo '</div>';
    }
} else {
    echo '<p>' . esc_html__( 'No posts found.', 'flexi-post-grid' ) . '</p>';
}
echo '</div>'; // Close container

// Static pagination placeholder for editor
echo '<div id="pagination-' . esc_attr( $unique_id ) . '" class="pagination1">
        <ul class="pagination">
            <li class="prev disabled" data-page="prev">' . esc_html__( 'Prev', 'flexi-post-grid' ) . '</li>
            <li class="next" data-page="next">' . esc_html__( 'Next', 'flexi-post-grid' ) . '</li>
        </ul>
    </div>';
?>

<?php if ( $__show_pagination && 'load_more' === $__pagination_mode ) : ?>
    <div class="fpg-load-more-wrap">
        <button type="button" class="fpg-load-more"><?php echo esc_html( $__load_label ); ?></button>
    </div>

<?php elseif ( $__show_pagination && 'infinite' === $__pagination_mode ) : ?>
    <div class="fpg-infinite-sentinel" aria-hidden="true"></div>

<?php endif; ?>

<?php if ( $__show_pagination && 'pagination' === $__pagination_mode ) : ?>
    <div id="pagination-<?php echo esc_attr( $unique_id ); ?>" class="pagination1"></div>
<?php endif; ?>