/**
 * Last Modified Date — block editor sidebar panel.
 *
 * The date is locked by default (saving does not change it). Click "Edit" to pick a
 * specific date/time (past dates included) or "Set to now"; the change applies to the
 * next save only, then the panel returns to its locked state.
 */
( function () {
	'use strict';

	const { registerPlugin }             = wp.plugins;
	const PluginDocumentSettingPanel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || wp.editPost.PluginDocumentSettingPanel;
	const { createElement: el, useState, useEffect, useRef, Fragment } = wp.element;
	const { DateTimePicker, Button, PanelRow } = wp.components;
	const { useSelect, useDispatch }     = wp.data;
	const { __ }                         = wp.i18n;

	function formatDate( value ) {
		if ( ! value ) return '—';
		return new Date( value ).toLocaleString( undefined, {
			year: 'numeric', month: 'short', day: 'numeric',
			hour: 'numeric', minute: '2-digit',
		} );
	}

	function LastModifiedPanel() {
		const { editPost } = useDispatch( 'core/editor' );

		const { postModified, isSaving, isNew } = useSelect( ( select ) => {
			const editor = select( 'core/editor' );
			const post   = editor.getCurrentPost();
			return {
				postModified: post.modified || '',
				isSaving:     editor.isSavingPost() && ! editor.isAutosavingPost(),
				isNew:        ! post.id,
			};
		} );

		// pending: null | { custom: string ('' = "now") }
		const [ pending, setPending ]   = useState( null );
		const [ editing, setEditing ]   = useState( false );
		const wasSaving                 = useRef( false );

		// Return to the locked state once a save finishes. Local state only: the server drops
		// the flags itself, and calling editPost() here would mark the post as changed again
		// right after saving (triggering the "changes may not be saved" browser warning).
		useEffect( () => {
			if ( wasSaving.current && ! isSaving ) {
				setPending( null );
				setEditing( false );
			}
			wasSaving.current = isSaving;
		}, [ isSaving ] );

		if ( isNew ) return null;

		function apply( custom ) {
			setPending( { custom } );
			editPost( { meta: { _momentive_update_modified: true, _momentive_custom_modified: custom } } );
		}

		function clear() {
			setPending( null );
			setEditing( false );
			editPost( { meta: { _momentive_update_modified: false, _momentive_custom_modified: '' } } );
		}

		return el(
			PluginDocumentSettingPanel,
			{
				name:      'momentive-last-modified',
				title:     __( 'Last Modified Date' ),
				className: 'momentive-last-modified-panel',
				icon:      'calendar-alt',
			},

			el( PanelRow, null,
				el( 'p', { style: { margin: 0, fontSize: '13px' } },
					el( 'strong', null, __( 'Current: ' ) ), formatDate( postModified ),
					el( 'br' ),
					el( 'span', { style: { color: '#757575' } },
						__( 'Locked — saving won\'t change it.' ) )
				)
			),

			pending && el( PanelRow, null,
				el( 'p', { style: { margin: 0, fontSize: '13px' } },
					el( 'strong', null, __( 'Will save as: ' ) ),
					pending.custom ? formatDate( pending.custom ) : __( 'the time of saving' )
				)
			),

			! editing && el( PanelRow, null,
				el( Button, { variant: 'secondary', onClick: () => {
					setEditing( true );
					if ( ! pending ) apply( postModified );
				} }, pending ? __( 'Change date' ) : __( 'Unlock & edit date' ) ),
				pending && el( Button, { variant: 'link', isDestructive: true, onClick: clear }, __( 'Cancel' ) )
			),

			editing && el( Fragment, null,
				el( DateTimePicker, {
					currentDate: ( pending && pending.custom ) || postModified || undefined,
					onChange:    ( value ) => apply( value || '' ),
					is12Hour:    true,
				} ),
				el( PanelRow, null,
					el( Button, { variant: 'secondary', onClick: () => { apply( '' ); setEditing( false ); } },
						__( 'Set to now' ) ),
					el( Button, { variant: 'primary', onClick: () => setEditing( false ) }, __( 'OK' ) ),
					el( Button, { variant: 'link', isDestructive: true, onClick: clear }, __( 'Cancel' ) )
				)
			)
		);
	}

	registerPlugin( 'momentive-last-modified', {
		render: LastModifiedPanel,
		icon:   'calendar-alt',
	} );
} )();
