<?php
/**
 * Enhanced Tag Cloud classic widget.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\EnhancedTagCloudWidget;

use WP_Widget;
use WP_Widget_Tag_Cloud;
use function TaxonomyExtender\Modules\Settings\is_enabled;
use function TaxonomyExtender\Modules\WidgetExclusions\get_updated_exclusions;
use function TaxonomyExtender\Modules\WidgetExclusions\render_tag_exclusions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the enhanced widget alongside the WordPress Tag Cloud widget.
 *
 * @return void
 */
function register_widget_class() {
	if ( ! is_enabled( 'enable_tag_cloud_widget' ) ) {
		return;
	}

	if ( ! class_exists( 'WP_Widget_Tag_Cloud' ) ) {
		require_once ABSPATH . 'wp-includes/widgets/class-wp-widget-tag-cloud.php';
	}

	if ( ! class_exists( __NAMESPACE__ . '\TAXEXT_Custom_Tag_Cloud_Widget', false ) ) {
		/**
		 * Tag Cloud widget with per-instance term exclusions.
		 */
		class TAXEXT_Custom_Tag_Cloud_Widget extends WP_Widget_Tag_Cloud {

			/**
			 * Sets up the widget.
			 *
			 * The parent constructor takes no arguments and would register the
			 * WordPress "tag_cloud" ID again, so it is skipped on purpose.
			 */
			public function __construct() {
				$widget_ops = array(
					'classname'                   => 'widget_tag_cloud taxext_custom_tag_cloud_widget',
					'description'                 => __( 'A tag cloud with searchable exclusion controls.', 'taxonomy-extender' ),
					'customize_selective_refresh' => true,
					'show_instance_in_rest'       => true,
				);

				WP_Widget::__construct( 'taxext_custom_tag_cloud', __( 'Enhanced Tag Cloud', 'taxonomy-extender' ), $widget_ops );
			}

			/**
			 * Renders the widget form.
			 *
			 * @param array<string,mixed> $instance Current instance.
			 */
			public function form( $instance ) {
				parent::form( $instance );

				render_tag_exclusions( $this, $instance );
			}

			/**
			 * Sanitizes widget settings.
			 *
			 * @param array<string,mixed> $new_instance New values.
			 * @param array<string,mixed> $old_instance Old values.
			 * @return array<string,mixed>
			 */
			public function update( $new_instance, $old_instance ) {
				$new_instance = is_array( $new_instance ) ? $new_instance : array();
				$old_instance = is_array( $old_instance ) ? $old_instance : array();

				/*
				 * WP_Widget_Tag_Cloud::update() directly accesses the title and
				 * taxonomy keys. Supply safe defaults before calling the parent
				 * method to support new, legacy, and block-based widget instances.
				 */
				$new_instance['title'] = isset( $new_instance['title'] )
					? (string) $new_instance['title']
					: '';

				if ( ! empty( $new_instance['taxonomy'] ) ) {
					$taxonomy = sanitize_key( wp_unslash( $new_instance['taxonomy'] ) );
				} elseif ( ! empty( $old_instance['taxonomy'] ) ) {
					$taxonomy = sanitize_key( $old_instance['taxonomy'] );
				} else {
					$taxonomy = 'post_tag';
				}

				if ( ! taxonomy_exists( $taxonomy ) ) {
					$taxonomy = 'post_tag';
				}

				$new_instance['taxonomy'] = $taxonomy;

				$instance             = parent::update( $new_instance, $old_instance );
				$instance['taxonomy'] = $taxonomy;

				$instance['excluded_tags'] = get_updated_exclusions( $new_instance, $old_instance, 'excluded_tags' );

				return $instance;
			}
		}
	}

	register_widget( __NAMESPACE__ . '\TAXEXT_Custom_Tag_Cloud_Widget' );
}
add_action( 'widgets_init', __NAMESPACE__ . '\register_widget_class' );
