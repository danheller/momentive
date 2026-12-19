( function ( blocks, blockEditor, element, components ) {
	'use strict';

	var el             = element.createElement;
	var useBlockProps  = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;

	blocks.registerBlockType( 'momentive/award-recipient-list', {
		edit: function ( props ) {
			var attrs      = props.attributes;
			var blockProps = useBlockProps( {
				className: 'momentive-block-placeholder',
			} );
			var isStack = attrs.layout === 'stack';

			var summary = isStack
				? 'Stack layout: one full-width card per winner' + ( attrs.year ? ' for ' + attrs.year : ' (all years)' ) + '. Front-end only — save the page to preview.'
				: 'Grid layout: filterable cards (category + year)' + ( attrs.year ? ', limited to ' + attrs.year : '' ) + '. Front-end only — save the page to preview.';

			return el(
				element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: 'Layout', initialOpen: true },
						el( components.SelectControl, {
							label: 'Layout',
							value: attrs.layout,
							options: [
								{ label: 'Grid (filterable)', value: 'grid' },
								{ label: 'Stack (one winner per row)', value: 'stack' },
							],
							onChange: function ( v ) { props.setAttributes( { layout: v } ); },
						} ),
						! isStack && el( components.ToggleControl, {
							label: 'Show filters',
							help: 'Category and year filter bar. Turn off when showing a single year.',
							checked: !! attrs.showFilters,
							onChange: function ( v ) { props.setAttributes( { showFilters: v } ); },
						} ),
						el( components.TextControl, {
							label: 'Year',
							help: 'Show only this year’s recipients. Leave blank for all years. Stack is usually set to the current year.',
							value: attrs.year,
							onChange: function ( v ) { props.setAttributes( { year: v.replace( /\D/g, '' ).slice( 0, 4 ) } ); },
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( 'strong', null, 'Award Recipient List' ),
					el( 'p', null, summary )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.element, window.wp.components );
