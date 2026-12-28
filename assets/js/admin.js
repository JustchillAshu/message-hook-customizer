/* Delete confirmation, CSS editor and live preview. */
( function () {
    'use strict';

    document.querySelectorAll( '[data-confirm]' ).forEach( ( button ) => {
        button.addEventListener( 'click', ( event ) => {
            if ( ! window.confirm( button.dataset.confirm ) ) {
                event.preventDefault();
            }
        } );
    } );

    const form = document.getElementById( 'mhc-form' );
    if ( ! form ) {
        return;
    }
    const config = window.mhcAdmin;
    const frame = document.getElementById( 'mhc-preview' );
    const css = document.getElementById( 'mhc-css' );
    let editor = null;
    let timer = 0;

    const value = ( name ) => form.elements[ 'mhc[' + name + ']' ].value;

    function message() {
        const visual = window.tinymce && window.tinymce.get( 'mhc-message' );
        if ( visual && ! visual.isHidden() ) {
            return visual.getContent();
        }
        const text = value( 'message' ).trim();
        return ! text || /<(p|div|ul|ol|h[1-6]|table|section)\b/i.test( text ) ? text : text.split( /\n\s*\n/ ).map( ( part ) => '<p>' + part.replace( /\n/g, '<br>' ) + '</p>' ).join( '' );
    }

    // The frame is sandboxed: nothing in it can run.
    function update() {
        const page = document.implementation.createHTMLDocument( '' );
        const styles = page.createElement( 'link' );
        const own = page.createElement( 'style' );
        const box = page.createElement( 'div' );
        const closable = form.elements[ 'mhc[dismissible]' ].checked;
        styles.rel = 'stylesheet';
        styles.href = config.styles;
        own.textContent = 'body{margin:0;font:13px/1.5 system-ui,sans-serif;color:#1d2327}header,footer{display:flex;gap:8px;padding:14px 16px;border:solid #eee;border-width:0 0 1px}footer{border-width:1px 0 0}main{padding:16px}s{display:block;height:8px;margin:0 0 10px;border-radius:4px;background:#e4e6e9}header s,footer s{width:44px;margin:0}header s:first-child{width:70px;margin-right:auto;background:#b9bec4}h3{width:60%;height:14px;margin:0 0 14px;border-radius:4px;background:#b9bec4}' +
            ( editor ? editor.codemirror.getValue() : css.value ).replace( /<\//g, '' );
        page.head.append( styles, own );
        page.body.innerHTML = '<header><s></s><s></s><s></s></header><main><h3></h3><article><s></s><s></s><s style="width:80%"></s><s></s><s style="width:55%"></s></article></main><footer><s></s><s></s></footer>';

        box.className = 'mhc-message mhc-message--' + value( 'style' ) + ( closable ? ' mhc-message--closable' : '' );
        box.innerHTML = message() || '<p>' + config.empty + '</p>';
        if ( value( 'style' ) === 'custom' ) {
            box.style.background = value( 'background' );
            box.style.color = value( 'color' );
        }
        if ( closable ) {
            box.insertAdjacentHTML( 'beforeend', '<button type="button" class="mhc-close">&times;</button>' );
        }
        const text = page.querySelector( 'article' );
        const spots = {
            top: () => page.body.prepend( box ),
            before: () => text.before( box ),
            after: () => text.after( box ),
            bottom: () => page.body.append( box ),
            custom: () => text.children[ 2 ].before( box ),
        };
        spots[ value( 'placement' ) ]();
        frame.srcdoc = '<!doctype html>' + page.documentElement.outerHTML;
    }

    // Fields that only matter for one choice.
    function toggle() {
        document.querySelectorAll( '[data-mhc-when]' ).forEach( ( part ) => {
            const [ name, wanted ] = part.dataset.mhcWhen.split( '=' );
            part.hidden = value( name ) !== wanted;
        } );
    }

    function later() {
        clearTimeout( timer );
        timer = setTimeout( update, 200 );
    }

    if ( config.editor && window.wp && window.wp.codeEditor ) {
        editor = window.wp.codeEditor.initialize( css, config.editor );
        editor.codemirror.on( 'change', later );
        form.querySelector( 'details' ).addEventListener( 'toggle', () => editor.codemirror.refresh() );
    }
    if ( window.jQuery ) {
        window.jQuery( document ).on( 'tinymce-editor-init', ( event, visual ) => {
            visual.on( 'input change keyup SetContent', later );
            later();
        } );
    }
    form.addEventListener( 'input', () => {
        toggle();
        later();
    } );
    toggle();
    update();
} )();
