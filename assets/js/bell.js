/*! WP ULike - v5.2.11
 *  https://wpulike.com
 *  TechnoWich 2026;
 */


/* ================== assets/js/src/bell.js =================== */


/**
 * WP ULike notification bell.
 *
 * Cached pages are the same for everyone, so all a page holds is a hidden
 * button. This script shows it when the member cookie is there and asks for
 * the unread number, at most once a minute per browser: the answer is shared
 * between pages and tabs. There is no polling. The panel and its stylesheet
 * are created when a member first reaches for the bell.
 */
( function ( window, document ) {
	'use strict';

	var cfg = window.wpUlikeBell;
	if ( ! cfg || window.wpUlikeBellReady ) {
		return;
	}
	// For add-ons that show the same notifications elsewhere.
	var api = window.wpUlikeBellReady = {};

	var ROOT = '[data-wp-ulike-bell]';
	var MOBILE = 600;
	var i18n = cfg.i18n;
	var html = document.documentElement;

	var member = readCookie();
	var state = { count: 0, badge: '0', label: '', at: 0 };
	var nonce = '';
	var counting = null;

	var panel = null;
	var parts = {};
	var opener = null;
	var opened = false;
	var styles = null;
	var lists = [];
	var relative = null;

	try {
		relative = new Intl.RelativeTimeFormat( cfg.locale.replace( /_/g, '-' ), { numeric: 'auto' } );
	} catch ( e ) {}

	/* Small helpers ----------------------------------------------------- */

	function readCookie() {
		var match = document.cookie.match( new RegExp( '(?:^|; )' + cfg.cookie + '=(\\w+)' ) );
		return match ? match[ 1 ] : '';
	}

	function el( tag, className, text ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function button( className, text, onClick ) {
		var node = el( 'button', className, text );
		node.type = 'button';
		node.addEventListener( 'click', onClick );
		return node;
	}

	function safeUrl( url ) {
		return /^https?:\/\//i.test( url || '' ) ? url : '';
	}

	function emit( name, detail ) {
		document.dispatchEvent( new CustomEvent( 'wp-ulike-bell:' + name, { detail: detail } ) );
	}

	function bells() {
		return Array.prototype.slice.call( document.querySelectorAll( ROOT ) );
	}

	/* Server ------------------------------------------------------------ */

	function answer( response ) {
		return response.json().then( function ( json ) {
			if ( json && json.success ) {
				return json.data;
			}
			var error = new Error( 'bell' );
			error.nonce = json && json.data && json.data.nonce;
			throw error;
		} );
	}

	function get( action, data ) {
		var query = new URLSearchParams( data || {} );
		query.set( 'action', 'wp_ulike_bell_' + action );
		query.set( 'locale', cfg.locale );
		return window
			.fetch( cfg.ajaxUrl + '?' + query, { credentials: 'same-origin', cache: 'no-store' } )
			.then( answer )
			.then( accept );
	}

	/**
	 * Changes need a nonce. One that expired while the page was open or cached
	 * comes back with a fresh one, and the change is sent once more.
	 */
	function send( action, data, retried ) {
		var body = new URLSearchParams( data || {} );
		body.set( 'action', 'wp_ulike_bell_' + action );
		body.set( 'nonce', nonce );
		body.set( 'locale', cfg.locale );
		return window
			.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', keepalive: true, body: body } )
			.then( answer )
			.catch( function ( error ) {
				if ( error.nonce && ! retried ) {
					nonce = error.nonce;
					return send( action, data, true );
				}
				throw error;
			} )
			.then( accept );
	}

	/**
	 * Every answer carries the badge, so any of them keeps all bells right.
	 */
	function accept( data ) {
		if ( ! data.member ) {
			signedOut();
			return data;
		}
		nonce = data.nonce || nonce;
		state = { count: data.count, badge: data.badge, label: data.label, at: Date.now() };
		save();
		paint();
		return data;
	}

	/* Badge ------------------------------------------------------------- */

	function storeKey() {
		return 'wpUlikeBell:' + cfg.site + ':' + member + ':' + cfg.locale;
	}

	function save() {
		try {
			window.localStorage.setItem( storeKey(), JSON.stringify( state ) );
		} catch ( e ) {}
	}

	function restore( raw ) {
		try {
			var saved = JSON.parse( raw || window.localStorage.getItem( storeKey() ) || 'null' );
			if ( saved && saved.at > state.at ) {
				state = saved;
			}
		} catch ( e ) {}
	}

	function paint() {
		html.classList.toggle( 'wp-ulike-has-member', !! member );
		bells().forEach( function ( bell ) {
			var control = bell.querySelector( '.wp-ulike-bell__button' );
			var badge = bell.querySelector( '.wp-ulike-bell__badge' );
			if ( ! control || ! badge ) {
				return;
			}
			var name = control.getAttribute( 'data-name' );
			if ( null === name ) {
				name = control.getAttribute( 'aria-label' ) || i18n.title;
				control.setAttribute( 'data-name', name );
			}
			badge.hidden = ! state.count;
			badge.textContent = state.count ? state.badge : '';
			control.setAttribute( 'aria-label', state.count ? name + ', ' + state.label : name );
		} );
		if ( parts.readAll ) {
			parts.readAll.hidden = ! state.count;
		}
		emit( 'count', state.count );
	}

	function stale() {
		return Date.now() - state.at > cfg.refresh * 1000;
	}

	function refresh() {
		if ( ! member || counting || ! stale() || ! document.querySelector( ROOT ) ) {
			return;
		}
		counting = get( 'count' )
			.catch( function () {
				// Offline or busy: keep the last number and try on a later page.
			} )
			.then( function () {
				counting = null;
			} );
	}

	function signedOut() {
		member = '';
		state = { count: 0, badge: '0', label: '', at: 0 };
		lists.forEach( function ( list ) {
			list.message( i18n.signedOut );
		} );
		// An open panel keeps its bell until it is closed.
		if ( ! opened ) {
			paint();
		}
	}

	/* Panel ------------------------------------------------------------- */

	function loadStyles() {
		if ( ! styles ) {
			styles = new Promise( function ( resolve ) {
				var link = el( 'link' );
				link.rel = 'stylesheet';
				link.href = cfg.css;
				link.onload = link.onerror = resolve;
				document.head.appendChild( link );
			} );
		}
		return styles;
	}

	function build() {
		panel = el( 'div', 'wp-ulike-bell-panel' );
		panel.setAttribute( 'role', 'dialog' );
		panel.setAttribute( 'aria-modal', 'true' );
		panel.setAttribute( 'aria-label', i18n.title );
		panel.tabIndex = -1;
		panel.hidden = true;

		var head = el( 'div', 'wp-ulike-bell-panel__head' );
		head.appendChild( el( 'span', 'wp-ulike-bell-panel__title', i18n.title ) );
		parts.readAll = button( 'wp-ulike-bell-panel__text-button', i18n.readAll, readAll );
		parts.settings = el( 'a', 'wp-ulike-bell-panel__icon-button is-settings' );
		parts.settings.hidden = true;
		parts.close = button( 'wp-ulike-bell-panel__icon-button is-close', '', close );
		parts.close.setAttribute( 'aria-label', i18n.close );
		head.appendChild( parts.readAll );
		head.appendChild( parts.settings );
		head.appendChild( parts.close );

		parts.body = el( 'div', 'wp-ulike-bell-panel__body' );
		parts.foot = el( 'a', 'wp-ulike-bell-panel__foot' );
		parts.foot.hidden = true;

		panel.appendChild( head );
		panel.appendChild( parts.body );
		panel.appendChild( parts.foot );

		parts.shade = el( 'div', 'wp-ulike-bell-shade' );
		parts.shade.hidden = true;
		parts.shade.addEventListener( 'click', close );

		// Outside the header, so nothing there can cut it off.
		document.body.appendChild( parts.shade );
		document.body.appendChild( panel );

		panel.addEventListener( 'keydown', onKey );
		// A link to somewhere on this page: step aside.
		panel.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( 'a[href]' );
			if ( link && link.hash && link.href.split( '#' )[ 0 ] === window.location.href.split( '#' )[ 0 ] ) {
				close( true );
			}
		} );
		parts.list = createList( parts.body, { home: panel, scrolls: true, loaded: links } );
	}

	/**
	 * The page may be dark whatever the system prefers, so look at the page.
	 */
	function isDark() {
		if ( 'dark' === cfg.theme || 'light' === cfg.theme ) {
			return 'dark' === cfg.theme;
		}
		var nodes = [ document.body, html ];
		for ( var i = 0; i < nodes.length; i++ ) {
			var rgb = ( window.getComputedStyle( nodes[ i ] ).backgroundColor.match( /^rgba?\(([^)]+)\)/ ) || [ '', '' ] )[ 1 ].split( /[\s,/]+/ ).map( Number );
			if ( rgb.length >= 3 && ( rgb.length < 4 || rgb[ 3 ] > 0.5 ) ) {
				return ( rgb[ 0 ] * 299 + rgb[ 1 ] * 587 + rgb[ 2 ] * 114 ) / 1000 < 110;
			}
		}
		return false;
	}

	function place() {
		if ( ! opened || ! opener ) {
			return;
		}
		var width = html.clientWidth;
		var sheet = width <= MOBILE;
		panel.classList.toggle( 'is-sheet', sheet );
		parts.shade.hidden = ! sheet;
		panel.style.cssText = '';
		if ( sheet ) {
			return;
		}

		var box = opener.getBoundingClientRect();
		var height = window.innerHeight;
		var below = height - box.bottom - 20;
		var above = box.top - 20;
		var up = below < 320 && above > below;
		// Open towards the middle of the screen.
		var left = box.left + box.width / 2 > width / 2 ? box.right - panel.offsetWidth : box.left;

		panel.style.left = Math.max( 8, Math.min( left, width - panel.offsetWidth - 8 ) ) + 'px';
		panel.style.maxHeight = Math.max( 200, Math.min( 600, up ? above : below ) ) + 'px';
		if ( up ) {
			panel.style.bottom = height - box.top + 8 + 'px';
		} else {
			panel.style.top = Math.max( 8, box.bottom + 8 ) + 'px';
		}
	}

	function open( control ) {
		opener = control;
		opened = true;
		control.setAttribute( 'aria-expanded', 'true' );

		loadStyles().then( function () {
			if ( ! opened ) {
				return;
			}
			if ( ! panel ) {
				build();
			}
			panel.dir = window.getComputedStyle( opener ).direction;
			panel.setAttribute( 'data-theme', isDark() ? 'dark' : 'light' );
			panel.hidden = false;
			paint();
			place();
			panel.focus( { preventScroll: true } );
			parts.list.load();
			emit( 'open' );
		} );
	}

	function close( keepFocus ) {
		if ( ! opened ) {
			return;
		}
		opened = false;
		opener.setAttribute( 'aria-expanded', 'false' );
		if ( panel ) {
			panel.hidden = true;
			parts.shade.hidden = true;
		}
		if ( true !== keepFocus ) {
			opener.focus( { preventScroll: true } );
		}
		if ( ! member ) {
			paint();
		}
		emit( 'close' );
	}

	function onKey( event ) {
		if ( 'Escape' === event.key ) {
			event.stopPropagation();
			close();
			return;
		}
		if ( 'Tab' !== event.key ) {
			return;
		}
		var stops = Array.prototype.filter.call( panel.querySelectorAll( 'a[href], button' ), function ( node ) {
			return node.offsetParent && ! node.disabled;
		} );
		var first = stops[ 0 ];
		var last = stops[ stops.length - 1 ];
		var active = document.activeElement;
		if ( event.shiftKey && ( active === first || active === panel ) ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && active === last ) {
			event.preventDefault();
			first.focus();
		}
	}

	/* List -------------------------------------------------------------- */

	/**
	 * Notifications inside a node: the panel, or a page of an add-on.
	 *
	 * @param {Element}  body         Where the rows go.
	 * @param {Object}   opts
	 * @param {Element}  opts.home    Takes the focus when the focused row is gone.
	 * @param {boolean}  opts.scrolls Older ones load while body scrolls; otherwise with a button.
	 * @param {Function} opts.loaded  Called with each first page.
	 */
	function createList( body, opts ) {
		var items = {};
		var next = null;
		var paging = false;
		var turn = 0;
		var observer = null;

		function load() {
			var id = ++turn;
			if ( ! body.querySelector( '.wp-ulike-bell-panel__list' ) ) {
				skeleton();
			}

			return get( 'list' ).then( function ( data ) {
				if ( id !== turn || ! data.member ) {
					return;
				}
				var focused = body.contains( document.activeElement );
				var top = body.scrollTop;
				items = {};
				next = data.next;
				body.textContent = '';
				body.removeAttribute( 'aria-busy' );

				if ( data.items.length ) {
					append( data.items, true );
					body.scrollTop = top;
					more();
				} else {
					empty();
				}
				if ( focused ) {
					opts.home.focus( { preventScroll: true } );
				}
				opts.loaded( data );
			} ).catch( function () {
				if ( id === turn ) {
					message( i18n.error, load );
				}
			} );
		}

		/**
		 * Older notifications, as the list is scrolled.
		 */
		function more() {
			if ( observer ) {
				observer.disconnect();
				observer = null;
			}
			if ( ! next ) {
				return;
			}
			var mark = el( 'div', 'wp-ulike-bell-panel__more' );
			body.appendChild( mark );

			if ( ! opts.scrolls || ! window.IntersectionObserver ) {
				mark.appendChild( button( 'wp-ulike-bell-panel__chip', i18n.older, page ) );
				return;
			}
			observer = new IntersectionObserver( function ( entries ) {
				if ( entries[ entries.length - 1 ].isIntersecting ) {
					page();
				}
			}, { root: body, rootMargin: '200px' } );
			observer.observe( mark );
		}

		function page() {
			if ( paging || ! next ) {
				return;
			}
			paging = true;
			var id = turn;
			var mark = body.querySelector( '.wp-ulike-bell-panel__more' );
			var focused = mark && mark.contains( document.activeElement );
			if ( mark ) {
				mark.classList.add( 'is-loading' );
			}

			get( 'list', next ).then( function ( data ) {
				if ( id !== turn || ! data.member ) {
					return;
				}
				next = data.next;
				if ( mark ) {
					mark.remove();
				}
				var first = append( data.items, false );
				if ( focused && first ) {
					first.querySelector( '.wp-ulike-bell-panel__link' ).focus();
				}
				more();
			} ).catch( function () {
				if ( id === turn && mark ) {
					if ( observer ) {
						observer.disconnect();
					}
					mark.textContent = '';
					mark.classList.remove( 'is-loading' );
					mark.appendChild( button( 'wp-ulike-bell-panel__chip', i18n.retry, function () {
						opts.home.focus( { preventScroll: true } );
						mark.remove();
						more();
					} ) );
				}
			} ).then( function () {
				paging = false;
			} );
		}

		/**
		 * @return {?Element} The first row added.
		 */
		function append( list, first ) {
			var midnight = new Date();
			midnight.setHours( 0, 0, 0, 0 );
			var today = midnight.getTime() / 1000;
			var added = null;

			list.forEach( function ( item ) {
				// A row that moved up while the list was open is already on screen.
				if ( items[ item.id ] ) {
					return;
				}
				items[ item.id ] = true;
				var key = 'earlier';
				if ( first && item.unread ) {
					key = 'new';
				} else if ( item.time >= today ) {
					key = 'today';
				} else if ( item.time >= today - 6 * 86400 ) {
					key = 'week';
				}
				var li = row( item );
				group( key ).appendChild( li );
				added = added || li;
			} );
			return added;
		}

		function group( key ) {
			var order = [ 'new', 'today', 'week', 'earlier' ];
			var found = body.querySelector( '[data-group="' + key + '"]' );
			if ( ! found ) {
				found = el( 'div', 'wp-ulike-bell-panel__group' );
				found.setAttribute( 'data-group', key );
				var list = el( 'ul', 'wp-ulike-bell-panel__list' );
				list.setAttribute( 'role', 'list' );
				list.setAttribute( 'aria-label', i18n[ key ] );
				found.appendChild( el( 'div', 'wp-ulike-bell-panel__label', i18n[ key ] ) );
				found.appendChild( list );

				// Sections keep their order whatever arrives first.
				var after = null;
				order.slice( order.indexOf( key ) + 1 ).some( function ( later ) {
					after = body.querySelector( '[data-group="' + later + '"]' );
					return after;
				} );
				body.insertBefore( found, after );
			}
			return found.lastChild;
		}

		function skeleton() {
			body.textContent = '';
			body.setAttribute( 'aria-busy', 'true' );
			for ( var i = 0; i < 4; i++ ) {
				var line = el( 'div', 'wp-ulike-bell-panel__skeleton' );
				line.appendChild( el( 'span' ) );
				line.appendChild( el( 'span' ) );
				body.appendChild( line );
			}
			announce( i18n.loading );
		}

		function empty() {
			var wrap = el( 'div', 'wp-ulike-bell-panel__empty' );
			wrap.appendChild( el( 'span', 'wp-ulike-bell-panel__empty-icon' ) );
			wrap.appendChild( el( 'strong', '', i18n.emptyHead ) );
			wrap.appendChild( el( 'span', '', i18n.empty ) );
			body.appendChild( wrap );
			announce( i18n.emptyHead );
		}

		function message( text, retry ) {
			body.textContent = '';
			body.removeAttribute( 'aria-busy' );
			var wrap = el( 'div', 'wp-ulike-bell-panel__empty' );
			wrap.appendChild( el( 'span', '', text ) );
			if ( retry ) {
				wrap.appendChild( button( 'wp-ulike-bell-panel__chip', i18n.retry, function () {
					opts.home.focus( { preventScroll: true } );
					retry();
				} ) );
			}
			body.appendChild( wrap );
			announce( text );
		}

		var self = { load: load, message: message };
		lists.push( self );
		return self;
	}

	function links( data ) {
		var all = data.links.all && safeUrl( data.links.all.url );
		var settings = data.links.settings && safeUrl( data.links.settings.url );
		parts.foot.hidden = ! all;
		if ( all ) {
			parts.foot.href = all;
			parts.foot.textContent = data.links.all.label;
		}
		parts.settings.hidden = ! settings;
		if ( settings ) {
			parts.settings.href = settings;
			parts.settings.setAttribute( 'aria-label', data.links.settings.label );
			parts.settings.title = data.links.settings.label;
		}
		place();
	}

	function row( item ) {
		var li = el( 'li', 'wp-ulike-bell-panel__row' + ( item.unread ? ' is-unread' : '' ) );
		li.setAttribute( 'data-notice', item.id );
		var url = safeUrl( item.url );
		var link = el( url ? 'a' : 'div', 'wp-ulike-bell-panel__link' );
		if ( url ) {
			link.href = url;
			link.addEventListener( 'click', function () {
				read( item.id, li );
			} );
		}

		link.appendChild( avatar( item ) );

		var text = el( 'span', 'wp-ulike-bell-panel__text' );
		text.appendChild( sentence( item ) );
		var time = el( 'time', 'wp-ulike-bell-panel__time', ago( item.time ) );
		time.dateTime = new Date( item.time * 1000 ).toISOString();
		time.title = new Date( item.time * 1000 ).toLocaleString( cfg.locale.replace( /_/g, '-' ).replace( /-(formal|informal)$/, '' ) );
		text.appendChild( time );
		link.appendChild( text );

		if ( safeUrl( item.thumb ) ) {
			link.appendChild( image( item.thumb, 'wp-ulike-bell-panel__thumb', 44 ) );
		}
		li.appendChild( link );

		var side = el( 'span', 'wp-ulike-bell-panel__side' );
		if ( item.unread ) {
			var dot = button( 'wp-ulike-bell-panel__dot', '', function () {
				read( item.id, li );
				link.focus( { preventScroll: true } );
			} );
			dot.setAttribute( 'aria-label', i18n.read );
			dot.title = i18n.read;
			side.appendChild( dot );
			if ( ! url ) {
				link.tabIndex = -1;
			}
		}
		if ( item.actions && item.actions.length ) {
			side.appendChild( menu( item, li ) );
		}
		li.appendChild( side );

		return li;
	}

	/**
	 * Extra choices on a row, from add-ons: { id, label, done }.
	 */
	function menu( item, li ) {
		var toggle = button( 'wp-ulike-bell-panel__icon-button is-more', '', function () {
			var list = li.querySelector( '.wp-ulike-bell-panel__actions' );
			if ( list ) {
				list.remove();
				toggle.setAttribute( 'aria-expanded', 'false' );
				return;
			}
			list = el( 'div', 'wp-ulike-bell-panel__actions' );
			item.actions.forEach( function ( action ) {
				list.appendChild( button( 'wp-ulike-bell-panel__chip', action.label, function ( event ) {
					var chip = event.currentTarget;
					chip.disabled = true;
					send( 'action', { id: item.id, name: action.id } ).then( function ( data ) {
						chip.disabled = false;
						if ( data.actions ) {
							item.actions = data.actions;
						}
						toggle.click();
						toggle.focus();
						announce( data.message || '' );
						if ( data.message ) {
							note( li, data.message );
						}
					} ).catch( function () {
						chip.disabled = false;
						note( li, i18n.failed );
					} );
				} ) );
			} );
			li.appendChild( list );
			toggle.setAttribute( 'aria-expanded', 'true' );
			list.firstChild.focus();
		} );
		toggle.setAttribute( 'aria-label', i18n.more );
		toggle.setAttribute( 'aria-expanded', 'false' );
		return toggle;
	}

	function note( li, text ) {
		var old = li.querySelector( '.wp-ulike-bell-panel__note' );
		if ( old ) {
			old.remove();
		}
		li.appendChild( el( 'span', 'wp-ulike-bell-panel__note', text ) );
	}

	function image( src, className, size ) {
		var img = el( 'img', className );
		img.alt = '';
		img.width = img.height = size;
		img.loading = 'lazy';
		img.decoding = 'async';
		img.onerror = function () {
			img.remove();
		};
		img.src = src;
		return img;
	}

	function avatar( item ) {
		var faces = ( item.faces || [] ).filter( safeUrl );
		var wrap = el( 'span', 'wp-ulike-bell-panel__avatar' + ( faces.length > 1 ? ' is-pair' : '' ) + ( faces.length ? '' : ' is-icon' ) );
		wrap.setAttribute( 'aria-hidden', 'true' );
		// The newest person is in front.
		faces.slice( 0, 2 ).reverse().forEach( function ( src ) {
			var face = el( 'span', 'wp-ulike-bell-panel__face' );
			face.appendChild( image( src, '', 44 ) );
			wrap.appendChild( face );
		} );
		wrap.appendChild( item.badge
			? el( 'span', 'wp-ulike-bell-panel__kind is-emoji', item.badge )
			: el( 'span', 'wp-ulike-bell-panel__kind is-' + String( item.icon ).replace( /[^a-z-]/g, '' ) )
		);
		return wrap;
	}

	/**
	 * Each language orders the words its own way, so the names and the title
	 * are put into the translated sentence. Always as text, never as markup.
	 */
	function sentence( item ) {
		var wrap = el( 'span', 'wp-ulike-bell-panel__sentence' );
		if ( item.unread ) {
			wrap.appendChild( el( 'span', 'wp-ulike-bell-panel__sr', i18n.unread + ': ' ) );
		}
		String( item.text ).split( /(%[1-4]\$s)/ ).forEach( function ( part ) {
			var value = { '%1$s': item.name, '%2$s': item.title, '%3$s': item.name2, '%4$s': item.others }[ part ];
			if ( undefined === value ) {
				wrap.appendChild( document.createTextNode( part ) );
			} else {
				wrap.appendChild( el( 'bdi', '%2$s' === part ? 'is-title' : 'is-name', value ) );
			}
		} );
		return wrap;
	}

	function ago( time ) {
		var seconds = Math.max( 0, Math.round( Date.now() / 1000 - time ) );
		var units = [ [ 'year', 31536000 ], [ 'month', 2592000 ], [ 'week', 604800 ], [ 'day', 86400 ], [ 'hour', 3600 ], [ 'minute', 60 ] ];
		if ( relative ) {
			for ( var i = 0; i < units.length; i++ ) {
				if ( seconds >= units[ i ][ 1 ] ) {
					return relative.format( -Math.floor( seconds / units[ i ][ 1 ] ), units[ i ][ 0 ] );
				}
			}
		} else if ( seconds >= 60 ) {
			return new Date( time * 1000 ).toLocaleDateString();
		}
		return i18n.justNow;
	}

	function read( id, li ) {
		if ( li.classList.contains( 'is-unread' ) ) {
			seen( id );
			send( 'read', { id: id } ).catch( function () {
				// Ask for the real number at the next chance.
				state.at = 0;
			} );
		}
	}

	function readAll() {
		seen();
		if ( opened ) {
			panel.focus( { preventScroll: true } );
		}
		return send( 'read' ).then( function () {
			announce( i18n.end );
		} ).catch( function () {
			lists.forEach( function ( list ) {
				list.load();
			} );
		} );
	}

	/**
	 * Read is read in every list on the page.
	 */
	function seen( id ) {
		// Nothing left: the badge need not wait for the answer.
		if ( ! id || 1 === state.count ) {
			state.count = 0;
			paint();
		}
		var which = '.wp-ulike-bell-panel__row.is-unread' + ( id ? '[data-notice="' + id + '"]' : '' );
		Array.prototype.forEach.call( document.querySelectorAll( which ), function ( li ) {
			li.classList.remove( 'is-unread' );
			[ '.wp-ulike-bell-panel__dot', '.wp-ulike-bell-panel__sentence > .wp-ulike-bell-panel__sr' ].forEach( function ( selector ) {
				var node = li.querySelector( selector );
				if ( node ) {
					node.remove();
				}
			} );
		} );
	}

	function announce( text ) {
		if ( ! parts.status ) {
			parts.status = el( 'div', 'wp-ulike-bell-status' );
			parts.status.setAttribute( 'role', 'status' );
			document.body.appendChild( parts.status );
		}
		parts.status.textContent = text;
	}

	/* Start ------------------------------------------------------------- */

	/**
	 * Themes with their own menu code print the menu item as a plain link.
	 */
	function upgradeLinks() {
		Array.prototype.forEach.call( document.querySelectorAll( 'a[href$="' + cfg.menuUrl + '"]' ), function ( link ) {
			link.setAttribute( 'data-wp-ulike-bell-link', '' );
			link.setAttribute( 'role', 'button' );
			link.setAttribute( 'aria-haspopup', 'dialog' );
			link.setAttribute( 'aria-expanded', 'false' );
		} );
	}

	function control( target ) {
		return target && target.closest ? target.closest( '.wp-ulike-bell__button, [data-wp-ulike-bell-link]' ) : null;
	}

	document.addEventListener( 'click', function ( event ) {
		var hit = control( event.target );
		if ( hit ) {
			event.preventDefault();
			// Theme menus treat a click inside them as "go somewhere".
			event.stopPropagation();
			if ( opened && opener === hit ) {
				close();
			} else if ( member ) {
				close( true );
				open( hit );
			}
			return;
		}
		if ( opened && panel && ! panel.contains( event.target ) && document.contains( event.target ) ) {
			close( true );
		}
	}, true );

	// The stylesheet is on its way before the click lands.
	[ 'pointerover', 'focusin' ].forEach( function ( type ) {
		document.addEventListener( type, function ( event ) {
			if ( ! styles && control( event.target ) ) {
				loadStyles();
			}
		}, { passive: true } );
	} );

	var frame = 0;
	function replace() {
		if ( opened && panel && ! frame ) {
			frame = window.requestAnimationFrame( function () {
				frame = 0;
				place();
			} );
		}
	}
	window.addEventListener( 'resize', replace );
	window.addEventListener( 'scroll', replace, { passive: true } );

	// Another tab got a newer number.
	window.addEventListener( 'storage', function ( event ) {
		if ( member && event.key === storeKey() && event.newValue ) {
			restore( event.newValue );
			paint();
		}
	} );

	document.addEventListener( 'visibilitychange', function () {
		if ( 'visible' === document.visibilityState ) {
			refresh();
		}
	} );

	api.el = el;
	api.button = button;
	api.get = get;
	api.send = send;
	api.createList = createList;
	api.readAll = readAll;
	api.styles = loadStyles;
	api.isDark = isDark;
	api.announce = announce;
	api.isMember = function () {
		return !! member;
	};

	function start() {
		upgradeLinks();
		if ( ! member ) {
			html.classList.remove( 'wp-ulike-has-member' );
			return;
		}
		restore();
		paint();
		// After the page's own work.
		( window.requestIdleCallback || window.setTimeout )( refresh );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}

	// For themes and add-ons: dispatch after adding a bell to the page, or to ask for the number now.
	document.addEventListener( 'wp-ulike-bell:refresh', function () {
		state.at = 0;
		upgradeLinks();
		paint();
		refresh();
	} );
} )( window, document );