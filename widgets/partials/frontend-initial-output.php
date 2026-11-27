<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Match the existing AJAX request, without changing saved widget settings.
$fpg_request = array();
foreach ( array( 'post_type', 'post_order', 'sort_by', 'image_resolution', 'custom_image_width', 'custom_image_height', 'show_meta', 'show_excerpt', 'show_title', 'title_tag', 'show_filter', 'include_posts', 'exclude_posts', 'post_offset' ) as $fpg_key ) {
    if ( isset( $settings[$fpg_key] ) ) { $fpg_request[$fpg_key] = $settings[$fpg_key]; }
}
$fpg_random_seed = wp_rand( 1, 2147483646 );
$fpg_request = array_merge( $fpg_request, array(
    'unique_id' => $unique_id, 'category' => 'all', 'paged' => 1,
    'posts_per_page' => $posts_per_page, 'grid_style' => $grid_style,
    'random_seed' => $fpg_random_seed, 'meta_options' => $meta_options,
    'include_categories' => $include_categories, 'exclude_categories' => $exclude_categories,
    'show_image' => $settings['show_image'] ?? ( $settings['show_image_hidden'] ?? 'yes' ),
    'excerpt_length' => (int) $excerpt_length ?: 20,
    'fallback_image' => $settings['fallback_image']['url'] ?? '', 'gutter' => $user_gutter,
) );
$fpg_response = flexipostgridbuilder_get_posts_response( $fpg_request );
$fpg_initial_pages = (int) $fpg_response['total_pages'];
$fpg_initial_gap = 'news-grid-layout-2' === $grid_style && 20 === $user_gutter ? 0 : max( 0, $user_gutter );
$fpg_initial_state = array(
    'unique_id' => $unique_id, 'total_pages' => $fpg_initial_pages,
    'posts' => array_map( static function( $post ) { return array( 'id' => $post['id'] ); }, $fpg_response['posts'] ),
);
if ( isset( $fpg_response['error'] ) ) { $fpg_initial_state['error'] = $fpg_response['error']; }

// Match the existing frontend button precedence, including the second variant.
$fpg_button = '';
if ( ( $settings['show_read_more_button'] ?? '' ) === 'yes' || ( $settings['show_read_more_button2'] ?? '' ) === 'yes' ) {
    $fpg_text_on = ( $settings['show_read_more_text'] ?? '' ) === 'yes' || ( $settings['show_read_more_text2'] ?? '' ) === 'yes';
    $fpg_text = ( $settings['read_more_button_text'] ?? '' ) ?: ( ( $settings['read_more_button_text2'] ?? '' ) ?: 'Read More' );
    $fpg_text = $fpg_text_on ? '<span class="read-more-text">' . esc_html( $fpg_text ) . '</span>' : '';
    $fpg_icon_on = ( $settings['show_read_more_icon'] ?? '' ) === 'yes' || ( $settings['show_read_more_icon2'] ?? '' ) === 'yes';
    $fpg_icon = $__icon1_json ? $__icon1_arr : ( $settings['read_more_button_icon2'] ?? array() );
    $fpg_icon_html = '';
    if ( $fpg_icon_on && ! empty( $fpg_icon['value'] ) ) {
        if ( ( $fpg_icon['library'] ?? '' ) === 'svg' && is_array( $fpg_icon['value'] ) ) {
            ob_start();
            \Elementor\Icons_Manager::render_icon( $fpg_icon, array( 'aria-hidden' => 'true' ) );
            $fpg_icon_html = '<i class="read-more-icon-svg">' . ob_get_clean() . '</i>';
        } elseif ( is_string( $fpg_icon['value'] ) ) {
            $fpg_icon_html = '<i class="' . esc_attr( $fpg_icon['value'] ) . '"></i> ';
        }
    }
    $fpg_position = ( $settings['read_more_icon_position'] ?? '' ) ?: ( $settings['read_more_icon_position2'] ?? 'before' );
    $fpg_button = 'after' === $fpg_position ? $fpg_text . ' ' . $fpg_icon_html : $fpg_icon_html . ' ' . $fpg_text;
}

$fpg_wrap = in_array( $grid_style, array( 'news-grid-layout', 'news-grid-layout-2', 'news-grid-layout-3', 'news-grid-layout-5', 'news-grid-layout-4', 'blog-grid-layout-1', 'list-layout', 'list-view', 'portfolio-grid-layout' ), true );
$fpg_initial_html = '';

foreach ( $fpg_response['posts'] as $fpg_post ) {
    $fpg_link = esc_url( $fpg_post['link'] );
    $fpg_initial_html .= '<div class="blog-post blogPosts-' . esc_attr( $unique_id ) . ' loaded" data-fpg-initial-pending style="opacity:0;visibility:hidden;">';

    if ( 'yes' === $fpg_request['show_image'] && $fpg_post['thumbnail'] ) {
        $fpg_initial_html .= '<div class="post-thumbnail"><a href="' . $fpg_link . '"><img src="' . esc_url( $fpg_post['thumbnail'] ) . '" alt="' . esc_attr( $fpg_post['title'] ) . '"></a></div>';
    }

    $fpg_content = '';
    if ( ( $settings['show_meta'] ?? '' ) === 'yes' ) {
        $fpg_content .= '<div class="post-meta">';
        foreach ( array( 'date', 'category', 'tags', 'comments', 'author' ) as $fpg_meta_key ) {
            if ( ! in_array( $fpg_meta_key, $meta_options, true ) || empty( $fpg_post['meta'][$fpg_meta_key] ) ) { continue; }
            $fpg_value = $fpg_post['meta'][$fpg_meta_key];
            $fpg_value = in_array( $fpg_meta_key, array( 'category', 'tags' ), true ) ? wp_kses_post( $fpg_value ) : esc_html( $fpg_value );
            if ( 'category' === $fpg_meta_key && in_array( $grid_style, array( 'news-grid-layout-2', 'news-grid-layout-3', 'blog-grid-layout-1', 'list-view' ), true ) ) { $fpg_value = preg_replace( '/,\s*/', '', $fpg_value ); }
            if ( 'author' === $fpg_meta_key ) { $fpg_value = 'By ' . $fpg_value; }
            $fpg_content .= '<span class="post-' . esc_attr( $fpg_meta_key ) . '">' . $fpg_value . '</span>';
        }
        $fpg_content .= '</div>';
    }

    if ( $show_title ) {
        $fpg_content .= '<' . $title_tag . ' class="post-title" style="text-align:' . esc_attr( $title_alignment ) . '"><a href="' . $fpg_link . '">' . esc_html( $fpg_post['title'] ) . '</a></' . $title_tag . '>';
    }

    if ( 'yes' === $show_excerpt && $fpg_post['excerpt'] ) {
        $fpg_content .= '<p class="post-excerpt" style="text-align:' . esc_attr( $description_alignment ) . '">' . wp_kses_post( $fpg_post['excerpt'] ) . '</p>';
    }

    if ( ( $settings['show_read_more_button'] ?? '' ) === 'yes' || ( $settings['show_read_more_button2'] ?? '' ) === 'yes' ) {
        $fpg_content .= '<a class="read-more ' . esc_attr( $hover_animation_class ) . '" data-hover-animation="' . esc_attr( $hover_animation_class ) . '" href="' . $fpg_link . '">' . $fpg_button . '</a>';
    }

    $fpg_initial_html .= ( $fpg_wrap && $fpg_content ? '<div class="news-grid-content">' . $fpg_content . '</div>' : $fpg_content ) . '</div>';
}

if ( isset( $fpg_response['error'] ) ) { $fpg_initial_html = '<p>' . esc_html( $fpg_response['error'] ) . '</p>'; }
