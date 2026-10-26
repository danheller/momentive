/**
 * Hides row-only Group block styles (e.g. "Sticky Bar") in the Styles panel
 * unless the selected Group is a Row.
 *
 * Block styles are registered per block type, not per variation, so core has no
 * way to scope them to Row. Instead we toggle body classes based on the selected
 * block, and editor CSS (below) hides the matching style buttons.
 *
 * A style that's already applied stays visible, so editors can still see and
 * remove it if the group is later switched from Row to Stack/Grid.
 */
( function () {
	const ROW_ONLY_STYLES = [ 'sticky-bar' ];
	const BODY_ROW = 'momentive-group-is-row';
	const STYLE_PREFIX = 'momentive-group-has-style-';

	const css = ROW_ONLY_STYLES.map(
		( s ) =>
			`body:not(.${ BODY_ROW }):not(.${ STYLE_PREFIX }${ s }) .block-editor-block-styles__item[aria-label="${ s }"]{display:none}`
	).join( '' );

	function isRow( block ) {
		const layout = block.attributes.layout || {};
		return layout.type === 'flex' && layout.orientation !== 'vertical';
	}

	function update() {
		const block = wp.data.select( 'core/block-editor' ).getSelectedBlock();
		const isGroup = block && block.name === 'core/group';
		document.body.classList.toggle( BODY_ROW, !! ( isGroup && isRow( block ) ) );

		const classes = ( isGroup && block.attributes.className ) || '';
		ROW_ONLY_STYLES.forEach( ( s ) => {
			document.body.classList.toggle(
				STYLE_PREFIX + s,
				classes.split( /\s+/ ).includes( 'is-style-' + s )
			);
		} );
	}

	wp.domReady( function () {
		// aria-label is the style *label*, not the slug, so resolve slug → label.
		const styles = wp.data.select( 'core/blocks' ).getBlockStyles( 'core/group' ) || [];
		let finalCss = css;
		ROW_ONLY_STYLES.forEach( ( slug ) => {
			const match = styles.find( ( s ) => s.name === slug );
			if ( match && match.label ) {
				finalCss = finalCss.replace(
					`[aria-label="${ slug }"]`,
					`[aria-label="${ match.label.replace( /"/g, '\\"' ) }"]`
				);
			}
		} );

		const el = document.createElement( 'style' );
		el.textContent = finalCss;
		document.head.appendChild( el );

		wp.data.subscribe( update );
		update();
	} );
} )();
