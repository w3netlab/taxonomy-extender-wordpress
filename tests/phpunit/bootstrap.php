<?php
/**
 * Loads the WordPress test library and the plugin.
 *
 * @package TaxonomyExtender
 */

$taxext_tests_dir = getenv( 'WP_TESTS_DIR' ) ? getenv( 'WP_TESTS_DIR' ) : '/wordpress-phpunit';

if ( ! file_exists( $taxext_tests_dir . '/includes/functions.php' ) ) {
	echo 'The WordPress test library was not found in ' . $taxext_tests_dir . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Name set by WordPress.
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/dev-vendor/yoast/phpunit-polyfills' );

require_once $taxext_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__, 2 ) . '/taxonomy-extender.php';
	}
);

require $taxext_tests_dir . '/includes/bootstrap.php';
