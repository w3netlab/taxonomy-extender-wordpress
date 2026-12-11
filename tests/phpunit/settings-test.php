<?php
/**
 * Settings tests.
 *
 * @package TaxonomyExtender
 */

use function TaxonomyExtender\Modules\Settings\get_defaults;
use function TaxonomyExtender\Modules\Settings\is_enabled;
use function TaxonomyExtender\Modules\Settings\register_settings;

/**
 * Covers Settings > Taxonomy Extender.
 */
class Taxext_Settings_Test extends WP_UnitTestCase {

	/**
	 * Registers the setting, as WordPress does on admin screens.
	 */
	public function set_up() {
		parent::set_up();
		delete_option( 'taxext_settings' );
		register_settings();
	}

	/**
	 * A site that never opened the settings page has every feature on.
	 */
	public function test_everything_is_on_by_default() {
		foreach ( array_keys( get_defaults() ) as $key ) {
			$this->assertTrue( is_enabled( $key ), $key );
		}
	}

	/**
	 * WordPress sanitizes a new option twice. Before 1.3.0 the second pass
	 * switched everything on again, so the first save was lost.
	 */
	public function test_first_save_keeps_disabled_features_disabled() {
		update_option( 'taxext_settings', array( 'enable_page_categories' => '1' ) );

		$this->assertTrue( is_enabled( 'enable_page_categories' ) );
		$this->assertFalse( is_enabled( 'enable_page_tags' ) );
		$this->assertFalse( is_enabled( 'enable_tag_cloud_block' ) );
	}

	/**
	 * Later saves can switch features off and on.
	 */
	public function test_later_saves_work() {
		update_option( 'taxext_settings', get_defaults() );
		update_option( 'taxext_settings', array( 'enable_page_tags' => '1' ) );
		$this->assertFalse( is_enabled( 'enable_page_categories' ) );
		$this->assertTrue( is_enabled( 'enable_page_tags' ) );

		update_option( 'taxext_settings', array( 'enable_page_categories' => '1' ) );
		$this->assertTrue( is_enabled( 'enable_page_categories' ) );
		$this->assertFalse( is_enabled( 'enable_page_tags' ) );
	}

	/**
	 * Unknown keys are dropped.
	 */
	public function test_unknown_keys_are_dropped() {
		update_option( 'taxext_settings', array( 'something_else' => '1' ) );
		$this->assertSame( array_keys( get_defaults() ), array_keys( get_option( 'taxext_settings' ) ) );
	}
}
