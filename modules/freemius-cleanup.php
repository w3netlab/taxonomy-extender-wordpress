<?php
/**
 * Cleans up after the Freemius SDK.
 *
 * Versions 1.1.0 to 1.2.1 included the SDK. On sites that used them, it left
 * scheduled tasks behind that nothing answers any more.
 *
 * Other plugins may use Freemius too and share its "fs_" options, so those are
 * not touched here.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\FreemiusCleanup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes the scheduled tasks that belonged to this plugin.
 *
 * @return void
 */
function clear_scheduled_tasks() {
	foreach ( array( 'fs_data_sync_taxonomy-extender', 'fs_install_sync_taxonomy-extender' ) as $hook ) {
		if ( wp_next_scheduled( $hook ) ) {
			wp_clear_scheduled_hook( $hook );
		}
	}
}
add_action( 'admin_init', __NAMESPACE__ . '\\clear_scheduled_tasks' );
