<?php
/**
 * Dynamic block registration and rendering.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\Blocks;

use function TaxonomyExtender\Modules\Settings\is_enabled;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers block scripts, styles, and enabled block types.
 *
 * @return void
 */
function register_blocks() {
	wp_register_script(
		'taxext-blocks-editor',
		TAXEXT_URL . 'assets/js/blocks-editor.js',
		array(
			'wp-blocks',
			'wp-block-editor',
			'wp-components',
			'wp-core-data',
			'wp-data',
			'wp-element',
			'wp-hooks',
			'wp-html-entities',
			'wp-i18n',
			'wp-server-side-render',
		),
		TAXEXT_VERSION,
		true
	);

	wp_set_script_translations( 'taxext-blocks-editor', 'taxonomy-extender' );

	wp_register_style(
		'taxext-blocks-editor',
		TAXEXT_URL . 'assets/css/blocks-editor.css',
		array( 'wp-edit-blocks' ),
		TAXEXT_VERSION
	);

	wp_register_style(
		'taxext-blocks',
		TAXEXT_URL . 'assets/css/blocks.css',
		array(),
		TAXEXT_VERSION
	);

	$categories_enabled = is_enabled( 'enable_categories_block' );
	$tag_cloud_enabled  = is_enabled( 'enable_tag_cloud_block' );

	wp_localize_script(
		'taxext-blocks-editor',
		'taxextBlockSettings',
		array(
			'categoriesEnabled' => $categories_enabled,
			'tagCloudEnabled'   => $tag_cloud_enabled,
		)
	);

	if ( $categories_enabled ) {
		register_block_type(
			TAXEXT_DIR . 'blocks/enhanced-categories',
			array(
				'render_callback' => __NAMESPACE__ . '\render_categories_block',
			)
		);
	}

	if ( $tag_cloud_enabled ) {
		register_block_type(
			TAXEXT_DIR . 'blocks/enhanced-tag-cloud',
			array(
				'render_callback' => __NAMESPACE__ . '\render_tag_cloud_block',
			)
		);
	}
}
add_action( 'init', __NAMESPACE__ . '\register_blocks', 20 );

/**
 * Adds the displayed px unit when Gutenberg stores a spacing value as a bare number.
 *
 * Preset references, CSS functions, and values that already contain units are
 * returned unchanged.
 *
 * @param mixed $value Spacing value or side-value array.
 * @return mixed
 */
function normalize_spacing_value( $value ) {
	if ( is_int( $value ) || is_float( $value ) ) {
		return (string) $value . 'px';
	}

	if ( is_string( $value ) ) {
		$trimmed_value = trim( $value );
		if ( preg_match( '/^-?(?:\d+\.?\d*|\.\d+)$/', $trimmed_value ) ) {
			return $trimmed_value . 'px';
		}

		return $value;
	}

	if ( is_array( $value ) ) {
		foreach ( $value as $key => $side_value ) {
			$value[ $key ] = normalize_spacing_value( $side_value );
		}
	}

	return $value;
}

/**
 * Normalizes unitless margin and padding values before block supports render.
 *
 * This compatibility layer covers both enhanced blocks and their related core
 * Categories and Tag Cloud blocks.
 *
 * @param array<string,mixed> $parsed_block Parsed block data.
 * @return array<string,mixed>
 */
function normalize_block_spacing_units( $parsed_block ) {
	$supported_blocks = array(
		'core/categories',
		'core/tag-cloud',
		'taxonomy-extender/enhanced-categories',
		'taxonomy-extender/enhanced-tag-cloud',
	);

	if (
		empty( $parsed_block['blockName'] ) ||
		! in_array( $parsed_block['blockName'], $supported_blocks, true ) ||
		empty( $parsed_block['attrs']['style']['spacing'] ) ||
		! is_array( $parsed_block['attrs']['style']['spacing'] )
	) {
		return $parsed_block;
	}

	foreach ( array( 'margin', 'padding' ) as $property ) {
		if ( array_key_exists( $property, $parsed_block['attrs']['style']['spacing'] ) ) {
			$parsed_block['attrs']['style']['spacing'][ $property ] = normalize_spacing_value(
				$parsed_block['attrs']['style']['spacing'][ $property ]
			);
		}
	}

	return $parsed_block;
}
add_filter( 'render_block_data', __NAMESPACE__ . '\normalize_block_spacing_units', 10, 1 );

/**
 * Returns a validated heading level.
 *
 * @param mixed $value Requested level.
 * @return int
 */
function get_heading_level( $value ) {
	$level = absint( $value );
	return in_array( $level, array( 2, 3, 4, 5, 6 ), true ) ? $level : 2;
}

/**
 * Returns the block title.
 *
 * WordPress does not store a title that equals the English default from
 * block.json, so the default is translated here.
 *
 * @param array<string,mixed> $attributes         Block attributes.
 * @param string              $default_title      Default title from block.json.
 * @param string              $translated_default Translated default title.
 * @return string
 */
function get_title( $attributes, $default_title, $translated_default ) {
	if ( ! isset( $attributes['title'] ) || $default_title === $attributes['title'] ) {
		return $translated_default;
	}

	return sanitize_text_field( $attributes['title'] );
}

/**
 * Renders a block heading.
 *
 * @param string $title Title.
 * @param int    $level Heading level.
 * @return string
 */
function render_heading( $title, $level ) {
	$title = trim( $title );

	if ( '' === $title ) {
		return '';
	}

	return sprintf(
		'<h%1$d class="taxext-block__title">%2$s</h%1$d>',
		get_heading_level( $level ),
		esc_html( $title )
	);
}

/**
 * Normalizes term IDs from block attributes.
 *
 * @param mixed $ids Attribute value.
 * @return int[]
 */
function normalize_term_ids( $ids ) {
	return array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
}

/**
 * Renders the Enhanced Categories block.
 *
 * @param array<string,mixed> $attributes Block attributes.
 * @return string
 */
function render_categories_block( $attributes ) {
	$title         = get_title( $attributes, 'Categories', __( 'Categories', 'taxonomy-extender' ) );
	$heading_level = isset( $attributes['headingLevel'] ) ? get_heading_level( $attributes['headingLevel'] ) : 2;
	$dropdown      = ! empty( $attributes['displayAsDropdown'] );
	$show_count    = ! empty( $attributes['showCount'] );
	$hierarchical  = ! empty( $attributes['showHierarchy'] );
	$orderby       = isset( $attributes['orderby'] ) && in_array( $attributes['orderby'], array( 'name', 'count', 'term_id', 'slug' ), true ) ? $attributes['orderby'] : 'name';
	$order         = isset( $attributes['order'] ) && 'DESC' === strtoupper( $attributes['order'] ) ? 'DESC' : 'ASC';
	$excluded      = normalize_term_ids( isset( $attributes['excludedTermIds'] ) ? $attributes['excludedTermIds'] : array() );

	$query_args = array(
		'taxonomy'     => 'category',
		'hide_empty'   => true,
		'show_count'   => $show_count,
		'hierarchical' => $hierarchical,
		'orderby'      => $orderby,
		'order'        => $order,
		'exclude'      => $excluded,
	);

	// WordPress hides sub-categories with their parent in the list. Do the same in the dropdown.
	if ( $hierarchical ) {
		$query_args['exclude_tree'] = $excluded;
	}

	$heading = render_heading( $title, $heading_level );
	$content = '';

	if ( $dropdown ) {
		$select_id = wp_unique_id( 'taxext-category-select-' );
		$select    = wp_dropdown_categories(
			array_merge(
				$query_args,
				array(
					'echo'              => 0,
					'id'                => $select_id,
					'name'              => 'cat',
					'class'             => 'taxext-categories-block__select',
					'show_option_none'  => __( 'Select category', 'taxonomy-extender' ),
					'option_none_value' => '',
					'value_field'       => 'term_id',
				)
			)
		);

		if ( $select ) {
			$content  = '<form class="taxext-categories-block__form" method="get" action="' . esc_url( home_url( '/' ) ) . '">';
			$content .= '<label class="screen-reader-text" for="' . esc_attr( $select_id ) . '">' . esc_html__( 'Select category', 'taxonomy-extender' ) . '</label>';
			$content .= $select;
			$content .= '<button type="submit" class="taxext-categories-block__submit">' . esc_html__( 'View', 'taxonomy-extender' ) . '</button>';
			$content .= '</form>';
		}
	} else {
		$list = wp_list_categories(
			array_merge(
				$query_args,
				array(
					'echo'     => 0,
					'title_li' => '',
				)
			)
		);

		if ( $list ) {
			$content = '<ul class="taxext-categories-block__list">' . $list . '</ul>';
		}
	}

	if ( '' === $content ) {
		$content = '<p class="taxext-block__empty">' . esc_html__( 'No categories are available.', 'taxonomy-extender' ) . '</p>';
	}

	$wrapper_attributes = get_block_wrapper_attributes(
		array(
			'class' => 'taxext-block taxext-categories-block',
		)
	);

	return '<div ' . $wrapper_attributes . '>' . $heading . $content . '</div>';
}

/**
 * Renders the Enhanced Tag Cloud block.
 *
 * @param array<string,mixed> $attributes Block attributes.
 * @return string
 */
function render_tag_cloud_block( $attributes ) {
	$title         = get_title( $attributes, 'Tags', __( 'Tags', 'taxonomy-extender' ) );
	$heading_level = isset( $attributes['headingLevel'] ) ? get_heading_level( $attributes['headingLevel'] ) : 2;
	$show_count    = ! empty( $attributes['showCount'] );
	$number        = isset( $attributes['number'] ) ? min( 100, max( 0, absint( $attributes['number'] ) ) ) : 45;
	$smallest      = isset( $attributes['smallest'] ) ? min( 40, max( 8, absint( $attributes['smallest'] ) ) ) : 8;
	$largest       = isset( $attributes['largest'] ) ? min( 48, max( $smallest, absint( $attributes['largest'] ) ) ) : 22;
	$orderby       = isset( $attributes['orderby'] ) && in_array( $attributes['orderby'], array( 'name', 'count' ), true ) ? $attributes['orderby'] : 'name';
	$order         = isset( $attributes['order'] ) && 'DESC' === strtoupper( $attributes['order'] ) ? 'DESC' : 'ASC';
	$format        = isset( $attributes['format'] ) && 'list' === $attributes['format'] ? 'list' : 'flat';
	$excluded      = normalize_term_ids( isset( $attributes['excludedTermIds'] ) ? $attributes['excludedTermIds'] : array() );

	$tag_cloud = wp_tag_cloud(
		array(
			'taxonomy'   => 'post_tag',
			'echo'       => false,
			'show_count' => $show_count,
			'number'     => $number,
			'smallest'   => $smallest,
			'largest'    => $largest,
			'unit'       => 'pt',
			'orderby'    => $orderby,
			'order'      => $order,
			'format'     => $format,
			'exclude'    => $excluded,
		)
	);

	$content = $tag_cloud
		? '<div class="taxext-tag-cloud-block__cloud">' . wp_kses_post( $tag_cloud ) . '</div>'
		: '<p class="taxext-block__empty">' . esc_html__( 'No tags are available.', 'taxonomy-extender' ) . '</p>';

	$wrapper_attributes = get_block_wrapper_attributes(
		array(
			'class' => 'taxext-block taxext-tag-cloud-block',
		)
	);

	return '<div ' . $wrapper_attributes . '>' . render_heading( $title, $heading_level ) . $content . '</div>';
}
