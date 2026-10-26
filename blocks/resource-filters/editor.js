( function ( wp ) {
    'use strict';

    var registerBlockType = wp.blocks.registerBlockType;
    var el                = wp.element.createElement;
    var Fragment          = wp.element.Fragment;
    var useState          = wp.element.useState;  // ← needed for textarea
    var InspectorControls = wp.blockEditor.InspectorControls;
    var useBlockProps     = wp.blockEditor.useBlockProps;
    var PanelBody         = wp.components.PanelBody;
    var ToggleControl     = wp.components.ToggleControl;
    var TextareaControl   = wp.components.TextareaControl;
    var SelectControl     = wp.components.SelectControl;
    var __                = wp.i18n.__;

    function parseCustomTaxes( text ) {
        return ( text || '' )
            .split( '\n' )
            .map( function ( line ) {
                var parts = line.split( '|' );
                return {
                    slug:  ( parts[0] || '' ).trim(),
                    label: ( parts.slice(1).join('|') || '' ).trim(),
                };
            } )
            .filter( function ( t ) { return t.slug && t.label; } );
    }

    function customTaxText( customTaxonomies ) {
        return ( customTaxonomies || [] )
            .map( function ( t ) { return t.slug + ' | ' + t.label; } )
            .join( '\n' );
    }

    function parsePostTypes( text ) {
        return ( text || '' )
            .split( '\n' )
            .map( function ( line ) {
                var parts = line.split( '|' );
                return {
                    slug:  ( parts[0] || '' ).trim(),
                    label: ( parts.slice(1).join('|') || '' ).trim(),
                };
            } )
            .filter( function ( pt ) { return pt.slug && pt.label; } );
    }

    function postTypesText( postTypes ) {
        return ( postTypes || [] )
            .map( function ( pt ) { return pt.slug + ' | ' + pt.label; } )
            .join( '\n' );
    }

    // Post-type options are data-driven from the PHP-localized map
    // (window.momentiveResourceFilters.postTypes), so the picker reflects the
    // actually-registered post types and their labels (including custom singular
    // names like "post" → "Blog"). Read INSIDE the component at render time, not
    // at module-parse time — the localized global may be printed after this
    // script, so reading it eagerly here would miss it and leave the select with
    // only the fallback option. Falls back to a minimal hardcoded list only if
    // the data is genuinely unavailable.
    function getPostTypeOptions() {
        var localized = ( window.momentiveResourceFilters && window.momentiveResourceFilters.postTypes ) || null;
        if ( localized ) {
            return Object.keys( localized ).map( function ( slug ) {
                var pt = localized[ slug ];
                return { label: pt.label + ' (' + slug + ')', value: slug };
            } );
        }
        return [
            { label: 'Blog posts (post)',        value: 'post'          },
            { label: 'Newsroom (press-article)', value: 'press-article' },
            { label: 'Case Studies (case-study)', value: 'case-study'   },
        ];
    }

    registerBlockType( 'momentive/resource-filters', {
        title:       __( 'Resource Filters', 'momentive' ),
        description: __( 'Filter and sort bar for post query loops.', 'momentive' ),
        category:    'momentive',
        icon:        'filter',
        apiVersion:  3,
        supports:    { html: false },

        // Attributes are authoritative in block.json — listed here only
        // so the editor has defaults when block.json isn't loaded first.
        attributes: {
            defaultPostType:  { type: 'string',  default: 'post'  },
            defaultOrderby:   { type: 'string',  default: 'date'  },
            showCategories:   { type: 'boolean', default: true    },
            showPostTypes:    { type: 'boolean', default: false   },
            showSearch:       { type: 'boolean', default: false   },
            showSort:         { type: 'boolean', default: true    },
            postTypes:        { type: 'array',   default: []      },
            customTaxonomies: { type: 'array',   default: []      },
        },

        edit: function ( props ) {
            var attributes    = props.attributes;
            var setAttributes = props.setAttributes;

            // Local state for the textarea so it can update on each keystroke.
            // The parsed result is saved to block attributes on each change.
            var initialText    = postTypesText( attributes.postTypes );
            var textState      = useState( initialText );
            var rawText        = textState[0];
            var setRawText     = textState[1];

            var initialTaxText = customTaxText( attributes.customTaxonomies );
            var taxTextState   = useState( initialTaxText );
            var rawTaxText     = taxTextState[0];
            var setRawTaxText  = taxTextState[1];

            var blockProps = useBlockProps( {
                className: 'resource-filter-bar resource-filter-bar--editor',
                style: {
                    padding:      '0.75rem 1rem',
                    background:   'var(--superlight-accent-color, #eff9fd)',
                    border:       '1px dashed var(--accent-color, #0078ff)',
                    borderRadius: '0.5rem',
                    fontSize:     '0.875rem',
                    opacity:      0.8,
                },
            } );

            var postTypeOptions = getPostTypeOptions();

            var activeLabel = postTypeOptions.find( function ( o ) {
                return o.value === attributes.defaultPostType;
            } );

            var summary = [
                activeLabel && ( 'Post type: ' + activeLabel.label ),
                attributes.showSearch     && 'Search',
                attributes.showCategories && 'Topics',
                attributes.showPostTypes  && 'Resource types',
                attributes.showSort       && 'Sort',
            ].filter( Boolean ).join( ' · ' ) || 'No filters enabled';

            return el( Fragment, null,

                el( InspectorControls, null,
                    el( PanelBody, {
                        title: __( 'Filter Bar Settings', 'momentive' ),
                        initialOpen: true,
                    },

                        el( SelectControl, {
                            label:   __( 'Post type', 'momentive' ),
                            help:    __( 'Sets the default CPT for queries and filters categories to those used by that post type.', 'momentive' ),
                            value:   attributes.defaultPostType,
                            options: postTypeOptions,
                            onChange: function ( val ) {
                                setAttributes( { defaultPostType: val } );
                            },
                        } ),

                        el( SelectControl, {
                            label:   __( 'Default sort date', 'momentive' ),
                            help:    __( 'Which date the grid sorts and displays by default.', 'momentive' ),
                            value:   attributes.defaultOrderby || 'date',
                            options: [
                                { label: __( 'Published date', 'momentive' ),    value: 'date' },
                                { label: __( 'Last updated date', 'momentive' ), value: 'modified' },
                                { label: __( 'Webinar date (webinars only)', 'momentive' ), value: 'webinar_date' },
                            ],
                            onChange: function ( val ) {
                                setAttributes( { defaultOrderby: val } );
                            },
                        } ),

                        el( ToggleControl, {
                            label:   __( 'Show category / topics filter', 'momentive' ),
                            checked: attributes.showCategories,
                            onChange: function ( val ) {
                                setAttributes( { showCategories: val } );
                            },
                        } ),

                        el( ToggleControl, {
                            label:   __( 'Show resource type filter', 'momentive' ),
                            checked: attributes.showPostTypes,
                            onChange: function ( val ) {
                                setAttributes( { showPostTypes: val } );
                            },
                        } ),

                        // Textarea uses local useState so typing works correctly.
                        attributes.showPostTypes && el( TextareaControl, {
                            label: __( 'Resource types (one per line: slug | Label)', 'momentive' ),
                            help:  __( 'Example: post | Blogs', 'momentive' ),
                            value: rawText,
                            rows:  8,
                            onChange: function ( text ) {
                                setRawText( text );
                                setAttributes( { postTypes: parsePostTypes( text ) } );
                            },
                        } ),

                        el( ToggleControl, {
                            label:   __( 'Show search', 'momentive' ),
                            checked: attributes.showSearch,
                            onChange: function ( val ) {
                                setAttributes( { showSearch: val } );
                            },
                        } ),

                        el( ToggleControl, {
                            label:   __( 'Show sort', 'momentive' ),
                            checked: attributes.showSort,
                            onChange: function ( val ) {
                                setAttributes( { showSort: val } );
                            },
                        } ),

                        el( TextareaControl, {
                            label: __( 'Inline taxonomy dropdowns (one per line: slug | Label)', 'momentive' ),
                            help:  __( 'Each taxonomy gets its own visible dropdown in the filter bar. Example: organization_type | Organization Type', 'momentive' ),
                            value: rawTaxText,
                            rows:  4,
                            onChange: function ( text ) {
                                setRawTaxText( text );
                                setAttributes( { customTaxonomies: parseCustomTaxes( text ) } );
                            },
                        } )
                    )
                ),

                el( 'div', blockProps,
                    el( 'strong', null, __( 'Resource Filters', 'momentive' ) ),
                    el( 'span', { style: { marginLeft: '0.5rem', color: '#666' } }, summary )
                )
            );
        },

        save: function () { return null; },
    } );

} ( window.wp ) );