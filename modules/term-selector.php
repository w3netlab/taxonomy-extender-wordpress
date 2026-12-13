<?php
/**
 * Shared classic-widget term selector.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\TermSelector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calculates the depth of a hierarchical term.
 *
 * @param \WP_Term            $term     Current term.
 * @param array<int,\WP_Term> $term_map Terms indexed by ID.
 * @return int
 */
function get_term_depth( $term, $term_map ) {
	$depth     = 0;
	$parent_id = (int) $term->parent;
	$visited   = array();

	while ( $parent_id && isset( $term_map[ $parent_id ] ) && ! isset( $visited[ $parent_id ] ) ) {
		$visited[ $parent_id ] = true;
		++$depth;
		$parent_id = (int) $term_map[ $parent_id ]->parent;
	}

	return $depth;
}

/**
 * Puts every term directly below its parent and keeps the order otherwise.
 *
 * Terms whose parent is not in the list are treated as top-level terms.
 *
 * @param \WP_Term[] $terms Terms.
 * @return \WP_Term[]
 */
function sort_terms_by_hierarchy( $terms ) {
	$term_ids = array();
	$children = array();
	$sorted   = array();

	foreach ( $terms as $term ) {
		$term_ids[ (int) $term->term_id ] = true;
	}

	foreach ( $terms as $term ) {
		$parent_id                = isset( $term_ids[ (int) $term->parent ] ) ? (int) $term->parent : 0;
		$children[ $parent_id ][] = $term;
	}

	$stack = isset( $children[0] ) ? array_reverse( $children[0] ) : array();

	while ( $stack ) {
		$term               = array_pop( $stack );
		$term_id            = (int) $term->term_id;
		$sorted[ $term_id ] = $term;

		if ( isset( $children[ $term_id ] ) ) {
			$stack = array_merge( $stack, array_reverse( $children[ $term_id ] ) );
		}
	}

	// Terms in a broken parent loop are never reached above. List them last.
	foreach ( $terms as $term ) {
		if ( ! isset( $sorted[ (int) $term->term_id ] ) ) {
			$sorted[ (int) $term->term_id ] = $term;
		}
	}

	return array_values( $sorted );
}

/**
 * Renders a searchable checkbox list for a widget field.
 *
 * @param \WP_Widget           $widget       Widget instance.
 * @param string               $field_name   Instance field name.
 * @param \WP_Term[]|\WP_Error $terms        Terms or error.
 * @param array<int,mixed>     $selected     Selected term IDs.
 * @param string               $label        Field label.
 * @param bool                 $hierarchical Whether terms are hierarchical.
 * @return void
 */
function render( $widget, $field_name, $terms, $selected, $label, $hierarchical = false ) {
	$selected = array_values( array_unique( array_map( 'absint', (array) $selected ) ) );
	$field_id = $widget->get_field_id( $field_name );

	if ( is_wp_error( $terms ) ) {
		?>
		<p><?php esc_html_e( 'Terms could not be loaded. Please save the widget and try again.', 'taxonomy-extender' ); ?></p>
		<?php
		return;
	}

	$term_map = array();
	foreach ( $terms as $term ) {
		$term_map[ (int) $term->term_id ] = $term;
	}

	if ( $hierarchical ) {
		$terms = sort_terms_by_hierarchy( $terms );
	}

	/*
	 * Browsers send nothing when no box is ticked. The extra "0" tells
	 * "nothing excluded" apart from a form without this list.
	 */
	?>
	<div class="taxext-term-selector" data-taxext-term-selector role="group" aria-labelledby="<?php echo esc_attr( $field_id ); ?>-label">
		<input type="hidden" name="<?php echo esc_attr( $widget->get_field_name( $field_name ) ); ?>[]" value="0" />
		<p><strong id="<?php echo esc_attr( $field_id ); ?>-label"><?php echo esc_html( $label ); ?></strong></p>
		<p>
			<label class="screen-reader-text" for="<?php echo esc_attr( $field_id ); ?>-search"><?php esc_html_e( 'Search terms', 'taxonomy-extender' ); ?></label>
			<input type="search" class="widefat" id="<?php echo esc_attr( $field_id ); ?>-search" data-taxext-term-search placeholder="<?php esc_attr_e( 'Search terms…', 'taxonomy-extender' ); ?>" />
		</p>
		<div class="taxext-term-selector__list" data-taxext-term-list>
			<?php if ( empty( $terms ) ) : ?>
				<p><?php esc_html_e( 'No terms are available.', 'taxonomy-extender' ); ?></p>
			<?php else : ?>
				<?php foreach ( $terms as $term ) : ?>
					<?php $depth = $hierarchical ? get_term_depth( $term, $term_map ) : 0; ?>
					<label class="taxext-term-selector__item" data-taxext-term-item data-term-name="<?php echo esc_attr( wp_strip_all_tags( $term->name ) ); ?>" style="--taxext-term-depth: <?php echo esc_attr( (string) $depth ); ?>;">
						<input
							type="checkbox"
							name="<?php echo esc_attr( $widget->get_field_name( $field_name ) ); ?>[]"
							value="<?php echo esc_attr( (string) $term->term_id ); ?>"
							<?php checked( in_array( (int) $term->term_id, $selected, true ) ); ?>
						/>
						<span><?php echo esc_html( $term->name ); ?> <small>(<?php echo esc_html( number_format_i18n( $term->count ) ); ?>)</small></span>
					</label>
				<?php endforeach; ?>
				<div role="status"><p class="taxext-term-selector__empty" data-taxext-term-empty hidden><?php esc_html_e( 'No matching terms found.', 'taxonomy-extender' ); ?></p></div>
			<?php endif; ?>
		</div>
		<?php if ( ! empty( $terms ) ) : ?>
			<p class="taxext-term-selector__actions">
				<button type="button" class="button-link" data-taxext-select-visible><?php esc_html_e( 'Select visible', 'taxonomy-extender' ); ?></button>
				<span aria-hidden="true"> | </span>
				<button type="button" class="button-link" data-taxext-clear-all><?php esc_html_e( 'Clear all', 'taxonomy-extender' ); ?></button>
			</p>
		<?php endif; ?>
	</div>
	<?php
}
