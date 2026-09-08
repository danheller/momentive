( function ( blocks, blockEditor, element ) {
	'use strict';

	var el         = element.createElement;
	var useBlockProps = blockEditor.useBlockProps;

	blocks.registerBlockType( 'momentive/award-recipient-list', {
		edit: function () {
			var blockProps = useBlockProps( {
				className: 'momentive-block-placeholder',
			} );
			return el(
				'div',
				blockProps,
				el( 'strong', null, 'Award Recipient List' ),
				el( 'p', null, 'Renders all Award Recipient posts as a filterable grid (category + year). Front-end only — save the page to preview.' )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.element );
