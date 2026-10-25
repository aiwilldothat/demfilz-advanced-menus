/* global wp */
( function ( api ) {
	'use strict';

	if ( ! api ) {
		return;
	}

	var root = document.documentElement;
	var colors = {
		accent: '--dadm-accent',
		accent_text: '--dadm-accent-text',
		panel_bg: '--dadm-panel-bg',
		panel_text: '--dadm-panel-text',
		panel_muted: '--dadm-panel-muted',
		panel_hover: '--dadm-panel-hover',
		drawer_bg: '--dadm-drawer-bg',
		drawer_text: '--dadm-drawer-text'
	};
	var sizes = {
		radius: '--dadm-radius',
		font_size: '--dadm-font-size',
		badge_radius: '--dadm-badge-radius'
	};
	var shadows = {
		none: 'none',
		soft: '0 12px 32px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(15, 23, 42, 0.08)',
		strong: '0 24px 60px rgba(15, 23, 42, 0.28), 0 4px 12px rgba(15, 23, 42, 0.14)'
	};

	Object.keys( colors ).forEach( function ( key ) {
		api( 'dadm_style[' + key + ']', function ( setting ) {
			setting.bind( function ( value ) {
				root.style.setProperty( colors[ key ], value );
			} );
		} );
	} );

	Object.keys( sizes ).forEach( function ( key ) {
		api( 'dadm_style[' + key + ']', function ( setting ) {
			setting.bind( function ( value ) {
				root.style.setProperty( sizes[ key ], parseInt( value, 10 ) + 'px' );
			} );
		} );
	} );

	api( 'dadm_style[shadow]', function ( setting ) {
		setting.bind( function ( value ) {
			root.style.setProperty( '--dadm-shadow', shadows[ value ] || shadows.soft );
		} );
	} );

	api( 'dadm_style[scheme]', function ( setting ) {
		setting.bind( function ( value ) {
			document.body.classList.remove( 'dadm-scheme-auto', 'dadm-scheme-light', 'dadm-scheme-dark' );
			document.body.classList.add( 'dadm-scheme-' + value );
		} );
	} );
} )( window.wp && window.wp.customize );
