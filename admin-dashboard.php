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

        <!-- Top info cards: Documentation + Review -->
        <div class="pg-top-boxes">

            <!-- Documentation Box -->
            <div class="pg-top-card pg-card">
                <div class="pg-top-card__top">
                    <div class="pg-top-card__icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="512" height="512" x="0" y="0" viewBox="0 0 100 100" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><path d="M96.922 17.697a2.983 2.983 0 0 0-2.458-.649s-3.439.625-8.464 1.566V8a3.002 3.002 0 0 0-3.425-2.969C81.724 5.152 62.734 8.007 50 21.44 37.26 8.006 18.276 5.152 17.425 5.031A3 3 0 0 0 14 8v10.615c-5.024-.941-8.464-1.566-8.464-1.566a3.016 3.016 0 0 0-2.458.649A2.994 2.994 0 0 0 2 20v63a3 3 0 0 0 2.701 2.985c.296.029 29.754 3.028 44.184 8.801.04.016.085.01.125.024.317.111.645.19.99.19s.673-.078.989-.19c.041-.014.085-.008.125-.024 14.43-5.773 43.888-8.771 44.184-8.801A3 3 0 0 0 98 83V20c0-.889-.394-1.733-1.078-2.303zM80 11.685V68.73c-5.198 1.581-18.057 6.159-27 14.833V27.157c8.317-9.819 20.962-13.99 27-15.472zm-60 0c6.038 1.483 18.68 5.654 27 15.474v56.405c-8.943-8.674-21.802-13.252-27-14.833zM8 23.6c1.593.294 3.648.676 6 1.118V71c0 1.375.938 2.575 2.271 2.911.181.045 14.378 3.723 24.398 12.041C28.463 82.855 13.946 80.991 8 80.309zm84 56.709c-5.946.682-20.463 2.546-32.669 5.642 10.02-8.318 24.217-11.995 24.398-12.041A3.003 3.003 0 0 0 86 71V24.718c2.352-.441 4.407-.823 6-1.118z" fill="#000000" opacity="1" data-original="#000000" class=""></path></svg></div>
                    <div class="pg-top-card__content">
                        <h3 class="pg-top-card__title"><?php esc_html_e('Documentation', 'flexi-post-grid'); ?></h3>
                        <p class="pg-top-card__text">
                            <?php esc_html_e('Read the official Flexi Post Grid documentation.
                            Learn how to create and customize grids step by step.', 'flexi-post-grid'); ?>
                        </p>
                            <a class="pg-btn pg-btn--primary pg-btn--pill pg-top-card__btn"
                           href="<?php echo esc_url( 'https://creativewebui.com/flexi-post-grid/documentation/' ); ?>"
                           target="_blank" rel="noopener noreferrer">
                            <span class="pg-btn__label"><?php esc_html_e('View Documentation', 'flexi-post-grid'); ?></span>
                            <svg class="pg-btn__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                                <path d="M5 12h12M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                    </div>
                </div>

                
            </div>

            <!-- Review Box -->
            <div class="pg-top-card pg-card">
                <div class="pg-top-card__top">
                    <div class="pg-top-card__icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="512" height="512" x="0" y="0" viewBox="0 0 100 100" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><path d="M50 98C23.533 98 2 76.467 2 50S23.533 2 50 2s48 21.533 48 48-21.533 48-48 48zm0-90C26.841 8 8 26.841 8 50s18.841 42 42 42 42-18.841 42-42S73.159 8 50 8zm26.684 52.342a2.992 2.992 0 0 0-1.327-4.006 3.015 3.015 0 0 0-4.03 1.304C71.107 58.062 65.778 68 50 68c-15.74 0-21.081-9.889-21.325-10.356a2.992 2.992 0 0 0-4.017-1.327 3 3 0 0 0-1.342 4.025C23.596 60.9 30.371 74 50 74s26.404-13.1 26.684-13.658zM65 44c-3.309 0-6-2.691-6-6s2.691-6 6-6 6 2.691 6 6-2.691 6-6 6zm-30 0c-3.309 0-6-2.691-6-6s2.691-6 6-6 6 2.691 6 6-2.691 6-6 6z" fill="#000000" opacity="1" data-original="#000000" class=""></path></svg></div>
                    <div class="pg-top-card__content">
                        <h3 class="pg-top-card__title"><?php esc_html_e('Happy With Our Work?', 'flexi-post-grid'); ?></h3>
                        <p class="pg-top-card__text">
                            <?php esc_html_e('If you are happy with Flexi Post Grid plugin, please add a rating. It would be glad to us.', 'flexi-post-grid'); ?>
                        </p>
                        <a class="pg-btn pg-btn--primary pg-btn--pill pg-top-card__btn"
                       href="<?php echo esc_url( 'https://wordpress.org/support/plugin/flexi-post-grid/reviews/#new-post' ); ?>"
                       target="_blank" rel="noopener noreferrer">
                        <span class="pg-btn__label"><?php esc_html_e('Post Review', 'flexi-post-grid'); ?></span>
                        <svg class="pg-btn__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                            <path d="M5 12h12M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                    </div>
                    
                </div>

                
            </div>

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
