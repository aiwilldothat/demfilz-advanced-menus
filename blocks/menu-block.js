/* global wp */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var TextControl = wp.components.TextControl;
	var Placeholder = wp.components.Placeholder;
	var ServerSideRender = wp.serverSideRender;
	var useSelect = wp.data.useSelect;
	var __ = wp.i18n.__;

	var icon = el(
		'svg',
		{ xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round' },
		el( 'path', { d: 'M4 7h16' } ),
		el( 'path', { d: 'M4 12h10' } ),
		el( 'path', { d: 'M4 17h16' } ),
		el( 'path', { d: 'M17 10l2 2-2 2' } )
	);

	registerBlockType( 'demfilz/advanced-menu', {
		title: __( 'Advanced Menu', 'demfilz-advanced-menus' ),
		description: __( 'A menu with icons, badges, visibility rules and mega columns, or a button that opens the drawer.', 'demfilz-advanced-menus' ),
		icon: icon,
		category: 'widgets',
		keywords: [ __( 'menu', 'demfilz-advanced-menus' ), __( 'navigation', 'demfilz-advanced-menus' ), __( 'mega menu', 'demfilz-advanced-menus' ) ],
		supports: { html: false, align: [ 'wide', 'full' ] },
		attributes: {
			menuId: { type: 'number', default: 0 },
			layout: { type: 'string', default: 'horizontal' },
			sticky: { type: 'boolean', default: false },
			label: { type: 'string', default: '' }
		},
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var menus = useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'root', 'menu', { per_page: -1 } );
			}, [] );
			var options = [ { value: 0, label: __( 'Select a menu', 'demfilz-advanced-menus' ) } ];
			( menus || [] ).forEach( function ( menu ) {
				options.push( { value: menu.id, label: menu.name } );
			} );
			var blockProps = useBlockProps();
			var isButton = attributes.layout === 'button';

			var controls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __( 'Menu', 'demfilz-advanced-menus' ), initialOpen: true },
					el( SelectControl, {
						label: __( 'Layout', 'demfilz-advanced-menus' ),
						value: attributes.layout,
						options: [
							{ value: 'horizontal', label: __( 'Horizontal bar', 'demfilz-advanced-menus' ) },
							{ value: 'vertical', label: __( 'Vertical list', 'demfilz-advanced-menus' ) },
							{ value: 'button', label: __( 'Drawer button', 'demfilz-advanced-menus' ) }
						],
						onChange: function ( value ) {
							setAttributes( { layout: value } );
						}
					} ),
					! isButton && el( SelectControl, {
						label: __( 'Menu', 'demfilz-advanced-menus' ),
						value: attributes.menuId,
						options: options,
						onChange: function ( value ) {
							setAttributes( { menuId: parseInt( value, 10 ) || 0 } );
						}
					} ),
					! isButton && el( ToggleControl, {
						label: __( 'Sticky while scrolling', 'demfilz-advanced-menus' ),
						checked: !! attributes.sticky,
						onChange: function ( value ) {
							setAttributes( { sticky: !! value } );
						}
					} ),
					el( TextControl, {
						label: isButton ? __( 'Button label', 'demfilz-advanced-menus' ) : __( 'Accessible label', 'demfilz-advanced-menus' ),
						value: attributes.label,
						onChange: function ( value ) {
							setAttributes( { label: value } );
						}
					} )
				)
			);

			var preview;
			if ( ! isButton && ! attributes.menuId ) {
				preview = el(
					Placeholder,
					{ icon: icon, label: __( 'Advanced Menu', 'demfilz-advanced-menus' ), instructions: __( 'Choose a menu in the block settings.', 'demfilz-advanced-menus' ) },
					el( SelectControl, {
						value: attributes.menuId,
						options: options,
						onChange: function ( value ) {
							setAttributes( { menuId: parseInt( value, 10 ) || 0 } );
						}
					} )
				);
			} else {
				preview = el( ServerSideRender, { block: 'demfilz/advanced-menu', attributes: attributes } );
			}

			return el( 'div', blockProps, controls, preview );
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
