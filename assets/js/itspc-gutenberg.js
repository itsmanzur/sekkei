/**
 * Sekkei Gutenberg (Block Editor) PluginSidebar.
 *
 * Uses WordPress globals — no npm/webpack build required for source.
 */
( function () {
	'use strict';

	var registerPlugin = wp.plugins.registerPlugin;
	var createElement = wp.element.createElement;
	var Fragment = wp.element.Fragment;

	// WP 6.5+ exposes PluginSidebar on wp.editor; older versions use wp.editPost.
	var sidebarApi = ( wp.editor && wp.editor.PluginSidebar ) ? wp.editor : wp.editPost;
	var PluginSidebar = sidebarApi.PluginSidebar;
	var PluginSidebarMoreMenuItem = sidebarApi.PluginSidebarMoreMenuItem;

	var TOOL_URL = ( typeof itspcGutenberg !== 'undefined' && itspcGutenberg.toolUrl )
		? itspcGutenberg.toolUrl
		: '';

	// Reply to tool iframe editor-context probe (skip Elementor sync in Gutenberg).
	window.addEventListener( 'message', function ( event ) {
		if ( event.origin !== window.location.origin ) {
			return;
		}
		if ( ! event.data || event.data.type !== 'check_editor' ) {
			return;
		}
		try {
			event.source.postMessage(
				{ type: 'check_editor_reply', isElementor: false },
				window.location.origin
			);
		} catch ( err ) { /* ignore */ }
	} );

	function SekkeiSidebar() {
		return createElement(
			Fragment,
			null,
			createElement(
				PluginSidebarMoreMenuItem,
				{
					target: 'sekkei-sidebar',
					icon: 'admin-tools',
				},
				'Sekkei'
			),
			createElement(
				PluginSidebar,
				{
					name: 'sekkei-sidebar',
					title: 'Sekkei 設計',
					icon: 'admin-tools',
					className: 'itspc-gutenberg-sidebar',
				},
				createElement( 'iframe', {
					src: TOOL_URL,
					className: 'itspc-tool-iframe',
					title: 'Sekkei Tool',
				} )
			)
		);
	}

	registerPlugin( 'sekkei', {
		render: SekkeiSidebar,
		icon: 'admin-tools',
	} );
}() );
