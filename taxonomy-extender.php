<?php
/**
 * Plugin Name: Taxonomy Extender For Categories and Tags
 * Plugin URI: https://w3netlab.com/taxonomy-extender
 * Description: Adds category and tag support to pages and provides enhanced category and tag widgets and blocks with exclusion controls.
 * Author: W3netLab Innovations
 * Author URI: https://w3netlab.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Version: 1.3.0
 * Requires at least: 5.8
 * Requires PHP: 7.0
 * Text Domain: taxonomy-extender
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'TAXEXT_VERSION' ) ) {
	define( 'TAXEXT_VERSION', '1.3.0' );
}

if ( ! defined( 'TAXEXT_FILE' ) ) {
	define( 'TAXEXT_FILE', __FILE__ );
}

if ( ! defined( 'TAXEXT_DIR' ) ) {
	define( 'TAXEXT_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'TAXEXT_URL' ) ) {
	define( 'TAXEXT_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! function_exists( __NAMESPACE__ . '\\taxext_freemius' ) ) {
	/**
	 * Returns the Freemius SDK instance.
	 *
	 * @return \Freemius
	 */
	function taxext_freemius() {
		global $taxext_freemius;

		if ( ! isset( $taxext_freemius ) ) {
			require_once TAXEXT_DIR . 'vendor/freemius/start.php';

			$taxext_freemius = fs_dynamic_init(
				array(
					'id'             => '18665',
					'slug'           => 'taxonomy-extender',
					'type'           => 'plugin',
					'public_key'     => 'pk_513953c698f6ab4562f7fc930185f',
					'is_premium'     => false,
					'has_addons'     => false,
					'has_paid_plans' => false,
					'menu'           => array(
						'first-path' => 'plugins.php',
						'account'    => false,
						'contact'    => false,
						'support'    => false,
					),
				)
			);
		}

		return $taxext_freemius;
	}

	taxext_freemius();
	do_action( 'taxext_freemius_loaded' );
}

require_once TAXEXT_DIR . 'modules/settings.php';
require_once TAXEXT_DIR . 'modules/term-selector.php';
require_once TAXEXT_DIR . 'modules/widget-exclusions.php';
require_once TAXEXT_DIR . 'modules/category-tag-support.php';
require_once TAXEXT_DIR . 'modules/enhanced-categories-widget.php';
require_once TAXEXT_DIR . 'modules/enhanced-tag-cloud-widget.php';
require_once TAXEXT_DIR . 'modules/blocks.php';
