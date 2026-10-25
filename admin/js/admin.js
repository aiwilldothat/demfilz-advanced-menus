/* global dadmAdmin */
( function () {
	'use strict';

	function showTab( key ) {
		document.querySelectorAll( '.dadm-nav-tabs .nav-tab' ).forEach( function ( a ) {
			a.classList.toggle( 'nav-tab-active', a.getAttribute( 'data-tab' ) === key );
		} );
		document.querySelectorAll( '.dadm-panel' ).forEach( function ( p ) {
			p.classList.toggle( 'is-active', p.getAttribute( 'data-tab' ) === key );
		} );
		var form = document.querySelector( '.dadm-form' );
		if ( form ) {
			var url = new URL( form.getAttribute( 'action' ), window.location.href );
			url.searchParams.set( 'tab', key );
			form.setAttribute( 'action', url.toString() );
		}
		if ( window.history && window.history.replaceState ) {
			var page = new URL( window.location.href );
			page.searchParams.set( 'tab', key );
			window.history.replaceState( null, '', page.toString() );
		}
	}

	function syncDepends() {
		document.querySelectorAll( '.dadm-sub-fields[data-depends]' ).forEach( function ( box ) {
			var control = document.getElementById( box.getAttribute( 'data-depends' ) );
			if ( control ) {
				box.hidden = control.value !== box.getAttribute( 'data-value' );
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.dadm-nav-tabs .nav-tab' ).forEach( function ( a ) {
			a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				showTab( a.getAttribute( 'data-tab' ) );
			} );
		} );

		document.querySelectorAll( '.dadm-sub-fields[data-depends]' ).forEach( function ( box ) {
			var control = document.getElementById( box.getAttribute( 'data-depends' ) );
			if ( control ) {
				control.addEventListener( 'change', syncDepends );
			}
		} );
		syncDepends();

		var reset = document.querySelector( '.dadm-reset-form' );
		if ( reset ) {
			reset.addEventListener( 'submit', function ( e ) {
				if ( ! window.confirm( ( window.dadmAdmin && dadmAdmin.confirmReset ) || 'Reset settings?' ) ) {
					e.preventDefault();
				}
			} );
		}
	} );
} )();
