<?php
/**
 * Blog Grid Widget for Elementor.
 *
 * @package Flexi Post Grid
 */

namespace flexipostgridbuilder\Widgets; // MUST be the first statement (comments allowed above).

// Elementor imports must come immediately after namespace.
use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Dimension;
use WP_Query;

// Security: ABSPATH guard comes AFTER namespace/use in namespaced files.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Blog_Grid_Widget extends Widget_Base {
    public function get_name() {
        return 'blog_grid_filter';
    }

    public function get_title() {
        return __('Flexi Post Grid - Post Grid with Filter', 'flexi-post-grid');
    }

    public function get_icon() {
        return 'eicon-post-list';
    }

    public function get_categories() {
        return ['flexipostgridbuilder-widgets'];
    }

    protected function register_controls() {
        require __DIR__ . '/blog-grid-controls-content.php';
        require __DIR__ . '/blog-grid-controls-style.php';
    }

    private function get_category_options($post_type) {
        $options = [];
    
        // Get all taxonomies for the given post type
        $taxonomies = get_object_taxonomies($post_type, 'objects');
    
        foreach ($taxonomies as $taxonomy) {
            if ($taxonomy->hierarchical) { // Only include hierarchical taxonomies (like categories)
                $terms = get_terms(['taxonomy' => $taxonomy->name, 'hide_empty' => false]);
    
                foreach ($terms as $term) {
                    $options[$term->term_id] = $term->name;
                }
            }
        }
    
        return $options;
    }
    
    private function get_available_post_types() {
        $post_types = get_post_types(['public' => true], 'objects');
        $options = [];
    
        // Admin-included post types
        $user_included = get_option('flexipostgridbuilder_included_post_types', []);
        if (!is_array($user_included)) {
            $user_included = [];
        }
    
        foreach ($post_types as $post_type) {
            $slug = $post_type->name;
    
            // Default Exclusion Logic
            $should_exclude = (
                $slug === 'attachment' ||
                (isset($post_type->labels->name) &&
                preg_match('/(template|header|footer|elementor|floating|block|navigation)/i', $post_type->labels->name))
            );
    
            // If allowed by default OR manually included
            if (
                (!$should_exclude && (post_type_supports($slug, 'title') || post_type_supports($slug, 'editor'))) ||
                in_array($slug, $user_included)
            ) {
                $options[$slug] = $post_type->label;
            }
        }
    
        return $options;
    }
    
    protected function render() {
    
        // ===== Settings Extraction ===== //
            
        $settings = $this->get_settings_for_display();
        $post_type = $settings['post_type'] ?? 'post';
        $include_categories = !empty($settings['include_categories']) ? $settings['include_categories'] : [];
        $exclude_categories = !empty($settings['exclude_categories']) ? $settings['exclude_categories'] : [];
          
        $widget_id = $this->get_id(); // Unique ID for each instance
        $unique_id = 'blog-posts-container-' . uniqid();
        $posts_per_page = !empty($settings['posts_per_page']) ? $settings['posts_per_page'] : 6;
        
        $grid_style      = !empty($settings['grid_style']) ? $settings['grid_style'] : 'grid-layout';
        $columns         = isset($settings['columns']) ? absint($settings['columns']) : 3;
        $tablet_columns  = isset($settings['columns_tablet']) ? absint($settings['columns_tablet']) : 2;
        $mobile_columns  = isset($settings['columns_mobile']) ? absint($settings['columns_mobile']) : 1;
        $show_meta = !empty($settings['show_meta']) ? $settings['show_meta'] : 'yes';
        
        $show_excerpt = isset($settings['show_excerpt']) && $settings['show_excerpt'] === 'yes' ? 'yes' : 'no';
        $excerpt_length = isset($settings['excerpt_length']) ? intval($settings['excerpt_length']) : 20;
        
        $title_alignment = isset($settings['title_alignment']) ? $settings['title_alignment'] : 'center';
        $description_alignment = isset($settings['description_alignment']) ? $settings['description_alignment'] : 'center';
        
        // Ensure `meta_options` is always an array
        $meta_options = !empty($settings['meta_options']) ? $settings['meta_options'] : [];
        
        
        // Encode for HTML attributes (printed later inside data-meta-options)
        $meta_json = wp_json_encode( is_array( $meta_options ) ? $meta_options : [] );
    
        // Detect if we are in Elementor editor
        $is_editor = \Elementor\Plugin::$instance->editor->is_edit_mode();
        
        // ===== Taxonomy Setup ===== //
        $taxonomies = get_object_taxonomies($post_type, 'names');
        $taxonomy = ($post_type === 'post') ? 'category' : (!empty($taxonomies) ? $taxonomies[0] : '');
        
        // Title settings
        $show_title = isset($settings['show_title']) && $settings['show_title'] === 'yes';
        $allowed_tags = ['h1','h2','h3','h4','h5','h6','div','p'];
        $title_tag    = in_array( $settings['title_tag'] ?? 'h3', $allowed_tags, true ) ? $settings['title_tag'] : 'h3';
    
        
        $show_pagination = isset($settings['show_pagination']) && $settings['show_pagination'] === 'yes' ? 'yes' : 'no';
        $show_filter = isset($settings['show_filter']) && $settings['show_filter'] === 'yes' ? 'yes' : 'no';
        
        $hover_animation_class = !empty($settings['button_hover_animation']) ? 'elementor-animation-' . $settings['button_hover_animation'] : '';
        
        // NEW: Pagination Mode values for partials
        $pagination_mode = $settings['pagination_mode'] ?? 'pagination'; // pagination | load_more | infinite
        $load_more_text  = !empty($settings['load_more_text']) ? $settings['load_more_text'] : esc_html__('Load More', 'flexi-post-grid');


        
        // ===== Dynamic Category Options Update ===== //
        $categories = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => true]);
        $options = [];
        
        if (!is_wp_error($categories)) {
            foreach ($categories as $term) {
                $options[$term->term_id] = $term->name;
            }
        }
        
        $this->update_control('include_categories', ['options' => $options]);
        $this->update_control('exclude_categories', ['options' => $options]);
        
        // ===== Custom Inline Styles (via enqueue API) ===== //
        if ( ! empty( $settings['custom_css'] ) ) {
            $raw_custom = wp_strip_all_tags( $settings['custom_css'] );
            $attr_value = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $unique_id );
            $scoped_css = '.blog-grid-filter[data-unique-id="' . $attr_value . '"] ' . $raw_custom;
            wp_add_inline_style( 'flexipostgridbuilder-style', $scoped_css );
        }
        
        // Grid CSS via per-instance variables (consumed by the container style attr)
        $cols        = max(1, (int) $columns);
        $cols_tablet = max(1, (int) $tablet_columns);
        $cols_mobile = max(1, (int) $mobile_columns);
        $gutter_px   = isset($settings['gutter']) ? (int) $settings['gutter'] : 20;
        
        $style_vars = sprintf(
            '--fpg-cols:%d;--fpg-cols-tablet:%d;--fpg-cols-mobile:%d;gap:%dpx;',
            $cols, $cols_tablet, $cols_mobile, $gutter_px
        );
        
        // NEW: make available to partials without changing structure
        $fpg_runtime_pagination_mode = $pagination_mode;
        $fpg_runtime_load_more_text  = $load_more_text;
        $fpg_runtime_style_vars      = $style_vars;
        $fpg_runtime_title_tag       = $title_tag;
        $fpg_runtime_fallback_image  = $settings['fallback_image']['url'] ?? '';

        // Render the existing loader immediately instead of waiting for deferred JS.
        echo '<div class="blog-grid-filter loading" data-unique-id="' . esc_attr($unique_id) . '">';
        // Always show for 'post' type and check archive for custom post types
        // Always show for 'post' type and check archive for custom post types
        if ($post_type === 'post' || (post_type_exists($post_type) && get_post_type_object($post_type)->has_archive)) {
            // Get taxonomy for the selected post type
            $taxonomy = ($post_type === 'post') ? 'category' : get_object_taxonomies($post_type, 'names')[0];
            
            $categories = get_terms([
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
            ]);
    
            // Category Filter
            $included = $settings['include_categories'] ?? [];
            $excluded = $settings['exclude_categories'] ?? [];
            
            
            // Filter categories based on include/exclude
            $filtered_categories = array_filter($categories, function ($category) use ($included, $excluded) {
                $id = $category->term_id;
            
                if (!empty($included) && !in_array($id, $included)) {
                    return false;
                }
            
                if (!empty($excluded) && in_array($id, $excluded)) {
                    return false;
                }
            
                return true;
            });
            
            // Output HTML
            if (!empty($filtered_categories)) {
                echo '<ul class="category-filter" data-unique-id="' . esc_attr($unique_id) . '">';
                echo '<li data-category="all" class="active">' . esc_html__('All', 'flexi-post-grid') . '</li>'; // Localized “All”
                foreach ($filtered_categories as $category) {
                    echo '<li data-category="' . esc_attr($category->slug) . '">' . esc_html($category->name) . '</li>';
                }
                echo '</ul>';
            }
        }
        //Show static posts in Elementor editor to avoid AJAX issues
        if ($is_editor) {
            // Static output with WP_Query
            include __DIR__ . '/partials/editor-static-output.php';
        } else {
            // Dynamic AJAX container only
            include __DIR__ . '/partials/frontend-ajax-output.php';
        }
        echo '</div>'; // Close .blog-grid-filter
    }
}
?>