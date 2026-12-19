/**
 * Dynamic Post Link Block — Editor JS
 * blocks/dynamic-post-link/editor.js
 *
 * Provides the block editor UI. The tagline and href are resolved server-side
 * at render time — the editor shows a placeholder with the configured label.
 *
 * Depends on: momentive-icon-picker (loaded first), plus wp-* handles.
 */

( function ( blocks, element, blockEditor, components, i18n ) {
	const { createElement: el, Fragment } = element;
	const { registerBlockType } = blocks;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { PanelBody, PanelRow, TextControl, SelectControl, ColorPicker, Dropdown, Button } = components;
	const { __ } = i18n;

	const availableIcons = window.momentiveIcons?.available || {};
	const svgData        = window.momentiveIcons?.svgData   || {};

	// Post-type options surfaced in the editor.
	const POST_TYPE_OPTIONS = [
		{ label: __( 'Blog Post',       'momentive' ), value: 'post'          },
		{ label: __( 'Case Study',      'momentive' ), value: 'case-study'    },
		{ label: __( 'Webinar',         'momentive' ), value: 'webinar'       },
		{ label: __( 'Whitepaper',      'momentive' ), value: 'whitepaper'    },
		{ label: __( 'Guide',           'momentive' ), value: 'guide'         },
		{ label: __( 'Infographic',     'momentive' ), value: 'infographic'   },
		{ label: __( 'Press Article',   'momentive' ), value: 'press-article' },
		{ label: __( 'Toolkit',         'momentive' ), value: 'toolkit'       },
		{ label: __( 'Video',           'momentive' ), value: 'video'         },
		{ label: __( 'Product Overview','momentive' ), value: 'product-overview'},
	];

	const WEBINAR_FILTER_OPTIONS = [
		{ label: __( 'Most recent (any)', 'momentive' ), value: ''         },
		{ label: __( 'Upcoming',          'momentive' ), value: 'upcoming' },
		{ label: __( 'On-demand',         'momentive' ), value: 'on-demand'},
	];

	const TOOLKIT_FILTER_OPTIONS = [
		{ label: __( 'Most recent (any)', 'momentive' ), value: ''             },
		{ label: __( 'Standard',          'momentive' ), value: 'standard'     },
		{ label: __( 'Buyer\'s Guide',    'momentive' ), value: 'buyers-guide' },
		{ label: __( 'Chaptered',         'momentive' ), value: 'chaptered'    },
	];

	function renderIconInline( slug ) {
		const data = svgData[ slug ];
		if ( ! data || ! data.inner ) return null;
		return el( 'svg', {
			viewBox: data.viewBox,
			'aria-hidden': 'true',
			focusable: 'false',
			dangerouslySetInnerHTML: { __html: data.inner },
		} );
	}

	registerBlockType( 'momentive/dynamic-post-link', {
		title:       __( 'Dynamic Post Link', 'momentive' ),
		icon:        'rss',
		category:    'momentive',
		description: __( 'Icon-link that auto-fills its tagline and URL from the most recent post of a chosen type.', 'momentive' ),

		attributes: {
			postType:    { type: 'string', default: 'post'  },
			filter:      { type: 'string', default: ''      },
			title:       { type: 'string', default: ''      },
			iconSlug:    { type: 'string', default: ''      },
			iconSize:    { type: 'string', default: 'large' },
			accentColor: { type: 'string', default: ''      },
		},

		edit( { attributes, setAttributes } ) {
			const blockProps = useBlockProps();
			const { postType, filter, title, iconSlug, iconSize, accentColor } = attributes;
			const IconPicker = window.momentive?.IconPicker;

			const accentStyle = accentColor ? { '--icon-link-accent': accentColor } : {};

			// Human-readable label for the canvas placeholder.
			const postTypeLabel = POST_TYPE_OPTIONS.find( o => o.value === postType )?.label || postType;

			return el( Fragment, null,

				// ----------------------------------------------------------------
				// Sidebar
				// ----------------------------------------------------------------
				el( InspectorControls, { key: 'inspector' },

					el( PanelBody, { title: __( 'Content source', 'momentive' ), initialOpen: true },
						el( SelectControl, {
							label:    __( 'Post type', 'momentive' ),
							value:    postType,
							options:  POST_TYPE_OPTIONS,
							onChange: ( value ) => setAttributes( { postType: value, filter: '' } ),
						} ),
						postType === 'webinar' && el( SelectControl, {
							label:    __( 'Webinar filter', 'momentive' ),
							help:     __( 'For "Upcoming," only webinars with a future date are included, sorted soonest first.', 'momentive' ),
							value:    filter,
							options:  WEBINAR_FILTER_OPTIONS,
							onChange: ( value ) => setAttributes( { filter: value } ),
						} ),
						postType === 'toolkit' && el( SelectControl, {
							label:    __( 'Toolkit type', 'momentive' ),
							help:     __( 'Filter by toolkit_type field. "Standard" = webinar/template bundles; "Buyer\'s Guide" = accordion buyer\'s guides; "Chaptered" = chaptered accordion toolkits.', 'momentive' ),
							value:    filter,
							options:  TOOLKIT_FILTER_OPTIONS,
							onChange: ( value ) => setAttributes( { filter: value } ),
						} ),
						el( TextControl, {
							label:    __( 'Label (bold title)', 'momentive' ),
							help:     __( 'Static text shown in bold above the dynamic post title — e.g. "Upcoming Webinar" or "Case Study."', 'momentive' ),
							value:    title,
							onChange: ( value ) => setAttributes( { title: value } ),
						} )
					),

					el( PanelBody, { title: __( 'Icon', 'momentive' ), initialOpen: true },
						IconPicker
							? el( IconPicker, {
								value:    iconSlug,
								onChange: ( value ) => setAttributes( { iconSlug: value } ),
								icons:    availableIcons,
							} )
							: el( 'p', {}, __( 'Icon picker unavailable.', 'momentive' ) ),
						el( SelectControl, {
							label:    __( 'Icon size', 'momentive' ),
							value:    iconSize,
							options:  [
								{ label: __( 'Extra Small (16px)', 'momentive' ), value: 'x-small' },
								{ label: __( 'Small (24px)', 'momentive' ), value: 'small' },
								{ label: __( 'Large (48px)', 'momentive' ), value: 'large' },
							],
							onChange: ( value ) => setAttributes( { iconSize: value } ),
						} )
					),

					el( PanelBody, { title: __( 'Accent color', 'momentive' ), initialOpen: false },
						el( 'p', {
							style: { fontSize: '12px', color: '#757575', marginBottom: '8px' },
						}, __( 'Controls the icon and title hover color. Leave blank to use the theme default.', 'momentive' ) ),
						el( PanelRow, {},
							el( Dropdown, {
								renderToggle: ( { isOpen, onToggle } ) =>
									el( Button, {
										onClick:          onToggle,
										'aria-expanded':  isOpen,
										variant:          'secondary',
										style: { display: 'flex', alignItems: 'center', gap: '8px' },
									},
										accentColor && el( 'span', {
											style: {
												display: 'inline-block', width: '16px', height: '16px',
												borderRadius: '50%', backgroundColor: accentColor,
												border: '1px solid #ddd',
											},
										} ),
										accentColor ? accentColor : __( 'Choose color…', 'momentive' )
									),
								renderContent: () =>
									el( 'div', { style: { padding: '8px' } },
										el( ColorPicker, {
											color:        accentColor,
											onChange:     ( value ) => setAttributes( { accentColor: value } ),
											enableAlpha:  false,
										} ),
										accentColor && el( Button, {
											variant:      'tertiary',
											isDestructive: true,
											onClick:      () => setAttributes( { accentColor: '' } ),
											style:        { marginTop: '8px', width: '100%' },
										}, __( 'Clear color', 'momentive' ) )
									),
							} )
						)
					)
				),

				// ----------------------------------------------------------------
				// Canvas preview — static placeholder (tagline resolved server-side)
				// ----------------------------------------------------------------
				el( 'div', {
					...blockProps,
					className: `momentive-icon-link-preview wp-block-momentive-dynamic-post-link${ blockProps.className ? ' ' + blockProps.className : '' }`,
					style: { ...blockProps.style, ...accentStyle },
				},
					el( 'span', {
						className: `icon-link icon-link--${ iconSize }`,
						style: { pointerEvents: 'none' },
					},
						iconSlug && el( 'span', { className: 'icon-link__icon', 'aria-hidden': 'true' },
							renderIconInline( iconSlug )
						),
						el( 'span', { className: 'icon-link__text' },
							el( 'span', { className: 'icon-link__title' },
								title || postTypeLabel
							),
							el( 'span', { className: 'icon-link__tagline', style: { fontStyle: 'italic' } },
								filter
									? `${ filter } ${ postTypeLabel } (live)`
									: `Latest ${ postTypeLabel } (live)`
							)
						)
					)
				)
			);
		},

		save() {
			return null;
		},
	} );

} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
