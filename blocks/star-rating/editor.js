/**
 * Star Rating — editor script (no build step)
 * blocks/star-rating/editor.js
 *
 * Mirrors the markup render.php outputs so the canvas matches the front end.
 * save() returns null; the PHP render callback is the source of truth.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	const el = element.createElement;
	const { registerBlockType } = blocks;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { PanelBody, RangeControl } = components;
	const { __, sprintf } = i18n;

	function clamp( n, lo, hi ) {
		return Math.max( lo, Math.min( hi, n ) );
	}

	registerBlockType( 'momentive/star-rating', {
		edit: function ( { attributes, setAttributes } ) {
			const max = clamp( parseInt( attributes.max, 10 ) || 5, 1, 10 );
			const rating = clamp( parseFloat( attributes.rating ) || 0, 0, max );
			const text = String( parseFloat( rating.toFixed( 2 ) ) );

			const blockProps = useBlockProps( {
				role: 'img',
				'aria-label': sprintf( __( 'Rated %1$s out of %2$d', 'momentive' ), text, max ),
				style: { '--rating': text, '--max': max },
			} );

			return el(
				element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Rating', 'momentive' ), initialOpen: true },
						el( RangeControl, {
							label: __( 'Rating', 'momentive' ),
							value: rating,
							min: 0,
							max: max,
							step: 0.1,
							withInputField: true,
							onChange: ( v ) =>
								setAttributes( { rating: clamp( parseFloat( v ) || 0, 0, max ) } ),
						} ),
						el( RangeControl, {
							label: __( 'Number of stars', 'momentive' ),
							value: max,
							min: 1,
							max: 10,
							step: 1,
							onChange: ( v ) => {
								const m = clamp( parseInt( v, 10 ) || 5, 1, 10 );
								setAttributes( { max: m, rating: Math.min( rating, m ) } );
							},
						} )
					)
				),
				el(
					'div',
					blockProps,
					el(
						'span',
						{ className: 'star-rating__track', 'aria-hidden': 'true' },
						el( 'span', { className: 'star-rating__fill' } )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
