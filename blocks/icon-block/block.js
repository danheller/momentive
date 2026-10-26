/**
 * Icon Block — Editor JS
 * blocks/icon-block/block.js
 *
 * Depends on: momentive-icon-picker (loaded first), plus wp-* handles.
 *
 * Icon color is driven by CSS `color` (currentColor), not a fill variable.
 * Background and color options map to site CSS custom properties.
 */

( function ( blocks, element, blockEditor, components, i18n ) {
	const { createElement: el, Fragment } = element;
	const { registerBlockType } = blocks;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { PanelBody, SelectControl, Dropdown, Button, ColorPicker, ColorIndicator, BaseControl } = components;
	const { __ } = i18n;

	// Populated via wp_localize_script( 'momentive-icon-picker', 'momentiveIcons', … )
	const availableIcons = window.momentiveIcons?.available || {};

	// -------------------------------------------------------------------------
	// Color options — map to CSS custom properties via is-color-* classes.
	// Each value becomes a BEM modifier: .svg-icon.is-color-accent, etc.
	// The stylesheet is responsible for setting `color` on each modifier.
	// -------------------------------------------------------------------------

	const COLOR_OPTIONS = [
		{ label: __( 'Accent',           'momentive' ), value: 'accent'    },
		{ label: __( 'Secondary (orange)', 'momentive' ), value: 'secondary' },
		{ label: __( 'Dark navy',        'momentive' ), value: 'dark'      },
		{ label: __( 'White',            'momentive' ), value: 'white'     },
		{ label: __( 'Midtone (grey)',   'momentive' ), value: 'midtone'   },
	];

	const BACKGROUND_OPTIONS = [
		{ label: __( 'None',             'momentive' ), value: 'none'      },
		{ label: __( 'Light blue',       'momentive' ), value: 'light'     },
		{ label: __( 'Extra light blue', 'momentive' ), value: 'extralight'},
		{ label: __( 'White',            'momentive' ), value: 'white'     },
		{ label: __( 'Accent',           'momentive' ), value: 'accent'    },
		{ label: __( 'Dark navy',        'momentive' ), value: 'dark'      },
	];

	const SHAPE_OPTIONS = [
		{ label: __( 'None',          'momentive' ), value: 'none'          },
		{ label: __( 'Circle',        'momentive' ), value: 'circle'        },
		{ label: __( 'Square',        'momentive' ), value: 'square'        },
		{ label: __( 'Squircle',      'momentive' ), value: 'squircle'      },
	];

	// Eyedropper glyph (Material "colorize") for the custom accent button.
	const eyedropperIcon = el( 'svg', { width: 24, height: 24, viewBox: '0 0 24 24', 'aria-hidden': 'true', focusable: 'false' },
		el( 'path', { d: 'M20.71 5.63l-2.34-2.34a1 1 0 0 0-1.41 0l-3.12 3.12-1.93-1.91-1.41 1.41 1.42 1.42L3 16.25V21h4.75l8.92-8.92 1.42 1.42 1.41-1.41-1.92-1.92 3.12-3.12a1 1 0 0 0 .01-1.42zM6.92 19L5 17.08l8.06-8.06 1.92 1.92L6.92 19z' } )
	);

	// Accent override control: shown only when Icon color = Accent.
	// Empty value = inherit the site/page accent (no inline style written).
	function AccentOverride( { value, onChange } ) {
		return el( BaseControl, { label: __( 'Custom accent color', 'momentive' ), className: 'momentive-icon-accent-override' },
			el( Dropdown, {
				popoverProps: { placement: 'left-start' },
				renderToggle: ( { isOpen, onToggle } ) => el( 'div', { style: { display: 'flex', alignItems: 'center', gap: '8px' } },
					el( Button, {
						variant: 'secondary',
						icon: eyedropperIcon,
						label: __( 'Choose custom accent color', 'momentive' ),
						onClick: onToggle,
						'aria-expanded': isOpen,
					} ),
					value ? el( ColorIndicator, { colorValue: value } ) : null,
					value ? el( Button, { variant: 'link', isDestructive: true, onClick: () => onChange( '' ) }, __( 'Reset', 'momentive' ) ) : null
				),
				renderContent: () => el( 'div', { style: { padding: '12px' } },
					el( ColorPicker, {
						color: value || undefined,
						enableAlpha: false,
						copyFormat: 'hex',
						onChange: ( c ) => onChange( c ),
					} )
				),
			} )
		);
	}

	// -------------------------------------------------------------------------
	// Block registration
	// -------------------------------------------------------------------------

	registerBlockType( 'momentive/icon-block', {
		title: __( 'Icon', 'momentive' ),
		icon: 'admin-customizer',
		category: 'common',

		attributes: {
			iconId:          { type: 'string', default: ''          },
			shape:           { type: 'string', default: 'none'      },
			backgroundColor: { type: 'string', default: 'none'      },
			iconColor:       { type: 'string', default: 'secondary' },
			accentColor:     { type: 'string', default: ''          },
		},

		edit( { attributes, setAttributes } ) {
			const blockProps = useBlockProps();
			const IconPicker = window.momentive?.IconPicker;
			const { iconId, shape, backgroundColor, iconColor, accentColor } = attributes;
			const accentStyle = iconColor === 'accent' && /^#[0-9a-f]{3,8}$/i.test( accentColor || '' )
				? { '--accent-color': accentColor }
				: undefined;
			const iconLabel = availableIcons[ iconId ] || __( '(none selected)', 'momentive' );

			// Build class string for the preview span
			const iconClasses = [
				'svg-icon',
				shape     !== 'none' ? `shape-${ shape }`            : '',
				backgroundColor !== 'none' ? `bg-${ backgroundColor }` : '',
				`is-color-${ iconColor }`,
			].filter( Boolean ).join( ' ' );

			return el(
				Fragment,
				null,
				el( InspectorControls, { key: 'inspector' },
					el( PanelBody, { title: __( 'Icon Settings', 'momentive' ), initialOpen: true },
						IconPicker
							? el( IconPicker, {
								value: iconId,
								onChange: ( value ) => setAttributes( { iconId: value } ),
								icons: availableIcons,
							} )
							: el( 'p', {}, __( 'Icon picker unavailable.', 'momentive' ) ),

						el( SelectControl, {
							label:    __( 'Shape', 'momentive' ),
							value:    shape,
							options:  SHAPE_OPTIONS,
							onChange: ( value ) => setAttributes( { shape: value } ),
						} ),

						el( SelectControl, {
							label:    __( 'Background', 'momentive' ),
							value:    backgroundColor,
							options:  BACKGROUND_OPTIONS,
							onChange: ( value ) => setAttributes( { backgroundColor: value } ),
						} ),

						el( SelectControl, {
							label:    __( 'Icon color', 'momentive' ),
							value:    iconColor,
							options:  COLOR_OPTIONS,
							onChange: ( value ) => setAttributes( { iconColor: value } ),
						} ),

						iconColor === 'accent'
							? el( AccentOverride, {
								value:    accentColor,
								onChange: ( value ) => setAttributes( { accentColor: value } ),
							} )
							: null
					)
				),

				el( 'div', { ...blockProps, className: `momentive-icon-block-preview ${ blockProps.className || '' }`.trim() },
					el( 'span', { className: iconClasses, style: accentStyle },
						el( 'svg', { 'aria-hidden': 'true', focusable: 'false' },
							el( 'use', { href: `#icon-${ iconId }` } )
						)
					),
					el( 'div', { className: 'icon-label' },
						__( 'Icon: ', 'momentive' ) + iconLabel
					)
				),
			)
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
