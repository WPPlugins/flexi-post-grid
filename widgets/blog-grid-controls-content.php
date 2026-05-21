<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
/** @var \Elementor\Widget_Base $this */
use Elementor\Utils;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Repeater;
// Add more if your content controls need them

// Safe PRO URL fallback for RAW_HTML cards
$wppg_pro_url = defined('FLEXIPOSTGRIDBUILDER_PRO_URL') ? FLEXIPOSTGRIDBUILDER_PRO_URL : '#';

$this->start_controls_section('content_section', [
    'label' => __('Content', 'flexi-post-grid'),
    'tab'   => Controls_Manager::TAB_CONTENT,
]);


//Post Type Control (Fixed: No redeclaration)
$this->add_control('post_type', [
    'label'   => __('Post Type', 'flexi-post-grid'),
    'type'    => Controls_Manager::SELECT,
    'options' => $this->get_available_post_types(),
    'default' => 'post',
]);

//Include Categories (Will be updated via AJAX)
$this->add_control('include_categories', [
    'label'    => __('Include Categories', 'flexi-post-grid'),
    'type'     => Controls_Manager::SELECT2,
    'options'  => [], // Initially empty
    'multiple' => true,
]);

//Exclude Categories (Will be updated via AJAX)
$this->add_control('exclude_categories', [
    'label'    => __('Exclude Categories', 'flexi-post-grid'),
    'type'     => Controls_Manager::SELECT2,
    'options'  => [], // Initially empty
    'multiple' => true,
]);

// ===============================
// Include/Exclude Posts + Offset
// ===============================

$this->add_control(
    'include_posts',
    [
        'label'       => __( 'Include Posts (IDs)', 'flexi-post-grid' ),
        'type'        => Controls_Manager::TEXT,
        'label_block' => true,
        'description' => __( 'Comma-separated Post IDs. Example: 12,45,78. If set, ONLY these posts will show (still supports pagination).', 'flexi-post-grid' ),
    ]
);

$this->add_control(
    'exclude_posts',
    [
        'label'       => __( 'Exclude Posts (IDs)', 'flexi-post-grid' ),
        'type'        => Controls_Manager::TEXT,
        'label_block' => true,
        'description' => __( 'Comma-separated Post IDs. Example: 12,45,78.', 'flexi-post-grid' ),
    ]
);

$this->add_control(
    'post_offset',
    [
        'label'       => __( 'Post Offset', 'flexi-post-grid' ),
        'type'        => Controls_Manager::NUMBER,
        'min'         => 0,
        'step'        => 1,
        'default'     => 0,
        'description' => __( 'Skip first N posts (pagination will still work).', 'flexi-post-grid' ),
    ]
);



$this->add_control('posts_per_page', [
    'label'   => __('Posts Per Page', 'flexi-post-grid'),
    'type'    => Controls_Manager::NUMBER,
    'default' => 6,
]);

$this->add_control(
    'post_order',
    [
        'label'   => __('Post Order', 'flexi-post-grid'),
        'type'    => \Elementor\Controls_Manager::SELECT,
        'default' => 'DESC',
        'options' => [
            'DESC' => __('Descending', 'flexi-post-grid'),
            'ASC'  => __('Ascending', 'flexi-post-grid'),
        ],
    ]
);

$this->add_control(
    'sort_by',
    [
        'label'   => __('Sort By', 'flexi-post-grid'),
        'type'    => \Elementor\Controls_Manager::SELECT,
        'default' => 'date',
        'options' => [
            'date'       => __('Date', 'flexi-post-grid'),
            'title'      => __('Title', 'flexi-post-grid'),
            'author'     => __('Author', 'flexi-post-grid'),
            'comment_count' => __('Comment Count', 'flexi-post-grid'),
            'rand'       => __('Random', 'flexi-post-grid'),
        ],
    ]
);

$this->end_controls_section();

// Free build: screenshot-style upsell card (centered layout, dark gradient, glowing CTA).
$this->start_controls_section('custom_fields_section', [
    'label' => __('Custom Fields', 'flexi-post-grid'),
    'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
]);

$this->add_control(
    'custom_fields_upsell',
    [
        'type' => \Elementor\Controls_Manager::RAW_HTML,
        // @comment Static, reviewer-safe link to your Pro page.
        'raw'  => sprintf(
            '<div class="pg-upsell-card pg-upsell-dark" role="region" aria-label="%1$s">
                <div class="pg-upsell-icon-blob" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" focusable="false">
                        <rect x="3" y="3"  width="7" height="7" rx="3"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="3"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="3"></rect>
                        <rect x="14" y="14" width="7" height="7" rx="3"></rect>
                    </svg>
                </div>
                <div class="pg-upsell-text">
                    <strong class="pg-upsell-title">%2$s</strong>
                    <p class="pg-upsell-desc">%3$s</p>
                </div>
                <a class="pg-cta-pill" href="%4$s" target="_blank" rel="noopener">
                    <span>%5$s</span>
                    <svg class="pg-cta-arrow" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
                        <path d="M5 12h12M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>',
            esc_attr__( 'Custom Fields', 'flexi-post-grid' ),
            esc_html__( 'Custom Fields is a Pro feature', 'flexi-post-grid' ),
            esc_html__( 'Create labeled repeater fields and show them under each post.', 'flexi-post-grid' ),
            esc_url( $wppg_pro_url ),
            esc_html__( 'Upgrade', 'flexi-post-grid' )
        ),
        'content_classes' => 'pg-control-spaced',
    ]
);

$this->end_controls_section();


$this->start_controls_section('grid_spacing_and_columns', [
    'label' => __('Grid Spacing and Columns', 'flexi-post-grid'),
    'tab'   => Controls_Manager::TAB_CONTENT,
]);
// Responsive Columns Selection
$this->add_responsive_control(
    'columns',
    [
        'label'   => __('Number of Columns', 'flexi-post-grid'),
        'type'    => Controls_Manager::NUMBER,
        'default' => 3,
        'min'     => 1,
        'max'     => 6,
        'desktop_default' => 3,
        'tablet_default'  => 2,
        'mobile_default'  => 1,
    ]
);

$this->add_control(
    'gutter',
    [
        'label' => __('Gutter Space', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::NUMBER,
        'default' => 20, // Default gutter space
        'min' => 0,
        'step' => 1,
    ]
);

$this->add_control(
    'center_last_row',
    [
        'label'        => esc_html__( 'Center Last Row', 'flexi-post-grid' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'label_on'     => esc_html__( 'Yes', 'flexi-post-grid' ),
        'label_off'    => esc_html__( 'No', 'flexi-post-grid' ),
        'return_value' => 'yes',
        'default'      => '',
        'description'  => esc_html__( 'Horizontally center incomplete last row items in the grid.', 'flexi-post-grid' ),
    ]
);

$this->end_controls_section();

$this->start_controls_section('grid_html_elements_setting', [
    'label' => __('Grid HTML Setting', 'flexi-post-grid'),
    'tab'   => Controls_Manager::TAB_CONTENT,
]);

$this->add_control(
    'show_title',
    [
        'label'        => __('Show Title', 'flexi-post-grid'),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'label_on'     => __('Show', 'flexi-post-grid'),
        'label_off'    => __('Hide', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'yes',
    ]
);

$this->add_control(
    'title_tag',
    [
        'label'   => __('Title HTML Tag', 'flexi-post-grid'),
        'type'    => \Elementor\Controls_Manager::SELECT,
        'default' => 'h3',
        'options' => [
            'h1' => __('H1', 'flexi-post-grid'),
            'h2' => __('H2', 'flexi-post-grid'),
            'h3' => __('H3', 'flexi-post-grid'),
            'h4' => __('H4', 'flexi-post-grid'),
            'h5' => __('H5', 'flexi-post-grid'),
            'h6' => __('H6', 'flexi-post-grid'),
            'p'  => __('Paragraph', 'flexi-post-grid'),
            'span' => __('Span', 'flexi-post-grid'),
        ],
    ]
);


$this->add_control(
    'show_excerpt',
    [
        'label'        => __('Show Excerpt', 'flexi-post-grid'),
        'type'         => Controls_Manager::SWITCHER,
        'label_on'     => __('Yes', 'flexi-post-grid'),
        'label_off'    => __('No', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'no',
    ]
);

$this->add_control(
    'excerpt_length',
    [
        'label'   => __('Excerpt Word Limit', 'flexi-post-grid'),
        'type'    => Controls_Manager::NUMBER,
        'default' => 20,
        'condition' => [
            'show_excerpt' => 'yes',
        ],
    ]
);

$this->end_controls_section();

$this->start_controls_section('post_meta_setting', [
    'label' => __('Post Meta Setting', 'flexi-post-grid'),
    'tab'   => Controls_Manager::TAB_CONTENT,
]);

// Meta Settings
$this->add_control(
    'show_meta',
    [
        'label'        => __('Show Meta Data', 'flexi-post-grid'),
        'type'         => Controls_Manager::SWITCHER,
        'label_on'     => __('Yes', 'flexi-post-grid'),
        'label_off'    => __('No', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'yes',
    ]
);

$this->add_control(
    'meta_options',
    [
        'label' => __('Meta Options', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SELECT2,
        'options' => [
            'date' => __('Date', 'flexi-post-grid'),
            'author' => __('Author', 'flexi-post-grid'),
            'category' => __('Category', 'flexi-post-grid'), //Add 'category'
            'tags' => __('Tags', 'flexi-post-grid'),
            'comments' => __('Comments', 'flexi-post-grid'),
        ],
        'multiple' => true,
        'label_block' => true,
        'default' => ['date', 'author', 'category'] //Default category selected
    ]
);

$this->end_controls_section();

$this->start_controls_section('grid_pagination_setting', [
    'label' => __('Grid Paginatio and Filter', 'flexi-post-grid'),
    'tab'   => Controls_Manager::TAB_CONTENT,
]);

$this->add_control(
    'show_pagination',
    [
        'label'        => __('Show Pagination', 'flexi-post-grid'),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'label_on'     => __('Show', 'flexi-post-grid'),
        'label_off'    => __('Hide', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'yes',
    ]
);

// Pagination Mode (Select)
$this->add_control(
    'pagination_mode',
    [
        'label'   => esc_html__('Pagination Mode', 'flexi-post-grid'),
        'type'    => \Elementor\Controls_Manager::SELECT,
        'default' => 'pagination', // pagination | load_more | infinite
        'options' => [
            'pagination'   => esc_html__('Classic Pagination', 'flexi-post-grid'),
            'load_more'    => esc_html__('Load More Button (AJAX)', 'flexi-post-grid'),
            'infinite'     => esc_html__('Infinite Scroll (AJAX)', 'flexi-post-grid'),
        ],
        'condition' => [ // 👈 NEW
            'show_pagination' => 'yes',
        ],
    ]
);

$this->add_control(
    'show_filter',
    [
        'label'        => __('Show Filter', 'flexi-post-grid'),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'label_on'     => __('Show', 'flexi-post-grid'),
        'label_off'    => __('Hide', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'yes',
    ]
);

$this->end_controls_section();

$this->start_controls_section('grid_button_setting', [
    'label' => __('Grid Button Setting', 'flexi-post-grid'),
    'tab'   => Controls_Manager::TAB_CONTENT,
]);

//==================== NON-portfolio styles (default ON) ====================
$this->add_control(
    'show_read_more_button',
    [
        'label'        => __('Show Read More Button', 'flexi-post-grid'),
        'type'         => Controls_Manager::SWITCHER,
        'label_on'     => __('Show', 'flexi-post-grid'),
        'label_off'    => __('Hide', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'yes',
        'condition'    => [
            'grid_style!' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'read_more_button_text',
    [
        'label'     => __('Read More Button Text', 'flexi-post-grid'),
        'type'      => Controls_Manager::TEXT,
        'default'   => __('Read More', 'flexi-post-grid'),
        'condition' => [
            'show_read_more_button' => 'yes',
            'grid_style!' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'read_more_button_icon',
    [
        'label'     => __('Button Icon', 'flexi-post-grid'),
        'type'      => Controls_Manager::ICONS,
        'default'   => [
            'value'   => 'fas fa-arrow-right',
            'library' => 'solid',
        ],
        'condition' => [
            'show_read_more_button' => 'yes',
            'grid_style!' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'show_read_more_icon',
    [
        'label'        => __('Show Button Icon', 'flexi-post-grid'),
        'type'         => Controls_Manager::SWITCHER,
        'label_on'     => __('Show', 'flexi-post-grid'),
        'label_off'    => __('Hide', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'no',
        'condition'    => [
            'show_read_more_button' => 'yes',
            'grid_style!' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'show_read_more_text',
    [
        'label'        => __('Show Button Text', 'flexi-post-grid'),
        'type'         => Controls_Manager::SWITCHER,
        'label_on'     => __('Show', 'flexi-post-grid'),
        'label_off'    => __('Hide', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'yes',
        'condition'    => [
            'show_read_more_button' => 'yes',
            'grid_style!' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'read_more_icon_position',
    [
        'label'     => __('Icon Position', 'flexi-post-grid'),
        'type'      => Controls_Manager::SELECT,
        'options'   => [
            'before' => __('Before Text', 'flexi-post-grid'),
            'after'  => __('After Text', 'flexi-post-grid'),
        ],
        'default'   => 'before',
        'condition' => [
            'show_read_more_icon' => 'yes',
            'grid_style!' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

//==================== Box grid layout only (default OFF) ====================
$this->add_control(
    'show_read_more_button2',
    [
        'label'        => __('Show Read More Button', 'flexi-post-grid'),
        'type'         => Controls_Manager::SWITCHER,
        'label_on'     => __('Show', 'flexi-post-grid'),
        'label_off'    => __('Hide', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'no',
        'condition'    => [
            'grid_style' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'read_more_button_text2',
    [
        'label'     => __('Read More Button Text', 'flexi-post-grid'),
        'type'      => Controls_Manager::TEXT,
        'default'   => __('Read More', 'flexi-post-grid'),
        'condition' => [
            'show_read_more_button2' => 'yes',
            'grid_style' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'read_more_button_icon2',
    [
        'label'     => __('Button Icon', 'flexi-post-grid'),
        'type'      => Controls_Manager::ICONS,
        'default'   => [
            'value'   => 'fas fa-arrow-right',
            'library' => 'solid',
        ],
        'condition' => [
            'show_read_more_button2' => 'yes',
            'grid_style' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'show_read_more_icon2',
    [
        'label'        => __('Show Button Icon', 'flexi-post-grid'),
        'type'         => Controls_Manager::SWITCHER,
        'label_on'     => __('Show', 'flexi-post-grid'),
        'label_off'    => __('Hide', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'no',
        'condition'    => [
            'show_read_more_button2' => 'yes',
            'grid_style' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'show_read_more_text2',
    [
        'label'        => __('Show Button Text', 'flexi-post-grid'),
        'type'         => Controls_Manager::SWITCHER,
        'label_on'     => __('Show', 'flexi-post-grid'),
        'label_off'    => __('Hide', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'yes',
        'condition'    => [
            'show_read_more_button2' => 'yes',
            'grid_style' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);

$this->add_control(
    'read_more_icon_position2',
    [
        'label'     => __('Icon Position', 'flexi-post-grid'),
        'type'      => Controls_Manager::SELECT,
        'options'   => [
            'before' => __('Before Text', 'flexi-post-grid'),
            'after'  => __('After Text', 'flexi-post-grid'),
        ],
        'default'   => 'before',
        'condition' => [
            'show_read_more_icon2' => 'yes',
            'grid_style' => ['news-grid-layout-2', 'news-grid-layout'],
        ],
    ]
);  


$this->end_controls_section();

$this->start_controls_section('featured_image_setting', [
    'label' => __('Featured Image Setting', 'flexi-post-grid'),
    'tab'   => Controls_Manager::TAB_CONTENT,
]);


$this->add_control(
    'show_image',
    [
        'label'        => __('Show Image', 'flexi-post-grid'),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'label_on'     => __('Yes', 'flexi-post-grid'),
        'label_off'    => __('No', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'yes',
        'condition'    => [
            'grid_style' => [
                'grid-layout',
                'list-layout',
                'list-view',
                'blog-grid-layout-1',
                'blog-grid-layout',
                'news-grid-layout-3',
            ],
        ],
    ]
);

$this->add_control(
    'show_image_hidden',
    [
        'type'    => \Elementor\Controls_Manager::HIDDEN,
        'default' => 'yes',
        'condition' => [
            'grid_style!' => [ // All styles not listed above
                'news-grid-layout-5',
                'news-grid-layout-4',
            ],
        ],
    ]
);


$this->add_control(
    'fallback_image',
    [
        'label' => __('Fallback Image', 'flexi-post-grid'),
        'type'  => \Elementor\Controls_Manager::MEDIA,
        'default' => [
            'url' => '',
        ],
    ]
);


$this->end_controls_section();

$this->start_controls_section(
    'section_disable_links',
    [
        'label' => __('Disable Link on Tags', 'flexi-post-grid'),
        'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
    ]
);

$this->add_control(
    'disable_heading_click',
    [
        'label' => __('Disable Heading Link', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'label_on' => __('Yes', 'flexi-post-grid'),
        'label_off' => __('No', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default' => 'no',
    ]
);

$this->add_control(
    'disable_thumbnail_click',
    [
        'label' => __('Disable Thumbnail Link', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'label_on' => __('Yes', 'flexi-post-grid'),
        'label_off' => __('No', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default' => 'no',
    ]
);

$this->add_control(
    'disable_meta_click',
    [
        'label' => __('Disable Meta Tag Links', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'label_on' => __('Yes', 'flexi-post-grid'),
        'label_off' => __('No', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default' => 'no',
    ]
);

$this->end_controls_section();


$this->start_controls_section('grid_style_setting', [
    'label' => __('Grid Styles Types and Design', 'flexi-post-grid'),
    'tab'   => Controls_Manager::TAB_CONTENT,
]);

$this->add_control(
    'grid_style',
    [
        'label'   => __('Grid Style', 'flexi-post-grid'),
        'type'    => \Elementor\Controls_Manager::CHOOSE,
        'options' => [
            'grid-layout' => [
                'title' => __('Grid', 'flexi-post-grid'),
            ],
            'list-layout' => [
                'title' => __('List', 'flexi-post-grid'),
            ],
            'list-view' => [
                'title' => __('Blog Grid', 'flexi-post-grid'),
            ],
            'blog-grid-layout-1' => [
                'title' => __('Blog Grid 2', 'flexi-post-grid'),
            ],
            'blog-grid-layout' => [
                'title' => __('Simple News Grid', 'flexi-post-grid'),
            ],
            'news-grid-layout-3' => [
                'title' => __('Simple News List View', 'flexi-post-grid'),
            ],
            'news-grid-layout' => [
                'title' => __('News Grid 2', 'flexi-post-grid'),
            ],
            'news-grid-layout-2' => [
                'title' => __('News Grid 3', 'flexi-post-grid'),
            ],
            'news-grid-layout-4' => [
                'title' => __('News Grid 4', 'flexi-post-grid'),
            ],
            'news-grid-layout-5' => [
                'title' => __('News Grid 5', 'flexi-post-grid'),
            ],
        ],
        'default' => 'grid-layout',
        'toggle'  => false,
    ]
);

// @comment Free: screenshot-style upsell card for premium layouts (static link; uses existing CSS classes)
$this->add_control(
    'pro_layouts_upsell',
    [
        'type' => \Elementor\Controls_Manager::RAW_HTML,
        'raw'  => sprintf(
            '<div class="pg-upsell-card pg-upsell-dark" role="region" aria-label="%1$s">
                <div class="pg-upsell-icon-blob" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" focusable="false">
                        <rect x="3" y="3"  width="7" height="7" rx="3"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="3"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="3"></rect>
                        <rect x="14" y="14" width="7" height="7" rx="3"></rect>
                    </svg>
                </div>
                <div class="pg-upsell-text">
                    <strong class="pg-upsell-title">%2$s</strong>
                    <p class="pg-upsell-desc">%3$s</p>
                </div>
                <a class="pg-cta-pill" href="%4$s" target="_blank" rel="noopener">
                    <span>%5$s</span>
                    <svg class="pg-cta-arrow" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
                        <path d="M5 12h12M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>',
            esc_attr__( 'Premium Grid Styles', 'flexi-post-grid' ), // %1$s (aria label)
            esc_html__( 'More Grid Styles are Pro features', 'flexi-post-grid' ), // %2$s (title)
            esc_html__( 'Unlock Alternativ, Full Width Alternativ, Portfolio, Event & Team layouts.', 'flexi-post-grid' ), // %3$s (desc)
            esc_url( $wppg_pro_url ), // %4$s (URL)
            esc_html__( 'Upgrade', 'flexi-post-grid' ) // %5$s (button)
        ),
        'content_classes' => 'pg-control-spaced',
    ]
);
    
$this->end_controls_section();