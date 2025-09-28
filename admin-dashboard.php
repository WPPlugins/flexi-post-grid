<?php
/**
 * Flexi Post Grid – Settings page (Free)
 * @comment WordPress.org–safe: all presentation uses CSS classes in admin-style.css (no inline styles).
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
if ( ! current_user_can( 'manage_options' ) ) {
    return;
}
// Load saved option (array of post type names)
$selected = get_option( 'flexipostgridbuilder_included_post_types', [] );
if ( ! is_array( $selected ) ) { $selected = []; }

// Build the list of candidate post types (public + a few useful ones if present)
$args  = [ 'public' => true ];
$types = get_post_types( $args, 'objects' );

// Optionally include some common custom types if they exist but aren’t strictly public
$maybe_extra = [ 'elementor_library', 'mailpoet_page', 'elementor-hf', 'docs', 'portfolio', 'property' ];
foreach ( $maybe_extra as $maybe ) {
    if ( post_type_exists( $maybe ) && ! isset( $types[ $maybe ] ) ) {
        $obj = get_post_type_object( $maybe );
        if ( $obj ) { $types[ $maybe ] = $obj; }
    }
}

/**
 * Render one post-type checkbox “pill”
 * @comment PRESENTATION is via CSS classes only; no inline styles here.
 */
function flexipostgridbuilder_render_pt_pill( $name, $obj, $saved ) {
    $label        = isset( $obj->label ) ? $obj->label : ucfirst( $name );
    $is_checked   = in_array( $name, (array) $saved, true );
    $status_class = $is_checked ? 'pg-pt-pill__status--active' : 'pg-pt-pill__status--inactive';
    ?>
    <label class="pg-pt-pill">
        <input type="checkbox"
               class="pg-pt-pill__checkbox"
               name="flexipostgridbuilder_included_post_types[]"
               value="<?php echo esc_attr( $name ); ?>"
               <?php checked( $is_checked ); ?> />
        <span class="pg-pt-pill__label"><?php echo esc_html( $label ); ?></span>
        <code class="pg-pt-pill__slug"><?php echo esc_html( $name ); ?></code>
        <span aria-hidden="true" class="pg-pt-pill__status <?php echo esc_attr( $status_class ); ?>"></span>
    </label>
    <?php
}
?>

<!-- Settings wrapper -->
<div class="wrap pg-admin-wrap"><!-- @comment main container width handled by CSS -->
    <h1 class="pg-admin-title"><?php esc_html_e('Flexi Post Grid Settings', 'flexi-post-grid'); ?></h1>

    <form method="post" action="options.php" class="pg-form">
        <?php
            // @comment Uses the existing registration in flexipostgridbuilder.php
            // register_setting('flexipostgridbuilder_settings_group', 'flexipostgridbuilder_included_post_types');
            settings_fields( 'flexipostgridbuilder_settings_group' );
        ?>

        <!-- Card: Post Types -->
        <div class="pg-card pg-card--elev">
            <div class="pg-card__header">
                <div class="pg-card__eyebrow"><?php esc_html_e('Content Access', 'flexi-post-grid'); ?></div>
                <h2 class="pg-card__title">
                    <?php esc_html_e('Manually Include Post Types', 'flexi-post-grid'); ?>
                </h2>
                <p class="pg-card__desc">
                    <?php esc_html_e('Select additional post types to include in your Flexi Post Grid widget.', 'flexi-post-grid'); ?>
                </p>
            </div>

            <div class="pg-pt-grid">
                <?php foreach ( (array) $types as $name => $obj ) : ?>
                    <?php flexipostgridbuilder_render_pt_pill( $name, $obj, $selected ); ?>
                <?php endforeach; ?>
            </div>

            <div class="pg-card__actions">
                <button type="submit" class="pg-btn pg-btn--primary pg-btn--pill pg-docs-btn">
                    <!-- @comment big primary gradient button -->
                    <span class="pg-btn__label"><?php esc_html_e( 'Save Changes', 'flexi-post-grid' ); ?></span>
                </button>
            </div>
        </div>

        <!-- Card: Help -->
        <div class="pg-help-card pg-card"><!-- @comment: structured layout for perfect alignment -->
            <div class="pg-help-card__left">
                <div class="pg-help-card__icon" aria-hidden="true">📖</div>
                <div class="pg-help-card__body">
                    <h3 class="pg-help-card__title"><?php esc_html_e('Need Help?', 'flexi-post-grid'); ?></h3>
                    <p class="pg-help-card__text">
                        <?php esc_html_e('Read our full step-by-step guide to get the most out of Flexi Post Grid.', 'flexi-post-grid'); ?>
                    </p>
                </div>
            </div>
        
            <a class="pg-btn pg-btn--primary pg-btn--pill pg-docs-btn"
                href="<?php echo esc_url( 'https://creativewebui.com/flexi-post-grid/documentation/' ); ?>"
                target="_blank" rel="noopener noreferrer">
                <span class="pg-btn__label"><?php esc_html_e('View Documentation', 'flexi-post-grid'); ?></span>
                <svg class="pg-btn__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                    <path d="M5 12h12M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2"
                          stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
        </div>
    </form>
</div>

<!-- Pro upsell (classes, no inline styles) -->
<div class="wrap pg-upgrade-admin">
    <h2 class="pg-upgrade__heading">
        <?php esc_html_e('Upgrade to Flexi Post Grid Pro', 'flexi-post-grid'); ?>
    </h2>
    <p class="pg-upgrade__intro">
        <?php esc_html_e('Unlock premium layouts, Image Animation, Custom Fields (Repeater), and more.', 'flexi-post-grid'); ?>
    </p>

    <div class="pg-pro-card">
        <div class="pg-pro-card__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="3" fill="currentColor"></rect>
                <rect x="14" y="3" width="7" height="7" rx="3" fill="currentColor"></rect>
                <rect x="3" y="14" width="7" height="7" rx="3" fill="currentColor"></rect>
                <rect x="14" y="14" width="7" height="7" rx="3" fill="currentColor"></rect>
            </svg>
        </div>

        <h2 class="pg-pro-card__title">
            <?php esc_html_e('Go Pro and get all features', 'flexi-post-grid'); ?>
        </h2>

        <p class="pg-pro-card__subtitle">
            <?php esc_html_e('Premium grid styles, animations, repeater fields, and more.', 'flexi-post-grid'); ?>
        </p>

        <a class="pg-btn pg-btn--primary pg-btn--pill pg-pro-card__cta"
           href="<?php echo esc_url( defined('FLEXIPOSTGRIDBUILDER_PRO_URL') ? FLEXIPOSTGRIDBUILDER_PRO_URL : 'https://creativewebui.com/flexi-post-grid/pricing/' ); ?>"
           target="_blank" rel="noopener noreferrer">
            <span class="pg-btn__label"><?php esc_html_e('Upgrade', 'flexi-post-grid'); ?></span>
            <svg class="pg-btn__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                <path d="M5 12h12M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    </div>
</div>
