/* global dadmConfig */
( function () {
	'use strict';

	/* A second copy of this file (a theme that inlines it as well) must not bind everything twice. */
	if ( window.dadmMenusLoaded ) {
		return;
	}
	window.dadmMenusLoaded = true;

	var cfg = window.dadmConfig || {};
	var html = document.documentElement;
	var hoverMedia = window.matchMedia ? window.matchMedia( '(hover: hover)' ) : null;
	var supportsHover = hoverMedia ? hoverMedia.matches : true;
	var openOnClick = cfg.openOn === 'click';
	var subCount = 0;
	var readySet = window.WeakSet ? new WeakSet() : null;

	/* Readiness lives off the DOM, so a menu a theme clones after load is initialised too. */
	function markReady( el ) {
		if ( readySet ) {
			if ( readySet.has( el ) ) {
				return false;
			}
			readySet.add( el );
			return true;
		}
		if ( el.getAttribute( 'data-dadm-ready' ) ) {
			return false;
		}
		el.setAttribute( 'data-dadm-ready', '1' );
		return true;
	}

	function isDesktop() {
		return html.classList.contains( 'dadm-desktop' );
	}

	function scopeChild( parent, selector ) {
		var kids = parent.children;
		for ( var i = 0; i < kids.length; i++ ) {
			if ( kids[ i ].matches( selector ) ) {
				return kids[ i ];
			}
		}
		return null;
	}

	if ( openOnClick ) {
		html.classList.add( 'dadm-click' );
	}
	if ( ! supportsHover ) {
		html.classList.add( 'dadm-nohover' );
	}

	/* ------------------------------------------------------------ */
	/* Submenus, mega panels, toggles, keyboard                       */
	/* ------------------------------------------------------------ */
	function positionMega( li ) {
		if ( ! isDesktop() || ! li.classList.contains( 'dadm-mega-w-full' ) ) {
			return;
		}
		var panel = scopeChild( li, 'ul.sub-menu' );
		var menu = li.closest( '.dadm-menu' );
		if ( ! panel || ! menu ) {
			return;
		}
		var rect = menu.getBoundingClientRect();
		panel.style.setProperty( '--dadm-full-left', ( -rect.left ) + 'px' );
		panel.style.setProperty( '--dadm-full-width', html.clientWidth + 'px' );
	}

	function flipIfOverflow( li ) {
		if ( ! isDesktop() || li.classList.contains( 'dadm-mega' ) ) {
			return;
		}
		var sub = scopeChild( li, 'ul.sub-menu' ) || scopeChild( li, '.dadm-panel' );
		if ( ! sub ) {
			return;
		}
		li.classList.remove( 'dadm-flip' );
		var r = sub.getBoundingClientRect();
		/* Panels hang from the right edge of their item, lists from the left. */
		var overflow = sub.classList.contains( 'dadm-panel' ) ? r.left < 8 : r.right > html.clientWidth - 8;
		if ( overflow ) {
			li.classList.add( 'dadm-flip' );
		}
	}

	function setExpanded( li, open ) {
		var controls = [ scopeChild( li, 'a' ), scopeChild( li, '.dadm-toggle' ) ];
		controls.forEach( function ( el ) {
			if ( el && el.hasAttribute( 'aria-expanded' ) ) {
				el.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			}
		} );
	}

	function setOpen( li, open ) {
		if ( li.classList.contains( 'dadm-open' ) === open ) {
			return;
		}
		if ( open ) {
			positionMega( li );
		}
		li.classList.toggle( 'dadm-open', open );
		setExpanded( li, open );
		if ( open ) {
			flipIfOverflow( li );
		} else {
			li.querySelectorAll( 'li.dadm-open' ).forEach( function ( child ) {
				child.classList.remove( 'dadm-open' );
				setExpanded( child, false );
			} );
		}
	}

	/* A panel that is still transitioning from visibility:hidden refuses focus; retry over a few frames. */
	function focusFirst( li ) {
		var first = li.querySelector( 'ul.sub-menu a, .dadm-panel a, .dadm-col-body a' );
		var attempts = 0;
		if ( ! first ) {
			return;
		}
		( function tryFocus() {
			first.focus();
			if ( document.activeElement !== first && attempts < 12 ) {
				attempts++;
				setTimeout( tryFocus, 50 );
			}
		} )();
	}

	function closeAll( except ) {
		document.querySelectorAll( '.dadm-menu li.dadm-open' ).forEach( function ( li ) {
			if ( except && except.contains( li ) ) {
				return;
			}
			if ( li.closest( '.dadm-drawer, .dadm-vertical' ) ) {
				return;
			}
			setOpen( li, false );
		} );
	}

	function closeSiblings( li ) {
		var parent = li.parentNode;
		if ( ! parent ) {
			return;
		}
		Array.prototype.forEach.call( parent.children, function ( sib ) {
			if ( sib !== li && sib.classList && sib.classList.contains( 'dadm-open' ) ) {
				setOpen( sib, false );
			}
		} );
	}

	function initItem( li, accordion, pluginCtx ) {
		var link = scopeChild( li, 'a' );
		var toggle = scopeChild( li, '.dadm-toggle' );
		var sub = scopeChild( li, 'ul.sub-menu' ) || scopeChild( li, '.dadm-panel' );

		/* A parent whose submenu the theme did not print (depth limit) has nothing to open. */
		if ( ! sub ) {
			return;
		}
		if ( ! sub.id || document.getElementById( sub.id ) !== sub ) {
			subCount += 1;
			sub.id = 'dadm-sub-' + subCount;
		}
		[ link, toggle ].forEach( function ( el ) {
			if ( el && el.hasAttribute( 'aria-expanded' ) ) {
				el.setAttribute( 'aria-controls', sub.id );
			}
		} );
		var hoverable = ! accordion && supportsHover && ! openOnClick;
		var tIn;
		var tOut;

		if ( hoverable ) {
			li.addEventListener( 'mouseenter', function () {
				if ( ! isDesktop() ) {
					return;
				}
				clearTimeout( tOut );
				positionMega( li );
				tIn = setTimeout( function () {
					setOpen( li, true );
				}, cfg.hoverDelay || 0 );
			} );
			li.addEventListener( 'mouseleave', function () {
				clearTimeout( tIn );
				tOut = setTimeout( function () {
					if ( ! li.contains( document.activeElement ) || document.activeElement === document.body ) {
						setOpen( li, false );
					}
				}, 160 );
			} );
		}

		if ( toggle ) {
			toggle.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				var open = ! li.classList.contains( 'dadm-open' );
				if ( open && ! accordion ) {
					closeSiblings( li );
				}
				setOpen( li, open );
			} );
		}

		if ( link ) {
			var lastPointer = '';
			link.addEventListener( 'pointerdown', function ( e ) {
				lastPointer = e.pointerType || '';
			} );
			link.addEventListener( 'click', function ( e ) {
				var noHref = ! link.hasAttribute( 'href' );
				var open = li.classList.contains( 'dadm-open' );
				/* A finger on a hover capable screen (a touch laptop) taps to open, like a phone. */
				var touch = lastPointer === 'touch' || lastPointer === 'pen';
				lastPointer = '';
				/* Below the breakpoint a theme menu keeps the theme's own mobile behaviour. */
				var themeMobile = ! pluginCtx && ! isDesktop();
				var tapToOpen = noHref || ( ! themeMobile && ( accordion || openOnClick || ! supportsHover || ! isDesktop() || touch ) );
				if ( ! tapToOpen ) {
					return;
				}
				if ( noHref || ! open ) {
					e.preventDefault();
					if ( ! accordion ) {
						closeSiblings( li );
					}
					setOpen( li, ! open );
				}
			} );
			link.addEventListener( 'keydown', function ( e ) {
				var noHref = ! link.hasAttribute( 'href' );
				if ( e.key === 'ArrowDown' || ( noHref && ( e.key === ' ' || e.key === 'Enter' ) ) ) {
					e.preventDefault();
					if ( ! accordion ) {
						closeSiblings( li );
					}
					if ( noHref && e.key !== 'ArrowDown' ) {
						setOpen( li, ! li.classList.contains( 'dadm-open' ) );
						return;
					}
					setOpen( li, true );
					focusFirst( li );
				}
			} );
		}

		li.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && li.classList.contains( 'dadm-open' ) ) {
				e.stopPropagation();
				setOpen( li, false );
				( toggle || link ).focus();
			}
		} );

		li.addEventListener( 'focusout', function ( e ) {
			if ( accordion || ! e.relatedTarget ) {
				return;
			}
			if ( ! li.contains( e.relatedTarget ) ) {
				setOpen( li, false );
			}
		} );
	}

	/* Arrow keys: Left/Right along a horizontal bar, Up/Down inside lists, Right opens, Left closes. */
	function arrowKeys( e, menu, accordion ) {
		var keys = [ 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End' ];
		if ( keys.indexOf( e.key ) === -1 || e.defaultPrevented ) {
			return;
		}
		var target = e.target;
		if ( ! target.matches( 'a, button.dadm-toggle' ) ) {
			return;
		}
		var li = target.closest( 'li' );
		var list = li && li.parentElement;
		if ( ! list ) {
			return;
		}
		var horizontal = list === menu && ! accordion && isDesktop();
		var controls = Array.prototype.filter.call( list.children, function ( c ) {
			return c.tagName === 'LI' && ( scopeChild( c, 'a' ) || scopeChild( c, 'button' ) );
		} ).map( function ( c ) {
			return scopeChild( c, 'a' ) || scopeChild( c, 'button' );
		} );
		var idx = controls.indexOf( scopeChild( li, 'a' ) || scopeChild( li, 'button' ) );
		var next = null;
		var hasChildren = li.classList.contains( 'menu-item-has-children' ) || li.classList.contains( 'dadm-has-panel' );

		if ( ! controls.length || idx === -1 ) {
			return;
		}
		if ( horizontal ) {
			if ( e.key === 'ArrowRight' ) {
				next = controls[ ( idx + 1 ) % controls.length ];
			} else if ( e.key === 'ArrowLeft' ) {
				next = controls[ ( idx - 1 + controls.length ) % controls.length ];
			} else if ( e.key === 'Home' ) {
				next = controls[ 0 ];
			} else if ( e.key === 'End' ) {
				next = controls[ controls.length - 1 ];
			} else if ( e.key === 'ArrowUp' && li.classList.contains( 'dadm-open' ) ) {
				e.preventDefault();
				setOpen( li, false );
				return;
			}
		} else if ( e.key === 'ArrowDown' ) {
			next = controls[ ( idx + 1 ) % controls.length ];
		} else if ( e.key === 'ArrowUp' ) {
			next = controls[ ( idx - 1 + controls.length ) % controls.length ];
		} else if ( e.key === 'ArrowRight' ) {
			e.preventDefault();
			if ( hasChildren ) {
				setOpen( li, true );
				focusFirst( li );
			}
			return;
		} else if ( e.key === 'ArrowLeft' ) {
			var parentLi = list.closest( 'li' );
			e.preventDefault();
			if ( parentLi ) {
				setOpen( parentLi, false );
				var back = scopeChild( parentLi, 'a' ) || scopeChild( parentLi, 'button' );
				if ( ! back ) {
					/* A column without a heading link: go back to the mega item itself. */
					var mega = parentLi.closest( 'li.dadm-mega' );
					back = mega ? scopeChild( mega, 'a' ) : null;
				}
				if ( back ) {
					back.focus();
				}
			}
			return;
		} else if ( e.key === 'Home' ) {
			next = controls[ 0 ];
		} else if ( e.key === 'End' ) {
			next = controls[ controls.length - 1 ];
		}
		if ( next ) {
			e.preventDefault();
			next.focus();
		}
	}

	function initMenus() {
		document.querySelectorAll( '.dadm-menu' ).forEach( function ( menu ) {
			if ( ! markReady( menu ) ) {
				return;
			}
			var accordion = menu.classList.contains( 'dadm-vertical' ) || menu.classList.contains( 'dadm-drawer' );
			var pluginCtx = accordion || menu.classList.contains( 'dadm-bar' );
			menu.querySelectorAll( 'li.menu-item-has-children, li.dadm-has-panel' ).forEach( function ( li ) {
				initItem( li, accordion, pluginCtx );
			} );
			menu.addEventListener( 'keydown', function ( e ) {
				arrowKeys( e, menu, accordion );
			} );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest( '.dadm-menu' ) ) {
			closeAll();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) {
			closeAll();
		}
	} );

	/* ------------------------------------------------------------ */
	/* Breakpoint changes                                            */
	/* ------------------------------------------------------------ */
	var bpMedia = window.matchMedia ? window.matchMedia( '(min-width:' + ( cfg.breakpoint || 992 ) + 'px)' ) : null;

	function onBreakpoint() {
		if ( bpMedia ) {
			html.classList.toggle( 'dadm-desktop', bpMedia.matches );
			html.classList.toggle( 'dadm-mobile', ! bpMedia.matches );
		}
		document.querySelectorAll( '.dadm-menu li.dadm-open' ).forEach( function ( li ) {
			if ( ! li.closest( '.dadm-drawer, .dadm-vertical' ) ) {
				setOpen( li, false );
			}
		} );
	}

	if ( bpMedia ) {
		if ( bpMedia.addEventListener ) {
			bpMedia.addEventListener( 'change', onBreakpoint );
		} else if ( bpMedia.addListener ) {
			bpMedia.addListener( onBreakpoint );
		}
		if ( ! html.classList.contains( 'dadm-desktop' ) && ! html.classList.contains( 'dadm-mobile' ) ) {
			onBreakpoint();
		}
	}

	window.addEventListener( 'resize', function () {
		document.querySelectorAll( '.dadm-menu li.dadm-mega.dadm-open' ).forEach( positionMega );
	} );

	/* ------------------------------------------------------------ */
	/* Off-canvas drawer                                             */
	/* ------------------------------------------------------------ */
	function initOffcanvas() {
		var drawer = document.getElementById( 'dadm-offcanvas' );
		var backdrop = document.querySelector( '.dadm-oc-backdrop' );
		if ( ! drawer || ! backdrop ) {
			return;
		}
		var focusables = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
		var lastFocus = null;
		var closing = null;
		var bodyPad = '';

		function triggers( open ) {
			document.querySelectorAll( '[data-dadm-open]' ).forEach( function ( b ) {
				b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
		}

		function open( trigger ) {
			clearTimeout( closing );
			lastFocus = trigger || document.activeElement;
			drawer.hidden = false;
			backdrop.hidden = false;
			void drawer.offsetWidth;
			drawer.classList.add( 'is-open' );
			backdrop.classList.add( 'is-visible' );
			/* Keep the page width when the scrollbar goes, so nothing jumps sideways. */
			var gap = window.innerWidth - html.clientWidth;
			bodyPad = document.body.style.paddingRight;
			if ( gap > 0 ) {
				document.body.style.paddingRight = gap + 'px';
			}
			document.body.classList.add( 'dadm-oc-open' );
			triggers( true );
			var first = drawer.querySelector( '.dadm-oc-close' ) || drawer.querySelector( focusables );
			if ( first ) {
				first.focus();
			}
		}

		function close() {
			if ( drawer.hidden ) {
				return;
			}
			drawer.classList.remove( 'is-open' );
			backdrop.classList.remove( 'is-visible' );
			document.body.classList.remove( 'dadm-oc-open' );
			document.body.style.paddingRight = bodyPad || '';
			triggers( false );
			closing = setTimeout( function () {
				drawer.hidden = true;
				backdrop.hidden = true;
			}, 300 );
			if ( lastFocus && typeof lastFocus.focus === 'function' ) {
				lastFocus.focus();
			}
		}

		document.addEventListener( 'click', function ( e ) {
			var trigger = e.target.closest( '[data-dadm-open]' );
			if ( trigger ) {
				e.preventDefault();
				if ( drawer.hidden ) {
					open( trigger );
				} else {
					close();
				}
				return;
			}
			if ( e.target.closest( '.dadm-oc-close' ) || e.target === backdrop ) {
				e.preventDefault();
				close();
			}
		} );

		drawer.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				e.preventDefault();
				e.stopPropagation();
				close();
				return;
			}
			if ( e.key !== 'Tab' ) {
				return;
			}
			var list = Array.prototype.filter.call( drawer.querySelectorAll( focusables ), function ( el ) {
				return el.offsetParent !== null;
			} );
			if ( ! list.length ) {
				return;
			}
			var first = list[ 0 ];
			var last = list[ list.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		} );

		/* The theme's own menu button can open this drawer instead of the theme's menu. */
		var trigger = ( cfg.offcanvas && cfg.offcanvas.trigger ) || '';
		if ( trigger ) {
			document.addEventListener( 'click', function ( e ) {
				var t = null;
				try {
					t = e.target.closest( trigger );
				} catch ( err ) {
					t = null;
				}
				if ( ! t || t.closest( '#dadm-offcanvas' ) ) {
					return;
				}
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();
				if ( drawer.hidden ) {
					open( t );
				} else {
					close();
				}
			}, true );
		}

		if ( bpMedia ) {
			var onChange = function () {
				var floating = document.querySelector( '.dadm-burger-floating' );
				if ( bpMedia.matches && ! drawer.hidden && floating && floating.classList.contains( 'dadm-mobile-only' ) ) {
					close();
				}
			};
			if ( bpMedia.addEventListener ) {
				bpMedia.addEventListener( 'change', onChange );
			}
		}
	}

	/* ------------------------------------------------------------ */
	/* Live search                                                   */
	/* ------------------------------------------------------------ */
	function initSearch( form ) {
		if ( ! markReady( form ) ) {
			return;
		}

		var input = form.querySelector( '.dadm-search-input' );
		var results = form.querySelector( '.dadm-search-results' );
		var openBtn = form.querySelector( '.dadm-search-open' );
		var search = cfg.search || {};
		var live = form.getAttribute( 'data-live' ) === '1' && search.live && search.url && window.fetch;
		var scope = form.getAttribute( 'data-scope' ) || 'all';
		var timer = null;
		var controller = null;
		var items = [];
		var active = -1;
		var lastQuery = '';

		if ( ! input || ! results ) {
			return;
		}

		function setExpandOpen( open ) {
			if ( ! openBtn ) {
				return;
			}
			form.classList.toggle( 'dadm-search-open', open );
			openBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open ) {
				input.focus();
			} else {
				hide();
			}
		}

		if ( openBtn ) {
			openBtn.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				setExpandOpen( ! form.classList.contains( 'dadm-search-open' ) );
			} );
		}

		function hide() {
			results.hidden = true;
			results.innerHTML = '';
			input.setAttribute( 'aria-expanded', 'false' );
			items = [];
			active = -1;
		}

		function setActive( index ) {
			active = index;
			items.forEach( function ( el, i ) {
				el.classList.toggle( 'is-active', i === active );
				el.setAttribute( 'aria-selected', i === active ? 'true' : 'false' );
			} );
			if ( active >= 0 ) {
				input.setAttribute( 'aria-activedescendant', items[ active ].id );
			} else {
				input.removeAttribute( 'aria-activedescendant' );
			}
		}

		function render( rows ) {
			results.innerHTML = '';
			items = [];
			active = -1;
			if ( ! rows.length ) {
				var empty = document.createElement( 'p' );
				empty.className = 'dadm-sr-empty';
				empty.textContent = ( cfg.i18n && cfg.i18n.noResults ) || '';
				results.appendChild( empty );
			}
			rows.forEach( function ( row, i ) {
				var a = document.createElement( 'a' );
				a.className = 'dadm-sr-item';
				a.href = row.url;
				a.id = results.id + '-' + i;
				a.setAttribute( 'role', 'option' );
				a.setAttribute( 'aria-selected', 'false' );
				if ( row.thumb ) {
					var img = document.createElement( 'img' );
					img.className = 'dadm-sr-thumb';
					img.src = row.thumb;
					img.alt = '';
					img.loading = 'lazy';
					a.appendChild( img );
				}
				var text = document.createElement( 'span' );
				var title = document.createElement( 'span' );
				title.className = 'dadm-sr-title';
				title.textContent = row.title;
				var meta = document.createElement( 'span' );
				meta.className = 'dadm-sr-meta';
				meta.textContent = row.price ? row.type + ' - ' + row.price : row.type;
				text.appendChild( title );
				text.appendChild( meta );
				a.appendChild( text );
				a.addEventListener( 'mousemove', function () {
					if ( active !== i ) {
						setActive( i );
					}
				} );
				results.appendChild( a );
				items.push( a );
			} );
			results.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
		}

		function run( q ) {
			if ( controller ) {
				controller.abort();
			}
			controller = window.AbortController ? new AbortController() : null;
			var url = search.url + ( search.url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'q=' + encodeURIComponent( q ) + '&scope=' + encodeURIComponent( scope );
			fetch( url, { credentials: 'same-origin', signal: controller ? controller.signal : undefined } )
				.then( function ( r ) {
					return r.ok ? r.json() : null;
				} )
				.then( function ( data ) {
					if ( data && q === lastQuery ) {
						render( Array.isArray( data.results ) ? data.results : [] );
					}
				} )
				.catch( function () {} );
		}

		input.addEventListener( 'input', function () {
			if ( ! live ) {
				return;
			}
			var q = input.value.trim();
			lastQuery = q;
			clearTimeout( timer );
			if ( q.length < ( search.min || 2 ) ) {
				hide();
				return;
			}
			timer = setTimeout( function () {
				run( q );
			}, 250 );
		} );

		input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				if ( ! results.hidden ) {
					e.preventDefault();
					hide();
				} else if ( openBtn && form.classList.contains( 'dadm-search-open' ) ) {
					e.preventDefault();
					setExpandOpen( false );
					openBtn.focus();
				}
				return;
			}
			if ( results.hidden || ! items.length ) {
				return;
			}
			if ( e.key === 'ArrowDown' ) {
				e.preventDefault();
				setActive( ( active + 1 ) % items.length );
			} else if ( e.key === 'ArrowUp' ) {
				e.preventDefault();
				setActive( active <= 0 ? items.length - 1 : active - 1 );
			} else if ( e.key === 'Enter' && active >= 0 ) {
				e.preventDefault();
				window.location.href = items[ active ].href;
			}
		} );

		document.addEventListener( 'click', function ( e ) {
			if ( form.contains( e.target ) ) {
				return;
			}
			if ( ! results.hidden ) {
				hide();
			}
			if ( openBtn && form.classList.contains( 'dadm-search-open' ) ) {
				setExpandOpen( false );
			}
		} );
	}

	function initSearches() {
		document.querySelectorAll( '.dadm-search' ).forEach( initSearch );
	}

	/* ------------------------------------------------------------ */
	/* Sticky header                                                 */
	/* ------------------------------------------------------------ */
	function initSticky() {
		var s = cfg.sticky || {};
		var targets = [];

		if ( s.enable && s.selector ) {
			try {
				var el = document.querySelector( s.selector );
				var pos = el ? getComputedStyle( el ).position : '';
				/* A header the theme already keeps on screen is left alone. */
				if ( el && pos !== 'sticky' && pos !== 'fixed' && ! transformed( el ) ) {
					targets.push( { el: el, offset: s.offset || 0, shrink: !! s.shrink, mobile: !! s.mobile } );
				}
			} catch ( err ) {
				targets = [];
			}
		}
		document.querySelectorAll( '[data-dadm-sticky]' ).forEach( function ( el ) {
			targets.push( { el: el, offset: 0, shrink: true, mobile: true } );
		} );
		if ( ! targets.length ) {
			return;
		}

		targets.forEach( function ( t ) {
			t.ph = document.createElement( 'div' );
			t.ph.className = 'dadm-sticky-placeholder';
			t.el.parentNode.insertBefore( t.ph, t.el );
			t.stuck = false;
			t.top = 0;
			t.height = 0;
		} );

		/* position: fixed inside a transformed wrapper sticks to the wrapper, not the viewport. */
		function transformed( el ) {
			var p = el.parentElement;
			while ( p && p !== document.body ) {
				var tr = getComputedStyle( p ).transform;
				if ( tr && tr !== 'none' ) {
					return true;
				}
				p = p.parentElement;
			}
			return false;
		}

		function adminBar() {
			var bar = document.getElementById( 'wpadminbar' );
			if ( ! bar ) {
				return 0;
			}
			return getComputedStyle( bar ).position === 'fixed' ? bar.offsetHeight : 0;
		}

		function measure() {
			targets.forEach( function ( t ) {
				if ( ! t.stuck ) {
					t.top = t.el.getBoundingClientRect().top + window.pageYOffset;
					t.height = t.el.offsetHeight;
				}
			} );
		}

		function update() {
			var y = window.pageYOffset;
			var bar = adminBar();
			targets.forEach( function ( t ) {
				var allowed = t.mobile || isDesktop();
				var threshold = t.top - bar - t.offset;
				if ( allowed && y > threshold ) {
					if ( ! t.stuck ) {
						t.stuck = true;
						t.ph.style.height = t.height + 'px';
						t.ph.style.display = 'block';
						t.topSet = ( bar + t.offset ) + 'px';
						t.el.style.setProperty( '--dadm-sticky-top', t.topSet );
						var bg = getComputedStyle( t.el ).backgroundColor;
						if ( ! bg || bg === 'transparent' || bg === 'rgba(0, 0, 0, 0)' ) {
							t.el.style.backgroundColor = 'var(--dadm-panel-bg, #fff)';
							t.bgSet = true;
						}
						t.el.classList.add( 'dadm-stuck' );
					}
					/* The admin bar changes height across 782px while the header is stuck. */
					var top = ( bar + t.offset ) + 'px';
					if ( t.topSet !== top ) {
						t.topSet = top;
						t.el.style.setProperty( '--dadm-sticky-top', top );
					}
					if ( t.shrink ) {
						t.el.classList.toggle( 'dadm-shrink', y > threshold + 80 );
					}
				} else if ( t.stuck ) {
					t.stuck = false;
					t.el.classList.remove( 'dadm-stuck', 'dadm-shrink' );
					t.ph.style.display = 'none';
					if ( t.bgSet ) {
						t.el.style.backgroundColor = '';
						t.bgSet = false;
					}
				}
			} );
		}

		var ticking = false;
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( function () {
					update();
					ticking = false;
				} );
			}
		}, { passive: true } );

		window.addEventListener( 'resize', function () {
			/* Measure from the natural position: a stuck header is put back in flow for the measurement. */
			targets.forEach( function ( t ) {
				if ( t.stuck ) {
					t.el.classList.remove( 'dadm-stuck' );
					t.ph.style.display = 'none';
					t.top = t.el.getBoundingClientRect().top + window.pageYOffset;
					t.height = t.el.offsetHeight;
					t.ph.style.height = t.height + 'px';
					t.ph.style.display = 'block';
					t.el.classList.add( 'dadm-stuck' );
				}
			} );
			measure();
			update();
		} );

		if ( window.ResizeObserver ) {
			targets.forEach( function ( t ) {
				new ResizeObserver( function () {
					if ( t.stuck ) {
						t.ph.style.height = t.el.offsetHeight + 'px';
					} else {
						measure();
					}
				} ).observe( t.el );
			} );
		}

		measure();
		update();
		window.addEventListener( 'load', function () {
			measure();
			update();
		} );
	}

	/* ------------------------------------------------------------ */
	/* Boot                                                          */
	/* ------------------------------------------------------------ */
	function boot() {
		initMenus();
		initSearches();
		initOffcanvas();
		initSticky();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}

	/* Menus injected later (AJAX, block editor previews). */
	if ( window.MutationObserver ) {
		var pending = null;
		new MutationObserver( function () {
			clearTimeout( pending );
			pending = setTimeout( function () {
				initMenus();
				initSearches();
			}, 100 );
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}
} )();
