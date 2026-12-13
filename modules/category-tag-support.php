<?php
/**
 * Category and tag support for pages.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\CategoryTagSupport;

use function TaxonomyExtender\Modules\Settings\is_enabled;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the enabled core taxonomies to pages.
 *
 * @return void
 */
function register_page_taxonomies() {
	if ( is_enabled( 'enable_page_categories' ) ) {
		register_taxonomy_for_object_type( 'category', 'page' );
	}

	if ( is_enabled( 'enable_page_tags' ) ) {
		register_taxonomy_for_object_type( 'post_tag', 'page' );
	}
}
add_action( 'init', __NAMESPACE__ . '\register_page_taxonomies' );

/**
 * Adds pages to the relevant taxonomy archive without discarding post types
 * supplied by another plugin or theme.
 *
 * @param \WP_Query $query Main query instance.
 * @return void
 */
function include_pages_in_taxonomy_archives( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$is_enabled_category = $query->is_category() && is_enabled( 'include_pages_category_archives' );
	$is_enabled_tag      = $query->is_tag() && is_enabled( 'include_pages_tag_archives' );

	if ( ! $is_enabled_category && ! $is_enabled_tag ) {
		return;
	}

	/**
	 * Filters whether pages should be included in the current archive query.
	 *
	 * @param bool      $include Whether pages should be included.
	 * @param \WP_Query $query   Query instance.
	 */
	if ( ! apply_filters( 'taxext_include_pages_in_archive', true, $query ) ) {
		return;
	}

	$current_post_type = $query->get( 'post_type' );

	if ( 'any' === $current_post_type ) {
		return;
	}

	if ( empty( $current_post_type ) ) {
		$post_types = array( 'post' );
	} else {
		$post_types = (array) $current_post_type;
	}

	$post_types[] = 'page';
	$post_types   = array_values( array_unique( array_filter( array_map( 'sanitize_key', $post_types ) ) ) );

	/**
	 * Filters post types included in category and tag archives.
	 *
	 * @param string[]  $post_types Post type names.
	 * @param \WP_Query $query      Query instance.
	 */
	$post_types = (array) apply_filters( 'taxext_archive_post_types', $post_types, $query );
	$post_types = array_values( array_unique( array_filter( array_map( 'sanitize_key', $post_types ) ) ) );

	if ( ! empty( $post_types ) ) {
		$query->set( 'post_type', $post_types );
	}
}
add_action( 'pre_get_posts', __NAMESPACE__ . '\include_pages_in_taxonomy_archives', 20 );
