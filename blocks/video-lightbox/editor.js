/**
 * Video Lightbox Card — editor UI for momentive/video-lightbox.
 *
 * No build step: plain wp.* globals. Dynamic block (PHP render); save() only
 * serialises InnerBlocks, so there is no stored markup to fall out of sync.
 * The canvas shows the YouTube thumbnail and the card's own blocks; the
 * lightbox itself is front end only.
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
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var Button = components.Button;

	function youtubeId( url ) {
		var m = /(?:youtu\.be\/|[?&]v=|\/embed\/|\/shorts\/)([A-Za-z0-9_-]{11})/.exec( url || '' );
		return m ? m[ 1 ] : '';
	}

	blocks.registerBlockType( 'momentive/video-lightbox', {
		edit: function EditVideoLightbox( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var id = youtubeId( a.videoUrl );
			var blockProps = useBlockProps( { className: 'vl-card' } );
			var inner = useInnerBlocksProps(
				{ className: 'vl-body' },
				{
					template: [
						[ 'core/paragraph', { className: 'is-style-eyebrow', placeholder: __( 'Eyebrow (e.g. Product feature)', 'momentive' ) } ],
						[ 'core/heading', { level: 3, placeholder: __( 'Video title', 'momentive' ) } ],
						[ 'core/paragraph', { placeholder: __( 'Short description', 'momentive' ) } ],
					],
				}
			);

			var thumbSrc = a.posterUrl || ( id ? 'https://i.ytimg.com/vi/' + id + '/hqdefault.jpg' : '' );

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Video', 'momentive' ), initialOpen: true },
						el( TextControl, {
							label: __( 'YouTube URL', 'momentive' ),
							value: a.videoUrl,
							onChange: function ( v ) { set( { videoUrl: v } ); },
							help: id
								? __( 'Video found. It opens in a lightbox on the front end.', 'momentive' )
								: __( 'Paste a youtube.com/watch, youtu.be or /embed/ link.', 'momentive' ),
						} ),
						el(
							MediaUploadCheck,
							null,
							el( MediaUpload, {
								onSelect: function ( m ) { set( { posterId: m.id, posterUrl: m.url } ); },
								allowedTypes: [ 'image' ],
								value: a.posterId,
								render: function ( r ) {
									return el(
										'div',
										null,
										el( Button, { variant: 'secondary', onClick: r.open }, a.posterId || a.posterUrl ? __( 'Replace custom thumbnail', 'momentive' ) : __( 'Use a custom thumbnail', 'momentive' ) ),
										( a.posterId || a.posterUrl ) ? el( Button, {
											variant: 'link',
											isDestructive: true,
											style: { marginLeft: '12px' },
											onClick: function () { set( { posterId: 0, posterUrl: '' } ); },
										}, __( 'Remove', 'momentive' ) ) : null
									);
								},
							} )
						)
					),
					el(
						PanelBody,
						{ title: __( 'Search data (optional)', 'momentive' ), initialOpen: false },
						el( TextControl, {
							label: __( 'Upload date', 'momentive' ),
							value: a.uploadDate,
							placeholder: 'YYYY-MM-DD',
							onChange: function ( v ) { set( { uploadDate: v } ); },
							help: __( 'When set, the card also outputs VideoObject structured data (needs a heading inside the card).', 'momentive' ),
						} ),
						el( TextControl, {
							label: __( 'Duration', 'momentive' ),
							value: a.duration,
							placeholder: 'PT1M30S',
							onChange: function ( v ) { set( { duration: v } ); },
							help: __( 'ISO 8601, e.g. PT1M30S for 1 minute 30 seconds.', 'momentive' ),
						} )
					)
				),
				thumbSrc
					? el(
						'div',
						{ className: 'vl-editor-thumb' },
						el( 'img', { src: thumbSrc, alt: '' } ),
						el( 'span', { className: 'vl-play', 'aria-hidden': 'true' },
							el( 'svg', { viewBox: '0 0 24 24' }, el( 'path', { d: 'M8 5.14v13.72a1 1 0 0 0 1.52.85l10.99-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14z' } ) )
						)
					)
					: el( 'div', { className: 'vl-editor-placeholder' }, __( 'Add a YouTube URL in the block settings sidebar.', 'momentive' ) ),
				el( 'div', inner )
			);
		},
		save: function () {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
