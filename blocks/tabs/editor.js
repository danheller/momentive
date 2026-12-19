/**
 * Tabs block — editor registration (momentive/tabs)
 *
 * Renders a visual tab-nav preview above the InnerBlocks so editors can see
 * the tab labels and icons while editing. Clicking a tab in the editor jumps
 * to (selects) that panel; all panels remain visible stacked below.
 *
 * Depends on: momentive-tabs-editor script handle (see block.php).
 * Tab Panel block (momentive/tab-panel) is registered in tab-panel/editor.js,
 * which is loaded via tab-panel/block.php and shares the same dep chain.
 */

( function ( blocks, element, blockEditor, components, data, i18n ) {
	'use strict';

	var el           = element.createElement;
	var useState     = element.useState;
	var useSelect    = data.useSelect;
	var useDispatch  = data.useDispatch;
	var InnerBlocks  = blockEditor.InnerBlocks;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody    = components.PanelBody;
	var TextControl  = components.TextControl;
	var useBlockProps = blockEditor.useBlockProps;
	var __           = i18n.__;

	// Inline SVG preview from localized icon data (same source as icon-list).
	var svgData = ( window.momentiveIcons && window.momentiveIcons.svgData ) || {};

	function iconPreview( slug ) {
		var d = svgData[ slug ];
		if ( ! d ) { return null; }
		return el( 'svg', {
			viewBox: d.viewBox,
			'aria-hidden': 'true',
			focusable: 'false',
			className: 'momentive-tabs-editor__tab-icon',
			dangerouslySetInnerHTML: { __html: d.inner },
		} );
	}

	blocks.registerBlockType( 'momentive/tabs', {
		title:       __( 'Tabs', 'momentive' ),
		icon:        'table-row-after',
		category:    'momentive',
		description: __( 'Tabbed content container. Add Tab Panel blocks inside.', 'momentive' ),
		attributes: {
			navHeading:     { type: 'string', default: '' },
			contentHeading: { type: 'string', default: '' },
		},

		edit: function EditTabs( props ) {
			var clientId    = props.clientId;
			var attrs       = props.attributes;
			var isScrollStyle = /(^|\s)is-style-problem-scroll(\s|$)/.test( attrs.className || '' );
			var blockProps  = useBlockProps( { className: 'momentive-tabs momentive-tabs--editor' } );

			var _active     = useState( 0 );
			var activeIndex = _active[0];
			var setActive   = _active[1];

			// Read the direct children so we can build the tab nav.
			var innerBlocks = useSelect( function ( select ) {
				return select( 'core/block-editor' ).getBlocks( clientId );
			}, [ clientId ] );

			var selectBlock = useDispatch( 'core/block-editor' ).selectBlock;

			// Build the visual tab nav.
			var tabNav = el(
				'div',
				{ className: 'momentive-tabs-editor__nav', role: 'presentation' },
				innerBlocks.map( function ( panel, i ) {
					var label = ( panel.attributes && panel.attributes.label ) || ( __( 'Tab', 'momentive' ) + ' ' + ( i + 1 ) );
					var icon  = ( panel.attributes && panel.attributes.icon ) || '';
					var isActive = i === activeIndex;
					return el(
						'button',
						{
							key: panel.clientId,
							type: 'button',
							className: 'momentive-tabs-editor__tab' + ( isActive ? ' is-active' : '' ),
							onClick: function () {
								setActive( i );
								selectBlock( panel.clientId );
							},
						},
						icon ? iconPreview( icon ) : null,
						el( 'span', {}, label )
					);
				} ),
				innerBlocks.length === 0
					? el( 'span', { className: 'momentive-tabs-editor__empty-hint' },
						__( 'Add Tab Panel blocks below ↓', 'momentive' )
					  )
					: null
			);

			// Problem scroll only: optional small headings above the problem list
			// and above the content (printed by tabs.js on the front end).
			var inspector = isScrollStyle
				? el( InspectorControls, {},
					el( PanelBody, { title: __( 'Section headings', 'momentive' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Heading above the list', 'momentive' ),
							help: __( 'A small label above the sticky list, e.g. "Challenges". Leave blank for none.', 'momentive' ),
							value: attrs.navHeading || '',
							onChange: function ( v ) { props.setAttributes( { navHeading: v } ); },
						} ),
						el( TextControl, {
							label: __( 'Heading above the content', 'momentive' ),
							help: __( 'A small label above the scrolling content, e.g. "Solutions". Leave blank for none.', 'momentive' ),
							value: attrs.contentHeading || '',
							onChange: function ( v ) { props.setAttributes( { contentHeading: v } ); },
						} )
					)
				  )
				: null;

			return el(
				'div',
				blockProps,
				inspector,
				isScrollStyle && attrs.navHeading
					? el( 'p', { className: 'momentive-tabs__heading momentive-tabs__heading--nav' }, attrs.navHeading )
					: null,
				tabNav,
				isScrollStyle && attrs.contentHeading
					? el( 'p', { className: 'momentive-tabs__heading momentive-tabs__heading--content' }, attrs.contentHeading )
					: null,
				el( 'div', { className: 'momentive-tabs-editor__panels' },
					el( InnerBlocks, {
						allowedBlocks: [ 'momentive/tab-panel' ],
						template: [
							[ 'momentive/tab-panel', { label: __( 'Tab 1', 'momentive' ) } ],
							[ 'momentive/tab-panel', { label: __( 'Tab 2', 'momentive' ) } ],
						],
						templateLock: false,
					} )
				)
			);
		},

		save: function SaveTabs( props ) {
			// Pass className explicitly so the rendered HTML carries both
			// wp-block-momentive-tabs (WP default) and momentive-tabs (needed by
			// tabs.js, which queries for .momentive-tabs to initialise the nav).
			// The optional headings travel as data attributes (only when set, so
			// existing saved markup is unchanged); tabs.js prints them.
			var extra = { className: 'momentive-tabs' };
			if ( props.attributes.navHeading )     { extra[ 'data-nav-heading' ]     = props.attributes.navHeading; }
			if ( props.attributes.contentHeading ) { extra[ 'data-content-heading' ] = props.attributes.contentHeading; }
			var blockProps = useBlockProps.save( extra );
			return el( 'div', blockProps, el( InnerBlocks.Content ) );
		},
	} );

} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.data,
	window.wp.i18n
);
