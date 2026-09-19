/**
 * Momentive Comparison Table — Frontend view script
 *
 * Handles:
 *  1. Marking featured-column cells with .is-featured-column
 *  2. Column picker UI for mobile (← →, one data column at a time)
 *
 * Adapted from WildApricot comparison-table-view.js (2026).
 * Renamed selectors; logic is otherwise identical.
 */

( function () {
    'use strict';

    /**
     * Initialise one comparison table wrapper.
     *
     * @param {HTMLElement} wrapper
     */
    function initTable( wrapper ) {
        const table = wrapper.querySelector( '.momentive-comparison-table' );
        if ( ! table ) return;

        const columnCount    = parseInt( table.dataset.columnCount, 10 )    || 0;
        const featuredColumn = parseInt( table.dataset.featuredColumn, 10 ) || 0; // 1-indexed
        const mobileStyle    = table.dataset.mobileStyle || 'column-picker';

        // -----------------------------------------------------------------
        // 1. Featured column highlight
        // -----------------------------------------------------------------
        if ( featuredColumn > 0 ) {
            table.querySelectorAll( 'tr' ).forEach( function ( row ) {
                // featuredColumn is 1-indexed and includes the row-header
                // column at position 0, so it maps directly to cells[].
                const cell = row.cells[ featuredColumn ];
                if ( cell ) cell.classList.add( 'is-featured-column' );
            } );
        }

        // -----------------------------------------------------------------
        // 2. Mobile column picker
        // -----------------------------------------------------------------
        if ( mobileStyle !== 'column-picker' ) return;

        const picker  = wrapper.querySelector( '.momentive-ct-picker' );
        const prevBtn = wrapper.querySelector( '.momentive-ct-picker-prev' );
        const nextBtn = wrapper.querySelector( '.momentive-ct-picker-next' );
        const label   = wrapper.querySelector( '.momentive-ct-picker-label' );

        if ( ! picker || ! prevBtn || ! nextBtn || ! label ) return;

        // Data columns occupy indices 1 … (columnCount − 1) in each row.
        // Column 0 is the row-header column and always stays visible.
        const dataColumnCount = columnCount - 1;

        // Default to the featured column (converted to 0-indexed data column),
        // or the first data column when no featured column is set.
        let activeDataColumn = featuredColumn > 1
            ? featuredColumn - 1   // offset within data columns
            : 1;                   // first data column

        activeDataColumn = Math.max( 1, Math.min( activeDataColumn, dataColumnCount ) );

        var MOBILE_BREAKPOINT = 768;
        function isMobile() { return window.innerWidth < MOBILE_BREAKPOINT; }

        /**
         * Return the display label for the given table column (0-indexed).
         * Prefers the <img alt> text of the header logo; falls back to
         * the cell's text content.
         *
         * @param {number} colIndex
         * @returns {string}
         */
        function getColumnLabel( colIndex ) {
            const headerRow = table.querySelector( 'thead tr' );
            if ( ! headerRow ) return '';
            const cell = headerRow.cells[ colIndex ];
            if ( ! cell ) return '';
            const img = cell.querySelector( 'img' );
            return img ? ( img.alt || '' ) : cell.textContent.trim();
        }

        /**
         * On mobile: show only activeDataColumn, hide the rest.
         * On desktop: remove all is-visible-column classes so CSS shows everything.
         * Also controls picker bar visibility directly (belt-and-suspenders with CSS).
         */
        function applyVisibility() {
            if ( isMobile() ) {
                table.querySelectorAll( 'tr' ).forEach( function ( row ) {
                    for ( let i = 1; i < row.cells.length; i++ ) {
                        row.cells[ i ].classList.toggle( 'is-visible-column', i === activeDataColumn );
                    }
                } );
                label.textContent = getColumnLabel( activeDataColumn );
                prevBtn.disabled  = activeDataColumn <= 1;
                nextBtn.disabled  = activeDataColumn >= dataColumnCount;
                picker.hidden     = false;
            } else {
                // Desktop: all data columns visible, picker bar hidden.
                table.querySelectorAll( 'tr' ).forEach( function ( row ) {
                    for ( let i = 1; i < row.cells.length; i++ ) {
                        row.cells[ i ].classList.remove( 'is-visible-column' );
                    }
                } );
                picker.hidden = true;
            }
        }

        prevBtn.addEventListener( 'click', function () {
            if ( activeDataColumn > 1 ) {
                activeDataColumn--;
                applyVisibility();
            }
        } );

        nextBtn.addEventListener( 'click', function () {
            if ( activeDataColumn < dataColumnCount ) {
                activeDataColumn++;
                applyVisibility();
            }
        } );

        window.addEventListener( 'resize', applyVisibility );
        applyVisibility();
    }

    function init() {
        document.querySelectorAll( '.momentive-ct-wrapper' ).forEach( initTable );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
