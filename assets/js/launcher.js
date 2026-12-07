/**
 * Kbroo Studio: "Edit with Kbroo Studio" button in the block editor.
 *
 * Adds a button to the Summary panel of the document sidebar. Unsaved posts are saved first so the
 * builder opens on a post that exists.
 *
 * For a page already built with Kbroo Studio, the block canvas (and the code editor) is replaced
 * by a notice with the title field and the button, so its HTML copy isn't there to edit. Saves
 * from here keep that content on the server too (see Editor::keep_rest_content()).
 */
( function ( wp, data ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! data ) {
		return;
	}

	var h = wp.element.createElement;
	var Button = wp.components.Button;
	var useState = wp.element.useState;
	var useSelect = wp.data.useSelect;
	var TextControl = wp.components.TextControl;
	// PluginPostStatusInfo moved from wp.editPost to wp.editor in WordPress 6.6.
	var Slot =
		( wp.editor && wp.editor.PluginPostStatusInfo ) ||
		( wp.editPost && wp.editPost.PluginPostStatusInfo );

	if ( ! Slot ) {
		return;
	}

	// Opens the builder, saving first when there are unsaved changes.
	function useOpen() {
		var busy = useState( false );
		var needsSave = useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			return editor.isEditedPostNew() || editor.isEditedPostDirty();
		}, [] );

		function open() {
			if ( ! needsSave ) {
				window.location.href = data.editorUrl;
				return;
			}
			busy[ 1 ]( true );
			Promise.resolve( wp.data.dispatch( 'core/editor' ).savePost() ).then( function () {
				window.location.href = data.editorUrl;
			} );
		}

		return { open: open, busy: busy[ 0 ] };
	}

	function Launcher() {
		var launch = useOpen();

		return h(
			Slot,
			{ className: 'kbroo-launcher' },
			h(
				'div',
				{ style: { width: '100%' } },
				h(
					Button,
					{ variant: 'primary', onClick: launch.open, isBusy: launch.busy, disabled: launch.busy, style: { marginTop: 8, width: '100%', justifyContent: 'center' } },
					data.label
				)
			)
		);
	}

	wp.plugins.registerPlugin( 'kbroo-studio-launcher', { render: Launcher } );

	if ( ! data.isBuilder ) {
		return;
	}

	// In place of the canvas: the title, a notice and the button.
	function CanvasNotice() {
		var launch = useOpen();
		var title = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'title' );
		}, [] );

		return h(
			'div',
			{ className: 'kbroo-canvas-notice__inner' },
			TextControl
				? h( TextControl, {
						className: 'kbroo-canvas-notice__title-field',
						label: data.titleLabel,
						value: title || '',
						onChange: function ( value ) {
							wp.data.dispatch( 'core/editor' ).editPost( { title: value } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
				  } )
				: null,
			h(
				'div',
				{ className: 'kbroo-canvas-notice__box' },
				h( 'span', { className: 'kbroo-canvas-notice__logo', 'aria-hidden': 'true' } ),
				h( 'h2', { className: 'kbroo-canvas-notice__heading' }, data.title ),
				h( 'p', { className: 'kbroo-canvas-notice__text' }, data.text ),
				h( Button, { variant: 'primary', onClick: launch.open, isBusy: launch.busy, disabled: launch.busy, className: 'kbroo-canvas-notice__button' }, data.label )
			)
		);
	}

	var logo =
		"url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath d='M3 2h14a1 1 0 0 1 1 1v4H2V3a1 1 0 0 1 1-1zm-1 7h7v9H3a1 1 0 0 1-1-1V9zm9 0h7v3h-7V9zm0 5h7v3a1 1 0 0 1-1 1h-6v-4z'/%3E%3C/svg%3E\") center / contain no-repeat";
	var style = document.createElement( 'style' );
	style.textContent =
		// Visual editor (with its title) and code editor, across WordPress versions.
		'.editor-visual-editor, .edit-post-visual-editor, .editor-text-editor, .edit-post-text-editor { display: none !important; }' +
		'.kbroo-canvas-notice { flex: 1 1 auto; overflow: auto; background: #f0f0f1; padding: 48px 24px; }' +
		'.kbroo-canvas-notice__inner { max-width: 640px; margin: 0 auto; }' +
		'.kbroo-canvas-notice__title-field { margin-bottom: 24px; }' +
		'.kbroo-canvas-notice__title-field input { font-size: 20px !important; }' +
		'.kbroo-canvas-notice__box { padding: 40px 24px; background: #fff; border: 1px solid #dcdcde; text-align: center; }' +
		'.kbroo-canvas-notice__logo { display: inline-block; width: 40px; height: 40px; background: #1d2327; -webkit-mask: ' + logo + '; mask: ' + logo + '; }' +
		'.kbroo-canvas-notice__heading { margin: 12px 0 8px; font-size: 18px; font-weight: 600; }' +
		'.kbroo-canvas-notice__text { max-width: 480px; margin: 0 auto 20px; color: #50575e; }' +
		'.kbroo-canvas-notice__button { justify-content: center; }';
	document.head.appendChild( style );

	var node = document.createElement( 'div' );
	node.className = 'kbroo-canvas-notice';
	var mounted = false;

	// The editor draws its layout after this script runs, and may redraw it
	// (switching between visual and code editing), so keep the notice in it.
	function place() {
		if ( node.isConnected ) {
			return;
		}
		var content =
			document.querySelector( '.interface-interface-skeleton__content' ) ||
			document.querySelector( '.edit-post-layout__content' );
		if ( ! content ) {
			return;
		}
		content.insertBefore( node, content.firstChild );
		if ( ! mounted ) {
			mounted = true;
			if ( wp.element.createRoot ) {
				wp.element.createRoot( node ).render( h( CanvasNotice ) );
			} else {
				wp.element.render( h( CanvasNotice ), node );
			}
		}
	}
	place();
	window.setInterval( place, 500 );
} )( window.wp, window.kbrooLauncher );
