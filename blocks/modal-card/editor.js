/**
 * Modal Card — editor UI for momentive/modal-card.
 *
 * No build step: plain wp.* globals. Dynamic block (PHP render); save() only
 * serialises InnerBlocks. The canvas shows the card face (as it looks on the
 * page) and, under it, the modal's own blocks in a dashed "Popup content" area
 * so they can be edited in place. The modal itself is front end only.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var InnerBlocks = blockEditor.InnerBlocks;
	var useInnerBlocksProps = blockEditor.useInnerBlocksProps;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelColorSettings = blockEditor.PanelColorSettings;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var Button = components.Button;

	blocks.registerBlockType( 'momentive/modal-card', {
		edit: function EditModalCard( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var style = a.accentColor ? { '--mc-accent': a.accentColor } : undefined;
			var blockProps = useBlockProps( { className: 'mc-card mc-card--editor', style: style } );
			var inner = useInnerBlocksProps(
				{ className: 'mc-editor-detail__blocks' },
				{
					template: [
						[ 'core/paragraph', { fontSize: 'medium', placeholder: __( 'One or two sentences of explanation', 'momentive' ) } ],
						[ 'core/list', { className: 'is-style-circle-checks' } ],
						[ 'core/buttons', {}, [ [ 'core/button', { text: __( 'Request a Demo', 'momentive' ), url: '/demo/' } ] ] ],
					],
				}
			);

			function pick( m ) {
				set( {
					mediaId: m.id,
					mediaUrl: m.url,
					mediaAlt: a.mediaAlt || m.alt || '',
					mediaWidth: m.width || ( m.sizes && m.sizes.full ? m.sizes.full.width : 0 ) || 0,
					mediaHeight: m.height || ( m.sizes && m.sizes.full ? m.sizes.full.height : 0 ) || 0,
				} );
			}

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Card', 'momentive' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Eyebrow', 'momentive' ),
							value: a.eyebrow,
							onChange: function ( v ) { set( { eyebrow: v } ); },
						} ),
						el( TextControl, {
							label: __( 'Headline, light first line', 'momentive' ),
							value: a.lead,
							onChange: function ( v ) { set( { lead: v } ); },
						} ),
						el( TextControl, {
							label: __( 'Headline, bold second line', 'momentive' ),
							value: a.emphasis,
							onChange: function ( v ) { set( { emphasis: v } ); },
							help: __( 'Also the modal title. Give the card an HTML anchor (Advanced) to deep-link to it.', 'momentive' ),
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Image', 'momentive' ), initialOpen: true },
						el(
							MediaUploadCheck,
							null,
							el( MediaUpload, {
								onSelect: pick,
								allowedTypes: [ 'image' ],
								value: a.mediaId,
								render: function ( r ) {
									return el(
										'div',
										null,
										el( Button, { variant: 'secondary', onClick: r.open }, a.mediaId || a.mediaUrl ? __( 'Replace image', 'momentive' ) : __( 'Choose image', 'momentive' ) ),
										( a.mediaId || a.mediaUrl ) ? el( Button, {
											variant: 'link',
											isDestructive: true,
											style: { marginLeft: '12px' },
											onClick: function () { set( { mediaId: 0, mediaUrl: '', mediaWidth: 0, mediaHeight: 0 } ); },
										}, __( 'Remove', 'momentive' ) ) : null
									);
								},
							} )
						),
						el( TextControl, {
							label: __( 'Alt text (shown in the modal)', 'momentive' ),
							value: a.mediaAlt,
							onChange: function ( v ) { set( { mediaAlt: v } ); },
							help: __( 'The card thumbnail is decorative; the modal image gets this text.', 'momentive' ),
						} )
					),
					el( PanelColorSettings, {
						title: __( 'Accent color', 'momentive' ),
						initialOpen: false,
						colorSettings: [ {
							value: a.accentColor,
							onChange: function ( v ) { set( { accentColor: v || '' } ); },
							label: __( 'Eyebrow, icon and image wash', 'momentive' ),
						} ],
					} )
				),
				a.eyebrow ? el( 'p', { className: 'mc-eyebrow' }, a.eyebrow ) : null,
				el(
					'h3',
					{ className: 'mc-title' },
					el( 'span', { className: 'mc-lead' }, a.lead || __( 'Light line', 'momentive' ) ),
					' ',
					el( 'strong', { className: 'mc-emph' }, a.emphasis || __( 'Bold line', 'momentive' ) )
				),
				a.mediaUrl
					? el( 'div', { className: 'mc-media' }, el( 'img', { src: a.mediaUrl, alt: '' } ) )
					: el( 'div', { className: 'mc-editor-placeholder' }, __( 'Choose an image in the block settings sidebar.', 'momentive' ) ),
				el(
					'div',
					{ className: 'mc-editor-detail' },
					el( 'p', { className: 'mc-editor-detail__label' }, __( 'Popup content', 'momentive' ) ),
					el( 'div', inner )
				)
			);
		},
		save: function () {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
