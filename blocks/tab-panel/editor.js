/**
 * Tab Panel block — editor registration (momentive/tab-panel)
 *
 * Inner block for momentive/tabs. Attributes: label (text) and icon (slug).
 * Both are edited in the Inspector sidebar. The InnerBlocks area holds the
 * tab's actual content (any allowed blocks).
 *
 * Uses window.momentive.IconPicker (same visual picker as icon-list) when
 * available; falls back to a plain text slug input otherwise.
 *
 * save() returns null — PHP render_callback handles front-end output.
 *
 * Depends on: momentive-tab-panel-editor script handle (see block.php).
 */

( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el               = element.createElement;
	var InnerBlocks      = blockEditor.InnerBlocks;
	var useBlockProps    = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody        = components.PanelBody;
	var TextControl      = components.TextControl;
	var __               = i18n.__;

	var svgData = ( window.momentiveIcons && window.momentiveIcons.svgData ) || {};

	function inlineIcon( slug ) {
		var d = svgData[ slug ];
		if ( ! d ) { return null; }
		return el( 'svg', {
			viewBox: d.viewBox,
			'aria-hidden': 'true',
			focusable: 'false',
			className: 'momentive-tabs__icon',
			style: { width: '1.25em', height: '1.25em', verticalAlign: 'middle' },
			dangerouslySetInnerHTML: { __html: d.inner },
		} );
	}

	blocks.registerBlockType( 'momentive/tab-panel', {
		title:    __( 'Tab Panel', 'momentive' ),
		icon:     'layout',
		category: 'momentive',
		parent:   [ 'momentive/tabs' ],

		attributes: {
			label: { type: 'string', default: '' },
			icon:  { type: 'string', default: '' },
		},

		edit: function EditTabPanel( props ) {
			var attributes    = props.attributes;
			var setAttributes = props.setAttributes;
			var label         = attributes.label || '';
			var icon          = attributes.icon  || '';

			var blockProps = useBlockProps( { className: 'momentive-tab-panel momentive-tab-panel--editor' } );
			var IconPicker = window.momentive && window.momentive.IconPicker;

			// Build the icon control — visual picker if available, text slug otherwise.
			var iconsMap    = ( window.momentiveIcons && window.momentiveIcons.available ) || {};
			var iconControl = IconPicker
				? el( IconPicker, {
					label:    __( 'Icon', 'momentive' ),
					value:    icon,
					icons:    iconsMap,
					onChange: function ( v ) { setAttributes( { icon: v } ); },
				  } )
				: el( TextControl, {
					label:    __( 'Icon slug', 'momentive' ),
					help:     __( 'e.g. bx-pie-chart — must exist in assets/icons/', 'momentive' ),
					value:    icon,
					onChange: function ( v ) { setAttributes( { icon: v } ); },
				  } );

			// Mini header shown inside the panel canvas so editors can identify panels.
			var panelHeader = el(
				'div',
				{ className: 'momentive-tab-panel__editor-header' },
				icon ? inlineIcon( icon ) : null,
				el( 'strong', {}, label || el( 'em', { style: { color: '#999', fontWeight: 'normal' } }, __( 'Set a label →', 'momentive' ) ) )
			);

			return [
				el( InspectorControls, { key: 'inspector' },
					el( PanelBody, { title: __( 'Tab Settings', 'momentive' ), initialOpen: true },
						el( TextControl, {
							label:    __( 'Label', 'momentive' ),
							help:     __( 'Text shown on the tab button.', 'momentive' ),
							value:    label,
							onChange: function ( v ) { setAttributes( { label: v } ); },
						} ),
						iconControl
					)
				),
				el( 'div', Object.assign( {}, blockProps, { key: 'panel' } ),
					panelHeader,
					el( 'div', { className: 'momentive-tab-panel__content' },
						el( InnerBlocks )
					)
				),
			];
		},

		// save() returns InnerBlocks.Content so WordPress serialises the nested
		// block markup into post_content. Without this, save() => null causes
		// WordPress to emit a self-closing block comment and the inner blocks are
		// never written — $content would always be empty in the PHP render callback.
		// The PHP render_callback (block.php) still handles the outer wrapper.
		save: function () { return el( InnerBlocks.Content ); },
	} );

} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
