<?php
/**
 * Classic widget tests.
 *
 * @package TaxonomyExtender
 */

/**
 * Covers the enhanced widgets and widgets saved by earlier plugin versions.
 *
 * Until 1.2.1 the enhanced widgets were stored with the WordPress widget IDs
 * "categories" and "tag_cloud". Those saved widgets must keep working.
 */
class Taxext_Widgets_Test extends WP_UnitTestCase {

	/**
	 * Category IDs by name.
	 *
	 * @var array<string,int>
	 */
	private $categories = array();

	/**
	 * Tag IDs by name.
	 *
	 * @var array<string,int>
	 */
	private $tags = array();

	/**
	 * Creates terms with one published post each.
	 */
	public function set_up() {
		parent::set_up();

		foreach ( array( 'Fruit', 'Secret' ) as $name ) {
			$this->categories[ $name ] = self::factory()->category->create( array( 'name' => $name ) );
		}

		foreach ( array( 'apple', 'hidden' ) as $name ) {
			$this->tags[ $name ] = self::factory()->tag->create( array( 'name' => $name ) );
		}

		self::factory()->post->create(
			array(
				'post_category' => array_values( $this->categories ),
				'tags_input'    => array_keys( $this->tags ),
			)
		);
	}

	/**
	 * Removes posted widget data.
	 */
	public function tear_down() {
		$_POST = array();
		parent::tear_down();
	}

	/**
	 * Returns the widget object WordPress uses for an ID base.
	 *
	 * @param string $id_base Widget ID base.
	 * @return WP_Widget
	 */
	private function get_widget( $id_base ) {
		global $wp_widget_factory;

		foreach ( $wp_widget_factory->widgets as $widget ) {
			if ( $id_base === $widget->id_base ) {
				return $widget;
			}
		}

		$this->fail( 'Widget not registered: ' . $id_base );
	}

	/**
	 * Saves a widget the way the Widgets screen does.
	 *
	 * @param string              $id_base  Widget ID base.
	 * @param array<string,mixed> $stored   Settings that are already saved.
	 * @param array<string,mixed> $posted   Form values.
	 * @return array<string,mixed> Settings after saving.
	 */
	private function save_widget( $id_base, $stored, $posted ) {
		global $wp_registered_widget_updates;

		update_option(
			'widget_' . $id_base,
			array(
				2              => $stored,
				'_multiwidget' => 1,
			)
		);

		$_POST = array(
			'widget-' . $id_base => array( 2 => $posted ),
			'sidebar'            => 'wp_inactive_widgets',
		);

		$callback             = $wp_registered_widget_updates[ $id_base ]['callback'];
		$callback[0]->updated = false;
		call_user_func( $callback, $wp_registered_widget_updates[ $id_base ]['params'] );

		$all = get_option( 'widget_' . $id_base );
		return $all[2];
	}

	/**
	 * Renders a widget.
	 *
	 * @param string              $id_base  Widget ID base.
	 * @param array<string,mixed> $instance Widget settings.
	 * @return string
	 */
	private function render_widget( $id_base, $instance ) {
		$widget = $this->get_widget( $id_base );
		$widget->_set( 2 );

		return get_echo(
			array( $widget, 'widget' ),
			array(
				array(
					'before_widget' => '',
					'after_widget'  => '',
					'before_title'  => '',
					'after_title'   => '',
				),
				$instance,
			)
		);
	}

	/**
	 * Renders a widget form, including fields added by plugins.
	 *
	 * @param string              $id_base  Widget ID base.
	 * @param array<string,mixed> $instance Widget settings.
	 * @return string
	 */
	private function render_form( $id_base, $instance ) {
		update_option(
			'widget_' . $id_base,
			array(
				2              => $instance,
				'_multiwidget' => 1,
			)
		);

		return get_echo( array( $this->get_widget( $id_base ), 'form_callback' ), array( 2 ) );
	}

	/**
	 * The enhanced widgets have their own IDs, next to the WordPress widgets.
	 */
	public function test_enhanced_widgets_are_separate_from_core_widgets() {
		$this->assertInstanceOf( 'WP_Widget_Categories', $this->get_widget( 'taxext_custom_categories' ) );
		$this->assertInstanceOf( 'WP_Widget_Tag_Cloud', $this->get_widget( 'taxext_custom_tag_cloud' ) );
		$this->assertSame( 'WP_Widget_Categories', get_class( $this->get_widget( 'categories' ) ) );
		$this->assertSame( 'WP_Widget_Tag_Cloud', get_class( $this->get_widget( 'tag_cloud' ) ) );
	}

	/**
	 * Themes style the WordPress class names, so the new widgets keep them.
	 */
	public function test_enhanced_widgets_keep_core_class_names() {
		$this->assertStringContainsString( 'widget_categories', $this->get_widget( 'taxext_custom_categories' )->widget_options['classname'] );
		$this->assertStringContainsString( 'widget_tag_cloud', $this->get_widget( 'taxext_custom_tag_cloud' )->widget_options['classname'] );
	}

	/**
	 * Widget types, their exclusion field and the terms they use.
	 *
	 * @return array<string,array<int,string>>
	 */
	public function data_widgets() {
		return array(
			'enhanced categories' => array( 'taxext_custom_categories', 'excluded_categories' ),
			'enhanced tag cloud'  => array( 'taxext_custom_tag_cloud', 'excluded_tags' ),
			'old categories'      => array( 'categories', 'excluded_categories' ),
			'old tag cloud'       => array( 'tag_cloud', 'excluded_tags' ),
		);
	}

	/**
	 * Chosen exclusions are saved.
	 *
	 * @dataProvider data_widgets
	 *
	 * @param string $id_base Widget ID base.
	 * @param string $field   Exclusion field.
	 */
	public function test_exclusions_are_saved( $id_base, $field ) {
		$saved = $this->save_widget(
			$id_base,
			array(
				'title' => 'A',
				$field  => array( 11 ),
			),
			array(
				'title'    => 'B',
				'taxonomy' => 'post_tag',
				$field     => array( '0', '11', '12', '12', 'x' ),
			)
		);

		$this->assertSame( 'B', $saved['title'] );
		$this->assertSame( array( 11, 12 ), $saved[ $field ] );
	}

	/**
	 * Clearing every box removes the exclusions. The form always sends a "0".
	 *
	 * @dataProvider data_widgets
	 *
	 * @param string $id_base Widget ID base.
	 * @param string $field   Exclusion field.
	 */
	public function test_exclusions_can_be_cleared( $id_base, $field ) {
		$saved = $this->save_widget(
			$id_base,
			array( $field => array( 11 ) ),
			array(
				'title'    => 'B',
				'taxonomy' => 'post_tag',
				$field     => array( '0' ),
			)
		);

		$this->assertSame( array(), $saved[ $field ] );
	}

	/**
	 * Saving an old widget without the exclusion list must not delete its exclusions.
	 *
	 * @dataProvider data_widgets
	 *
	 * @param string $id_base Widget ID base.
	 * @param string $field   Exclusion field.
	 */
	public function test_exclusions_survive_a_save_without_the_list( $id_base, $field ) {
		$saved = $this->save_widget(
			$id_base,
			array( $field => array( 11 ) ),
			array(
				'title'    => 'B',
				'taxonomy' => 'post_tag',
			)
		);

		$this->assertSame( array( 11 ), $saved[ $field ] );
	}

	/**
	 * Excluded terms are hidden, also in widgets saved by earlier versions.
	 *
	 * @dataProvider data_widgets
	 *
	 * @param string $id_base Widget ID base.
	 * @param string $field   Exclusion field.
	 */
	public function test_excluded_terms_are_hidden( $id_base, $field ) {
		$is_tags = 'excluded_tags' === $field;
		$hidden  = $is_tags ? $this->tags['hidden'] : $this->categories['Secret'];

		$output = $this->render_widget(
			$id_base,
			array(
				'title'    => 'T',
				'taxonomy' => 'post_tag',
				$field     => array( $hidden ),
			)
		);

		$this->assertStringContainsString( $is_tags ? 'apple' : 'Fruit', $output );
		$this->assertStringNotContainsString( $is_tags ? 'hidden' : 'Secret', $output );
	}

	/**
	 * Exclusions also work in the category dropdown.
	 */
	public function test_excluded_categories_are_hidden_in_the_dropdown() {
		$output = $this->render_widget(
			'taxext_custom_categories',
			array(
				'title'               => 'T',
				'dropdown'            => 1,
				'excluded_categories' => array( $this->categories['Secret'] ),
			)
		);

		$this->assertStringContainsString( '<select', $output );
		$this->assertStringContainsString( 'Fruit', $output );
		$this->assertStringNotContainsString( 'Secret', $output );
	}

	/**
	 * With the hierarchy on, sub-categories are hidden with their parent.
	 *
	 * The dropdown and the list must do the same, and without the hierarchy
	 * only the chosen category is hidden.
	 */
	public function test_sub_categories_are_hidden_with_their_parent() {
		$child = self::factory()->category->create(
			array(
				'name'   => 'Child',
				'parent' => $this->categories['Secret'],
			)
		);
		self::factory()->post->create( array( 'post_category' => array( $child ) ) );

		foreach ( array( 'taxext_custom_categories', 'categories' ) as $id_base ) {
			foreach ( array( 0, 1 ) as $dropdown ) {
				foreach ( array( 0, 1 ) as $hierarchical ) {
					$output = $this->render_widget(
						$id_base,
						array(
							'title'               => 'T',
							'dropdown'            => $dropdown,
							'hierarchical'        => $hierarchical,
							'excluded_categories' => array( $this->categories['Secret'] ),
						)
					);
					$case   = "$id_base dropdown=$dropdown hierarchical=$hierarchical";

					$this->assertStringContainsString( 'Fruit', $output, $case );
					$this->assertStringNotContainsString( 'Secret', $output, $case );
					$is_listed = false !== strpos( $output, 'Child' );
					$this->assertSame( ! $hierarchical, $is_listed, $case );
				}
			}
		}
	}

	/**
	 * One widget's exclusions do not change another widget.
	 */
	public function test_exclusions_stay_in_their_own_widget() {
		$this->render_widget( 'taxext_custom_categories', array( 'excluded_categories' => array( $this->categories['Secret'] ) ) );

		$this->assertStringContainsString( 'Secret', $this->render_widget( 'categories', array( 'title' => 'T' ) ) );
		$this->assertStringContainsString( 'Secret', $this->render_widget( 'taxext_custom_categories', array( 'title' => 'T' ) ) );
	}

	/**
	 * Every enhanced widget has one list. Old widgets show it when they need it.
	 *
	 * @dataProvider data_widgets
	 *
	 * @param string $id_base Widget ID base.
	 * @param string $field   Exclusion field.
	 */
	public function test_form_has_one_exclusion_list( $id_base, $field ) {
		$form = $this->render_form(
			$id_base,
			array(
				'title'    => 'T',
				'taxonomy' => 'post_tag',
				$field     => array(),
			)
		);

		$this->assertSame( 1, substr_count( $form, 'data-taxext-term-selector' ) );
	}

	/**
	 * Where the block is available, the widget is not offered a second time.
	 */
	public function test_widgets_are_not_offered_next_to_their_block() {
		update_option( 'taxext_settings', array( 'enable_tag_cloud_block' => 0 ) );
		$hidden = apply_filters( 'widget_types_to_hide_from_legacy_widget_block', array( 'pages' ) );

		$this->assertSame( array( 'pages', 'taxext_custom_categories' ), $hidden );
	}

	/**
	 * WordPress widgets that never had exclusions are left alone.
	 */
	public function test_plain_core_widgets_are_untouched() {
		$this->assertStringNotContainsString( 'taxext', $this->render_form( 'categories', array( 'title' => 'T' ) ) );
		$this->assertStringNotContainsString(
			'taxext',
			$this->render_form(
				'tag_cloud',
				array(
					'title'    => 'T',
					'taxonomy' => 'post_tag',
				)
			)
		);

		$saved = $this->save_widget(
			'tag_cloud',
			array( 'title' => 'A' ),
			array(
				'title'    => 'B',
				'taxonomy' => 'post_tag',
			)
		);
		$this->assertArrayNotHasKey( 'excluded_tags', $saved );
	}
}
