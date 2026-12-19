/**
 * Infographic Preview — editor UI for momentive/infographic-preview.
 *
 * No build step: plain wp.* globals. Dynamic block (PHP render); save() returns
 * null, so there is no stored markup to fall out of sync. The canvas shows the
 * same cropped, faded preview as the front end (from the full image, since the
 * derived thumbnail is made on the first front-end view); the lightbox is front
 * end only.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var BlockControls = blockEditor.BlockControls;
	var MediaPlaceholder = blockEditor.MediaPlaceholder;
	var MediaReplaceFlow = blockEditor.MediaReplaceFlow;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var SelectControl = components.SelectControl;
	var Button = components.Button;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;

	blocks.registerBlockType( 'momentive/infographic-preview', {
		edit: function EditInfographicPreview( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps( { className: 'ig-card' } );

			function onSelect( m ) {
				if ( ! m || ! m.url ) return;
				var patch = { mediaId: m.id || 0, mediaUrl: m.url };
				// Prefill the alt text from the media library, but never overwrite one already typed here.
				if ( ! a.alt && m.alt ) patch.alt = m.alt;
				set( patch );
			}

			if ( ! a.mediaUrl ) {
				return el(
					'div',
					blockProps,
					el( MediaPlaceholder, {
						icon: 'format-image',
						labels: {
							title: __( 'Infographic Preview', 'momentive' ),
							instructions: __( 'Upload the full-size infographic. The cropped preview and button are made for you.', 'momentive' ),
						},
						allowedTypes: [ 'image' ],
						accept: 'image/*',
						onSelect: onSelect,
					} )
				);
			}

			return el(
				'div',
				blockProps,
				el(
					BlockControls,
					{ group: 'other' },
					el( MediaReplaceFlow, {
						mediaId: a.mediaId,
						mediaURL: a.mediaUrl,
						allowedTypes: [ 'image' ],
						accept: 'image/*',
						name: __( 'Replace image', 'momentive' ),
						onSelect: onSelect,
					} )
				),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Infographic', 'momentive' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Button label', 'momentive' ),
							value: a.buttonLabel,
							onChange: function ( v ) { set( { buttonLabel: v } ); },
						} ),
						el( SelectControl, {
							label: __( 'When clicked', 'momentive' ),
							value: a.opensIn,
							options: [
								{ label: __( 'Open in a lightbox', 'momentive' ), value: 'lightbox' },
								{ label: __( 'Open the full image in a new tab', 'momentive' ), value: 'tab' },
							],
							onChange: function ( v ) { set( { opensIn: v } ); },
							help: __( 'A new tab is easier on phones, where people can pinch-zoom the small text.', 'momentive' ),
						} ),
						el(
							MediaUploadCheck,
							null,
							el( MediaUpload, {
								allowedTypes: [ 'application/pdf' ],
								value: a.downloadId,
								onSelect: function ( m ) { set( { downloadId: m.id || 0, downloadUrl: m.url || '' } ); },
								render: function ( r ) {
									var name = a.downloadUrl ? decodeURIComponent( a.downloadUrl.split( '/' ).pop().split( '?' )[ 0 ] ) : '';
									return el(
										'div',
										{ style: { marginBottom: '16px' } },
										el( 'p', { style: { margin: '0 0 4px', fontWeight: 600 } }, __( 'PDF for the download (optional)', 'momentive' ) ),
										name ? el( 'p', { style: { margin: '0 0 8px', wordBreak: 'break-all' } }, name ) : null,
										el( Button, { variant: 'secondary', onClick: r.open }, name ? __( 'Replace PDF', 'momentive' ) : __( 'Choose a PDF', 'momentive' ) ),
										name ? el( Button, {
											variant: 'link',
											isDestructive: true,
											style: { marginLeft: '12px' },
											onClick: function () { set( { downloadId: 0, downloadUrl: '' } ); },
										}, __( 'Remove', 'momentive' ) ) : null,
										el( 'p', { style: { margin: '8px 0 0', color: '#757575', fontSize: '12px' } },
											__( 'Lightbox: the Download button gives this PDF. New tab: the button opens this PDF. Blank: the image is used.', 'momentive' ) )
									);
								},
							} )
						),
						el( TextControl, {
							label: __( 'Alt text', 'momentive' ),
							value: a.alt,
							onChange: function ( v ) { set( { alt: v } ); },
							help: __( 'A short description, e.g. "Gen Z member advantage infographic". Defaults to the media library alt text.', 'momentive' ),
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Text version (recommended)', 'momentive' ), initialOpen: false },
						el( TextareaControl, {
							label: __( 'Infographic text', 'momentive' ),
							value: a.textVersion,
							rows: 10,
							onChange: function ( v ) { set( { textVersion: v } ); },
							help: __( 'The infographic is an image, so its numbers are invisible to search engines and screen readers. Paste its text here; it appears under the preview as "Read the text version". Blank lines start a new paragraph.', 'momentive' ),
						} )
					)
				),
				el(
					'div',
					{ className: 'ig-trigger' },
					el( 'span', { className: 'ig-crop' }, el( 'img', { src: a.mediaUrl, alt: '' } ) ),
					el( 'span', { className: 'ig-button wp-element-button' }, a.buttonLabel || __( 'Download the Infographic', 'momentive' ) )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
