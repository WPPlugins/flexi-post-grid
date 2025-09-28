<?php
/**
 * Uninstall for Flexi Post Grid
 * Cleans up plugin options/transients/cron on delete.
 *
 * IMPORTANT:
 * - Do NOT delete user content (posts/terms/media/elementor data).
 * - Only remove data created by this plugin.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * If you ever change your prefix, update this.
 * All your persistent data should be prefixed with "flexipostgridbuilder_".
 * (Kept for reference; not used for wildcard deletes to avoid direct SQL.)
 */
$prefix = 'flexipostgridbuilder_';

/**
 * Known option keys used by the plugin.
 * Add/remove keys based on your actual usage.
 * (Safe: if an option doesn't exist, delete_option() simply returns false.)
 */
$option_keys = array(
	'flexipostgridbuilder_included_post_types',
	'flexipostgridbuilder_settings',
	'flexipostgridbuilder_version',
);

/**
 * Known transients (if any). If you create transients, list their names here
 * WITHOUT the _transient_ prefix, e.g. 'flexipostgridbuilder_cache_foo'.
 * Leave empty if you don't create transients in the free build.
 */
$transient_keys = array(
	// 'flexipostgridbuilder_cache_foo',
	// 'flexipostgridbuilder_cache_bar',
);

/**
 * Cron hooks used by the plugin (if any).
 */
$cron_hooks = array(
	// 'flexipostgridbuilder_cron_hook',
	// 'flexipostgridbuilder_cleanup_hook',
);

/**
 * Helper: uninstall cleanup for the current site.
 * Uses only WordPress APIs (no direct SQL) to satisfy Plugin Check.
 */
function flexipostgridbuilder_uninstall_for_site( array $option_keys, array $transient_keys, array $cron_hooks ) {

	// Options.
	foreach ( $option_keys as $key ) {
		delete_option( $key );
	}

	// Transients.
	foreach ( $transient_keys as $tkey ) {
		delete_transient( $tkey );
	}

	// Clear scheduled events (both single and recurring) for each hook.
	foreach ( $cron_hooks as $hook ) {
		while ( $event = wp_get_scheduled_event( $hook ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.Found
			wp_unschedule_event( $event->timestamp, $hook, $event->args );
		}
		wp_clear_scheduled_hook( $hook );
	}
}

/**
 * 1) Always clean current site.
 */
flexipostgridbuilder_uninstall_for_site( $option_keys, $transient_keys, $cron_hooks );

/**
 * 2) Multisite: also iterate other sites defensively.
 * Core typically runs uninstall per site, but we handle the network too.
 */
if ( is_multisite() ) {
	$site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
	foreach ( (array) $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		flexipostgridbuilder_uninstall_for_site( $option_keys, $transient_keys, $cron_hooks );
		restore_current_blog();
	}

	// Network/wide (site) options + site-transients, if you used them.
	foreach ( $option_keys as $key ) {
		delete_site_option( $key );
	}
	foreach ( $transient_keys as $tkey ) {
		delete_site_transient( $tkey );
	}
}
