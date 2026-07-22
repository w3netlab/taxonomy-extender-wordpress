<?php
/**
 * Enhanced Tag Cloud classic widget.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\EnhancedTagCloudWidget;

use WP_Widget_Tag_Cloud;
use function TaxonomyExtender\Modules\Settings\is_enabled;
use function TaxonomyExtender\Modules\TermSelector\render as render_term_selector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the enhanced widget alongside the WordPress Tag Cloud widget.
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
			 */
			public function __construct() {
				$widget_ops = array(
					'classname'                   => 'taxext_custom_tag_cloud_widget',
					'description'                 => __( 'A tag cloud with searchable exclusion controls.', 'taxonomy-extender' ),
					'customize_selective_refresh' => true,
					'show_instance_in_rest'       => true,
				);

				parent::__construct( 'taxext_custom_tag_cloud', __( 'Enhanced Tag Cloud', 'taxonomy-extender' ), $widget_ops );
			}

			/**
			 * Renders the widget form.
			 *
			 * @param array<string,mixed> $instance Current instance.
			 */
			public function form( $instance ) {
				parent::form( $instance );

				$taxonomy = isset( $instance['taxonomy'] ) ? sanitize_key( $instance['taxonomy'] ) : 'post_tag';

				if ( ! taxonomy_exists( $taxonomy ) ) {
					$taxonomy = 'post_tag';
				}

				$terms = get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => false,
						'orderby'    => 'name',
						'order'      => 'ASC',
					)
				);

				$excluded = isset( $instance['excluded_tags'] )
					? array_map( 'absint', (array) $instance['excluded_tags'] )
					: array();

				render_term_selector(
					$this,
					'excluded_tags',
					$terms,
					$excluded,
					__( 'Exclude Terms', 'taxonomy-extender' ),
					is_taxonomy_hierarchical( $taxonomy )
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

				$instance['excluded_tags'] = isset( $new_instance['excluded_tags'] )
					? array_values(
						array_unique(
							array_filter(
								array_map( 'absint', (array) $new_instance['excluded_tags'] )
							)
						)
					)
					: array();

				return $instance;
			}

			/**
			 * Renders the widget and guarantees filter cleanup.
			 *
			 * @param array<string,mixed> $args     Display arguments.
			 * @param array<string,mixed> $instance Instance settings.
			 */
			public function widget( $args, $instance ) {
				add_filter( 'widget_tag_cloud_args', array( $this, 'apply_exclusions' ), 10, 2 );

				try {
					parent::widget( $args, $instance );
				} finally {
					remove_filter( 'widget_tag_cloud_args', array( $this, 'apply_exclusions' ), 10 );
				}
			}

			/**
			 * Adds selected term IDs to existing exclusions.
			 *
			 * @param array<string,mixed> $tag_args Tag cloud arguments.
			 * @param array<string,mixed> $instance Widget instance.
			 * @return array<string,mixed>
			 */
			public function apply_exclusions( $tag_args, $instance ) {
				$selected = isset( $instance['excluded_tags'] )
					? array_map( 'absint', (array) $instance['excluded_tags'] )
					: array();

				$existing = isset( $tag_args['exclude'] )
					? wp_parse_id_list( $tag_args['exclude'] )
					: array();

				$excluded = array_values( array_unique( array_filter( array_merge( $existing, $selected ) ) ) );

				if ( ! empty( $excluded ) ) {
					$tag_args['exclude'] = $excluded;
				}

				return $tag_args;
			}
		}
	}

	register_widget( __NAMESPACE__ . '\TAXEXT_Custom_Tag_Cloud_Widget' );
}
add_action( 'widgets_init', __NAMESPACE__ . '\register_widget_class' );
