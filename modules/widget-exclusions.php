<?php
/**
 * Term exclusions for classic widgets.
 *
 * Until version 1.2.1 the enhanced widgets were stored with the WordPress
 * widget IDs "categories" and "tag_cloud". Widgets saved that way are still on
 * sites, so their exclusions are supported here on the WordPress widgets too.
 * WordPress widgets that never had exclusions are left alone.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\WidgetExclusions;

use function TaxonomyExtender\Modules\Settings\is_enabled;
use function TaxonomyExtender\Modules\TermSelector\render as render_term_selector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the exclusion field of an enabled WordPress widget.
 *
 * @param string $id_base Widget ID base.
 * @return string Instance field name, or an empty string.
 */
function get_core_widget_field( $id_base ) {
	if ( 'categories' === $id_base && is_enabled( 'enable_categories_widget' ) ) {
		return 'excluded_categories';
	}

	if ( 'tag_cloud' === $id_base && is_enabled( 'enable_tag_cloud_widget' ) ) {
		return 'excluded_tags';
	}

	return '';
}

/**
 * Cleans a list of term IDs.
 *
 * @param mixed $ids Submitted or stored IDs.
 * @return int[]
 */
function sanitize_term_ids( $ids ) {
	return array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
}

/**
 * Returns the exclusions to save.
 *
 * The form always sends the field, also when no box is ticked. When the field
 * is missing, the widget was saved from somewhere else and keeps its exclusions.
 *
 * @param array<string,mixed> $new_instance Submitted values.
 * @param array<string,mixed> $old_instance Stored values.
 * @param string              $field        Instance field name.
 * @return int[]
 */
function get_updated_exclusions( $new_instance, $old_instance, $field ) {
	if ( isset( $new_instance[ $field ] ) ) {
		return sanitize_term_ids( $new_instance[ $field ] );
	}

	return isset( $old_instance[ $field ] ) ? sanitize_term_ids( $old_instance[ $field ] ) : array();
}

/**
 * Renders the exclusion list of a categories widget.
 *
 * @param \WP_Widget          $widget   Widget.
 * @param array<string,mixed> $instance Widget settings.
 * @return void
 */
function render_category_exclusions( $widget, $instance ) {
	$categories = get_categories(
		array(
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	render_term_selector(
		$widget,
		'excluded_categories',
		$categories,
		isset( $instance['excluded_categories'] ) ? $instance['excluded_categories'] : array(),
		__( 'Exclude Categories', 'taxonomy-extender' ),
		true
	);
}

/**
 * Renders the exclusion list of a tag cloud widget.
 *
 * @param \WP_Widget          $widget   Widget.
 * @param array<string,mixed> $instance Widget settings.
 * @return void
 */
function render_tag_exclusions( $widget, $instance ) {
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

	render_term_selector(
		$widget,
		'excluded_tags',
		$terms,
		isset( $instance['excluded_tags'] ) ? $instance['excluded_tags'] : array(),
		__( 'Exclude Terms', 'taxonomy-extender' ),
		is_taxonomy_hierarchical( $taxonomy )
	);
}

/**
 * Hides the excluded categories of a widget, in the list and in the dropdown.
 *
 * With the hierarchy on, their sub-categories are hidden too.
 *
 * @param array<string,mixed> $category_args Category query arguments.
 * @param array<string,mixed> $instance      Widget settings.
 * @return array<string,mixed>
 */
function exclude_categories( $category_args, $instance = array() ) {
	if ( empty( $instance['excluded_categories'] ) || ! is_enabled( 'enable_categories_widget' ) ) {
		return $category_args;
	}

	$existing = isset( $category_args['exclude'] ) ? wp_parse_id_list( $category_args['exclude'] ) : array();

	$category_args['exclude'] = implode( ',', sanitize_term_ids( array_merge( $existing, (array) $instance['excluded_categories'] ) ) );

	// WordPress hides sub-categories with their parent in the list. Do the same in the dropdown.
	if ( ! empty( $category_args['hierarchical'] ) ) {
		$existing_trees = isset( $category_args['exclude_tree'] ) ? wp_parse_id_list( $category_args['exclude_tree'] ) : array();

		$category_args['exclude_tree'] = sanitize_term_ids( array_merge( $existing_trees, (array) $instance['excluded_categories'] ) );
	}

	return $category_args;
}
add_filter( 'widget_categories_args', __NAMESPACE__ . '\\exclude_categories', 10, 2 );
add_filter( 'widget_categories_dropdown_args', __NAMESPACE__ . '\\exclude_categories', 10, 2 );

/**
 * Hides the excluded terms of a tag cloud widget.
 *
 * @param array<string,mixed> $tag_args Tag cloud arguments.
 * @param array<string,mixed> $instance Widget settings.
 * @return array<string,mixed>
 */
function exclude_tags( $tag_args, $instance = array() ) {
	if ( empty( $instance['excluded_tags'] ) || ! is_enabled( 'enable_tag_cloud_widget' ) ) {
		return $tag_args;
	}

	$existing = isset( $tag_args['exclude'] ) ? wp_parse_id_list( $tag_args['exclude'] ) : array();

	$tag_args['exclude'] = sanitize_term_ids( array_merge( $existing, (array) $instance['excluded_tags'] ) );

	return $tag_args;
}
add_filter( 'widget_tag_cloud_args', __NAMESPACE__ . '\\exclude_tags', 10, 2 );

/**
 * Shows the exclusion list on WordPress widgets saved by an earlier version.
 *
 * @param \WP_Widget          $widget        Widget.
 * @param null|string         $return_status Form status. Not used.
 * @param array<string,mixed> $instance      Widget settings.
 * @return void
 */
function render_core_widget_exclusions( $widget, $return_status, $instance ) {
	$field = get_core_widget_field( $widget->id_base );

	if ( '' === $field || ! isset( $instance[ $field ] ) ) {
		return;
	}

	if ( 'excluded_categories' === $field ) {
		render_category_exclusions( $widget, $instance );
	} else {
		render_tag_exclusions( $widget, $instance );
	}
}
add_action( 'in_widget_form', __NAMESPACE__ . '\\render_core_widget_exclusions', 10, 3 );

/**
 * Saves the exclusions of WordPress widgets saved by an earlier version.
 *
 * Without this, WordPress drops the exclusions when a tag cloud is saved.
 *
 * @param array<string,mixed>|false $instance     Settings that will be saved.
 * @param array<string,mixed>       $new_instance Submitted values.
 * @param array<string,mixed>       $old_instance Stored values.
 * @param \WP_Widget                $widget       Widget.
 * @return array<string,mixed>|false
 */
function save_core_widget_exclusions( $instance, $new_instance, $old_instance, $widget ) {
	$field = get_core_widget_field( $widget->id_base );

	if ( '' === $field || ! is_array( $instance ) || ( ! isset( $new_instance[ $field ] ) && ! isset( $old_instance[ $field ] ) ) ) {
		return $instance;
	}

	$instance[ $field ] = get_updated_exclusions( $new_instance, $old_instance, $field );

	return $instance;
}
add_filter( 'widget_update_callback', __NAMESPACE__ . '\\save_core_widget_exclusions', 10, 4 );

/**
 * Offers only the block where both the widget and the block could be added.
 *
 * WordPress does the same for its own widgets. Saved widgets can still be
 * edited, and the classic Widgets screen still offers the widgets.
 *
 * @param string[] $widget_types Widget types that are not offered as a block.
 * @return string[]
 */
function hide_widgets_that_have_a_block( $widget_types ) {
	if ( is_enabled( 'enable_categories_block' ) ) {
		$widget_types[] = 'taxext_custom_categories';
	}

	if ( is_enabled( 'enable_tag_cloud_block' ) ) {
		$widget_types[] = 'taxext_custom_tag_cloud';
	}

	return $widget_types;
}
add_filter( 'widget_types_to_hide_from_legacy_widget_block', __NAMESPACE__ . '\\hide_widgets_that_have_a_block' );
