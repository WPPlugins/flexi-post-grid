<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
/** @var \Elementor\Widget_Base $this */
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Dimension;
// Add more if your style controls need them

// Safe PRO URL fallback for RAW_HTML cards
$wppg_pro_url = defined('FLEXIPOSTGRIDBUILDER_PRO_URL') ? FLEXIPOSTGRIDBUILDER_PRO_URL : '#';

$this->start_controls_section(
    'section_flex_direction',
    [
        'label' => __('Box Direction', 'flexi-post-grid'),
        'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        'condition'  => [
            'grid_style!' => [
                'grid-layout',
                'news-grid-layout',
                'news-grid-layout-2',
                'news-grid-layout-4',
                'news-grid-layout-5',
            ],
        ],
    ]
);

$this->add_responsive_control(
    'blog_post_flex_direction',
    [
        'label'   => __('Inner Sections Direction', 'flexi-post-grid'),
        'type'    => \Elementor\Controls_Manager::CHOOSE,
        'options' => [
            'row' => [
                'title' => __('Row', 'flexi-post-grid'),
                'icon'  => 'eicon-h-align-left',
            ],
            'column' => [
                'title' => __('Column', 'flexi-post-grid'),
                'icon'  => 'eicon-v-align-top',
            ],
            'row-reverse' => [
                'title' => __('Row Reverse', 'flexi-post-grid'),
                'icon'  => 'eicon-h-align-right',
            ],
            'column-reverse' => [
                'title' => __('Column Reverse', 'flexi-post-grid'),
                'icon'  => 'eicon-v-align-bottom',
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .blog-post' => 'flex-direction: {{VALUE}};',
        ],
        'default' => '',
    ]
);

$this->end_controls_section();


// Free build: show the same branded upsell card used elsewhere (no functional controls).
$this->start_controls_section(
    'section_animation',
    [
        'label' => __('Image Animation', 'flexi-post-grid'),
    ]
);

// @comment Reviewer-safe: static link, no telemetry. Uses existing CSS classes from admin stylesheet.
$this->add_control(
    'image_animation_upsell',
    [
        'type' => \Elementor\Controls_Manager::RAW_HTML,
        'raw'  => sprintf(
            '<div class="pg-upsell-card pg-upsell-dark" role="region" aria-label="%1$s">
                <div class="pg-upsell-icon-blob" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" focusable="false">
                        <!-- same grid icon used elsewhere -->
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
            esc_attr__( 'Image Animation', 'flexi-post-grid' ),                                  // %1$s (aria label)
            esc_html__( 'Image Animation is a Pro feature', 'flexi-post-grid' ),                 // %2$s (title)
            esc_html__( 'Add Zoom, Pan and Slide effects with adjustable duration.', 'flexi-post-grid' ), // %3$s (desc)
            esc_url( $wppg_pro_url ),                                                              // %4$s (URL)
            esc_html__( 'Upgrade', 'flexi-post-grid' )                                           // %5$s (button)
        ),
        'content_classes' => 'pg-control-spaced',
    ]
);

$this->end_controls_section();



// Image Settings
$this->start_controls_section(
    'image_settings',
    [
        'label' => __('Image Settings', 'flexi-post-grid'),
        'tab'   => Controls_Manager::TAB_STYLE,
    ]
);


// Image Resolution Setting
$this->add_control(
    'image_resolution',
    [
        'label'   => __('Image Resolution', 'flexi-post-grid'),
        'type'    => Controls_Manager::SELECT,
        'options' => [
            'thumbnail' => __('Thumbnail', 'flexi-post-grid'),
            'medium'    => __('Medium', 'flexi-post-grid'),
            'large'     => __('Large', 'flexi-post-grid'),
            'full'      => __('Full', 'flexi-post-grid'),
            'custom_500'  => __('500x500', 'flexi-post-grid'),
            'custom'    => __('Custom Size', 'flexi-post-grid'),
        ],
        'default' => 'custom_500',
    ]
);

$this->add_control(
    'custom_image_width',
    [
        'label'     => __('Custom Width (px)', 'flexi-post-grid'),
        'type'      => Controls_Manager::NUMBER,
        'condition' => ['image_resolution' => 'custom'],
    ]
);

$this->add_control(
    'custom_image_height',
    [
        'label'     => __('Custom Height (px)', 'flexi-post-grid'),
        'type'      => Controls_Manager::NUMBER,
        'condition' => ['image_resolution' => 'custom'],
    ]
);

$this->add_responsive_control(
    'image_width',
    [
        'label' => __('Thumbnail Outer Width', 'flexi-post-grid'),
        'description' => __('Controls the width of the outer thumbnail container.', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'em', 'vw'],
        'selectors'  => [
            '{{WRAPPER}} .post-thumbnail' => 'width: {{SIZE}}{{UNIT}};',
        ],
        'condition'  => [
            'grid_style!' => [
                'news-grid-layout',
                'news-grid-layout-2',
                'news-grid-layout-4',
                'news-grid-layout-5',
                'team-member-layout',
            ],
        ],
    ]
);

$this->add_responsive_control(
    'image_height',
    [
        'label' => __('Thumbnail Outer Height', 'flexi-post-grid'),
        'description' => __('Sets fixed height for the outer thumbnail. May override ratio height.', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'em', 'vw'],
        'selectors'  => [
            '{{WRAPPER}} .post-thumbnail' => 'height: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'grid_style' => [
                'grid-layout',
                'list-layout',
            ],
        ],
    ]
);

$this->add_responsive_control(
    'image_wrapper_height',
    [
        'label' => __('Thumbnail Ratio Height', 'flexi-post-grid'),
        'description' => __('Controls image aspect ratio using padding. Example: 100% = square, 56.25% = 16:9.', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'em', 'vh'],
        'selectors'  => [
            '{{WRAPPER}} .post-thumbnail a' => 'padding-top: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'grid_style' => [
                'grid-layout',
                'list-view',
                'news-grid-layout',
                'news-grid-layout-2',
                'news-grid-layout-3',
                'news-grid-layout-4',
                'news-grid-layout-5',
                'team-member-layout',
                'product-grid-layout',
            ],
        ],
    ]
);

$this->add_responsive_control(
    'image_margin',
    [
        'label' => __('Image Margin', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);


/* ================================
 * MARGIN AUTO (ONLY FOR RELATIVE + ABSOLUTE)
 * ================================ */

$this->add_control(
    'post_thumbnail_margin_top_auto',
    [
        'label' => __('Top Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'margin-top: {{VALUE}} !important;',
        ],
        'condition' => [
            'post_thumbnail_position_type' => ['relative', 'absolute'],
        ],
    ]
);

$this->add_control(
    'post_thumbnail_margin_right_auto',
    [
        'label' => __('Right Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'margin-right: {{VALUE}} !important;',
        ],
        'condition' => [
            'post_thumbnail_position_type' => ['relative', 'absolute'],
        ],
    ]
);

$this->add_control(
    'post_thumbnail_margin_bottom_auto',
    [
        'label' => __('Bottom Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'margin-bottom: {{VALUE}} !important;',
        ],
        'condition' => [
            'post_thumbnail_position_type' => ['relative', 'absolute'],
        ],
    ]
);

$this->add_control(
    'post_thumbnail_margin_left_auto',
    [
        'label' => __('Left Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'margin-left: {{VALUE}} !important;',
        ],
        'condition' => [
            'post_thumbnail_position_type' => ['relative', 'absolute'],
        ],
    ]
);


$this->add_responsive_control(
    'image_padding',
    [
        'label' => __('Image Padding', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
        'condition' => [
            'grid_style!' => 'box-layout',
        ],
    ]
);


$this->add_control(
    'image_object_fit',
    [
        'label' => esc_html__('Image Fit Style', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SELECT,
        'default' => 'cover',
        'options' => [
            'cover'      => esc_html__('Fill the area (Crop to fit)', 'flexi-post-grid'),
            'contain'    => esc_html__('Fit inside (No crop)', 'flexi-post-grid'),
            'fill'       => esc_html__('Stretch to fill (May distort)', 'flexi-post-grid'),
            'none'       => esc_html__('Original Size (No fit)', 'flexi-post-grid'),
            'scale-down' => esc_html__('Shrink if needed', 'flexi-post-grid'),
        ],
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail a img' => 'object-fit: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'image_vertical_align',
    [
        'label' => esc_html__('Vertical Align (Flexi Post Grid Pro)', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::CHOOSE,
        'options' => [
            'top' => [
                'title' => esc_html__('Top', 'flexi-post-grid'),
                'icon' => 'eicon-v-align-top',
            ],
            'center' => [
                'title' => esc_html__('Center', 'flexi-post-grid'),
                'icon' => 'eicon-v-align-middle',
            ],
            'bottom' => [
                'title' => esc_html__('Bottom', 'flexi-post-grid'),
                'icon' => 'eicon-v-align-bottom',
            ],
        ],
        'default' => 'center',
        'toggle' => true,
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail a img' => 'object-position: 50% {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'post_thumbnail_bg_color',
    [
        'label'     => __('Thumbnail Background', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'default'   => '',
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_group_control(
    Group_Control_Border::get_type(),
    [
        'name'     => 'image_border',
        'selector' => '{{WRAPPER}} .post-thumbnail',
    ]
);

$this->add_responsive_control(
    'image_border_radius',
    [
        'label' => __('Image Border Radius', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            '{{WRAPPER}} .post-thumbnail a' => 'border-radius: calc({{TOP}}{{UNIT}} / 1.5) calc({{RIGHT}}{{UNIT}} / 1.5) calc({{BOTTOM}}{{UNIT}} / 1.5) calc({{LEFT}}{{UNIT}} / 1.5);',
            //'{{WRAPPER}} .post-thumbnail a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'image_spacing',
    [
        'label'      => __('Image Spacing', 'flexi-post-grid'),
        'type'       => Controls_Manager::SLIDER,
        'size_units' => ['px', 'em', '%'],
        'selectors'  => [
            '{{WRAPPER}} .post-thumbnail' => 'margin-bottom: {{SIZE}}{{UNIT}};',
        ],
    ]
);

/* ================================
 * Post Thumbnail Position Controls
 * ================================ */

$this->add_control(
    'post_thumbnail_position_type',
    [
        'label' => __('Thumbnail Position Type', 'flexi-post-grid'),
        'type' => Controls_Manager::SELECT,
        'options' => [
            '' => __('None', 'flexi-post-grid'),
            'relative' => __('Relative', 'flexi-post-grid'),
            'absolute' => __('Absolute', 'flexi-post-grid'),
        ],
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'position: {{VALUE}};',
        ],
    ]
);

/* ================================
 * OFFSETS (ONLY FOR ABSOLUTE)
 * ================================ */

$this->add_responsive_control(
    'post_thumbnail_top',
    [
        'label' => __('Top', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => ['min' => -500, 'max' => 500],
            '%' => ['min' => -100, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'top: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_thumbnail_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_thumbnail_left',
    [
        'label' => __('Left', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => ['min' => -500, 'max' => 500],
            '%' => ['min' => -100, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'left: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_thumbnail_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_thumbnail_right',
    [
        'label' => __('Right', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => ['min' => -500, 'max' => 500],
            '%' => ['min' => -100, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'right: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_thumbnail_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_thumbnail_bottom',
    [
        'label' => __('Bottom', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => ['min' => -500, 'max' => 500],
            '%' => ['min' => -100, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'bottom: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_thumbnail_position_type' => 'absolute',
        ],
    ]
);

/* ================================
 * Z-INDEX (ONLY FOR RELATIVE + ABSOLUTE)
 * ================================ */

$this->add_control(
    'post_thumbnail_z_index',
    [
        'label' => __('Z-Index', 'flexi-post-grid'),
        'type' => Controls_Manager::NUMBER,
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail' => 'z-index: {{VALUE}};',
        ],
        'condition' => [
            'post_thumbnail_position_type' => ['relative', 'absolute'],
        ],
    ]
);



$this->end_controls_section();

// Border and Shadow Styles
$this->start_controls_section(
    'box_style',
    [
        'label' => __('Box Styles', 'flexi-post-grid'),
        'tab'   => Controls_Manager::TAB_STYLE,
    ]
);

$this->add_control(
    'blog_post_column_horizontal_alignment',
    [
        'label' => esc_html__('Horizontal Alignment', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::CHOOSE,
        'toggle' => true,
        'default' => 'center',
        'options' => [
            'flex-start' => [
                'title' => esc_html__('Left', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-left',
            ],
            'center' => [
                'title' => esc_html__('Center', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-center',
            ],
            'flex-end' => [
                'title' => esc_html__('Right', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-right',
            ],
            'stretch' => [
                'title' => esc_html__('Stretch', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-stretch',
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .blog-post' => 'align-items: {{VALUE}};',
        ],
        'condition' => [
            'grid_style' => ['grid-layout'], // Hide section if 'grid-layout' is selected
        ],
    ]
);

$this->add_control(
    'box_bg_color',
    [
        'label'     => __('Box Background', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'default'   => '', // Blank means no background color by default
        'selectors' => [
            '{{WRAPPER}} .blog-post' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_group_control(
    Group_Control_Border::get_type(),
    [
        'name'     => 'box_border',
        'selector' => '{{WRAPPER}} .blog-post',
    ]
);

$this->add_group_control(
    Group_Control_Box_Shadow::get_type(),
    [
        'name'     => 'box_shadow',
        'selector' => '{{WRAPPER}} .blog-post',
    ]
);

$this->add_responsive_control(
    'box_padding',
    [
        'label' => __('Box Padding', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .blog-post' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'box_border_radius',
    [
        'label' => __('Box Border Radius', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .blog-post' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->end_controls_section();

// Grid Text Wrapper Styles
$this->start_controls_section(
    'grid_text_wrapper_style',
    [
        'label' => __('Grid Text Wrapper', 'flexi-post-grid'),
        'tab'   => Controls_Manager::TAB_STYLE,
        'condition' => [
            'grid_style!' => ['grid-layout'], // Hide section if 'grid-layout' is selected
        ],
    ]
);

$this->add_control(
    'column_horizontal_alignment',
    [
        'label' => esc_html__('Horizontal Alignment', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::CHOOSE,
        'toggle' => true,
        'default' => 'flex-start',
        'options' => [
            'flex-start' => [
                'title' => esc_html__('Left', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-left',
            ],
            'center' => [
                'title' => esc_html__('Center', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-center',
            ],
            'flex-end' => [
                'title' => esc_html__('Right', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-right',
            ],
            'stretch' => [
                'title' => esc_html__('Stretch', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-stretch',
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .news-grid-content' => 'align-items: {{VALUE}};',
        ],
    ]
);


$this->add_responsive_control(
    'thumbnail_and_content_width',
    [
        'label'      => __('Content Wrapper Width', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'em', 'vw'],
        'selectors'  => [
            '{{WRAPPER}} .post-thumbnail + .news-grid-content' => 'width: {{SIZE}}{{UNIT}};',
        ],
    ]
);


$this->add_control(
    'grid_text_wrapper_bg_color',
    [
        'label'     => __('Grid Text Wrapper Background', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '', // Default Transparent
        'selectors' => [
            '{{WRAPPER}} .news-grid-content' => 'background-color: {{VALUE}};',
        ],
    ]
);

// Border
$this->add_group_control(
    Group_Control_Border::get_type(),
    [
        'name'     => 'grid_text_wrapper_border',
        'selector' => '{{WRAPPER}} .news-grid-content',
    ]
);

// Border Radius
$this->add_responsive_control(
    'grid_text_wrapper_border_radius',
    [
        'label'      => __('Border Radius', 'flexi-post-grid'),
        'type'       => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .news-grid-content' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

// Padding
$this->add_responsive_control(
    'grid_text_wrapper_padding',
    [
        'label'      => __('Padding', 'flexi-post-grid'),
        'type'       => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            //'{{WRAPPER}} .news-grid-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            '{{WRAPPER}} .post-thumbnail + .news-grid-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

// Margin
$this->add_responsive_control(
    'grid_text_wrapper_margin',
    [
        'label'      => __('Margin', 'flexi-post-grid'),
        'type'       => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .post-thumbnail + .news-grid-content' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_control(
    'flex_direction',
    [
        'label' => esc_html__('Flex Direction', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::CHOOSE,
        'toggle' => true,
        'default' => 'column',
        'options' => [
            'row' => [
                'title' => esc_html__('Row', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-left',
            ],
            'row-reverse' => [
                'title' => esc_html__('Row Reverse', 'flexi-post-grid'),
                'icon' => 'eicon-h-align-right',
            ],
            'column' => [
                'title' => esc_html__('Column', 'flexi-post-grid'),
                'icon' => 'eicon-v-align-top',
            ],
            'column-reverse' => [
                'title' => esc_html__('Column Reverse', 'flexi-post-grid'),
                'icon' => 'eicon-v-align-bottom',
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .news-grid-content' => 'flex-direction: {{VALUE}};',
        ],
    ]
);



$this->add_control(
    'vertical_alignment',
    [
        'label' => esc_html__('Vertical Alignment', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::CHOOSE,
        'toggle' => true,
        'default' => '',
        'options' => [
            'flex-start' => [
                'title' => esc_html__('Top', 'flexi-post-grid'),
                'icon' => 'eicon-v-align-top',
            ],
            'center' => [
                'title' => esc_html__('Middle', 'flexi-post-grid'),
                'icon' => 'eicon-v-align-middle',
            ],
            'flex-end' => [
                'title' => esc_html__('Bottom', 'flexi-post-grid'),
                'icon' => 'eicon-v-align-bottom',
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .news-grid-content' => 'justify-content: {{VALUE}};',
        ],
    ]
);


// Position Type
$this->add_control(
    'grid_text_wrapper_position',
    [
        'label' => __('Position', 'flexi-post-grid'),
        'type' => Controls_Manager::SELECT,
        'options' => [
            ''         => __('Default', 'flexi-post-grid'),
            'relative' => __('Relative', 'flexi-post-grid'),
            'absolute' => __('Absolute', 'flexi-post-grid'),
        ],
        'selectors' => [
            '{{WRAPPER}} .news-grid-content' => 'position: {{VALUE}};',
        ],
    ]
);

// Top / Right / Bottom / Left
foreach (['top', 'right', 'bottom', 'left'] as $pos) {
    $this->add_responsive_control(
        "grid_text_wrapper_{$pos}",
        [
            'label' => ucfirst( $pos ),
            'type' => Controls_Manager::SLIDER,
            'size_units' => ['px', '%', 'em'],
            'range' => [
                'px' => ['min' => -500, 'max' => 500],
                '%'  => ['min' => -100, 'max' => 100],
            ],
            'selectors' => [
                "{{WRAPPER}} .news-grid-content" => "{$pos}: {{SIZE}}{{UNIT}};",
            ],
            'condition' => [
                'grid_text_wrapper_position!' => '',
            ],
        ]
    );
}

$this->add_control(
    'grid_text_wrapper_z_index',
    [
        'label' => __( 'Z Index', 'flexi-post-grid' ),
        'type' => Controls_Manager::NUMBER,
        'min' => -100,
        'max' => 9999,
        'step' => 1,
        'default' => 1,
        'selectors' => [
            '{{WRAPPER}} .news-grid-content' => 'z-index: {{VALUE}};',
        ],
        'condition' => [
            'grid_text_wrapper_position!' => '',
        ],
    ]
);

// Box Shadow
$this->add_group_control(
    Group_Control_Box_Shadow::get_type(),   
    [
        'name'     => 'grid_text_wrapper_box_shadow',
        'label'    => __('Box Shadow', 'flexi-post-grid'),
        'selector' => '{{WRAPPER}} .news-grid-content',
    ]
);

// Box Shadow
$this->add_group_control(
    Group_Control_Box_Shadow::get_type(),   
    [
        'name'     => 'grid_text_wrapper_box_shadow',
        'label'    => __('Box Shadow', 'flexi-post-grid'),
        'selector' => '{{WRAPPER}} .news-grid-content',
    ]
);

$this->end_controls_section();


// Button Styles
$this->start_controls_section(
    'button_style',
    [
        'label' => __('Button Styles', 'flexi-post-grid'),
        'tab'   => Controls_Manager::TAB_STYLE,
    ]
);

$this->add_control(
    'read_more_icon_size',
    [
        'label' => __('Icon Size', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SLIDER,
        'size_units' => ['px', 'em', 'rem'],
        'range' => [
            'px' => ['min' => 8, 'max' => 100],
            'em' => ['min' => 0.5, 'max' => 5],
            'rem' => ['min' => 0.5, 'max' => 5],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more i, {{WRAPPER}} .read-more .read-more-icon-svg svg' => 'font-size: {{SIZE}}{{UNIT}};',
        ],
        'condition' => ['show_read_more_icon' => 'yes'],
    ]
);

$this->add_control(
    'read_more_icon_spacing',
    [
        'label' => __('Icon Spacing', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SLIDER,
        'size_units' => ['px', 'em', '%'],
        'range' => [
            'px' => ['min' => 0, 'max' => 50],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'gap: {{SIZE}}{{UNIT}};',
        ],
        'condition' => ['show_read_more_icon' => 'yes'],
    ]
);


// Start Tabs for Normal & Hover
$this->start_controls_tabs('button_style_tabs');

// Normal Tab
$this->start_controls_tab(
    'button_style_normal',
    [
        'label' => __('Normal', 'flexi-post-grid'),
    ]
);

$this->add_responsive_control(
    'button_inner_text_align',
    [
        'label' => __('Button Inner Text Alignment', 'flexi-post-grid'),
        'type' => Controls_Manager::CHOOSE,
        'options' => [
            'left' => [
                'title' => __('Left', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __('Center', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-center',
            ],
            'right' => [
                'title' => __('Right', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-right',
            ],
        ],
        'default' => 'center',
        'selectors' => [
            '{{WRAPPER}} .read-more .read-more-text' => 'text-align: {{VALUE}};',
        ],
    ]
);

$this->add_responsive_control(
    'button_justify_content',
    [
        'label' => __('Button Alignment', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::CHOOSE,
        'options' => [
            'flex-start' => [
                'title' => __('Left', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __('Center', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-center',
            ],
            'flex-end' => [
                'title' => __('Right', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-right',
            ],
            'space-between' => [
                'title' => __('Space Between', 'flexi-post-grid'),
                'icon' => 'eicon-gallery-grid',
            ],
        ],
        'default' => 'center',
        'selectors_dictionary' => [
            'flex-start' => 'justify-content: flex-start; text-align: left;',
            'center' => 'justify-content: center; text-align: center;',
            'flex-end' => 'justify-content: flex-end; text-align: right;',
            'space-between' => 'justify-content: space-between;',
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more' => '{{VALUE}}',
            '{{WRAPPER}} .read-more .read-more-text' => '{{VALUE}}',
        ],
    ]
);
// Button Width
$this->add_responsive_control(
    'button_width',
    [
        'label' => __('Button Width', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'vw'],
        'range' => [
            'px' => [
                'min' => 50,
                'max' => 500,
            ],
            '%' => [
                'min' => 10,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'width: {{SIZE}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'button_height',
    [
        'label' => __('Button Height', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'vh'],
        'range' => [
            'px' => ['min' => 10, 'max' => 500],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'height: {{SIZE}}{{UNIT}};',
        ],
    ]
);

$this->add_control(
    'button_position_type',
    [
        'label' => __('Button Position Type', 'flexi-post-grid'),
        'type' => Controls_Manager::SELECT,
        'options' => [
            '' => __('None', 'flexi-post-grid'), // No default position
            'relative' => __('Relative', 'flexi-post-grid'),
            'absolute' => __('Absolute', 'flexi-post-grid'),
        ],
        'default' => '', // No default selection
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'position: {{VALUE}};',
        ],
    ]
);

// Button Position Offsets (For Absolute Positioning)
$this->add_responsive_control(
    'button_top',
    [
        'label' => __('Top', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => [
                'min' => -500,
                'max' => 500,
            ],
            '%' => [
                'min' => -100,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'top: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'button_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'button_left',
    [
        'label' => __('Left', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => [
                'min' => -500,
                'max' => 500,
            ],
            '%' => [
                'min' => -100,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'left: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'button_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'button_right',
    [
        'label' => __('Right', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => [
                'min' => -500,
                'max' => 500,
            ],
            '%' => [
                'min' => -100,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'right: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'button_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'button_bottom',
    [
        'label' => __('Bottom', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => [
                'min' => -500,
                'max' => 500,
            ],
            '%' => [
                'min' => -100,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'bottom: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'button_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'button_margin',
    [
        'label' => __('Button Margin', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);


// Auto Margin Switchers (One Per Side)
$this->add_control(
    'button_margin_top_auto',
    [
        'label' => __('Top Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'margin-top: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'button_margin_right_auto',
    [
        'label' => __('Right Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'margin-right: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'button_margin_bottom_auto',
    [
        'label' => __('Bottom Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'margin-bottom: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'button_margin_left_auto',
    [
        'label' => __('Left Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'margin-left: {{VALUE}} !important;',
        ],
    ]
);


// Button Z-Index
$this->add_control(
    'button_z_index',
    [
        'label' => __('Button Z-Index', 'flexi-post-grid'),
        'type' => Controls_Manager::NUMBER,
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'z-index: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'button_bg_color',
    [
        'label'     => __('Button Background', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'default'   => '', // Blank means no background color by default
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'read_more_icon_color',
    [
        'label' => __('Icon Color', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .read-more i, {{WRAPPER}} .read-more .read-more-icon-svg svg' => 'color: {{VALUE}}; fill: {{VALUE}};',
        ],
        'condition' => ['show_read_more_icon' => 'yes'],
    ]
);

$this->add_responsive_control(
    'button_padding',
    [
        'label' => __('Button Padding', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_control(
    'button_text_color',
    [
        'label'     => __('Button Text Color', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'color: {{VALUE}};',
        ],
    ]
);


$this->add_group_control(
    Group_Control_Typography::get_type(),
    [
        'name'     => 'button_text_typography',
        'selector' => '{{WRAPPER}} .read-more',
    ]
);

$this->add_group_control(
    Group_Control_Text_Shadow::get_type(),
    [
        'name'     => 'button_text_shadow',
        'selector' => '{{WRAPPER}} .read-more',
    ]
);

$this->add_group_control(
    Group_Control_Border::get_type(),
    [
        'name'     => 'button_border',
        'selector' => '{{WRAPPER}} .read-more',
    ]
);

$this->add_group_control(
    Group_Control_Box_Shadow::get_type(),
    [
        'name'     => 'button_shadow',
        'selector' => '{{WRAPPER}} .read-more',
    ]
);

$this->add_responsive_control(
    'button_border_radius',
    [
        'label' => __('Button Border Radius', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'button_spacing',
    [
        'label'      => __('Button Spacing', 'flexi-post-grid'),
        'type'       => Controls_Manager::SLIDER,
        'size_units' => ['px', 'em', '%'],
        'selectors'  => [
            '{{WRAPPER}} .read-more' => 'margin-bottom: {{SIZE}}{{UNIT}};',
        ],
    ]
);

$this->end_controls_tab();

// Hover Tab
$this->start_controls_tab(
    'button_style_hover',
    [
        'label' => __('Hover', 'flexi-post-grid'),
    ]
);

// Button Width
$this->add_responsive_control(
    'button_hover_width',
    [
        'label' => __('Button Width', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'vw'],
        'range' => [
            'px' => [
                'min' => 50,
                'max' => 500,
            ],
            '%' => [
                'min' => 10,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'width: {{SIZE}}{{UNIT}};',
        ],
    ]
);


// Button Position Offsets (For Absolute Positioning)
$this->add_responsive_control(
    'button_hover_top',
    [
        'label' => __('Top', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => [
                'min' => -500,
                'max' => 500,
            ],
            '%' => [
                'min' => -100,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'top: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'button_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'button_hover_left',
    [
        'label' => __('Left', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => [
                'min' => -500,
                'max' => 500,
            ],
            '%' => [
                'min' => -100,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'left: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'button_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'button_hover_right',
    [
        'label' => __('Right', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => [
                'min' => -500,
                'max' => 500,
            ],
            '%' => [
                'min' => -100,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'right: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'button_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'button_hover_bottom',
    [
        'label' => __('Bottom', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => [
                'min' => -500,
                'max' => 500,
            ],
            '%' => [
                'min' => -100,
                'max' => 100,
            ],
        ],
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'bottom: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'button_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'button_hover_margin',
    [
        'label' => __('Button Margin', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);


// Auto Margin Switchers (One Per Side)
$this->add_control(
    'button_hover_margin_top_auto',
    [
        'label' => __('Top Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'margin-top: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'button_hover_margin_right_auto',
    [
        'label' => __('Right Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'margin-right: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'button_hover_margin_bottom_auto',
    [
        'label' => __('Bottom Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'margin-bottom: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'button_hover_margin_left_auto',
    [
        'label' => __('Left Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'margin-left: {{VALUE}} !important;',
        ],
    ]
);


// Button Z-Index
$this->add_control(
    'button_hover_z_index',
    [
        'label' => __('Button Z-Index', 'flexi-post-grid'),
        'type' => Controls_Manager::NUMBER,
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'z-index: {{VALUE}};',
        ],
    ]
);

$this->add_responsive_control(
    'button_hover_padding',
    [
        'label' => __('Button Padding', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

// Hover Effect Controls
$this->add_control(
    'button_hover_text_color',
    [
        'label'     => __( 'Hover Text Color', 'flexi-post-grid' ),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'read_more_hover_icon_color',
    [
        'label' => __('Hover Icon Color', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .read-more:hover i, {{WRAPPER}} .read-more:hover .read-more-icon-svg svg' => 'color: {{VALUE}}; fill: {{VALUE}};',
        ],
        'condition' => ['show_read_more_icon' => 'yes'],
    ]
);

$this->add_control(
    'button_hover_background_color',
    [
        'label'     => __( 'Hover Background Color', 'flexi-post-grid' ),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '', // Blank means no background color by default
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'button_hover_animation',
    [
        'label'   => __( 'Hover Animation', 'flexi-post-grid' ),
        'type'    => \Elementor\Controls_Manager::HOVER_ANIMATION,
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'transition: all 0.3s ease-in-out;',
        ],
    ]
);


$this->add_group_control(
    Group_Control_Text_Shadow::get_type(),
    [
        'name'     => 'button_hover_text_shadow',
        'selector' => '{{WRAPPER}} .read-more:hover',
    ]
);

$this->add_group_control(
    Group_Control_Border::get_type(),
    [
        'name'     => 'button_hover_border',
        'selector' => '{{WRAPPER}} .read-more:hover',
    ]
);

$this->add_group_control(
    Group_Control_Box_Shadow::get_type(),
    [
        'name'     => 'button_hover_shadow',
        'selector' => '{{WRAPPER}} .read-more:hover',
    ]
);

$this->add_responsive_control(
    'button_hover_border_radius',
    [
        'label' => __('Button Border Radius', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .read-more:hover' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->end_controls_tab();

// End Tabs
$this->end_controls_tabs();


$this->end_controls_section();



// Title Style
$this->start_controls_section(
    'title_style',
    [
        'label' => __('Title Style', 'flexi-post-grid'),
        'tab'   => Controls_Manager::TAB_STYLE,
    ]
);

// Title Alignment
$this->add_control(
    'title_alignment',
    [
        'label' => __('Title Alignment', 'flexi-post-grid'),
        'type' => Controls_Manager::CHOOSE,
        'options' => [
            'left' => [
                'title' => __('Left', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __('Center', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-center',
            ],
            'right' => [
                'title' => __('Right', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-right',
            ],
        ],
        'default' => '',
        'toggle' => true,
    ]
);

$this->add_control(
    'title_color',
    [
        'label'     => __('Title Color', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .blog-post .post-title' => 'color: {{VALUE}};',
            '{{WRAPPER}} .blog-post .post-title a' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'title_hover_color',
    [
        'label'     => __('Title Hover Color', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .blog-post .post-title a:hover' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_group_control(
    Group_Control_Typography::get_type(),
    [
        'name'     => 'title_typography',
        'selector' => '{{WRAPPER}} .blog-post .post-title',
    ]
);

$this->add_group_control(
    Group_Control_Text_Shadow::get_type(),
    [
        'name'     => 'title_shadow',
        'selector' => '{{WRAPPER}} .blog-post .post-title',
    ]
);

$this->add_responsive_control(
    'title_spacing',
    [
        'label'      => __('Title Spacing', 'flexi-post-grid'),
        'type'       => Controls_Manager::SLIDER,
        'size_units' => ['px', 'em', '%'],
        'selectors'  => [
            '{{WRAPPER}} .blog-post .post-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
        ],
    ]
);

$this->end_controls_section();



// Description Style
$this->start_controls_section(
    'description_style',
    [
        'label' => __('Description Style', 'flexi-post-grid'),
        'tab'   => Controls_Manager::TAB_STYLE,
    ]
);

// Description Alignment
$this->add_control(
    'description_alignment',
    [
        'label' => __('Description Alignment', 'flexi-post-grid'),
        'type' => Controls_Manager::CHOOSE,
        'options' => [
            'left' => [
                'title' => __('Left', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __('Center', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-center',
            ],
            'right' => [
                'title' => __('Right', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-right',
            ],
        ],
        'default' => '',
        'toggle' => true,
    ]
);

 $this->add_control(
    'description_color',
    [
        'label'     => __('Description Color', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .blog-post .post-excerpt' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_group_control(
    Group_Control_Typography::get_type(),
    [
        'name'     => 'description_typography',
        'selector' => '{{WRAPPER}} .blog-post .post-excerpt',
    ]
);

$this->add_group_control(
    Group_Control_Text_Shadow::get_type(),
    [
        'name'     => 'description_shadow',
        'selector' => '{{WRAPPER}} .blog-post .post-excerpt',
    ]
);

$this->add_responsive_control(
    'description_spacing',
    [
        'label'      => __('Description Spacing', 'flexi-post-grid'),
        'type'       => Controls_Manager::SLIDER,
        'size_units' => ['px', 'em', '%'],
        'selectors'  => [
            '{{WRAPPER}} .blog-post .post-excerpt' => 'margin-bottom: {{SIZE}}{{UNIT}};',
        ],
    ]
);

$this->end_controls_section();

$this->start_controls_section(
    'section_common_post_meta_style',
    [
        'label' => __('Common Post Meta Style', 'flexi-post-grid'),
        'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
    ]
);

// Text Alignment
$this->add_responsive_control(
    'common_post_meta_text_align',
    [
        'label' => __('Text Alignment', 'flexi-post-grid'),
        'type'  => \Elementor\Controls_Manager::CHOOSE,
        'options' => [
            'left' => [
                'title' => __('Left', 'flexi-post-grid'),
                'icon'  => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __('Center', 'flexi-post-grid'),
                'icon'  => 'eicon-text-align-center',
            ],
            'right' => [
                'title' => __('Right', 'flexi-post-grid'),
                'icon'  => 'eicon-text-align-right',
            ],
        ],
        'default'   => '',
        'selectors' => [
            '{{WRAPPER}} .post-meta' => 'text-align: {{VALUE}};',
        ],
    ]
);

// Typography
$this->add_group_control(
    \Elementor\Group_Control_Typography::get_type(),
    [
        'name'     => 'common_post_meta_typography',
        'label'    => __('Typography', 'flexi-post-grid'),
        'selector' => '{{WRAPPER}} .post-meta, {{WRAPPER}} .post-meta a, {{WRAPPER}} .post-meta span',
    ]
);

// Text Color
$this->add_control(
    'common_post_meta_text_color',
    [
        'label'    => __('Text Color', 'flexi-post-grid'),
        'type'     => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .post-meta'     => 'color: {{VALUE}};',
            '{{WRAPPER}} .post-meta a'   => 'color: {{VALUE}};',
            '{{WRAPPER}} .post-meta span'=> 'color: {{VALUE}};',
        ],
    ]
);

// Hover Color
$this->add_control(
    'common_post_meta_hover_color',
    [
        'label'    => __('Hover Color', 'flexi-post-grid'),
        'type'     => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .post-meta a:hover'   => 'color: {{VALUE}};',
            '{{WRAPPER}} .post-meta span:hover'=> 'color: {{VALUE}};',
        ],
    ]
);

// Margin Control
$this->add_responsive_control(
    'common_post_meta_margin',
    [
        'label'      => __('Margin', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .post-meta' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->end_controls_section();

// Post Date Styles
$this->start_controls_section(
    'post_date_style',
    [
        'label' => __('Post Date Styles', 'flexi-post-grid'),
        'tab'   => Controls_Manager::TAB_STYLE,
    ]
);

$this->add_control(
    'show_date_separator',
    [
        'label' => esc_html__('Show Date Separator', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'label_on' => esc_html__('Yes', 'flexi-post-grid'),
        'label_off' => esc_html__('No', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default' => 'yes',
    ]
);

$this->add_responsive_control(
    'post_date_text_align',
    [
        'label' => __('Text Alignment', 'flexi-post-grid'),
        'type' => Controls_Manager::CHOOSE,
        'options' => [
            'left' => [
                'title' => __('Left', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __('Center', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-center',
            ],
            'right' => [
                'title' => __('Right', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-right',
            ],
        ],
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'text-align: {{VALUE}};',
        ],
    ]
);

$this->add_responsive_control(
    'post_date_width',
    [
        'label' => __('Width', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'vw'],
        'range' => [
            'px' => ['min' => 50, 'max' => 500],
            '%' => ['min' => 10, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'width: {{SIZE}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'post_date_height',
    [
        'label' => __('Height', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'vh'],
        'range' => [
            'px' => ['min' => 10, 'max' => 500],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'height: {{SIZE}}{{UNIT}};',
        ],
    ]
);

$this->add_control(
    'post_date_position_type',
    [
        'label' => __('Position Type', 'flexi-post-grid'),
        'type' => Controls_Manager::SELECT,
        'options' => [
            '' => __('None', 'flexi-post-grid'),
            'relative' => __('Relative', 'flexi-post-grid'),
            'absolute' => __('Absolute', 'flexi-post-grid'),
        ],
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'position: {{VALUE}};',
        ],
    ]
);

// Position Offsets
$this->add_responsive_control(
    'post_date_top',
    [
        'label' => __('Top', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => ['px' => ['min' => -500, 'max' => 500], '%' => ['min' => -100, 'max' => 100]],
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'top: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_date_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_date_left',
    [
        'label' => __('Left', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => ['px' => ['min' => -500, 'max' => 500], '%' => ['min' => -100, 'max' => 100]],
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'left: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_date_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_date_right',
    [
        'label' => __('Right', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => ['px' => ['min' => -500, 'max' => 500], '%' => ['min' => -100, 'max' => 100]],
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'right: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_date_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_date_bottom',
    [
        'label' => __('Bottom', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => ['px' => ['min' => -500, 'max' => 500], '%' => ['min' => -100, 'max' => 100]],
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'bottom: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_date_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_date_margin',
    [
        'label' => __('Margin', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

// Auto Margin Switchers
$this->add_control(
    'post_date_margin_top_auto',
    [
        'label' => __('Top Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'margin-top: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'post_date_margin_right_auto',
    [
        'label' => __('Right Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'margin-right: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'post_date_margin_bottom_auto',
    [
        'label' => __('Bottom Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'margin-bottom: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'post_date_margin_left_auto',
    [
        'label' => __('Left Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'margin-left: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'post_date_z_index',
    [
        'label' => __('Z-Index', 'flexi-post-grid'),
        'type' => Controls_Manager::NUMBER,
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'z-index: {{VALUE}};',
        ],
    ]
);

// $this->add_control(
//     'post_date_bg_color',
//     [
//         'label'     => __('Background Color', 'flexi-post-grid'),
//         'type'      => \Elementor\Controls_Manager::COLOR,
//         'default'   => '',
//         'selectors' => [
//             '{{WRAPPER}} .post-date' => 'background-color: {{VALUE}};',
//         ],
//     ]
// );

$this->add_control(
    'post_date_bg_color_2',
    [
        'label'     => __('Text Wrapper Background Color', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '', // Default Transparent
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_responsive_control(
    'post_date_padding',
    [
        'label' => __('Padding', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_control(
    'post_date_text_color',
    [
        'label'     => __('Text Color', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_group_control(
    Group_Control_Typography::get_type(),
    [
        'name'     => 'post_date_typography',
        'selector' => '{{WRAPPER}} .post-date',
    ]
);

$this->add_group_control(
    Group_Control_Text_Shadow::get_type(),
    [
        'name'     => 'post_date_text_shadow',
        'selector' => '{{WRAPPER}} .post-date',
    ]
);

$this->add_group_control(
    Group_Control_Border::get_type(),
    [
        'name'     => 'post_date_border',
        'selector' => '{{WRAPPER}} .post-date',
    ]
);

$this->add_group_control(
    Group_Control_Box_Shadow::get_type(),
    [
        'name'     => 'post_date_shadow',
        'selector' => '{{WRAPPER}} .post-date',
    ]
);

$this->add_responsive_control(
    'post_date_border_radius',
    [
        'label' => __('Border Radius', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-date' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'post_date_spacing',
    [
        'label'      => __('Spacing', 'flexi-post-grid'),
        'type'       => Controls_Manager::SLIDER,
        'size_units' => ['px', 'em', '%'],
        'selectors'  => [
            '{{WRAPPER}} .post-date' => 'margin-bottom: {{SIZE}}{{UNIT}};',
        ],
    ]
);

$this->end_controls_section();


// Post Category Styles
$this->start_controls_section(
    'post_category_style',
    [
        'label' => __('Post Category Style', 'flexi-post-grid'),
        'tab'   => Controls_Manager::TAB_STYLE,
    ]
);

$this->add_control(
    'show_categroy_separator',
    [
        'label' => esc_html__('Show Categroy Section Separator', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'label_on' => esc_html__('Yes', 'flexi-post-grid'),
        'label_off' => esc_html__('No', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default' => 'yes',
    ]
);

$this->add_responsive_control(
    'post_category_text_align',
    [
        'label' => __('Text Alignment', 'flexi-post-grid'),
        'type' => Controls_Manager::CHOOSE,
        'options' => [
            'left' => [
                'title' => __('Left', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __('Center', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-center',
            ],
            'right' => [
                'title' => __('Right', 'flexi-post-grid'),
                'icon' => 'eicon-text-align-right',
            ],
        ],
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-category a' => 'text-align: {{VALUE}};',
            '{{WRAPPER}} .post-category' => 'text-align: {{VALUE}};',
        ],
    ]
);

// Width
$this->add_responsive_control(
    'post_category_width',
    [
        'label' => __('Width', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'vw'],
        'range' => [
            'px' => ['min' => 50, 'max' => 500],
            '%' => ['min' => 10, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'width: {{SIZE}}{{UNIT}};',
        ],
    ]
);

// Height
$this->add_responsive_control(
    'post_category_height',
    [
        'label' => __('Height', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'vh'],
        'range' => [
            'px' => ['min' => 10, 'max' => 300],
            '%' => ['min' => 5, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'height: {{SIZE}}{{UNIT}};',
        ],
    ]
);

// Position Type
$this->add_control(
    'post_category_position_type',
    [
        'label' => __('Position Type', 'flexi-post-grid'),
        'type' => Controls_Manager::SELECT,
        'options' => [
            '' => __('None', 'flexi-post-grid'),
            'relative' => __('Relative', 'flexi-post-grid'),
            'absolute' => __('Absolute', 'flexi-post-grid'),
        ],
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'position: {{VALUE}};',
        ],
    ]
);

// Position Offsets
$this->add_responsive_control(
    'post_category_top',
    [
        'label' => __('Top', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => ['min' => -500, 'max' => 500],
            '%' => ['min' => -100, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'top: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_category_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_category_left',
    [
        'label' => __('Left', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => ['min' => -500, 'max' => 500],
            '%' => ['min' => -100, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'left: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_category_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_category_right',
    [
        'label' => __('Right', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => ['min' => -500, 'max' => 500],
            '%' => ['min' => -100, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'right: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_category_position_type' => 'absolute',
        ],
    ]
);

$this->add_responsive_control(
    'post_category_bottom',
    [
        'label' => __('Bottom', 'flexi-post-grid'),
        'type' => Controls_Manager::SLIDER,
        'size_units' => ['px', '%'],
        'range' => [
            'px' => ['min' => -500, 'max' => 500],
            '%' => ['min' => -100, 'max' => 100],
        ],
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'bottom: {{SIZE}}{{UNIT}};',
        ],
        'condition' => [
            'post_category_position_type' => 'absolute',
        ],
    ]
);

// Margin
$this->add_responsive_control(
    'post_category_margin',
    [
        'label' => __('Margin', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

// Auto Margin Switchers
$this->add_control(
    'post_category_margin_top_auto',
    [
        'label' => __('Top Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'margin-top: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'post_category_margin_right_auto',
    [
        'label' => __('Right Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'margin-right: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'post_category_margin_bottom_auto',
    [
        'label' => __('Bottom Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'margin-bottom: {{VALUE}} !important;',
        ],
    ]
);

$this->add_control(
    'post_category_margin_left_auto',
    [
        'label' => __('Left Margin Auto', 'flexi-post-grid'),
        'type' => Controls_Manager::SWITCHER,
        'return_value' => 'auto',
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'margin-left: {{VALUE}} !important;',
        ],
    ]
);

// Z-Index
$this->add_control(
    'post_category_z_index',
    [
        'label' => __('Z-Index', 'flexi-post-grid'),
        'type' => Controls_Manager::NUMBER,
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-category' => 'z-index: {{VALUE}};',
        ],
    ]
);

$this->add_responsive_control(
    'post_categories_margin',
    [
        'label' => __('Categories Margin ', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-category a' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_control(
    'post_category_bg_color',
    [
        'label'     => __('Background', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'default'   => '', // Blank means no background color by default
        'selectors' => [
            '{{WRAPPER}} .post-category a' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_responsive_control(
    'post_category_padding',
    [
        'label' => __('Padding', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-category a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_control(
    'post_category_text_color',
    [
        'label'     => __('Text Color', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .post-category a' => 'color: {{VALUE}};',
        ],
    ]
);

// Hover controls
$this->add_control(
    'post_category_hover_text_color',
    [
        'label'     => __('Hover Text Color', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .post-category a:hover' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'post_category_hover_background_color',
    [
        'label'     => __('Hover Background Color', 'flexi-post-grid'),
        'type'      => Controls_Manager::COLOR,
        'default'   => '', // Blank means no background color by default
        'selectors' => [
            '{{WRAPPER}} .post-category a:hover' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'post_category_hover_animation',
    [
        'label'   => __('Hover Animation', 'flexi-post-grid'),
        'type'    => Controls_Manager::HOVER_ANIMATION,
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .post-category a' => 'transition: all 0.3s ease-in-out;',
        ],
    ]
);

// Typography
$this->add_group_control(
    Group_Control_Typography::get_type(),
    [
        'name'     => 'post_category_typography',
        'selector' => '{{WRAPPER}} .post-category a',
    ]
);

$this->add_group_control(
    Group_Control_Text_Shadow::get_type(),
    [
        'name'     => 'post_category_text_shadow',
        'selector' => '{{WRAPPER}} .post-category a',
    ]
);

$this->add_group_control(
    Group_Control_Border::get_type(),
    [
        'name'     => 'post_category_border',
        'selector' => '{{WRAPPER}} .post-category a',
    ]
);

$this->add_group_control(
    Group_Control_Box_Shadow::get_type(),
    [
        'name'     => 'post_category_shadow',
        'selector' => '{{WRAPPER}} .post-category a',
    ]
);

$this->add_responsive_control(
    'post_category_border_radius',
    [
        'label' => __('Border Radius', 'flexi-post-grid'),
        'type' => Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors' => [
            '{{WRAPPER}} .post-category a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'post_category_spacing',
    [
        'label'      => __('Spacing', 'flexi-post-grid'),
        'type'       => Controls_Manager::SLIDER,
        'size_units' => ['px', 'em', '%'],
        'selectors'  => [
            '{{WRAPPER}} .post-category a' => 'margin-bottom: {{SIZE}}{{UNIT}};',
        ],
    ]
);


$this->end_controls_section();

// Category Filter Styles
$this->start_controls_section(
    'section_category_filter_style',
    [
        'label' => __('Category Filter Styles', 'flexi-post-grid'),
        'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
    ]
);

//Alignment Control
$this->add_control(
    'category_filter_align',
    [
        'label'   => __('Alignment', 'flexi-post-grid'),
        'type'    => \Elementor\Controls_Manager::CHOOSE,
        'options' => [
            'left'   => [
                'title' => __('Left', 'flexi-post-grid'),
                'icon'  => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __('Center', 'flexi-post-grid'),
                'icon'  => 'eicon-text-align-center',
            ],
            'right'  => [
                'title' => __('Right', 'flexi-post-grid'),
                'icon'  => 'eicon-text-align-right',
            ],
        ],
        'default' => 'center',
        'selectors' => [
            '{{WRAPPER}} .category-filter' => 'justify-content: {{VALUE}};',
        ],
    ]
);

//Typography Control
$this->add_group_control(
    \Elementor\Group_Control_Typography::get_type(),
    [
        'name'     => 'category_filter_typography',
        'label'    => __('Typography', 'flexi-post-grid'),
        'selector' => '{{WRAPPER}} .category-filter li',
    ]
);

//Padding & Margin Control
$this->add_responsive_control(
    'category_filter_padding',
    [
        'label'      => __('Padding', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .category-filter li' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'category_filter_margin',
    [
        'label'      => __('Margin', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .category-filter li' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

//Text & Background Color (Normal, Hover, Active)
$this->add_control(
    'category_filter_text_color',
    [
        'label'     => __('Text Color (Normal)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '', 
        'selectors' => [
            '{{WRAPPER}} .category-filter li' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'category_filter_bg_color',
    [
        'label'     => __('Background Color (Normal)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '', // Blank means no background color by default
        'selectors' => [
            '{{WRAPPER}} .category-filter li' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'category_filter_hover_text_color',
    [
        'label'     => __('Text Color (Hover)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .category-filter li:hover' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'category_filter_hover_bg_color',
    [
        'label'     => __('Background Color (Hover)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '', 
        'selectors' => [
            '{{WRAPPER}} .category-filter li:hover' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'category_filter_active_text_color',
    [
        'label'     => __('Text Color (Active)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .category-filter li.active' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'category_filter_active_bg_color',
    [
        'label'     => __('Background Color (Active)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '', 
        'selectors' => [
            '{{WRAPPER}} .category-filter li.active' => 'background-color: {{VALUE}};',
        ],
    ]
);

//Border Control
$this->add_group_control(
    \Elementor\Group_Control_Border::get_type(),
    [
        'name'     => 'category_filter_border',
        'label'    => __('Border', 'flexi-post-grid'),
        'selector' => '{{WRAPPER}} .category-filter li',
    ]
);

$this->add_control(
    'category_filter_hover_border_color',
    [
        'label'     => __('Border Color (Hover)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => ['{{WRAPPER}} .category-filter li:hover' => 'border-color: {{VALUE}};'],
    ]
);

$this->add_control(
    'category_filter_active_border_color',
    [
        'label'     => __('Border Color (Active)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => ['{{WRAPPER}} .category-filter li.active' => 'border-color: {{VALUE}};'],
    ]
);


$this->add_group_control(
    \Elementor\Group_Control_Background::get_type(),
    [
        'name'     => 'category_filter_background',
        'label'    => __('Background', 'flexi-post-grid'),
        'types'    => ['classic', 'gradient'],
        'selector' => '{{WRAPPER}} .category-filter li',
    ]
);

//Border Radius Control
$this->add_responsive_control(
    'category_filter_border_radius',
    [
        'label'      => __('Border Radius', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => ['{{WRAPPER}} .category-filter li' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
    ]
);

$this->end_controls_section();


// Pagination Styles
$this->start_controls_section(
    'section_pagination_style',
    [
        'label' => __('Pagination Styles', 'flexi-post-grid'),
        'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
    ]
);

//Alignment Control
$this->add_control(
    'pagination_align',
    [
        'label'   => __('Alignment', 'flexi-post-grid'),
        'type'    => \Elementor\Controls_Manager::CHOOSE,
        'options' => [
            'left'   => [
                'title' => __('Left', 'flexi-post-grid'),
                'icon'  => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __('Center', 'flexi-post-grid'),
                'icon'  => 'eicon-text-align-center',
            ],
            'right'  => [
                'title' => __('Right', 'flexi-post-grid'),
                'icon'  => 'eicon-text-align-right',
            ],
        ],
        'default' => 'center',
        'selectors' => [
            '{{WRAPPER}} .pagination' => 'display: flex; justify-content: {{VALUE}};',
        ],
    ]
);

//Typography Control
$this->add_group_control(
    \Elementor\Group_Control_Typography::get_type(),
    [
        'name'     => 'pagination_typography',
        'label'    => __('Typography', 'flexi-post-grid'),
        'selector' => '{{WRAPPER}} .pagination .page-number, {{WRAPPER}} .pagination .next-page, {{WRAPPER}} .pagination .prev-page',
    ]
);

//Padding & Margin Control
$this->add_responsive_control(
    'pagination_padding',
    [
        'label'      => __('Padding', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .pagination .page-number, {{WRAPPER}} .pagination .next-page, {{WRAPPER}} .pagination .prev-page' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'pagination_margin',
    [
        'label'      => __('Margin', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .pagination .page-number, {{WRAPPER}} .pagination .next-page, {{WRAPPER}} .pagination .prev-page' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->add_responsive_control(
    'pagination_number_width',
    [
        'label' => __('Number Width', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'em'],
        'range' => [
            'px' => ['min' => 0, 'max' => 200],
            '%'  => ['min' => 0, 'max' => 100],
            'em' => ['min' => 0, 'max' => 10],
        ],
        'selectors' => [
            '{{WRAPPER}} .pagination .page-number' => 'width: {{SIZE}}{{UNIT}};',
            //'{{WRAPPER}} .pagination .page-number' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; line-height: {{SIZE}}{{UNIT}}; text-align: center;',
        ],
    ]
);


//Text & Background Color (Normal, Hover, Active)
$this->add_control(
    'pagination_text_color',
    [
        'label'     => __('Text Color (Normal)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .pagination .page-number, {{WRAPPER}} .pagination .next-page, {{WRAPPER}} .pagination .prev-page' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'pagination_bg_color',
    [
        'label'     => __('Background Color (Normal)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '',
        'selectors' => [
            '{{WRAPPER}} .pagination .page-number, {{WRAPPER}} .pagination .next-page, {{WRAPPER}} .pagination .prev-page' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'pagination_hover_text_color',
    [
        'label'     => __('Text Color (Hover)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '',
        'selectors' => [
            '{{WRAPPER}} .pagination .page-number:hover, {{WRAPPER}} .pagination .next-page:hover, {{WRAPPER}} .pagination .prev-page:hover' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'pagination_hover_bg_color',
    [
        'label'     => __('Background Color (Hover)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '',
        'selectors' => [
            '{{WRAPPER}} .pagination .page-number:hover, {{WRAPPER}} .pagination .next-page:hover, {{WRAPPER}} .pagination .prev-page:hover' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'pagination_active_text_color',
    [
        'label'     => __('Text Color (Active)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default' => '',
        'selectors' => [
            '{{WRAPPER}} .pagination .page-number.active' => 'color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'pagination_active_bg_color',
    [
        'label'     => __('Background Color (Active)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '',
        'selectors' => [
            '{{WRAPPER}} .pagination .page-number.active' => 'background-color: {{VALUE}};',
        ],
    ]
);

//Border Control
$this->add_group_control(
    \Elementor\Group_Control_Border::get_type(),
    [
        'name'     => 'pagination_border',
        'label'    => __('Border', 'flexi-post-grid'),
        'selector' => '{{WRAPPER}} .pagination .page-number, {{WRAPPER}} .pagination .next-page, {{WRAPPER}} .pagination .prev-page',
    ]
);

$this->add_control(
    'pagination_hover_border_color',
    [
        'label'     => __('Border Color (Hover)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '',
        'selectors' => [
            '{{WRAPPER}} .pagination .page-number:hover, {{WRAPPER}} .pagination .next-page:hover, {{WRAPPER}} .pagination .prev-page:hover' => 'border-color: {{VALUE}};',
        ],
    ]
);

$this->add_control(
    'pagination_active_border_color',
    [
        'label'     => __('Border Color (Active)', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'default'   => '',
        'selectors' => [
            '{{WRAPPER}} .pagination .page-number.active' => 'border-color: {{VALUE}};',
        ],
    ]
);

//Border Radius Control
$this->add_responsive_control(
    'pagination_border_radius',
    [
        'label'      => __('Border Radius', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .pagination .page-number, {{WRAPPER}} .pagination .next-page, {{WRAPPER}} .pagination .prev-page' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

$this->end_controls_section();


// $this->start_controls_section(
//     'overlay_settings',
//     [
//         'label' => __('Overlay Settings', 'flexi-post-grid'),
//         'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
//     ]
// );

// $this->add_control(
//     'enable_overlay',
//     [
//         'label'        => __('Enable Overlay', 'flexi-post-grid'),
//         'type'         => \Elementor\Controls_Manager::SWITCHER,
//         'label_on'     => __('Yes', 'flexi-post-grid'),
//         'label_off'    => __('No', 'flexi-post-grid'),
//         'return_value' => 'yes',
//         'default'      => 'no',
//     ]
// );

// // Heading for BEFORE overlay background
// $this->add_control(
//     'overlay_background_heading_before',
//     [
//         'label'     => __('Overlay Background (Before)', 'flexi-post-grid'),
//         'type'      => \Elementor\Controls_Manager::HEADING,
//         'condition' => [
//             'enable_overlay' => 'yes',
//         ],
//     ]
// );

// $this->add_group_control(
//     \Elementor\Group_Control_Background::get_type(),
//     [
//         'name'      => 'overlay_background',
//         'label'     => __('Overlay Background', 'flexi-post-grid'),
//         'types'     => ['classic', 'gradient'],
//         'selector'  => '{{WRAPPER}} .post-thumbnail:before',
//         'condition' => [
//             'enable_overlay' => 'yes', // Show only when overlay is enabled
//         ],
//     ]
// );

// // Z-Index
// $this->add_responsive_control(
//     'overlay_before_z_index',
//     [
//         'label'     => __('Z-Index (Before)', 'flexi-post-grid'),
//         'type'      => \Elementor\Controls_Manager::NUMBER,
//         'selectors' => [
//             '{{WRAPPER}} .post-thumbnail:before' => 'z-index: {{VALUE}};',
//         ],
//         'condition' => [
//             'enable_overlay' => 'yes',
//         ],
//     ]
// );


// // Offsets
// $this->add_responsive_control(
//     'overlay_before_positioning',
//     [
//         'label'      => __('Offsets (Before)', 'flexi-post-grid'),
//         'type'       => \Elementor\Controls_Manager::DIMENSIONS,
//         'size_units' => ['px', '%', 'em'],
//         'selectors'  => [
//             '{{WRAPPER}} .post-thumbnail:before' => 'top: {{TOP}}{{UNIT}}; right: {{RIGHT}}{{UNIT}}; bottom: {{BOTTOM}}{{UNIT}}; left: {{LEFT}}{{UNIT}};',
//         ],
//         'condition' => [
//             'enable_overlay' => 'yes',
//         ],
//     ]
// );

// $this->add_group_control(
//     \Elementor\Group_Control_Border::get_type(),
//     [
//         'name'      => 'overlay_before_border',
//         'label'     => __('Border (Before)', 'flexi-post-grid'),
//         'selector'  => '{{WRAPPER}} .post-thumbnail:before',
//         'condition' => [
//             'enable_overlay' => 'yes',
//         ],
//     ]
// );


// // Heading for AFTER overlay background
// $this->add_control(
//     'overlay_background_heading_after',
//     [
//         'label'     => __('Overlay Background (After)', 'flexi-post-grid'),
//         'type'      => \Elementor\Controls_Manager::HEADING,
//         'condition' => [
//             'enable_overlay' => 'yes',
//         ],
//     ]
// );

// $this->add_group_control(
//     \Elementor\Group_Control_Background::get_type(),
//     [
//         'name'      => 'overlay_background2',
//         'label'     => __('Overlay Background', 'flexi-post-grid'),
//         'types'     => ['classic', 'gradient'],
//         'selector'  => '{{WRAPPER}} .post-thumbnail:after',
//         'condition' => [
//             'enable_overlay' => 'yes', // Show only when overlay is enabled
//         ],
//     ]
// );

// // Z-Index
// $this->add_responsive_control(
//     'overlay_after_z_index',
//     [
//         'label'     => __('Z-Index (After)', 'flexi-post-grid'),
//         'type'      => \Elementor\Controls_Manager::NUMBER,
//         'selectors' => [
//             '{{WRAPPER}} .post-thumbnail:after' => 'z-index: {{VALUE}};',
//         ],
//         'condition' => [
//             'enable_overlay' => 'yes',
//         ],
//     ]
// );

// // Offsets
// $this->add_responsive_control(
//     'overlay_after_positioning',
//     [
//         'label'      => __('Offsets (After)', 'flexi-post-grid'),
//         'type'       => \Elementor\Controls_Manager::DIMENSIONS,
//         'size_units' => ['px', '%', 'em'],
//         'selectors'  => [
//             '{{WRAPPER}} .post-thumbnail:after' => 'top: {{TOP}}{{UNIT}}; right: {{RIGHT}}{{UNIT}}; bottom: {{BOTTOM}}{{UNIT}}; left: {{LEFT}}{{UNIT}};',
//         ],
//         'condition' => [
//             'enable_overlay' => 'yes',
//         ],
//     ]
// );

// $this->add_group_control(
//     \Elementor\Group_Control_Border::get_type(),
//     [
//         'name'      => 'overlay_after_border',
//         'label'     => __('Border (After)', 'flexi-post-grid'),
//         'selector'  => '{{WRAPPER}} .post-thumbnail:after',
//         'condition' => [
//             'enable_overlay' => 'yes',
//         ],
//     ]
// );

// $this->end_controls_section();


$this->start_controls_section(
    'overlay_settings',
    [
        'label' => __('Overlay Settings', 'flexi-post-grid'),
        'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
    ]
);

// Enable Overlay Switch
$this->add_control(
    'enable_overlay',
    [
        'label'        => __('Enable Overlay', 'flexi-post-grid'),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'label_on'     => __('Yes', 'flexi-post-grid'),
        'label_off'    => __('No', 'flexi-post-grid'),
        'return_value' => 'yes',
        'default'      => 'no',
    ]
);

// Start Tabs: Before / After
$this->start_controls_tabs('overlay_layers_tabs');

// ---------------- BEFORE TAB ----------------
$this->start_controls_tab(
    'overlay_before_tab',
    [
        'label'     => __('Before', 'flexi-post-grid'),
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

// Background
$this->add_group_control(
    \Elementor\Group_Control_Background::get_type(),
    [
        'name'      => 'overlay_background',
        'types'     => ['classic', 'gradient'],
        'selector'  => '{{WRAPPER}} .post-thumbnail:before',
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

// Z-Index
$this->add_responsive_control(
    'overlay_before_z_index',
    [
        'label'     => __('Z-Index', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::NUMBER,
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail:before' => 'z-index: {{VALUE}};',
        ],
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

// Offsets
$this->add_responsive_control(
    'overlay_before_positioning',
    [
        'label'      => __('Offsets', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .post-thumbnail:before' => 'top: {{TOP}}{{UNIT}}; right: {{RIGHT}}{{UNIT}}; bottom: {{BOTTOM}}{{UNIT}}; left: {{LEFT}}{{UNIT}};',
        ],
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

// Border
$this->add_group_control(
    \Elementor\Group_Control_Border::get_type(),
    [
        'name'      => 'overlay_before_border',
        'selector'  => '{{WRAPPER}} .post-thumbnail:before',
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

$this->end_controls_tab();

// ---------------- AFTER TAB ----------------
$this->start_controls_tab(
    'overlay_after_tab',
    [
        'label'     => __('After', 'flexi-post-grid'),
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

// Background
$this->add_group_control(
    \Elementor\Group_Control_Background::get_type(),
    [
        'name'      => 'overlay_background2',
        'types'     => ['classic', 'gradient'],
        'selector'  => '{{WRAPPER}} .post-thumbnail:after',
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

// Z-Index
$this->add_responsive_control(
    'overlay_after_z_index',
    [
        'label'     => __('Z-Index', 'flexi-post-grid'),
        'type'      => \Elementor\Controls_Manager::NUMBER,
        'selectors' => [
            '{{WRAPPER}} .post-thumbnail:after' => 'z-index: {{VALUE}};',
        ],
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

// Offsets
$this->add_responsive_control(
    'overlay_after_positioning',
    [
        'label'      => __('Offsets', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em'],
        'selectors'  => [
            '{{WRAPPER}} .post-thumbnail:after' => 'top: {{TOP}}{{UNIT}}; right: {{RIGHT}}{{UNIT}}; bottom: {{BOTTOM}}{{UNIT}}; left: {{LEFT}}{{UNIT}};',
        ],
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

// Border
$this->add_group_control(
    \Elementor\Group_Control_Border::get_type(),
    [
        'name'      => 'overlay_after_border',
        'selector'  => '{{WRAPPER}} .post-thumbnail:after',
        'condition' => ['enable_overlay' => 'yes'],
    ]
);

$this->end_controls_tab();

// End Tabs
$this->end_controls_tabs();

$this->end_controls_section();



$this->start_controls_section(
    'section_reset_all_style',
    [
        'label' => __( 'Reset All Style', 'flexi-post-grid' ),
        'tab' => \Elementor\Controls_Manager::TAB_STYLE,
    ]
);

$this->add_control(
    'reset_style_notice',
    [
        'type' => \Elementor\Controls_Manager::RAW_HTML,
        'raw' => '<div style="padding: 10px; background: #fff3cd; border: 1px solid #ffeeba; border-radius: 4px; margin-bottom: 10px;">
                    <strong>Heads up!</strong><br>
                    If you add a new grid style, it’s recommended to reset all previously applied styles.<br>
                    This ensures your layout looks clean and consistent.
                  </div>',
        'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
    ]
);

$this->add_control(
    'reset_styles_button',
    [
        'type' => \Elementor\Controls_Manager::RAW_HTML,
        'raw' => '<button type="button" class="elementor-button elementor-button-reset-style" style="margin-top:5px; width:100%;">Reset Styles</button>',
        'separator' => 'before',
    ]
);

$this->end_controls_section();

$this->start_controls_section(
    'custom_css_section',
    [
        'label' => __('Custom CSS', 'flexi-post-grid'),
        'tab' => \Elementor\Controls_Manager::TAB_STYLE,
    ]
);

$this->add_control(
    'custom_css',
    [
        'label' => __('Custom CSS', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::CODE,
        'language' => 'css',
        'rows' => 10,
        'placeholder' => '.grid-item { color: red; }',
        'description' => __('Write CSS targeting elements under .blog-grid-filter', 'flexi-post-grid'),
    ]
);

$this->end_controls_section();


$this->start_controls_section(
    'element_order_section',
    [
        'label' => __('Element Order', 'flexi-post-grid'),
        'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
    ]
);

// Thumbnail
$this->add_responsive_control(
    'thumbnail_order',
    [
        'label'      => __('Thumbnail Order', 'flexi-post-grid'),
        'type'       => \Elementor\Controls_Manager::NUMBER,
        'default'    => 1,
        'selectors'  => [
            '{{WRAPPER}} .post-thumbnail' => 'order: {{VALUE}};',
        ],
        'condition' => [
            'grid_style' => [
                'grid-layout',
                'blog-grid-layout',
            ],
        ],
    ]
);


// Meta
$this->add_responsive_control(
    'meta_order',
    [
        'label' => __('Meta Order', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::NUMBER,
        'default' => 2,
        'selectors' => [
            '{{WRAPPER}} .post-meta' => 'order: {{VALUE}};',
        ],
    ]
);

// Title
$this->add_responsive_control(
    'title_order',
    [
        'label' => __('Title Order', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::NUMBER,
        'default' => 3,
        'selectors' => [
            '{{WRAPPER}} .post-title' => 'order: {{VALUE}};',
        ],
    ]
);

// Excerpt
$this->add_responsive_control(
    'excerpt_order',
    [
        'label' => __('Excerpt Order', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::NUMBER,
        'default' => 4,
        'selectors' => [
            '{{WRAPPER}} .post-excerpt' => 'order: {{VALUE}};',
        ],
    ]
);

// Read More Button
$this->add_responsive_control(
    'read_more_order',
    [
        'label' => __('Read More Button Order', 'flexi-post-grid'),
        'type' => \Elementor\Controls_Manager::NUMBER,
        'default' => 5,
        'selectors' => [
            '{{WRAPPER}} .read-more' => 'order: {{VALUE}};',
        ],
    ]
);

$this->end_controls_section();

$this->start_controls_section(
    'section_loader_style',
    [
        'label' => __( 'Loader Style', 'flexi-post-grid' ),
        'tab' => \Elementor\Controls_Manager::TAB_STYLE,
    ]
);

$this->add_control(
    'loader_color',
    [
        'label' => __( 'Loader Color', 'flexi-post-grid' ),
        'type' => \Elementor\Controls_Manager::COLOR,
        'default' => '#090275', // Default loader color
        'selectors' => [
            '{{WRAPPER}} .blog-grid-filter.loading::after' => '--c:no-repeat linear-gradient({{VALUE}} 0 0);',
            '{{WRAPPER}} .fpg-loader-bottom::before' => '--c:no-repeat linear-gradient({{VALUE}} 0 0);',
        ],
    ]
);

$this->end_controls_section();


// Load More Button Styles
$this->start_controls_section(
    'fpg_load_more_style_section',
    [
        'label'     => __( 'Load More Button', 'flexi-post-grid' ),
        'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
        'condition' => [ 'pagination_mode' => 'load_more' ],
    ]
);

// Typography
$this->add_group_control(
    \Elementor\Group_Control_Typography::get_type(),
    [
        'name'     => 'fpg_load_more_typography',
        'selector' => '{{WRAPPER}} .fpg-load-more',
    ]
);

// Padding
$this->add_responsive_control(
    'fpg_load_more_padding',
    [
        'label'      => __( 'Padding', 'flexi-post-grid' ),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => [ 'px', 'em', '%' ],
        'selectors'  => [
            '{{WRAPPER}} .fpg-load-more' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

// Margin
$this->add_responsive_control(
    'fpg_load_more_margin',
    [
        'label'      => __( 'Margin', 'flexi-post-grid' ),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => [ 'px', 'em', '%' ],
        'selectors'  => [
            '{{WRAPPER}} .fpg-load-more-wrap' => 'margin: {{TOP}}{{UNIT}} auto {{BOTTOM}}{{UNIT}} auto;',
        ],
    ]
);

// Border
$this->add_group_control(
    \Elementor\Group_Control_Border::get_type(),
    [
        'name'     => 'fpg_load_more_border',
        'selector' => '{{WRAPPER}} .fpg-load-more',
    ]
);

// Border Radius
$this->add_responsive_control(
    'fpg_load_more_border_radius',
    [
        'label'      => __( 'Border Radius', 'flexi-post-grid' ),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => [ 'px', '%' ],
        'selectors'  => [
            '{{WRAPPER}} .fpg-load-more' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
    ]
);

// Full Width Toggle
$this->add_control(
    'fpg_load_more_fullwidth',
    [
        'label'     => __( 'Full Width Button', 'flexi-post-grid' ),
        'type'      => \Elementor\Controls_Manager::SWITCHER,
        'selectors' => [
            '{{WRAPPER}} .fpg-load-more' => 'width: 100%; display:block;',
        ],
    ]
);

// Alignment
$this->add_responsive_control(
    'fpg_load_more_alignment',
    [
        'label'     => __( 'Alignment', 'flexi-post-grid' ),
        'type'      => \Elementor\Controls_Manager::CHOOSE,
        'options'   => [
            'left' => [
                'title' => __( 'Left', 'flexi-post-grid' ),
                'icon'  => 'eicon-text-align-left',
            ],
            'center' => [
                'title' => __( 'Center', 'flexi-post-grid' ),
                'icon'  => 'eicon-text-align-center',
            ],
            'right' => [
                'title' => __( 'Right', 'flexi-post-grid' ),
                'icon'  => 'eicon-text-align-right',
            ],
        ],
        'default'   => 'center',
        'selectors' => [
            '{{WRAPPER}} .fpg-load-more-wrap' => 'text-align: {{VALUE}};',
        ],
    ]
);

/* -------------------------------------------------------
 * Normal + Hover Tabs (Text + Background Colors Only)
 * ------------------------------------------------------*/
$this->start_controls_tabs(
    'fpg_load_more_color_tabs'
);

/* ---------------------------------
 * Normal Tab
 * ---------------------------------*/
$this->start_controls_tab(
    'fpg_load_more_tab_normal',
    [
        'label' => __( 'Normal', 'flexi-post-grid' ),
    ]
);

// Normal Text Color
$this->add_control(
    'fpg_load_more_text_color',
    [
        'label'     => __( 'Text Color', 'flexi-post-grid' ),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .fpg-load-more' => 'color: {{VALUE}};',
        ],
    ]
);

// Normal Background Color
$this->add_control(
    'fpg_load_more_bg_color',
    [
        'label'     => __( 'Background Color', 'flexi-post-grid' ),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .fpg-load-more' => 'background-color: {{VALUE}};',
        ],
    ]
);

$this->end_controls_tab();

/* ---------------------------------
 * Hover Tab
 * ---------------------------------*/
$this->start_controls_tab(
    'fpg_load_more_tab_hover',
    [
        'label' => __( 'Hover', 'flexi-post-grid' ),
    ]
);

// Hover Text Color
$this->add_control(
    'fpg_load_more_hover_text_color',
    [
        'label'     => __( 'Text Color (Hover)', 'flexi-post-grid' ),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .fpg-load-more:hover' => 'color: {{VALUE}};',
        ],
    ]
);

// Hover Background Color
$this->add_control(
    'fpg_load_more_hover_bg_color',
    [
        'label'     => __( 'Background Color (Hover)', 'flexi-post-grid' ),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .fpg-load-more:hover' => 'background-color: {{VALUE}};',
        ],
    ]
);

// Hover Border Color (Unique — No Conflict)
$this->add_control(
    'fpg_load_more_hover_border_color',
    [
        'label'     => __( 'Border Color (Hover)', 'flexi-post-grid' ),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .fpg-load-more:hover' => 'border-color: {{VALUE}};',
        ],
    ]
);

$this->end_controls_tab();
$this->end_controls_tabs();

$this->end_controls_section();

