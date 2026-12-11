<?php
/**
 * Runs when the plugin is deleted.
 *
 * Do not remove this file. Versions 1.1.0 to 1.2.1 asked WordPress to call the
 * Freemius SDK when the plugin is deleted. The SDK is gone, so that call would
 * stop with a fatal error. WordPress skips it when this file exists.
 *
 * The settings, the widgets, and the categories and tags of pages are kept on
 * purpose, so that nothing is lost when the plugin is installed again.
 *
 * @package TaxonomyExtender
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/modules/freemius-cleanup.php';

\TaxonomyExtender\Modules\FreemiusCleanup\clear_scheduled_tasks();
