<?php
/**
 * Plugin Name: Flexi Post Grid
 * Plugin URI: https://creativewebui.com/flexi-post-grid/
 * Description: Create customizable post grids with advanced filtering, pagination, and Elementor integration. Includes preset grid styles so users can quickly design layouts without extra effort.
 * Version: 1.3.1
 * Author: CreativeWebUI
 * Author URI: https://creativewebui.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: flexi-post-grid
 * Domain Path: /languages
 * Requires at least: 5.6
 * Tested up to: 7.0.1
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/* -----------------------------------------------------------------------------
 * Constants
 * --------------------------------------------------------------------------- */
if ( ! defined( 'FLEXIPOSTGRIDBUILDER_VERSION' ) ) {
	define( 'FLEXIPOSTGRIDBUILDER_VERSION', '1.3.0' );
}

/* -----------------------------------------------------------------------------
 * Free/Pro flags (Free build stays false; Pro build can set true)
 * Kept as a constant so UI can conditionally render Pro-only affordances.
 * --------------------------------------------------------------------------- */
if ( ! defined( 'FLEXIPOSTGRIDBUILDER_IS_PRO' ) ) {
	define( 'FLEXIPOSTGRIDBUILDER_IS_PRO', false ); // Free build for WordPress.org
}

/* -----------------------------------------------------------------------------
 * Marketing URL (pricing page). Static link allowed by wp.org reviewers.
 * --------------------------------------------------------------------------- */
if ( ! defined( 'FLEXIPOSTGRIDBUILDER_PRO_URL' ) ) {
	define( 'FLEXIPOSTGRIDBUILDER_PRO_URL', 'https://creativewebui.com/flexi-post-grid/pricing/' );
}

/* -----------------------------------------------------------------------------
 * Core paths/URLs (used across the plugin)
 * --------------------------------------------------------------------------- */
if ( ! defined( 'FLEXIPOSTGRIDBUILDER_PLUGIN_FILE' ) ) define( 'FLEXIPOSTGRIDBUILDER_PLUGIN_FILE', __FILE__ );
if ( ! defined( 'FLEXIPOSTGRIDBUILDER_PLUGIN_DIR' ) )  define( 'FLEXIPOSTGRIDBUILDER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
if ( ! defined( 'FLEXIPOSTGRIDBUILDER_PLUGIN_URL' ) )  define( 'FLEXIPOSTGRIDBUILDER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/* -----------------------------------------------------------------------------
 * Placeholder image (path + URL)
 * --------------------------------------------------------------------------- */
if ( ! defined( 'FLEXIPOSTGRIDBUILDER_PLACEHOLDER_PATH' ) ) define( 'FLEXIPOSTGRIDBUILDER_PLACEHOLDER_PATH', FLEXIPOSTGRIDBUILDER_PLUGIN_DIR . 'assets/images/placeholder.jpg' );
if ( ! defined( 'FLEXIPOSTGRIDBUILDER_PLACEHOLDER_URL' ) )  define( 'FLEXIPOSTGRIDBUILDER_PLACEHOLDER_URL',  FLEXIPOSTGRIDBUILDER_PLUGIN_URL . 'assets/images/placeholder.jpg' );

/* -----------------------------------------------------------------------------
 * Include AJAX handler after constants are set (handler references constants).
 * --------------------------------------------------------------------------- */
require_once FLEXIPOSTGRIDBUILDER_PLUGIN_DIR . 'ajax-handler.php';

// Helper: version assets by filemtime with a fallback.
function flexipostgridbuilder_asset_ver( $relative_path ) {
	$path = trailingslashit( FLEXIPOSTGRIDBUILDER_PLUGIN_DIR ) . ltrim( $relative_path, '/' );
	return file_exists( $path ) ? (string) filemtime( $path ) : FLEXIPOSTGRIDBUILDER_VERSION;
}

/**
 * Enqueue frontend + editor assets.
 * Uses a single function hooked in multiple contexts to avoid duplication.
 */
function flexipostgridbuilder_enqueue_assets() {
	wp_register_style(
    	'flexipostgridbuilder-style',
    	plugins_url( 'assets/style.css', __FILE__ ),
    	[],
    	flexipostgridbuilder_asset_ver( 'assets/style.css' )
    );
    
    wp_register_script(
    	'flexipostgridbuilder-grid-filter',
    	plugins_url( 'assets/blog-grid-filter.js', __FILE__ ),
    	[ 'jquery' ],
    	flexipostgridbuilder_asset_ver( 'assets/blog-grid-filter.js' ),
    	true
    );

	// Load with defer (WP 6.3+).
	wp_script_add_data( 'flexipostgridbuilder-grid-filter', 'strategy', 'defer' );

	// Provide translations for JS if wp.i18n is used in scripts.
	if ( function_exists( 'wp_set_script_translations' ) ) {
		wp_set_script_translations( 'flexipostgridbuilder-grid-filter', 'flexi-post-grid', plugin_dir_path( __FILE__ ) . 'languages' );
	}

	// Enqueue style + script.
	wp_enqueue_style( 'flexipostgridbuilder-style' );
	wp_enqueue_script( 'flexipostgridbuilder-grid-filter' );

	// Localize once with AJAX URL + nonce for requests.
	static $did_localize = false;
	if ( ! $did_localize ) {
		wp_localize_script(
            'flexipostgridbuilder-grid-filter',
            'flexipostgridbuilder_params',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'security' => wp_create_nonce( 'flexipostgridbuilder_grid_nonce' ),
            )
        );
		$did_localize = true;
	}
}
add_action( 'wp_enqueue_scripts', 'flexipostgridbuilder_enqueue_assets' );
add_action( 'elementor/frontend/after_enqueue_scripts', 'flexipostgridbuilder_enqueue_assets' );
add_action( 'elementor/editor/after_enqueue_scripts', 'flexipostgridbuilder_enqueue_assets' );

/**
 * Enqueue admin styles for Elementor editor chrome only.
 * Keeps any badges/locked UI limited to the editor, not the frontend.
 */
add_action(
	'elementor/editor/before_enqueue_scripts',
	function () {
		wp_enqueue_style(
        	'flexipostgridbuilder-admin-style',
        	plugins_url( 'assets/admin-style.css', __FILE__ ),
        	[],
        	flexipostgridbuilder_asset_ver( 'assets/admin-style.css' )
        );
	}
);

/**
 * Enqueue admin styles on our plugin's own admin pages only.
 * Avoids loading CSS globally in wp-admin.
 */
add_action(
	'admin_enqueue_scripts',
	function( $hook ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( in_array( $page, [ 'flexipostgridbuilder-settings', 'flexipostgridbuilder-upgrade' ], true ) ) {
			wp_enqueue_style(
            	'flexipostgridbuilder-admin-style',
            	plugins_url( 'assets/admin-style.css', __FILE__ ),
            	[],
            	flexipostgridbuilder_asset_ver( 'assets/admin-style.css' )
            );
		}
	}
);

// Ensure frontend-like helpers are available inside the Elementor editor (only if used)
add_action( 'elementor/editor/after_enqueue_scripts', function () {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return;
	}

	wp_register_script(
    	'flexipostgridbuilder-reset-controls',
    	plugins_url( 'assets/reset-controls.js', __FILE__ ),
    	array( 'jquery', 'elementor-editor' ),
    	flexipostgridbuilder_asset_ver( 'assets/reset-controls.js' ),
    	true
    );
    wp_script_add_data( 'flexipostgridbuilder-reset-controls', 'strategy', 'defer' );

	wp_enqueue_script( 'flexipostgridbuilder-reset-controls' );
} );

/**
 * Register widget with Elementor after it's loaded.
 */
add_action( 'elementor/widgets/register', 'flexipostgridbuilder_register_widgets', 10 );
function flexipostgridbuilder_register_widgets( $widgets_manager ) {
	// Only proceed if Elementor is loaded.
	if ( ! did_action( 'elementor/loaded' ) ) {
		return;
	}

	$widget_file = FLEXIPOSTGRIDBUILDER_PLUGIN_DIR . 'widgets/blog-grid-widget.php';
	if ( ! file_exists( $widget_file ) ) {
		// Bail quietly if file missing.
		return;
	}

	/** @noinspection PhpIncludeInspection */
	require_once $widget_file; // Defines \flexipostgridbuilder\Widgets\Blog_Grid_Widget

	// Back-compat: alias legacy class name if referenced somewhere.
	if ( class_exists( '\flexipostgridbuilder\Widgets\Blog_Grid_Widget' ) && ! class_exists( 'flexipostgridbuilder\Blog_Grid_Widget' ) ) {
		class_alias( '\flexipostgridbuilder\Widgets\Blog_Grid_Widget', 'flexipostgridbuilder\Blog_Grid_Widget' );
	}

	// Register the widget.
	if ( class_exists( '\flexipostgridbuilder\Widgets\Blog_Grid_Widget' ) ) {
		$widgets_manager->register( new \flexipostgridbuilder\Widgets\Blog_Grid_Widget() );
	}
}

/**
 * Admin notice if Elementor is not active.
 */
add_action(
	'admin_notices',
	function() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			$link = 'https://wordpress.org/plugins/elementor/';
            echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Flexi Post Grid', 'flexi-post-grid' ) . '</strong> ' . esc_html__( 'requires', 'flexi-post-grid' ) . ' <a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html__( 'Elementor', 'flexi-post-grid' ) . '</a> ' . esc_html__( 'to be installed and active.', 'flexi-post-grid' ) . '</p></div>';

		}
	}
);

/**
 * Register a custom Elementor widget category.
 */
function register_flexipostgridbuilder_widget_category( $elements_manager ) {
	$elements_manager->add_category(
		'flexipostgridbuilder-widgets',
		[
			'title' => __( 'Flexi Post Grid Widgets', 'flexi-post-grid' ),
			'icon'  => 'eicon-star',
		]
	);
}
add_action( 'elementor/elements/categories_registered', 'register_flexipostgridbuilder_widget_category' );

/**
 * Load Lazysizes (lazy loading) on the frontend and Elementor preview.
 */
function enqueue_flexipostgridbuilder_lazyload_script() {
	// Allow in Elementor preview even if is_admin() is true.
	$is_elementor_preview = ( isset( $_GET['elementor-preview'] ) && is_user_logged_in() ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( is_admin() && ! $is_elementor_preview ) {
		return;
	}

	$base = plugin_dir_url( __FILE__ ) . 'assets/vendor/lazysizes/';
	$ver  = '5.3.2';

	// Register minified by default.
	wp_register_script(
		'flexipostgridbuilder-lazysizes',
		$base . 'lazysizes.min.js',
		[],
		$ver,
		true
	);

	// Fallback to unminified if minified file missing in the plugin folder.
	if ( ! file_exists( plugin_dir_path( __FILE__ ) . 'assets/vendor/lazysizes/lazysizes.min.js' ) ) {
		wp_deregister_script( 'flexipostgridbuilder-lazysizes' );
		wp_register_script(
			'flexipostgridbuilder-lazysizes',
			$base . 'lazysizes.js',
			[],
			$ver,
			true
		);
	}
	
	/* ADD: set strategy after any (re)register, before enqueue */
    wp_script_add_data( 'flexipostgridbuilder-lazysizes', 'strategy', 'defer' );

	wp_enqueue_script( 'flexipostgridbuilder-lazysizes' );
}
add_action( 'wp_enqueue_scripts', 'enqueue_flexipostgridbuilder_lazyload_script', 20 );

/**
 * Load editor-only helpers for the widget panel (Elementor editor).
 */
function custom_elementor_widgets_editor_scripts() {
	if ( defined( 'ELEMENTOR_VERSION' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
		wp_enqueue_script(
        	'flexipostgridbuilder-grid-editor',
        	plugins_url( 'assets/blog-grid-editor.js', __FILE__ ),
        	[ 'jquery', 'elementor-editor' ],
        	flexipostgridbuilder_asset_ver( 'assets/blog-grid-editor.js' ),
        	true
        );
	}
}
add_action( 'elementor/editor/after_enqueue_scripts', 'custom_elementor_widgets_editor_scripts' );

/**
 * Admin menu (Free): one parent page + one "Upgrade to Pro" submenu.
 * Using a single, stable parent slug prevents duplicate rendering.
 */
add_action( 'admin_menu', 'flexipostgridbuilder_register_admin_pages' );
function flexipostgridbuilder_register_admin_pages() {
	// Parent (Settings) page.
	$icon = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents(plugin_dir_path(__FILE__) . 'assets/admin-icon.svg'));
	add_menu_page(
		__( 'Flexi Post Grid Settings', 'flexi-post-grid' ), // page title
		'Flexi Post Grid',                                     // menu title
		'manage_options',                                   // capability
		'flexipostgridbuilder-settings',                       // parent slug
		'flexipostgridbuilder_render_settings_page',           // callback
		//'dashicons-grid-view'
		$icon,
	);

	// Free: add an "Upgrade to Pro" submenu that opens external URL in a new tab.
	if ( ! FLEXIPOSTGRIDBUILDER_IS_PRO ) {
		add_submenu_page(
			'flexipostgridbuilder-settings',         // parent
			__( 'Upgrade to Pro', 'flexi-post-grid' ), // page title (required)
			__( 'Upgrade to Pro', 'flexi-post-grid' ), // menu label
			'read',                                 // light cap; any logged-in user
			'flexipostgridbuilder-upgrade',            // placeholder slug
			'__return_null'                         // no page output; link is rewritten via JS below
		);
	}
}

/**
 * Turn the "Upgrade to Pro" submenu into a direct external link that opens in a new tab.
 * Prints a small inline script on admin screens; URL is sanitized.
 */
add_action(
    'admin_enqueue_scripts',
    function() {
        if ( FLEXIPOSTGRIDBUILDER_IS_PRO ) {
            return;
        }

        $upgrade_url = defined( 'FLEXIPOSTGRIDBUILDER_PRO_URL' ) ? FLEXIPOSTGRIDBUILDER_PRO_URL : 'https://creativewebui.com/flexi-post-grid/pricing/';

        // Register a lightweight admin handle to attach inline JS to.
        wp_register_script( 'flexipostgridbuilder-admin-menu', '', array( 'jquery' ), FLEXIPOSTGRIDBUILDER_VERSION, true );
        wp_enqueue_script( 'flexipostgridbuilder-admin-menu' );

        $js = 'jQuery(function($){
            var sel = "#toplevel_page_flexipostgridbuilder-settings .wp-submenu a[href*=\'page=flexipostgridbuilder-upgrade\']";
            var $a  = $(sel);
            if ($a.length) {
                $a.attr({
                    "href": ' . wp_json_encode( esc_url( $upgrade_url ) ) . ',
                    "target":"_blank",
                    "rel":"noopener"
                }).addClass("pg-upgrade-link");
            }
        });';

        wp_add_inline_script( 'flexipostgridbuilder-admin-menu', $js, 'after' );
    }
);


/**
 * Render the plugin settings page.
 */
function flexipostgridbuilder_render_settings_page() {
	include FLEXIPOSTGRIDBUILDER_PLUGIN_DIR . 'admin-dashboard.php';
}

/**
 * Plugin row action: "Upgrade to Pro" (single, non-intrusive link).
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function( $links ) {
		if ( ! FLEXIPOSTGRIDBUILDER_IS_PRO ) {
			$links[] = sprintf(
				'<a href="%s" target="_blank" rel="noopener"><strong>%s</strong></a>',
				esc_url( FLEXIPOSTGRIDBUILDER_PRO_URL ),
				esc_html__( 'Upgrade to Pro', 'flexi-post-grid' )
			);
		}
		return $links;
	}
);

/**
 * Register a setting stub (extend as needed).
 */
add_action(
    'admin_init',
    function () {
        register_setting(
            'flexipostgridbuilder_settings_group',
            'flexipostgridbuilder_included_post_types',
            [
                'type'              => 'array',
                'sanitize_callback' => 'flexipostgridbuilder_sanitize_included_post_types',
                'default'           => [],
            ]
        );
    }
);

function flexipostgridbuilder_sanitize_included_post_types( $value ) {
    if ( ! is_array( $value ) ) {
        return [];
    }
    $value = array_map( 'sanitize_key', $value );
    // keep only valid post types
    return array_values( array_filter( $value, 'post_type_exists' ) );
}

// Use a clean ellipsis instead of "[...]"
add_filter( 'excerpt_more', function( $more ) { return '…'; } );