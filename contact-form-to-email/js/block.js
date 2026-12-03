(function( blocks, element, blockEditor, components, serverSideRender ) {
    if ( ! blocks || ! element || ! components || ! serverSideRender ) {
        return;
    }

    var el                = element.createElement;
    var Fragment          = element.Fragment;
    var useEffect         = element.useEffect;
    var InspectorControls = blockEditor ? blockEditor.InspectorControls : ( window.wp.editor ? window.wp.editor.InspectorControls : null );
    var useBlockProps     = blockEditor && blockEditor.useBlockProps ? blockEditor.useBlockProps : null;
    var SelectControl     = components.SelectControl;
    var PanelBody         = components.PanelBody;
    var ServerSideRender  = serverSideRender;

    var iconCPCFTE = el( 'img', {
        width: 20,
        height: 20,
        alt: 'Contact Form to Email',
        src: 'data:image/gif;base64,R0lGODlhFAAQAOYAAP//////AP8A//8AAAD//wD/AAAA/wAAAPH2+/T4/Ofw+Mne79Pk8t3q9d/r9ePu9wxrtQxstQ1stg1rtQ1stQ5ttg9ttg9uthBtthButhFuthhzuRl0uRx1uh11uh12uh52ux53ux93uyF4uyF5uyJ5uyN6vCR6vCd8vid7vSh9vSp+vi6AvzOEwTeFwjmHwz2JxECLxUCMxUSNxkSOxkWPxlOXy1SXy12czl6ezl+ezmCezmKfz2Kgz2Sh0Gai0Wai0Gei0Wej0Wij0Wum0mym02ym0nmt1nuv132w2H6x2ICx2ICy2IGz2YS02oa12oa22om424q424y53I+73Y663JG83pG83ZvC4ZrC4JzD4Z/F4qbJ5KjK5afJ5KjK5L3X68HZ7MTb7cne7uHt9uDs9evz+fL3+9Lk8eLu9uny+PD2+vj7/fP4+/b6/P///wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACH5BAEAAG8ALAAAAAAUABAAAAfhgACCg4SFhl84QUNDQoxCjY+MQztUAEpkPREQEZybnhCeNA5XGjBqWJqfoJucSAk3FSQRJgtiHxSaFJ8YXQ4uESEjoBlcZS66mhEUJ2NhHbogI8qgR2Y2uJovDlnYECAlERKrVgBJmzoAYMqcESCyFLg5DkxnWk1sT2hLuLjRrDxuYkRg0aBNDQgoFDgBRUGEsAhCEAgEtQEcPBUPpkCYEIIEBCFrZqiCgC3CijRSIniwAMSNDFDJSKbSlEJNlAtQ0rRAVhLeKlAcGGwB4MUHkSJIixgxohTp0iI/qhiaSjUQADs='
    } );

    var categorySlug = 'contact-form-to-email';
    if ( blocks.getCategories && ! blocks.getCategories().some( function( cat ) { return cat.slug === categorySlug; } ) ) {
        blocks.getCategories().push( { slug: categorySlug, title: 'Contact Form to Email' } );
    }

    blocks.registerBlockType( 'cfte/form-rendering', {
        apiVersion: 3,
        title: 'Contact Form to Email',
        description: 'Embed a Contact Form to Email form with live field preview.',
        icon: iconCPCFTE,
        category: categorySlug,
        supports: {
            customClassName: false,
            className: false
        },
        attributes: {
            formId: { type: 'string' },
            instanceId: { type: 'string' }
        },
        edit: function( props ) {
            var attributes    = props.attributes;
            var setAttributes = props.setAttributes;
            var isSelected    = props.isSelected;
            var blockProps    = useBlockProps ? useBlockProps() : {};
            var formOptions   = ( typeof cfte_forms !== 'undefined' && Array.isArray( cfte_forms.forms ) ) ? cfte_forms.forms : [];
            var adminBaseUrl  = ( typeof cfte_forms !== 'undefined' && cfte_forms.adminUrl ) ? cfte_forms.adminUrl : '';

            useEffect( function() {
                if ( ! formOptions.length ) {
                    return;
                }
                var currentFormId     = attributes.formId;
                var currentInstanceId = attributes.instanceId;
                var nextAttrs         = {};
                var needsUpdate       = false;

                if ( ! currentFormId ) {
                    currentFormId    = String( formOptions[0].value );
                    nextAttrs.formId = currentFormId;
                    needsUpdate      = true;
                }
                if ( ! currentInstanceId ) {
                    nextAttrs.instanceId = currentFormId + String( Math.floor( Math.random() * 100000 ) );
                    needsUpdate          = true;
                }
                if ( needsUpdate ) {
                    setAttributes( nextAttrs );
                }
            }, [] );

            if ( ! formOptions.length ) {
                return el(
                    'div',
                    blockProps,
                    el(
                        'div',
                        {
                            style: {
                                padding: '20px',
                                border: '1px dashed #cbd5e1',
                                borderRadius: '8px',
                                background: '#f8fafc',
                                textAlign: 'center',
                                color: '#475569'
                            }
                        },
                        'Please create a contact form first in Contact Form to Email.'
                    )
                );
            }

            var editFormUrl = adminBaseUrl && attributes.formId
                ? adminBaseUrl + '&cal=' + encodeURIComponent( attributes.formId )
                : '';

            function handleFormChange( nextFormId ) {
                var cleanId = String( nextFormId );
                setAttributes( {
                    formId: cleanId,
                    instanceId: cleanId + String( Math.floor( Math.random() * 100000 ) )
                } );
            }

            return el(
                'div',
                blockProps,
                el(
                    Fragment,
                    null,
                    InspectorControls && el(
                        InspectorControls,
                        { key: 'cpcfte_inspector' },
                        el(
                            PanelBody,
                            { title: 'Contact Form Settings', initialOpen: true },
                            el( SelectControl, {
                                label: 'Select Form',
                                value: attributes.formId || String( formOptions[0].value ),
                                options: formOptions,
                                onChange: handleFormChange
                            } ),
                            editFormUrl && el(
                                'p',
                                { style: { marginTop: '12px' } },
                                el(
                                    'a',
                                    {
                                        href: editFormUrl,
                                        target: '_blank',
                                        rel: 'noopener noreferrer',
                                        className: 'components-button is-secondary'
                                    },
                                    'Edit Form Fields & Email ↗'
                                )
                            )
                        ),
                        el(
                            PanelBody,
                            { title: 'Help & Support', initialOpen: false },
                            el( 'span', { style: { fontStyle: 'italic' } }, 'Need help? ' ),
                            el( 'a', { href: 'https://form2email.dwbooster.com/contact-us', target: '_blank', rel: 'noopener noreferrer' }, 'Contact Support' )
                        )
                    ),
                    isSelected && el(
                        'div',
                        {
                            style: {
                                marginBottom: '10px',
                                padding: '10px 14px',
                                background: '#f8fafc',
                                border: '1px solid #cbd5e1',
                                borderRadius: '8px',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'space-between',
                                gap: '12px',
                                flexWrap: 'wrap'
                            }
                        },
                        el(
                            'div',
                            { style: { flex: '1', minWidth: '200px' } },
                            el( SelectControl, {
                                label: 'Contact Form',
                                value: attributes.formId || String( formOptions[0].value ),
                                options: formOptions,
                                onChange: handleFormChange,
                                __nextHasNoMarginBottom: true
                            } )
                        ),
                        editFormUrl && el(
                            'a',
                            {
                                href: editFormUrl,
                                target: '_blank',
                                rel: 'noopener noreferrer',
                                style: {
                                    fontSize: '12px',
                                    fontWeight: 600,
                                    color: '#4f46e5',
                                    textDecoration: 'none',
                                    whiteSpace: 'nowrap'
                                }
                            },
                            'Edit Form ↗'
                        )
                    ),
                    el( ServerSideRender, {
                        block: 'cfte/form-rendering',
                        attributes: attributes
                    } )
                )
            );
        },
        save: function() {
            return null;
        }
    } );
})(
    window.wp.blocks,
    window.wp.element,
    window.wp.blockEditor || window.wp.editor,
    window.wp.components,
    window.wp.serverSideRender
);
