/**
 * Infographic block: the editor. Phase 0 placeholder; the editor arrives in Phase 2.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'uamswp/infographic', {
		edit: function () {
			return el( 'div', wp.blockEditor.useBlockProps(), __( 'Infographic', 'uamswp-infographic' ) );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
