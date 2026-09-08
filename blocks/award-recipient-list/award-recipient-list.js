( function () {
	'use strict';

	function initAwardRecipientList( container ) {
		var grid        = container.querySelector( '.arl-grid' );
		var noResults   = container.querySelector( '.arl-no-results' );
		if ( ! grid ) return;

		var cards       = grid.querySelectorAll( '.arl-card' );
		var yearSelect  = container.querySelector( '.arl-year-select' );

		// ── Category checkbox dropdown ────────────────────────────────────────

		var toggle      = container.querySelector( '.arl-filter__toggle' );
		var panel       = container.querySelector( '.arl-filter__panel' );
		var allCheckbox = container.querySelector( '.arl-category-all' );
		var checkboxes  = container.querySelectorAll( '.arl-category-checkbox:not(.arl-category-all)' );

		if ( toggle && panel ) {
			toggle.addEventListener( 'click', function () {
				var isOpen = toggle.getAttribute( 'aria-expanded' ) === 'true';
				toggle.setAttribute( 'aria-expanded', isOpen ? 'false' : 'true' );
				if ( isOpen ) {
					panel.setAttribute( 'hidden', '' );
				} else {
					panel.removeAttribute( 'hidden' );
				}
			} );

			document.addEventListener( 'click', function ( e ) {
				if ( ! container.querySelector( '.arl-filter--categories' ).contains( e.target ) ) {
					toggle.setAttribute( 'aria-expanded', 'false' );
					panel.setAttribute( 'hidden', '' );
				}
			} );
		}

		// ── Checkbox logic: "All" ↔ specific categories ──────────────────────

		function updateAllCheckbox() {
			if ( ! allCheckbox ) return;
			var anyChecked = false;
			for ( var i = 0; i < checkboxes.length; i++ ) {
				if ( checkboxes[i].checked ) { anyChecked = true; break; }
			}
			allCheckbox.checked = ! anyChecked;
		}

		if ( allCheckbox ) {
			allCheckbox.addEventListener( 'change', function () {
				if ( allCheckbox.checked ) {
					for ( var i = 0; i < checkboxes.length; i++ ) {
						checkboxes[i].checked = false;
					}
				}
				applyFilters();
				updateLabel();
			} );
		}

		for ( var i = 0; i < checkboxes.length; i++ ) {
			checkboxes[i].addEventListener( 'change', function () {
				if ( allCheckbox ) allCheckbox.checked = false;
				updateAllCheckbox();
				applyFilters();
				updateLabel();
			} );
		}

		// ── Update toggle label to reflect active selections ─────────────────

		function updateLabel() {
			var label = toggle ? toggle.querySelector( '.arl-filter__label' ) : null;
			if ( ! label ) return;

			var selected = [];
			for ( var i = 0; i < checkboxes.length; i++ ) {
				if ( checkboxes[i].checked ) {
					var opt = checkboxes[i].closest( 'label' );
					selected.push( opt ? opt.textContent.trim() : checkboxes[i].value );
				}
			}
			label.textContent = selected.length === 0 ? 'Filter by Categories' : selected.join( ', ' );
		}

		// ── Year select ───────────────────────────────────────────────────────

		if ( yearSelect ) {
			yearSelect.addEventListener( 'change', applyFilters );
		}

		// ── Core filter logic ─────────────────────────────────────────────────

		function getActiveAwards() {
			var active = [];
			for ( var i = 0; i < checkboxes.length; i++ ) {
				if ( checkboxes[i].checked ) {
					active.push( checkboxes[i].value );
				}
			}
			return active;
		}

		function applyFilters() {
			var activeAwards = getActiveAwards();
			var activeYear   = yearSelect ? yearSelect.value : '';
			var visible      = 0;

			for ( var i = 0; i < cards.length; i++ ) {
				var card      = cards[i];
				var cardAward = card.getAttribute( 'data-award' ) || '';
				var cardYear  = card.getAttribute( 'data-year' )  || '';

				var awardMatch = activeAwards.length === 0 || activeAwards.indexOf( cardAward ) !== -1;
				var yearMatch  = ! activeYear || cardYear === activeYear;

				if ( awardMatch && yearMatch ) {
					card.hidden = false;
					visible++;
				} else {
					card.hidden = true;
				}
			}

			if ( noResults ) {
				noResults.hidden = visible > 0;
			}
		}
	}

	function init() {
		var lists = document.querySelectorAll( '.award-recipient-list' );
		for ( var i = 0; i < lists.length; i++ ) {
			initAwardRecipientList( lists[i] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
