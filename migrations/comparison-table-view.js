/**
 * Comparison Table Block - Frontend View Script
 *
 * Handles:
 *  1. Marking featured-column cells with .is-featured-column
 *  2. Column picker UI for mobile
 */

( function () {
    'use strict';

    /**
     * Initialise a single comparison table wrapper.
     *
     * @param {HTMLElement} wrapper
     */
    function initTable( wrapper ) {
        const table = wrapper.querySelector( '.wa-comparison-table' );
        if ( ! table ) return;

        const columnCount    = parseInt( table.dataset.columnCount, 10 ) || 0;
        const featuredColumn = parseInt( table.dataset.featuredColumn, 10 ) || 0; // 1-indexed
        const mobileStyle    = table.dataset.mobileStyle || 'column-picker';

        // -----------------------------------------------------------------
        // 1. Featured column
        // -----------------------------------------------------------------
        if ( featuredColumn > 0 ) {
            const rows = table.querySelectorAll( 'tr' );
            rows.forEach( function ( row ) {
                // nth-child is 1-indexed and matches featuredColumn directly
                // because column 1 = first cell = row header
                const cell = row.cells[ featuredColumn ];
                if ( cell ) {
                    cell.classList.add( 'is-featured-column' );
                }
            } );
        }

        // -----------------------------------------------------------------
        // 2. Column picker (mobile only)
        // -----------------------------------------------------------------
        if ( mobileStyle !== 'column-picker' ) return;

        const picker    = wrapper.querySelector( '.wa-ct-column-picker' );
        const prevBtn   = wrapper.querySelector( '.wa-ct-picker-prev' );
        const nextBtn   = wrapper.querySelector( '.wa-ct-picker-next' );
        const label     = wrapper.querySelector( '.wa-ct-picker-label' );

        if ( ! picker || ! prevBtn || ! nextBtn || ! label ) return;

        // Data columns are indices 1 … (columnCount - 1) in each row.
        // Column 0 is always the row-header column and stays visible.
        const dataColumnCount = columnCount - 1;

        // Default to the featured column (converted to 0-indexed data column),
        // or column 1 if no featured column is set.
        let activeDataColumn = featuredColumn > 1
            ? featuredColumn - 1   // featured column index within data columns
            : 1;                   // first data column

        // Clamp in case featuredColumn is out of range
        activeDataColumn = Math.max( 1, Math.min( activeDataColumn, dataColumnCount ) );

        /**
         * Get the header text for a given column index (0-indexed across all cells).
         *
         * @param {number} colIndex
         * @returns {string}
         */
        function getColumnLabel( colIndex ) {
            const headerRow = table.querySelector( 'thead tr' );
            if ( ! headerRow ) return '';
            const cell = headerRow.cells[ colIndex ];
            if ( ! cell ) return '';
            // Prefer alt text of an image, then text content
            const img = cell.querySelector( 'img' );
            return img ? ( img.alt || '' ) : ( cell.textContent.trim() || '' );
        }

        /**
         * Apply visibility classes so only the active data column is shown.
         */
        function applyVisibility() {
            const rows = table.querySelectorAll( 'tr' );
            rows.forEach( function ( row ) {
                for ( let i = 1; i < row.cells.length; i++ ) {
                    const cell = row.cells[ i ];
                    if ( i === activeDataColumn ) {
                        cell.classList.add( 'is-visible-column' );
                    } else {
                        cell.classList.remove( 'is-visible-column' );
                    }
                }
            } );

            // Update picker label
            label.textContent = getColumnLabel( activeDataColumn );

            // Update button states
            prevBtn.disabled = activeDataColumn <= 1;
            nextBtn.disabled = activeDataColumn >= dataColumnCount;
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

        // Initial render
        applyVisibility();
    }

    /**
     * Run on DOMContentLoaded.
     */
    function init() {
        const wrappers = document.querySelectorAll( '.wa-comparison-table-wrapper' );
        wrappers.forEach( initTable );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
