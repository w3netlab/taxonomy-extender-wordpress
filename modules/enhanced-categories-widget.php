<?php
/**
 * Enhanced Categories classic widget.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\EnhancedCategoriesWidget;

use WP_Widget_Categories;
use function TaxonomyExtender\Modules\Settings\is_enabled;
use function TaxonomyExtender\Modules\TermSelector\render as render_term_selector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the enhanced widget alongside the WordPress Categories widget.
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
			 */
			public function __construct() {
				$widget_ops = array(
					'classname'                   => 'taxext_custom_categories_widget',
					'description'                 => __( 'A list or dropdown of categories with searchable exclusion controls.', 'taxonomy-extender' ),
					'customize_selective_refresh' => true,
					'show_instance_in_rest'       => true,
				);

				parent::__construct( 'taxext_custom_categories', __( 'Enhanced Categories', 'taxonomy-extender' ), $widget_ops );
			}

			/**
			 * Renders the widget form.
			 *
			 * @param array<string,mixed> $instance Current instance.
			 */
			public function form( $instance ) {
				parent::form( $instance );

				$categories = get_categories(
					array(
						'hide_empty'   => false,
						'hierarchical' => true,
						'orderby'      => 'name',
						'order'        => 'ASC',
					)
				);

				$excluded = isset( $instance['excluded_categories'] )
					? array_map( 'absint', (array) $instance['excluded_categories'] )
					: array();

				render_term_selector(
					$this,
					'excluded_categories',
					$categories,
					$excluded,
					__( 'Exclude Categories', 'taxonomy-extender' ),
					true
				);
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

				$instance['excluded_categories'] = isset( $new_instance['excluded_categories'] )
					? array_values( array_unique( array_filter( array_map( 'absint', (array) $new_instance['excluded_categories'] ) ) ) )
					: array();

				return $instance;
			}

			/**
			 * Renders the widget and safely scopes both category filters.
			 *
			 * @param array<string,mixed> $args     Display arguments.
			 * @param array<string,mixed> $instance Instance settings.
			 */
			public function widget( $args, $instance ) {
				add_filter( 'widget_categories_args', array( $this, 'apply_exclusions' ), 10, 2 );
				add_filter( 'widget_categories_dropdown_args', array( $this, 'apply_exclusions' ), 10, 2 );

				try {
					parent::widget( $args, $instance );
				} finally {
					remove_filter( 'widget_categories_args', array( $this, 'apply_exclusions' ), 10 );
					remove_filter( 'widget_categories_dropdown_args', array( $this, 'apply_exclusions' ), 10 );
				}
			}

			/**
			 * Adds selected category IDs to existing exclusions.
			 *
			 * @param array<string,mixed> $category_args Category query arguments.
			 * @param array<string,mixed> $instance      Widget instance.
			 * @return array<string,mixed>
			 */
			public function apply_exclusions( $category_args, $instance ) {
				$selected = isset( $instance['excluded_categories'] )
					? array_map( 'absint', (array) $instance['excluded_categories'] )
					: array();

				$existing = isset( $category_args['exclude'] )
					? wp_parse_id_list( $category_args['exclude'] )
					: array();

				$excluded = array_values( array_unique( array_filter( array_merge( $existing, $selected ) ) ) );

				if ( ! empty( $excluded ) ) {
					$category_args['exclude'] = implode( ',', $excluded );
				}

				return $category_args;
			}
		}
	}

	register_widget( __NAMESPACE__ . '\TAXEXT_Custom_Categories_Widget' );
}
add_action( 'widgets_init', __NAMESPACE__ . '\register_widget_class' );
