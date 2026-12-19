/**
 * Layered Graphic — editor UI for all three blocks:
 *   momentive/layered-graphic  (photo + inset + parallax; InnerBlocks = overlays)
 *   momentive/graphic-overlay  (position, size, depth, entrance; InnerBlocks = any blocks)
 *   momentive/graphic-meter    (bar / gauge / bars; ServerSideRender preview)
 *
 * No build step: plain wp.* globals. All three are dynamic (PHP render), and
 * save() only serialises InnerBlocks, so there is no saved markup to validate.
 */
( function ( blocks, element, blockEditor, components, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var InnerBlocks = blockEditor.InnerBlocks;
	var useInnerBlocksProps = blockEditor.useInnerBlocksProps;
	var Fragment = element.Fragment;
	var InspectorControls = blockEditor.InspectorControls;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var MediaPlaceholder = blockEditor.MediaPlaceholder;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;
	var ToggleControl = components.ToggleControl;
	var RangeControl = components.RangeControl;
	var TextControl = components.TextControl;
	var Button = components.Button;

	function saveInner() {
		return el( InnerBlocks.Content );
	}

	/* ------------------------------------------------------------------ */
	/* momentive/layered-graphic                                          */
	/* ------------------------------------------------------------------ */
	blocks.registerBlockType( 'momentive/layered-graphic', {
		edit: function EditLayeredGraphic( props ) {
			var a = props.attributes;
			var set = props.setAttributes;

			var insetPct = a.inset === 'none' ? 0 : 16;
			var plain = !! a.plain && ! a.mediaUrl;
			if ( plain ) { insetPct = 0; }
			var ratio = a.mediaWidth && a.mediaHeight ? a.mediaWidth / a.mediaHeight : 1.2;
			if ( plain ) { ratio = a.aspect || 1.2; }
			ratio = ratio / ( 1 - insetPct / 100 );

			var blockProps = useBlockProps( {
				className: 'layered-graphic layered-graphic--editor' + ( a.inset !== 'none' && ! plain ? ' has-inset-' + a.inset : '' ) + ( plain ? ' is-plain' : '' ) + ( a.photoParallax === false ? ' no-photo-drift' : '' ),
				style: { '--lg-inset': insetPct + '%', '--lg-aspect': ratio.toFixed( 4 ) },
				'data-parallax': '0',
			} );

			function onSelect( media ) {
				if ( ! media || ! media.url ) {
					return;
				}
				var size = media.sizes && media.sizes.large ? media.sizes.large : media;
				set( {
					mediaId: media.id || 0,
					mediaUrl: size.url,
					mediaAlt: media.alt || '',
					mediaWidth: media.width || size.width || 0,
					mediaHeight: media.height || size.height || 0,
				} );
			}

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Photo', 'momentive' ), initialOpen: true },
					el(
						MediaUploadCheck,
						null,
						el( MediaUpload, {
							onSelect: onSelect,
							allowedTypes: [ 'image' ],
							value: a.mediaId,
							render: function ( obj ) {
								return el(
									Button,
									{ variant: 'secondary', onClick: obj.open },
									a.mediaUrl ? __( 'Replace image', 'momentive' ) : __( 'Choose image', 'momentive' )
								);
							},
						} )
					),
					! a.mediaUrl && el( ToggleControl, {
						label: __( 'No photo (coloured frame only)', 'momentive' ),
						checked: !! a.plain,
						onChange: function ( v ) { set( { plain: v } ); },
						help: __( 'For dashboard-style graphics built entirely from overlays. Set the frame colour in the Color panel.', 'momentive' ),
					} ),
					plain && el( RangeControl, {
						label: __( 'Aspect ratio (width ÷ height)', 'momentive' ),
						value: a.aspect || 1.2,
						min: 0.5,
						max: 3,
						step: 0.05,
						onChange: function ( v ) { set( { aspect: v || 1.2 } ); },
					} ),
					a.mediaUrl && el( TextControl, {
						label: __( 'Alt text', 'momentive' ),
						value: a.mediaAlt,
						onChange: function ( v ) { set( { mediaAlt: v } ); },
						help: __( 'Describe the photo. Overlays are decorative by default.', 'momentive' ),
					} ),
					el( SelectControl, {
						label: __( 'Inset photo', 'momentive' ),
						value: a.inset,
						options: [
							{ label: __( 'None (photo fills the graphic)', 'momentive' ), value: 'none' },
							{ label: __( 'Leave room on the right', 'momentive' ), value: 'right' },
							{ label: __( 'Leave room on the left', 'momentive' ), value: 'left' },
						],
						onChange: function ( v ) { set( { inset: v } ); },
						help: __( 'Pulls the photo away from one edge so a large overlay can hang off it without covering the subject.', 'momentive' ),
					} )
				),
				el(
					PanelBody,
					{ title: __( 'Motion', 'momentive' ), initialOpen: false },
					el( ToggleControl, {
						label: __( 'Scroll parallax', 'momentive' ),
						checked: !! a.parallax,
						onChange: function ( v ) { set( { parallax: v } ); },
						help: __( 'Photo and overlays drift at different speeds as the graphic scrolls. Always off for visitors who prefer reduced motion.', 'momentive' ),
					} ),
					a.parallax && el( ToggleControl, {
						label: __( 'Drift the image inside its frame', 'momentive' ),
						checked: a.photoParallax !== false,
						onChange: function ( v ) { set( { photoParallax: v } ); },
						help: __( 'Zooms the image about 8% so it can slide without showing an edge, which crops its sides. Good for photos; turn off for screenshots and device screens so nothing is cut off.', 'momentive' ),
					} )
				)
			);

			var photo = a.mediaUrl
				? el( 'figure', { className: 'lg-photo' }, el( 'img', { src: a.mediaUrl, alt: a.mediaAlt } ) )
				: null;

			if ( ! a.mediaUrl && ! plain ) {
				return el(
					'div',
					blockProps,
					inspector,
					el( 'div', { className: 'lg-stage' },
						el( 'div', { className: 'lg-editor-placeholder', style: { position: 'absolute', inset: 0 } },
							el( MediaPlaceholder, {
								icon: 'format-image',
								labels: { title: __( 'Layered Graphic', 'momentive' ), instructions: __( 'Choose the base photo or screenshot. Add overlays after.', 'momentive' ) },
								onSelect: onSelect,
								accept: 'image/*',
								allowedTypes: [ 'image' ],
							}, el( Button, { variant: 'tertiary', onClick: function () { set( { plain: true } ); } }, __( 'Start without a photo', 'momentive' ) ) )
						)
					)
				);
			}

			// useInnerBlocksProps puts the block list directly on this element
			// (no wrapper divs), so the editor DOM matches the front end: the
			// photo figure and each overlay are direct children of the graphic.
			var innerProps = useInnerBlocksProps( { className: 'lg-stage' }, {
				allowedBlocks: [ 'momentive/graphic-overlay', 'momentive/graphic-pill' ],
				renderAppender: InnerBlocks.ButtonBlockAppender,
			} );

			return el(
				Fragment,
				null,
				inspector,
				el( 'div', blockProps,
					el( 'div', Object.assign( {}, innerProps, { children: el( Fragment, null, photo, innerProps.children ) } ) )
				)
			);
		},
		save: saveInner,
	} );

	/* ------------------------------------------------------------------ */
	/* Shared position / motion / accessibility inspector panels          */
	/* (used by graphic-overlay and graphic-pill)                         */
	/* ------------------------------------------------------------------ */
	function positionPanels( a, set, opts ) {
		function range( label, key, min, max, step, help ) {
			return el( RangeControl, {
				label: label,
				value: a[ key ],
				min: min,
				max: max,
				step: step || 1,
				help: help,
				onChange: function ( v ) {
					var o = {};
					o[ key ] = v === undefined ? 0 : v;
					set( o );
				},
			} );
		}
		function select( label, key, options, help ) {
			return el( SelectControl, {
				label: label,
				value: a[ key ],
				options: options,
				help: help,
				onChange: function ( v ) {
					var o = {};
					o[ key ] = v;
					set( o );
				},
			} );
		}

		var position = [
			opts.variantControl ? select( __( 'Style', 'momentive' ), 'variant', [
				{ label: __( 'Card', 'momentive' ), value: 'card' },
				{ label: __( 'Pill (icon or avatar + one line)', 'momentive' ), value: 'pill' },
				{ label: __( 'Photo (no frame; the image fills the overlay)', 'momentive' ), value: 'photo' },
			] ) : null,
			select( __( 'Anchor to', 'momentive' ) + ' (' + __( 'horizontal', 'momentive' ) + ')', 'anchorX', [
				{ label: __( 'Left edge', 'momentive' ), value: 'left' },
				{ label: __( 'Right edge', 'momentive' ), value: 'right' },
			] ),
			select( __( 'Anchor to', 'momentive' ) + ' (' + __( 'vertical', 'momentive' ) + ')', 'anchorY', [
				{ label: __( 'Top edge', 'momentive' ), value: 'top' },
				{ label: __( 'Bottom edge', 'momentive' ), value: 'bottom' },
			] ),
			range( __( 'Horizontal offset (%)', 'momentive' ), 'offsetX', -40, 60, 1, __( 'Negative values hang the overlay outside the graphic.', 'momentive' ) ),
			range( __( 'Vertical offset (%)', 'momentive' ), 'offsetY', -40, 60, 1 ),
			opts.widthControl ? range( __( 'Width (% of graphic)', 'momentive' ), 'width', 0, 100, 0.5, __( '0 sizes the overlay to its content (good for pills).', 'momentive' ) ) : null,
		];

		return [
			el( PanelBody, { key: 'pos', title: __( 'Position & size', 'momentive' ), initialOpen: true }, position ),
			el(
				PanelBody,
				{ key: 'motion', title: __( 'Motion', 'momentive' ), initialOpen: false },
				select( __( 'Entrance', 'momentive' ), 'enter', [
					{ label: __( 'None', 'momentive' ), value: 'none' },
					{ label: __( 'Fade up', 'momentive' ), value: 'fade-up' },
					{ label: __( 'Slide in from left', 'momentive' ), value: 'fade-left' },
					{ label: __( 'Slide in from right', 'momentive' ), value: 'fade-right' },
				] ),
				range( __( 'Entrance delay (ms)', 'momentive' ), 'delay', 0, 3000, 100 ),
				range( __( 'Parallax depth', 'momentive' ), 'depth', -100, 100, 5, __( 'How far it drifts, in px, relative to the photo. Larger = moves more; negative = opposite direction.', 'momentive' ) )
			),
			el(
				PanelBody,
				{ key: 'a11y', title: __( 'Accessibility', 'momentive' ), initialOpen: false },
				el( ToggleControl, {
					label: __( 'Decorative (hide from screen readers)', 'momentive' ),
					checked: !! a.decorative,
					onChange: function ( v ) { set( { decorative: v } ); },
					help: __( 'Leave on for illustrative sample data and fake buttons. Turn off if this carries real information or a link.', 'momentive' ),
				} )
			),
		];
	}

	/* ------------------------------------------------------------------ */
	/* momentive/graphic-overlay                                          */
	/* ------------------------------------------------------------------ */
	blocks.registerBlockType( 'momentive/graphic-overlay', {
		edit: function EditGraphicOverlay( props ) {
			var a = props.attributes;
			var set = props.setAttributes;

			var classes = [
				'lg-overlay',
				'lg-overlay--' + a.variant,
				'is-x-' + a.anchorX,
				'is-y-' + a.anchorY,
			];
			if ( a.width > 0 ) {
				classes.push( 'has-width' );
			}

			var blockProps = useBlockProps( {
				className: classes.join( ' ' ),
				style: {
					'--lg-x': a.offsetX,
					'--lg-y': a.offsetY,
					'--lg-w': a.width,
					'--lg-depth': a.depth,
					translate: 'none', // the editor doesn't run the parallax
				},
			} );

			var innerProps = useInnerBlocksProps( blockProps, {} );

			return el(
				Fragment,
				null,
				el( InspectorControls, null, positionPanels( a, set, { variantControl: true, widthControl: true } ) ),
				el( 'div', innerProps )
			);
		},
		save: saveInner,
	} );

	// Starting points in the inserter. Each variation carries its own inner
	// blocks, so an overlay never opens with content that doesn't fit its style.
	blocks.registerBlockVariation( 'momentive/graphic-overlay', [
		{
			name: 'stat-card',
			title: __( 'Overlay: stat card', 'momentive' ),
			description: __( 'A white card with a big number and a label.', 'momentive' ),
			icon: 'align-pull-right',
			isDefault: true,
			scope: [ 'inserter' ],
			attributes: { variant: 'card' },
			isActive: [ 'variant' ],
			innerBlocks: [
				[ 'core/paragraph', { className: 'is-style-graphic-stat', content: '$106,464.90' } ],
				[ 'core/paragraph', { className: 'is-style-graphic-label', content: 'Total Raised' } ],
			],
		},
		{
			name: 'photo',
			title: __( 'Overlay: photo', 'momentive' ),
			description: __( 'A photo with no frame or padding that floats over the graphic.', 'momentive' ),
			icon: 'format-image',
			scope: [ 'inserter' ],
			attributes: {
				variant: 'photo',
				width: 24,
				anchorX: 'right',
				anchorY: 'top',
				offsetX: -1,
				offsetY: -4,
				depth: -55,
			},
			isActive: [ 'variant' ],
			innerBlocks: [
				[ 'core/image', { sizeSlug: 'large', linkDestination: 'none' } ],
			],
		},
	] );

	/* ------------------------------------------------------------------ */
	/* momentive/graphic-pill                                             */
	/* ------------------------------------------------------------------ */
	var iconSvgData = ( window.momentiveIcons && window.momentiveIcons.svgData ) || {};

	function pillIcon( slug ) {
		var d = iconSvgData[ slug ];
		if ( ! d || ! d.inner ) {
			return null;
		}
		return el( 'span', { className: 'lg-pill__icon' }, el( 'svg', {
			viewBox: d.viewBox,
			'aria-hidden': 'true',
			focusable: 'false',
			dangerouslySetInnerHTML: { __html: d.inner },
		} ) );
	}

	blocks.registerBlockType( 'momentive/graphic-pill', {
		edit: function EditGraphicPill( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var IconPicker = window.momentive && window.momentive.IconPicker;
			var available = ( window.momentiveIcons && window.momentiveIcons.available ) || {};

			var blockProps = useBlockProps( {
				className: [
					'lg-overlay lg-overlay--pill lg-pill',
					'lg-pill--' + a.look,
					'is-x-' + a.anchorX,
					'is-y-' + a.anchorY,
				].join( ' ' ),
				style: {
					'--lg-x': a.offsetX,
					'--lg-y': a.offsetY,
					'--lg-depth': a.depth,
					translate: 'none',
				},
			} );

			var contentPanel = el(
				PanelBody,
				{ key: 'content', title: __( 'Pill', 'momentive' ), initialOpen: true },
				IconPicker
					? el( IconPicker, {
						value: a.icon || '',
						onChange: function ( v ) { set( { icon: v } ); },
						icons: available,
					} )
					: el( 'p', null, __( 'Icon picker unavailable.', 'momentive' ) ),
				el( TextControl, {
					label: __( 'Text', 'momentive' ),
					value: a.text,
					onChange: function ( v ) { set( { text: v } ); },
				} ),
				el( SelectControl, {
					label: __( 'Look', 'momentive' ),
					value: a.look,
					options: [
						{ label: __( 'Large, accent color, plain icon', 'momentive' ), value: 'accent' },
						{ label: __( 'Dark text, icon on a tinted tile', 'momentive' ), value: 'chip' },
					],
					onChange: function ( v ) { set( { look: v } ); },
				} )
			);

			return el(
				'div',
				blockProps,
				el( InspectorControls, null, [ contentPanel ].concat( positionPanels( a, set, { variantControl: false, widthControl: false } ) ) ),
				pillIcon( a.icon ),
				el( 'span', { className: 'lg-pill__text' }, a.text || __( 'Label', 'momentive' ) )
			);
		},
		save: function () {
			return null;
		},
	} );

	/* ------------------------------------------------------------------ */
	/* momentive/graphic-meter                                            */
	/* ------------------------------------------------------------------ */
	blocks.registerBlockType( 'momentive/graphic-meter', {
		edit: function EditGraphicMeter( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps();

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Meter', 'momentive' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Type', 'momentive' ),
							value: a.variant,
							options: [
								{ label: __( 'Progress bar', 'momentive' ), value: 'bar' },
								{ label: __( 'Gauge', 'momentive' ), value: 'gauge' },
								{ label: __( 'Donut', 'momentive' ), value: 'donut' },
								{ label: __( 'Bar chart', 'momentive' ), value: 'bars' },
							],
							onChange: function ( v ) { set( { variant: v } ); },
						} ),
						a.variant === 'donut'
							? el( TextControl, {
								label: __( 'Segments (%, comma-separated)', 'momentive' ),
								help: __( 'e.g. 50, 17, 17, 16 draws four shades, darkest first, clockwise from the top, with no label. Leave empty for a single ring filled to the value below.', 'momentive' ),
								value: a.segments,
								onChange: function ( v ) { set( { segments: v } ); },
							} )
							: null,
						a.variant === 'bars'
							? el( RangeControl, {
								label: __( 'Dashed reference line (% of height, 0 = none)', 'momentive' ),
								value: a.line || 0,
								min: 0,
								max: 100,
								onChange: function ( v ) { set( { line: v === undefined ? 0 : v } ); },
							} )
							: null,
						a.variant === 'bars'
							? el( TextControl, {
								label: __( 'Bar heights (0–100, comma-separated; use 70/40 for a two-tone stacked bar)', 'momentive' ),
								value: a.values,
								onChange: function ( v ) { set( { values: v } ); },
							} )
							: el( RangeControl, {
								label: __( 'Value (%)', 'momentive' ),
								value: a.value,
								min: 0,
								max: 100,
								onChange: function ( v ) { set( { value: v === undefined ? 0 : v } ); },
							} )
					)
				),
				el( serverSideRender, { block: 'momentive/graphic-meter', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n,
	window.wp.serverSideRender
);
