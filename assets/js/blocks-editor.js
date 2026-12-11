( function ( wp, settings ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useEffect = wp.element.useEffect;
	var useMemo = wp.element.useMemo;
	var useState = wp.element.useState;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var Button = wp.components.Button;
	var Spinner = wp.components.Spinner;
	var Notice = wp.components.Notice;
	var ServerSideRender = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
	var useSelect = wp.data.useSelect;
	var decodeEntities = wp.htmlEntities.decodeEntities;
	var SEARCH_DELAY = 300;

	function uniqueIds( values ) {
		return values.filter( function ( value, index, array ) {
			return value > 0 && array.indexOf( value ) === index;
		} );
	}

	function normalizeSpacingValue( value ) {
		var normalized;
		var changed = false;

		if ( typeof value === 'number' && isFinite( value ) ) {
			return String( value ) + 'px';
		}

		if ( typeof value === 'string' && /^-?(?:\d+\.?\d*|\.\d+)$/.test( value.trim() ) ) {
			return value.trim() + 'px';
		}

		if ( ! value || typeof value !== 'object' || Array.isArray( value ) ) {
			return value;
		}

		normalized = Object.assign( {}, value );
		Object.keys( value ).forEach( function ( key ) {
			var normalizedValue = normalizeSpacingValue( value[ key ] );

			if ( normalizedValue !== value[ key ] ) {
				normalized[ key ] = normalizedValue;
				changed = true;
			}
		} );

		return changed ? normalized : value;
	}

	function normalizeSpacingStyle( style ) {
		var normalizedSpacing;
		var changed = false;

		if ( ! style || typeof style !== 'object' || ! style.spacing || typeof style.spacing !== 'object' ) {
			return null;
		}

		normalizedSpacing = Object.assign( {}, style.spacing );
		[ 'margin', 'padding' ].forEach( function ( property ) {
			var normalizedValue;

			if ( ! Object.prototype.hasOwnProperty.call( style.spacing, property ) ) {
				return;
			}

			normalizedValue = normalizeSpacingValue( style.spacing[ property ] );
			if ( normalizedValue !== style.spacing[ property ] ) {
				normalizedSpacing[ property ] = normalizedValue;
				changed = true;
			}
		} );

		return changed ? Object.assign( {}, style, { spacing: normalizedSpacing } ) : null;
	}

	function withSpacingUnitFix( BlockEdit ) {
		return function ( props ) {
			var style = props.attributes && props.attributes.style;

			useEffect( function () {
				var supportedBlocks = [
					'core/categories',
					'core/tag-cloud',
					'taxonomy-extender/enhanced-categories',
					'taxonomy-extender/enhanced-tag-cloud'
				];
				var normalizedStyle;

				if ( supportedBlocks.indexOf( props.name ) === -1 || ! props.setAttributes ) {
					return;
				}

				normalizedStyle = normalizeSpacingStyle( style );
				if ( normalizedStyle ) {
					props.setAttributes( { style: normalizedStyle } );
				}
			}, [ props.name, style ] );

			return el( BlockEdit, props );
		};
	}

	function getPreviewAttributes( attributes ) {
		var previewAttributes = Object.assign( {}, attributes );
		var supportAttributes = [
			'align',
			'anchor',
			'backgroundColor',
			'className',
			'fontFamily',
			'fontSize',
			'gradient',
			'style',
			'textColor'
		];

		supportAttributes.forEach( function ( attribute ) {
			delete previewAttributes[ attribute ];
		} );

		return previewAttributes;
	}

	function termDepth( term, termMap ) {
		var depth = 0;
		var parent = Number( term.parent || 0 );
		var visited = {};

		while ( parent && termMap[ parent ] && ! visited[ parent ] ) {
			visited[ parent ] = true;
			depth += 1;
			parent = Number( termMap[ parent ].parent || 0 );
		}

		return depth;
	}

	/**
	 * Puts every term directly below its parent and keeps the order otherwise.
	 * Terms whose parent is not in the list are treated as top-level terms.
	 */
	function sortTermsByHierarchy( terms, termMap ) {
		var children = {};
		var sorted = [];
		var added = {};

		function add( term ) {
			if ( added[ term.id ] ) {
				return;
			}
			added[ term.id ] = true;
			sorted.push( term );
			( children[ term.id ] || [] ).forEach( add );
		}

		terms.forEach( function ( term ) {
			var parent = termMap[ term.parent ] ? term.parent : 0;
			children[ parent ] = children[ parent ] || [];
			children[ parent ].push( term );
		} );

		( children[0] || [] ).forEach( add );

		// Terms in a broken parent loop are never reached above. List them last.
		terms.forEach( add );

		return sorted;
	}

	function TermSelector( props ) {
		var taxonomy = props.taxonomy;
		var selected = props.selected || [];
		var onChange = props.onChange;
		var hierarchical = !! props.hierarchical;
		var searchState = useState( '' );
		var search = searchState[0];
		var setSearch = searchState[1];
		var requestState = useState( '' );
		var requestedSearch = requestState[0];
		var setRequestedSearch = requestState[1];
		var query = useMemo( function () {
			var request = {
				context: 'view',
				hide_empty: false,
				orderby: 'name',
				order: 'asc',
				per_page: 100
			};

			if ( requestedSearch ) {
				request.search = requestedSearch;
			}

			return request;
		}, [ requestedSearch ] );

		// Wait until typing stops, so that not every key sends a request.
		useEffect( function () {
			var timer = setTimeout( function () {
				setRequestedSearch( search.trim() );
			}, SEARCH_DELAY );

			return function () {
				clearTimeout( timer );
			};
		}, [ search ] );

		var terms = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'taxonomy', taxonomy, query );
		}, [ taxonomy, query ] );

		var termMap = {};
		( terms || [] ).forEach( function ( term ) {
			termMap[ term.id ] = term;
		} );
		var listedTerms = hierarchical ? sortTermsByHierarchy( terms || [], termMap ) : terms || [];

		function toggleTerm( termId, checked ) {
			var next = selected.slice();
			if ( checked ) {
				next.push( termId );
			} else {
				next = next.filter( function ( id ) {
					return id !== termId;
				} );
			}
			onChange( uniqueIds( next.map( Number ) ) );
		}

		function selectVisible() {
			var visibleIds = ( terms || [] ).map( function ( term ) {
				return Number( term.id );
			} );
			onChange( uniqueIds( selected.concat( visibleIds ).map( Number ) ) );
		}

		return el(
			'div',
			{ className: 'taxext-block-term-selector' },
			el( TextControl, {
				label: __( 'Search terms', 'taxonomy-extender' ),
				value: search,
				onChange: setSearch
			} ),
			terms === null && el( 'div', { className: 'taxext-block-term-selector__loading' }, el( Spinner ) ),
			terms && terms.length === 0 && el( Notice, { status: 'info', isDismissible: false }, __( 'No matching terms found.', 'taxonomy-extender' ) ),
			terms && terms.length > 0 && el(
				Fragment,
				null,
				el(
					'div',
					{ className: 'taxext-block-term-selector__list' },
					listedTerms.map( function ( term ) {
						var depth = hierarchical ? termDepth( term, termMap ) : 0;
						return el(
							'div',
							{
								key: term.id,
								className: 'taxext-block-term-selector__item',
								style: { paddingLeft: ( depth * 16 ) + 'px' }
							},
							el( CheckboxControl, {
								label: decodeEntities( term.name ) + ' (' + term.count + ')',
								checked: selected.indexOf( Number( term.id ) ) !== -1,
								onChange: function ( checked ) {
									toggleTerm( Number( term.id ), checked );
								}
							} )
						);
					} )
				),
				el(
					'div',
					{ className: 'taxext-block-term-selector__actions' },
					el( Button, { variant: 'secondary', size: 'small', onClick: selectVisible }, __( 'Select visible', 'taxonomy-extender' ) ),
					el( Button, { variant: 'tertiary', size: 'small', onClick: function () { onChange( [] ); } }, __( 'Clear all', 'taxonomy-extender' ) )
				),
				terms.length === 100 && el( 'p', { className: 'components-base-control__help' }, __( 'Showing up to 100 terms. Use search to find additional terms.', 'taxonomy-extender' ) )
			)
		);
	}

	function HeadingControls( props ) {
		return el(
			Fragment,
			null,
			el( TextControl, {
				label: __( 'Title', 'taxonomy-extender' ),
				value: props.title,
				onChange: function ( value ) { props.setAttributes( { title: value } ); }
			} ),
			el( SelectControl, {
				label: __( 'Heading level', 'taxonomy-extender' ),
				value: String( props.headingLevel ),
				options: [ 2, 3, 4, 5, 6 ].map( function ( level ) {
					return { label: 'H' + level, value: String( level ) };
				} ),
				onChange: function ( value ) { props.setAttributes( { headingLevel: Number( value ) } ); }
			} )
		);
	}

	function CategoriesEdit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps = useBlockProps( { className: 'taxext-block-editor-preview' } );
		var previewAttributes = useMemo( function () {
			return getPreviewAttributes( attributes );
		}, [ attributes ] );

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Display settings', 'taxonomy-extender' ), initialOpen: true },
					el( HeadingControls, {
						title: attributes.title,
						headingLevel: attributes.headingLevel,
						setAttributes: setAttributes
					} ),
					el( ToggleControl, {
						label: __( 'Display as dropdown', 'taxonomy-extender' ),
						checked: attributes.displayAsDropdown,
						onChange: function ( value ) { setAttributes( { displayAsDropdown: value } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Show category counts', 'taxonomy-extender' ),
						checked: attributes.showCount,
						onChange: function ( value ) { setAttributes( { showCount: value } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Show hierarchy', 'taxonomy-extender' ),
						checked: attributes.showHierarchy,
						onChange: function ( value ) { setAttributes( { showHierarchy: value } ); }
					} ),
					el( SelectControl, {
						label: __( 'Order by', 'taxonomy-extender' ),
						value: attributes.orderby,
						options: [
							{ label: __( 'Name', 'taxonomy-extender' ), value: 'name' },
							{ label: __( 'Count', 'taxonomy-extender' ), value: 'count' },
							{ label: __( 'ID', 'taxonomy-extender' ), value: 'term_id' },
							{ label: __( 'Slug', 'taxonomy-extender' ), value: 'slug' }
						],
						onChange: function ( value ) { setAttributes( { orderby: value } ); }
					} ),
					el( SelectControl, {
						label: __( 'Order', 'taxonomy-extender' ),
						value: attributes.order,
						options: [
							{ label: __( 'Ascending', 'taxonomy-extender' ), value: 'ASC' },
							{ label: __( 'Descending', 'taxonomy-extender' ), value: 'DESC' }
						],
						onChange: function ( value ) { setAttributes( { order: value } ); }
					} )
				),
				el(
					PanelBody,
					{ title: __( 'Exclude categories', 'taxonomy-extender' ), initialOpen: false },
					el( TermSelector, {
						taxonomy: 'category',
						hierarchical: true,
						selected: attributes.excludedTermIds,
						onChange: function ( ids ) { setAttributes( { excludedTermIds: ids } ); }
					} )
				)
			),
			el(
				'div',
				blockProps,
				el( ServerSideRender, {
					block: 'taxonomy-extender/enhanced-categories',
					attributes: previewAttributes,
					httpMethod: 'POST',
					skipBlockSupportAttributes: true
				} )
			)
		);
	}

	function TagCloudEdit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps = useBlockProps( { className: 'taxext-block-editor-preview' } );
		var previewAttributes = useMemo( function () {
			return getPreviewAttributes( attributes );
		}, [ attributes ] );

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Display settings', 'taxonomy-extender' ), initialOpen: true },
					el( HeadingControls, {
						title: attributes.title,
						headingLevel: attributes.headingLevel,
						setAttributes: setAttributes
					} ),
					el( ToggleControl, {
						label: __( 'Show tag counts', 'taxonomy-extender' ),
						checked: attributes.showCount,
						onChange: function ( value ) { setAttributes( { showCount: value } ); }
					} ),
					el( RangeControl, {
						label: __( 'Maximum tags', 'taxonomy-extender' ),
						help: __( 'Choose 0 to show all tags.', 'taxonomy-extender' ),
						value: attributes.number,
						min: 0,
						max: 100,
						onChange: function ( value ) { setAttributes( { number: value } ); }
					} ),
					el( RangeControl, {
						label: __( 'Smallest font size (pt)', 'taxonomy-extender' ),
						value: attributes.smallest,
						min: 8,
						max: 40,
						onChange: function ( value ) {
							setAttributes( {
								smallest: value,
								largest: Math.max( value || 0, attributes.largest )
							} );
						}
					} ),
					el( RangeControl, {
						label: __( 'Largest font size (pt)', 'taxonomy-extender' ),
						value: attributes.largest,
						min: attributes.smallest,
						max: 48,
						onChange: function ( value ) { setAttributes( { largest: value } ); }
					} ),
					el( SelectControl, {
						label: __( 'Format', 'taxonomy-extender' ),
						value: attributes.format,
						options: [
							{ label: __( 'Flat cloud', 'taxonomy-extender' ), value: 'flat' },
							{ label: __( 'List', 'taxonomy-extender' ), value: 'list' }
						],
						onChange: function ( value ) { setAttributes( { format: value } ); }
					} ),
					el( SelectControl, {
						label: __( 'Order by', 'taxonomy-extender' ),
						value: attributes.orderby,
						options: [
							{ label: __( 'Name', 'taxonomy-extender' ), value: 'name' },
							{ label: __( 'Count', 'taxonomy-extender' ), value: 'count' }
						],
						onChange: function ( value ) { setAttributes( { orderby: value } ); }
					} ),
					el( SelectControl, {
						label: __( 'Order', 'taxonomy-extender' ),
						value: attributes.order,
						options: [
							{ label: __( 'Ascending', 'taxonomy-extender' ), value: 'ASC' },
							{ label: __( 'Descending', 'taxonomy-extender' ), value: 'DESC' }
						],
						onChange: function ( value ) { setAttributes( { order: value } ); }
					} )
				),
				el(
					PanelBody,
					{ title: __( 'Exclude tags', 'taxonomy-extender' ), initialOpen: false },
					el( TermSelector, {
						taxonomy: 'post_tag',
						hierarchical: false,
						selected: attributes.excludedTermIds,
						onChange: function ( ids ) { setAttributes( { excludedTermIds: ids } ); }
					} )
				)
			),
			el(
				'div',
				blockProps,
				el( ServerSideRender, {
					block: 'taxonomy-extender/enhanced-tag-cloud',
					attributes: previewAttributes,
					httpMethod: 'POST',
					skipBlockSupportAttributes: true
				} )
			)
		);
	}

	settings = settings || {};

	if ( wp.hooks && wp.hooks.addFilter ) {
		wp.hooks.addFilter(
			'editor.BlockEdit',
			'taxonomy-extender/spacing-unit-fix',
			withSpacingUnitFix
		);
	}

	if ( settings.categoriesEnabled !== false ) {
		registerBlockType( 'taxonomy-extender/enhanced-categories', {
			edit: CategoriesEdit,
			save: function () { return null; }
		} );
	}

	if ( settings.tagCloudEnabled !== false ) {
		registerBlockType( 'taxonomy-extender/enhanced-tag-cloud', {
			styles: [
				{ name: 'default', label: __( 'Default', 'taxonomy-extender' ), isDefault: true },
				{ name: 'outline', label: __( 'Outline', 'taxonomy-extender' ) }
			],
			edit: TagCloudEdit,
			save: function () { return null; }
		} );
	}
}( window.wp, window.taxextBlockSettings ) );
