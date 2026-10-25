/* global dadmEditor, wp */
( function () {
	'use strict';

	var cfg = window.dadmEditor || { icons: {}, i18n: {} };
	var picker = null;
	var pickerTarget = null;
	var pickerReturn = null;
	var mediaFrame = null;
	var mediaTarget = null;

	function closest( el, selector ) {
		while ( el && el.nodeType === 1 ) {
			if ( el.matches( selector ) ) {
				return el;
			}
			el = el.parentNode;
		}
		return null;
	}

	function field( wrap, name ) {
		return wrap.querySelector( '[name$="[' + name + ']"]' );
	}

	function updateSummary( wrap ) {
		var bits = [];
		var icon = field( wrap, 'icon' );
		var iconImage = field( wrap, 'icon_image' );
		var badge = field( wrap, 'badge' );
		var type = field( wrap, 'type' );
		var mega = field( wrap, 'mega' );
		var colType = field( wrap, 'col_type' );
		var visLogin = field( wrap, 'vis_login' );
		var visDevice = field( wrap, 'vis_device' );
		var visFrom = field( wrap, 'vis_from' );
		var visTo = field( wrap, 'vis_to' );
		var highlight = field( wrap, 'highlight' );
		var summary = wrap.querySelector( '.dadm-fields-summary' );

		if ( ( icon && icon.value ) || ( iconImage && iconImage.value !== '0' && iconImage.value !== '' ) ) {
			bits.push( cfg.i18n.icon );
		}
		if ( badge && badge.value ) {
			bits.push( cfg.i18n.badge + ' "' + badge.value + '"' );
		}
		if ( type && type.value !== 'default' ) {
			bits.push( type.options[ type.selectedIndex ].text );
		}
		if ( mega && mega.checked ) {
			bits.push( cfg.i18n.mega );
		}
		if ( colType && colType.value !== 'links' ) {
			bits.push( colType.options[ colType.selectedIndex ].text );
		}
		if ( ( visLogin && visLogin.value !== 'all' ) || ( visDevice && visDevice.value !== 'all' ) || ( visFrom && visFrom.value ) || ( visTo && visTo.value ) ) {
			bits.push( cfg.i18n.visibility );
		}
		if ( highlight && highlight.value !== 'none' ) {
			bits.push( cfg.i18n.highlight );
		}
		if ( summary ) {
			summary.textContent = bits.length ? bits.join( ' / ' ) : cfg.i18n.noOptions;
		}
	}

	function imageNode( url ) {
		var img = document.createElement( 'img' );
		img.src = url;
		img.alt = '';
		return img;
	}

	function setIconPreview( wrap, html ) {
		var preview = wrap.querySelector( '.dadm-icon-preview' );
		var clear = wrap.querySelector( '.dadm-clear-icon' );
		if ( ! preview ) {
			return;
		}
		if ( html ) {
			if ( typeof html === 'string' ) {
				preview.innerHTML = html;
			} else {
				preview.innerHTML = '';
				preview.appendChild( html );
			}
			preview.classList.remove( 'is-empty' );
			if ( clear ) {
				clear.hidden = false;
			}
		} else {
			preview.textContent = preview.getAttribute( 'data-none' ) || cfg.i18n.none;
			preview.classList.add( 'is-empty' );
			if ( clear ) {
				clear.hidden = true;
			}
		}
	}

	/* Term and pattern option lists are copied from footer templates the first time a panel opens. */
	function fillLazySelects( wrap ) {
		wrap.querySelectorAll( 'select.dadm-lazy-select' ).forEach( function ( sel ) {
			if ( sel.getAttribute( 'data-filled' ) ) {
				return;
			}
			var tpl = document.getElementById( sel.getAttribute( 'data-template' ) );
			if ( ! tpl ) {
				return;
			}
			var current = sel.value;
			var currentLabel = sel.options[ sel.selectedIndex ] ? sel.options[ sel.selectedIndex ].text : '';
			var first = sel.options[ 0 ] ? sel.options[ 0 ].outerHTML : '';
			sel.innerHTML = first + tpl.innerHTML;
			sel.value = current;
			if ( sel.value !== current && current !== '0' ) {
				var opt = document.createElement( 'option' );
				opt.value = current;
				opt.textContent = currentLabel;
				sel.appendChild( opt );
				sel.value = current;
			}
			sel.setAttribute( 'data-filled', '1' );
		} );
	}

	function syncConditionals( wrap ) {
		var badgeStyle = field( wrap, 'badge_style' );
		var badgeCustom = wrap.querySelector( '.dadm-badge-custom' );
		var visLogin = field( wrap, 'vis_login' );
		var roles = wrap.querySelector( '.dadm-roles' );
		var colType = field( wrap, 'col_type' );
		var colSource = field( wrap, 'col_source' );
		var type = field( wrap, 'type' );

		if ( badgeCustom && badgeStyle ) {
			badgeCustom.hidden = badgeStyle.value !== 'custom';
			badgeCustom.querySelectorAll( 'input' ).forEach( function ( input ) {
				input.disabled = badgeStyle.value !== 'custom';
			} );
		}
		var descShow = wrap.querySelector( '.dadm-f-desc_show' );
		if ( descShow && descShow.checked ) {
			var item = closest( wrap, '.menu-item' );
			var row = item && item.querySelector( '.field-description' );
			if ( row ) {
				row.classList.remove( 'hidden' );
			}
		}
		if ( roles && visLogin ) {
			roles.hidden = visLogin.value !== 'in';
		}
		if ( colType ) {
			wrap.querySelectorAll( '.dadm-col-sub' ).forEach( function ( sub ) {
				sub.hidden = ! sub.classList.contains( 'dadm-col-sub-' + colType.value );
			} );
		}
		if ( colSource ) {
			var termRow = wrap.querySelector( '.dadm-col-term-products' );
			if ( termRow ) {
				termRow.hidden = colSource.value !== 'category';
			}
		}
		if ( type ) {
			wrap.querySelectorAll( '.dadm-type-sub' ).forEach( function ( sub ) {
				sub.hidden = ! sub.classList.contains( 'dadm-type-sub-' + type.value );
			} );
		}
		updateSummary( wrap );
	}

	function initWrap( wrap ) {
		if ( wrap.getAttribute( 'data-dadm-init' ) ) {
			return;
		}
		wrap.setAttribute( 'data-dadm-init', '1' );
		syncConditionals( wrap );
	}

	function initAll() {
		document.querySelectorAll( '.dadm-fields' ).forEach( initWrap );
	}

	/* Icon picker. */
	function openPicker( wrap, opener ) {
		picker = picker || document.getElementById( 'dadm-icon-picker' );
		if ( ! picker ) {
			return;
		}
		pickerTarget = wrap;
		pickerReturn = opener;
		var current = field( wrap, 'icon' ).value;
		picker.querySelectorAll( '.dadm-picker-icon' ).forEach( function ( btn ) {
			btn.setAttribute( 'aria-selected', btn.getAttribute( 'data-icon' ) === current ? 'true' : 'false' );
		} );
		picker.hidden = false;
		document.body.classList.add( 'dadm-picker-open' );
		var search = picker.querySelector( '#dadm-picker-search' );
		if ( search ) {
			search.value = '';
			filterPicker();
			search.focus();
		}
	}

	function closePicker() {
		if ( ! picker || picker.hidden ) {
			return;
		}
		picker.hidden = true;
		document.body.classList.remove( 'dadm-picker-open' );
		if ( pickerReturn ) {
			pickerReturn.focus();
		}
		pickerTarget = null;
		pickerReturn = null;
	}

	function filterPicker() {
		if ( ! picker ) {
			return;
		}
		var q = ( picker.querySelector( '#dadm-picker-search' ).value || '' ).toLowerCase().trim();
		var groupBtn = picker.querySelector( '.dadm-picker-groups .is-active' );
		var group = groupBtn ? groupBtn.getAttribute( 'data-group' ) : '';
		var shown = 0;
		picker.querySelectorAll( '.dadm-picker-icon' ).forEach( function ( btn ) {
			var key = btn.getAttribute( 'data-icon' );
			var words = key + ' ' + ( btn.getAttribute( 'data-keywords' ) || '' );
			var ok = ( ! q || words.indexOf( q ) !== -1 ) && ( ! group || btn.getAttribute( 'data-group' ) === group );
			btn.hidden = ! ok;
			if ( ok ) {
				shown++;
			}
		} );
		var empty = picker.querySelector( '.dadm-picker-empty' );
		if ( empty ) {
			empty.hidden = shown > 0;
		}
	}

	function chooseIcon( key ) {
		if ( ! pickerTarget ) {
			return;
		}
		field( pickerTarget, 'icon' ).value = key;
		field( pickerTarget, 'icon_image' ).value = '0';
		var icon = cfg.icons[ key ];
		setIconPreview( pickerTarget, icon ? '<span class="dadm-icon">' + icon.svg + '</span>' : '' );
		updateSummary( pickerTarget );
		closePicker();
	}

	/* Media picker for icon images and column images. */
	function openMedia( wrap, kind ) {
		if ( ! window.wp || ! wp.media ) {
			return;
		}
		mediaTarget = { wrap: wrap, kind: kind };
		if ( ! mediaFrame ) {
			mediaFrame = wp.media( {
				title: cfg.i18n.chooseImage,
				library: { type: 'image' },
				button: { text: cfg.i18n.useImage },
				multiple: false
			} );
			mediaFrame.on( 'select', function () {
				var attachment = mediaFrame.state().get( 'selection' ).first().toJSON();
				var url = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
				if ( ! mediaTarget ) {
					return;
				}
				if ( mediaTarget.kind === 'icon' ) {
					field( mediaTarget.wrap, 'icon' ).value = '';
					field( mediaTarget.wrap, 'icon_image' ).value = String( attachment.id );
					setIconPreview( mediaTarget.wrap, imageNode( url ) );
				} else {
					field( mediaTarget.wrap, 'col_image' ).value = String( attachment.id );
					var preview = mediaTarget.wrap.querySelector( '.dadm-col-image-preview' );
					var clear = mediaTarget.wrap.querySelector( '.dadm-clear-col-image' );
					if ( preview ) {
						preview.innerHTML = '';
						preview.appendChild( imageNode( url ) );
						preview.classList.remove( 'is-empty' );
					}
					if ( clear ) {
						clear.hidden = false;
					}
				}
				updateSummary( mediaTarget.wrap );
			} );
		}
		mediaFrame.open();
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		var btn;

		btn = closest( t, '.dadm-fields-toggle' );
		if ( btn ) {
			e.preventDefault();
			var wrap = closest( btn, '.dadm-fields' );
			var body = wrap.querySelector( '.dadm-fields-body' );
			var open = body.hidden;
			body.hidden = ! open;
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			wrap.classList.toggle( 'is-open', open );
			initWrap( wrap );
			if ( open ) {
				fillLazySelects( wrap );
			}
			return;
		}

		btn = closest( t, '.dadm-tab-btn' );
		if ( btn ) {
			e.preventDefault();
			var tabs = closest( btn, '.dadm-fields-body' );
			tabs.querySelectorAll( '.dadm-tab-btn' ).forEach( function ( b ) {
				var active = b === btn;
				b.classList.toggle( 'is-active', active );
				b.setAttribute( 'aria-selected', active ? 'true' : 'false' );
			} );
			tabs.querySelectorAll( '.dadm-tab-panel' ).forEach( function ( p ) {
				p.classList.toggle( 'is-active', p.getAttribute( 'data-tab' ) === btn.getAttribute( 'data-tab' ) );
			} );
			return;
		}

		btn = closest( t, '.dadm-pick-icon' );
		if ( btn ) {
			e.preventDefault();
			openPicker( closest( btn, '.dadm-fields' ), btn );
			return;
		}

		btn = closest( t, '.dadm-pick-image' );
		if ( btn ) {
			e.preventDefault();
			openMedia( closest( btn, '.dadm-fields' ), 'icon' );
			return;
		}

		btn = closest( t, '.dadm-clear-icon' );
		if ( btn ) {
			e.preventDefault();
			var w = closest( btn, '.dadm-fields' );
			field( w, 'icon' ).value = '';
			field( w, 'icon_image' ).value = '0';
			setIconPreview( w, '' );
			updateSummary( w );
			return;
		}

		btn = closest( t, '.dadm-pick-col-image' );
		if ( btn ) {
			e.preventDefault();
			openMedia( closest( btn, '.dadm-fields' ), 'col' );
			return;
		}

		btn = closest( t, '.dadm-clear-col-image' );
		if ( btn ) {
			e.preventDefault();
			var cw = closest( btn, '.dadm-fields' );
			field( cw, 'col_image' ).value = '0';
			var cp = cw.querySelector( '.dadm-col-image-preview' );
			if ( cp ) {
				cp.textContent = '';
				cp.classList.add( 'is-empty' );
			}
			btn.hidden = true;
			return;
		}

		btn = closest( t, '.dadm-picker-icon' );
		if ( btn ) {
			e.preventDefault();
			chooseIcon( btn.getAttribute( 'data-icon' ) );
			return;
		}

		btn = closest( t, '.dadm-picker-groups .button' );
		if ( btn ) {
			e.preventDefault();
			btn.parentNode.querySelectorAll( '.button' ).forEach( function ( b ) {
				b.classList.toggle( 'is-active', b === btn );
			} );
			filterPicker();
			return;
		}

		if ( closest( t, '.dadm-picker-close' ) || closest( t, '.dadm-picker-backdrop' ) ) {
			e.preventDefault();
			closePicker();
		}
	} );

	document.addEventListener( 'input', function ( e ) {
		var t = e.target;
		if ( t.id === 'dadm-picker-search' ) {
			filterPicker();
			return;
		}
		var wrap = closest( t, '.dadm-fields' );
		if ( ! wrap ) {
			return;
		}
		var target = t.getAttribute( 'data-target' );
		if ( target ) {
			var hidden = field( wrap, target );
			if ( hidden ) {
				hidden.value = t.value;
			}
		}
	} );

	document.addEventListener( 'change', function ( e ) {
		var wrap = closest( e.target, '.dadm-fields' );
		if ( ! wrap ) {
			return;
		}
		var target = e.target.getAttribute( 'data-target' );
		if ( target ) {
			var hidden = field( wrap, target );
			if ( hidden ) {
				hidden.value = e.target.value;
			}
		}
		syncConditionals( wrap );
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( ! picker || picker.hidden ) {
			return;
		}
		if ( e.key === 'Escape' ) {
			e.preventDefault();
			closePicker();
			return;
		}
		if ( e.key !== 'Tab' ) {
			return;
		}
		/* Keep Tab inside the dialog. */
		var list = Array.prototype.filter.call( picker.querySelectorAll( 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])' ), function ( el ) {
			return el.offsetParent !== null;
		} );
		if ( ! list.length ) {
			return;
		}
		var first = list[ 0 ];
		var last = list[ list.length - 1 ];
		var inside = picker.contains( document.activeElement );
		if ( e.shiftKey && ( ! inside || document.activeElement === first ) ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && ( ! inside || document.activeElement === last ) ) {
			e.preventDefault();
			first.focus();
		}
	} );

	/* Items added through "Add to Menu" arrive by AJAX. */
	var observer = new MutationObserver( function () {
		initAll();
	} );

	document.addEventListener( 'DOMContentLoaded', function () {
		initAll();
		var list = document.getElementById( 'menu-to-edit' );
		if ( list ) {
			observer.observe( list, { childList: true, subtree: true } );
		}
	} );
} )();
