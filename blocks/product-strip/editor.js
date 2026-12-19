/**
 * Product Strip — editor UI for both blocks:
 *   momentive/product-strip       (tilt, resting opacity; InnerBlocks = slides)
 *   momentive/product-strip-item  (image, phone frame, kicker, title, lightbox CTA label; InnerBlocks = one bullet list; optional lightbox button)
 *
 * No build step: plain wp.* globals. Both blocks are dynamic (PHP render) and
 * save() only serialises InnerBlocks, so there is no saved markup to validate.
 * The editor shows the slides as a plain row — no drift, tilt or lightbox.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var InnerBlocks = blockEditor.InnerBlocks;
	var useInnerBlocksProps = blockEditor.useInnerBlocksProps;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var RichText = blockEditor.RichText;
	var PanelBody = components.PanelBody;
	var RangeControl = components.RangeControl;
	var TextControl = components.TextControl;
	var ToggleControl = components.ToggleControl;
	var Button = components.Button;
	var URLInput = blockEditor.URLInput;

	function saveInner() {
		return el( InnerBlocks.Content );
	}

	/* ---------------- momentive/product-strip ---------------- */
	blocks.registerBlockType( 'momentive/product-strip', {
		edit: function EditStrip( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps( { className: 'ps-editor-strip' } );
			var inner = useInnerBlocksProps(
				{ className: 'ps-editor-row' },
				{
					allowedBlocks: [ 'momentive/product-strip-item' ],
					template: [ [ 'momentive/product-strip-item' ] ],
					orientation: 'horizontal',
					renderAppender: InnerBlocks.ButtonBlockAppender,
				}
			);
			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Strip', 'momentive' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Accessible label', 'momentive' ),
							value: a.label,
							onChange: function ( v ) { set( { label: v } ); },
						} ),
						el( RangeControl, {
							label: __( 'Tilt (degrees)', 'momentive' ),
							value: a.tilt,
							min: 0,
							max: 45,
							onChange: function ( v ) { set( { tilt: v || 0 } ); },
							help: __( '0 turns the perspective tilt off.', 'momentive' ),
						} ),
						el( RangeControl, {
							label: __( 'Resting opacity (%)', 'momentive' ),
							value: a.restingOpacity,
							min: 20,
							max: 100,
							onChange: function ( v ) { set( { restingOpacity: v || 50 } ); },
							help: __( 'How faded the screens are until hovered.', 'momentive' ),
						} )
					)
				),
				el( 'div', inner )
			);
		},
		save: saveInner,
	} );

	/* ---------------- momentive/product-strip-item ---------------- */
	blocks.registerBlockType( 'momentive/product-strip-item', {
		edit: function EditItem( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps( { className: 'ps-editor-item' } );

			function onSelect( media ) {
				if ( ! media || ! media.url ) { return; }
				set( {
					mediaId: media.id || 0,
					mediaUrl: media.url,
					mediaAlt: a.mediaAlt || media.alt || '',
					mediaWidth: media.width || 0,
					mediaHeight: media.height || 0,
				} );
			}

			var inner = useInnerBlocksProps(
				{ className: 'ps-editor-bullets' },
				{
					allowedBlocks: [ 'core/list' ],
					template: [ [ 'core/list', {} ] ],
					templateLock: 'all',
				}
			);

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Screenshot', 'momentive' ), initialOpen: true },
					el(
						MediaUploadCheck,
						null,
						el( MediaUpload, {
							onSelect: onSelect,
							allowedTypes: [ 'image' ],
							value: a.mediaId,
							render: function ( obj ) {
								return el( Button, { variant: 'secondary', onClick: obj.open },
									a.mediaUrl ? __( 'Replace image', 'momentive' ) : __( 'Choose image', 'momentive' ) );
							},
						} )
					),
					el( TextControl, {
						label: __( 'Alt text', 'momentive' ),
						value: a.mediaAlt,
						onChange: function ( v ) { set( { mediaAlt: v } ); },
						help: __( 'Describe what the screen shows.', 'momentive' ),
					} ),
					el( ToggleControl, {
						label: __( 'Show in a phone frame', 'momentive' ),
						checked: !! a.phone,
						onChange: function ( v ) { set( { phone: v } ); },
					} )
				),
				el(
					PanelBody,
					{ title: __( 'Lightbox button', 'momentive' ), initialOpen: !! a.buttonLabel },
					el( TextControl, {
						label: __( 'Button label', 'momentive' ),
						value: a.buttonLabel,
						onChange: function ( v ) { set( { buttonLabel: v } ); },
						help: __( 'Optional. Shown after the bullet list. Needs a label and a link.', 'momentive' ),
					} ),
					el( 'p', { style: { marginBottom: 4 } }, __( 'Button link', 'momentive' ) ),
					el( URLInput, {
						value: a.buttonUrl,
						onChange: function ( v ) { set( { buttonUrl: v || '' } ); },
						__nextHasNoMarginBottom: true,
					} ),
					el( ToggleControl, {
						label: __( 'Open in a new tab', 'momentive' ),
						checked: !! a.buttonNewTab,
						onChange: function ( v ) { set( { buttonNewTab: v } ); },
					} )
				),
				el(
					PanelBody,
					{ title: __( 'Cursor label', 'momentive' ), initialOpen: false },
					el( TextControl, {
						label: __( 'Label', 'momentive' ),
						value: a.cta,
						onChange: function ( v ) { set( { cta: v } ); },
						help: __( 'Shown in the cursor circle on hover, e.g. “See the CRM”.', 'momentive' ),
					} )
				)
			);

			return el(
				'div',
				blockProps,
				inspector,
				a.mediaUrl
					? el( 'img', { src: a.mediaUrl, alt: a.mediaAlt } )
					: el( MediaUploadCheck, null, el( MediaUpload, {
						onSelect: onSelect,
						allowedTypes: [ 'image' ],
						render: function ( obj ) {
							return el( Button, { variant: 'primary', onClick: obj.open }, __( 'Choose screenshot', 'momentive' ) );
						},
					} ) ),
				el( RichText, {
					tagName: 'div',
					className: 'ps-editor-k',
					value: a.kicker,
					allowedFormats: [],
					placeholder: __( 'Kicker (e.g. Donor CRM)', 'momentive' ),
					onChange: function ( v ) { set( { kicker: v } ); },
				} ),
				el( RichText, {
					tagName: 'div',
					className: 'ps-editor-title',
					value: a.title,
					allowedFormats: [],
					placeholder: __( 'Lightbox title', 'momentive' ),
					onChange: function ( v ) { set( { title: v } ); },
				} ),
				el( 'div', inner ),
				a.buttonLabel ? el( 'div', { className: 'ps-editor-btn' }, a.buttonLabel ) : null
			);
		},
		save: saveInner,
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
