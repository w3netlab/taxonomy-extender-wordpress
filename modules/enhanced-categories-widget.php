<?php
/**
 * Enhanced Categories classic widget.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\EnhancedCategoriesWidget;

use WP_Widget;
use WP_Widget_Categories;
use function TaxonomyExtender\Modules\Settings\is_enabled;
use function TaxonomyExtender\Modules\WidgetExclusions\get_updated_exclusions;
use function TaxonomyExtender\Modules\WidgetExclusions\render_category_exclusions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the enhanced widget alongside the WordPress Categories widget.
 *
 * @return void
 */
function register_widget_class() {
	if ( ! is_enabled( 'enable_categories_widget' ) ) {
		return;
	}

	if ( ! class_exists( 'WP_Widget_Categories' ) ) {
		require_once ABSPATH . 'wp-includes/widgets/class-wp-widget-categories.php';
	}

	if ( ! class_exists( __NAMESPACE__ . '\TAXEXT_Custom_Categories_Widget', false ) ) {
		/**
		 * Categories widget with per-instance term exclusions.
		 */
		class TAXEXT_Custom_Categories_Widget extends WP_Widget_Categories {

			/**
			 * Sets up the widget.
			 *
			 * The parent constructor takes no arguments and would register the
			 * WordPress "categories" ID again, so it is skipped on purpose.
			 */
			public function __construct() {
				$widget_ops = array(
					'classname'                   => 'widget_categories taxext_custom_categories_widget',
					'description'                 => __( 'A list or dropdown of categories with searchable exclusion controls.', 'taxonomy-extender' ),
					'customize_selective_refresh' => true,
					'show_instance_in_rest'       => true,
				);

				WP_Widget::__construct( 'taxext_custom_categories', __( 'Enhanced Categories', 'taxonomy-extender' ), $widget_ops );
			}

			/**
			 * Renders the widget form.
			 *
			 * @param array<string,mixed> $instance Current instance.
			 */
			public function form( $instance ) {
				parent::form( $instance );

				render_category_exclusions( $this, $instance );
			}

			/**
			 * Sanitizes widget settings.
			 *
			 * @param array<string,mixed> $new_instance New values.
			 * @param array<string,mixed> $old_instance Old values.
			 * @return array<string,mixed>
			 */
			public function update( $new_instance, $old_instance ) {
				$instance = parent::update( $new_instance, $old_instance );

				$instance['excluded_categories'] = get_updated_exclusions( $new_instance, $old_instance, 'excluded_categories' );

				return $instance;
			}
		}
	}

	register_widget( __NAMESPACE__ . '\TAXEXT_Custom_Categories_Widget' );
}
add_action( 'widgets_init', __NAMESPACE__ . '\register_widget_class' );
