/**
 * Last Modified Date — block editor sidebar panel.
 *
 * Default: locked (modified date does NOT update on save).
 * Toggle "Update on this save" to update it — either to the current time or
 * a specific date you choose. The toggle resets automatically after each save.
 */
( function () {
	'use strict';

	const { registerPlugin }             = wp.plugins;
	const { PluginDocumentSettingPanel } = wp.editPost;
	const { createElement: el, useState, useEffect, Fragment } = wp.element;
	const { ToggleControl, DateTimePicker, Button, PanelRow }  = wp.components;
	const { useSelect, useDispatch }     = wp.data;
	const { __ }                         = wp.i18n;

	/** Format an ISO date string for display in the panel. */
	function formatDate( iso ) {
		if ( ! iso ) return '—';
		const d = new Date( iso );
		return d.toLocaleString( undefined, {
			year:   'numeric',
			month:  'short',
			day:    'numeric',
			hour:   '2-digit',
			minute: '2-digit',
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

		// Local UI state — all reset after each save.
		const [ willUpdate,     setWillUpdate     ] = useState( false );
		const [ showDatePicker, setShowDatePicker ] = useState( false );
		const [ customDate,     setCustomDate     ] = useState( null  );

		/**
		 * After a save completes, reset all local state and clear the meta
		 * flags in the editor's store.  The server also deletes them, so this
		 * keeps the client in sync.
		 */
		useEffect( () => {
			if ( ! isSaving ) {
				setWillUpdate( false );
				setShowDatePicker( false );
				setCustomDate( null );
				editPost( {
					meta: {
						_momentive_update_modified: false,
						_momentive_custom_modified: '',
					},
				} );
			}
		}, [ isSaving ] );

		// Don't show panel on a brand-new unsaved post.
		if ( isNew ) return null;

		// ---- event handlers ----

		function handleToggle( checked ) {
			setWillUpdate( checked );
			if ( ! checked ) {
				setShowDatePicker( false );
				setCustomDate( null );
			}
			editPost( {
				meta: {
					_momentive_update_modified: checked,
					_momentive_custom_modified: '',
				},
			} );
		}

		function handleShowPicker() {
			const now = new Date().toISOString();
			setShowDatePicker( true );
			setCustomDate( now );
			editPost( { meta: { _momentive_custom_modified: now } } );
		}

		function handleDateChange( newDate ) {
			setCustomDate( newDate || null );
			editPost( { meta: { _momentive_custom_modified: newDate || '' } } );
		}

		function handleCancelPicker() {
			setShowDatePicker( false );
			setCustomDate( null );
			editPost( { meta: { _momentive_custom_modified: '' } } );
		}

		// ---- render ----

		return el(
			PluginDocumentSettingPanel,
			{
				name:      'momentive-last-modified',
				title:     __( 'Last Modified Date' ),
				className: 'momentive-last-modified-panel',
				icon:      'calendar-alt',
			},

			// Current stored modified date
			el( PanelRow, null,
				el( 'p', { style: { margin: 0, fontSize: '13px' } },
					el( 'strong', null, __( 'Current: ' ) ),
					formatDate( postModified )
				)
			),

			// Toggle: update on this save?
			el( PanelRow, null,
				el( ToggleControl, {
					label:    __( 'Update on this save' ),
					help:     willUpdate
						? __( 'Modified date will be updated when you save.' )
						: __( 'Modified date is locked — won\'t change on save.' ),
					checked:  willUpdate,
					onChange: handleToggle,
				} )
			),

			// When update is ON and no picker shown: show "will set to X" + change link
			willUpdate && ! showDatePicker && el( PanelRow, null,
				el( 'div', { style: { fontSize: '13px', display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap' } },
					el( 'span', null,
						__( 'Will set to: ' ),
						el( 'strong', null, customDate ? formatDate( customDate ) : __( 'now' ) )
					),
					el( Button, { variant: 'link', onClick: handleShowPicker },
						__( 'Set specific date' )
					)
				)
			),

			// Date picker
			willUpdate && showDatePicker && el( Fragment, null,
				el( DateTimePicker, {
					currentDate: customDate || new Date().toISOString(),
					onChange:    handleDateChange,
					is12Hour:    true,
				} ),
				el( PanelRow, null,
					el( Button, {
						variant:       'link',
						isDestructive: true,
						onClick:       handleCancelPicker,
					}, __( 'Use current time instead' ) )
				)
			)
		);
	}

	registerPlugin( 'momentive-last-modified', {
		render: LastModifiedPanel,
		icon:   'calendar-alt',
	} );
} )();
