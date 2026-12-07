/**
 * Academica School Kit – editor UI for the dynamic blocks.
 * Plain ES5, no build step required.
 */
( function ( wp ) {
	if ( ! wp || ! wp.blocks ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var blockEditor = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var useSelect = wp.data.useSelect;

	function useTermOptions( taxonomy, allLabel ) {
		var terms = useSelect(
			function ( select ) {
				return select( 'core' ).getEntityRecords( 'taxonomy', taxonomy, { per_page: 100, hide_empty: false } );
			},
			[ taxonomy ]
		);
		var options = [ { label: allLabel, value: '' } ];
		( terms || [] ).forEach( function ( term ) {
			options.push( { label: term.name, value: term.slug } );
		} );
		return options;
	}

	function preview( name, attributes ) {
		return el(
			c.Disabled,
			null,
			el( ServerSideRender, { block: name, attributes: attributes } )
		);
	}

	wp.blocks.registerBlockType( 'academica/upcoming-events', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var categories = useTermOptions( 'event_category', __( 'All categories', 'academica-companion' ) );

			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Events settings', 'academica-companion' ), initialOpen: true },
						el( c.RangeControl, {
							label: __( 'Number of events', 'academica-companion' ),
							value: a.count,
							min: 1,
							max: 24,
							onChange: function ( v ) { set( { count: v || 1 } ); }
						} ),
						el( c.SelectControl, {
							label: __( 'Category', 'academica-companion' ),
							value: a.category,
							options: categories,
							onChange: function ( v ) { set( { category: v } ); }
						} ),
						el( c.SelectControl, {
							label: __( 'Layout', 'academica-companion' ),
							value: a.layout,
							options: [
								{ label: __( 'List', 'academica-companion' ), value: 'list' },
								{ label: __( 'Grid', 'academica-companion' ), value: 'grid' }
							],
							onChange: function ( v ) { set( { layout: v } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Show summary', 'academica-companion' ),
							checked: !! a.showExcerpt,
							onChange: function ( v ) { set( { showExcerpt: v } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Show "View full calendar" link', 'academica-companion' ),
							checked: !! a.showViewAll,
							onChange: function ( v ) { set( { showViewAll: v } ); }
						} )
					)
				),
				preview( 'academica/upcoming-events', a )
			);
		},
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'academica/people-directory', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var departments = useTermOptions( 'department', __( 'All departments', 'academica-companion' ) );

			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Directory settings', 'academica-companion' ), initialOpen: true },
						el( c.SelectControl, {
							label: __( 'Department', 'academica-companion' ),
							help: __( 'Show everyone, or only one department.', 'academica-companion' ),
							value: a.department,
							options: departments,
							onChange: function ( v ) { set( { department: v } ); }
						} ),
						el( c.RangeControl, {
							label: __( 'Columns', 'academica-companion' ),
							value: a.columns,
							min: 1,
							max: 4,
							onChange: function ( v ) { set( { columns: v || 3 } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Show search box', 'academica-companion' ),
							checked: !! a.showSearch,
							onChange: function ( v ) { set( { showSearch: v } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Show department filter buttons', 'academica-companion' ),
							checked: !! a.showFilter,
							onChange: function ( v ) { set( { showFilter: v } ); }
						} )
					)
				),
				preview( 'academica/people-directory', a )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
