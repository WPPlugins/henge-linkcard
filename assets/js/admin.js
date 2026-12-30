/*
 * Henge Linkcard: admin builder.
 * Vanilla JS (plus jQuery UI sortable, bundled with WordPress). No build step.
 */
( function ( $ ) {
	'use strict';

	var D = window.LBBC_ADMIN;
	var root = document.getElementById( 'hlb-app' );
	if ( ! D || ! root ) {
		return;
	}

	var media = D.media || {};
	var S = JSON.parse( JSON.stringify( D.settings || {} ) ); // working copy
	var types = D.schema.blocks;
	var icons = D.schema.icons;
	var state = { tab: 'content', dirty: false, open: {}, device: 'phone', stats: null, saving: false };

	/* ---------------------------------------------------------------- utils */

	function h( tag, attrs ) {
		var el = document.createElement( tag );
		attrs = attrs || {};
		Object.keys( attrs ).forEach( function ( k ) {
			var v = attrs[ k ];
			if ( v === null || v === undefined || v === false ) {
				return;
			}
			if ( k === 'class' ) {
				el.className = v;
			} else if ( k === 'html' ) {
				el.innerHTML = v;
			} else if ( k === 'text' ) {
				el.textContent = v;
			} else if ( k.indexOf( 'on' ) === 0 && typeof v === 'function' ) {
				el.addEventListener( k.slice( 2 ), v );
			} else if ( k === 'value' ) {
				el.value = v;
			} else if ( v === true ) {
				el.setAttribute( k, '' );
			} else {
				el.setAttribute( k, v );
			}
		} );
		for ( var i = 2; i < arguments.length; i++ ) {
			var c = arguments[ i ];
			if ( c === null || c === undefined || c === false ) {
				continue;
			}
			el.appendChild( typeof c === 'string' ? document.createTextNode( c ) : c );
		}
		return el;
	}

	function uid() {
		return 'b_' + Math.random().toString( 36 ).slice( 2, 10 );
	}

	function iconSvg( key, cls ) {
		var s = '';
		if ( icons.brand[ key ] ) {
			s = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' + icons.brand[ key ].p + '"/></svg>';
		} else if ( icons.ui[ key ] ) {
			s = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + icons.ui[ key ].s + '</svg>';
		}
		return h( 'span', { class: 'hlb-ico ' + ( cls || '' ), html: s } );
	}

	function defaults( fields ) {
		var o = {};
		fields.forEach( function ( f ) {
			o[ f.key ] = f.default;
		} );
		return o;
	}

	function api( path, method, body ) {
		return fetch( D.rest + path, {
			method: method || 'GET',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': D.nonce },
			credentials: 'same-origin',
			body: body ? JSON.stringify( body ) : undefined
		} ).then( function ( r ) {
			return r.json().then( function ( j ) {
				if ( ! r.ok ) {
					throw new Error( ( j && j.message ) || 'Request failed' );
				}
				return j;
			} );
		} );
	}

	var toastTimer;
	function toast( msg, kind ) {
		var t = document.getElementById( 'hlb-toast' );
		if ( ! t ) {
			t = h( 'div', { id: 'hlb-toast', role: 'status', 'aria-live': 'polite' } );
			document.body.appendChild( t );
		}
		t.className = 'is-show ' + ( kind || '' );
		t.textContent = msg;
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			t.className = '';
		}, 2800 );
	}

	/* ------------------------------------------------------------- fields */

	function pickImage( cb ) {
		var frame = wp.media( { title: 'Choose image', button: { text: 'Use this image' }, multiple: false, library: { type: 'image' } } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			var url = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
			media[ a.id ] = url;
			cb( a.id );
		} );
		frame.open();
	}

	function iconPicker( obj, key, onChange ) {
		var wrap = h( 'div', { class: 'hlb-iconpick' } );
		var btn = h( 'button', { type: 'button', class: 'button hlb-iconpick__btn' } );
		var pop = h( 'div', { class: 'hlb-iconpick__pop', hidden: true } );
		var search = h( 'input', { type: 'search', placeholder: 'Search icons…', class: 'hlb-iconpick__search' } );
		var grid = h( 'div', { class: 'hlb-iconpick__grid' } );

		function paintBtn() {
			btn.innerHTML = '';
			var v = obj[ key ];
			if ( v ) {
				btn.appendChild( iconSvg( v ) );
				btn.appendChild( h( 'span', { text: ( icons.brand[ v ] || icons.ui[ v ] || {} ).l || v } ) );
			} else {
				btn.appendChild( h( 'span', { text: 'No icon' } ) );
			}
		}
		function fill( q ) {
			grid.innerHTML = '';
			q = ( q || '' ).toLowerCase();
			var all = [ [ '', 'None' ] ];
			Object.keys( icons.ui ).forEach( function ( k ) {
				all.push( [ k, icons.ui[ k ].l ] );
			} );
			Object.keys( icons.brand ).forEach( function ( k ) {
				all.push( [ k, icons.brand[ k ].l ] );
			} );
			all.forEach( function ( p ) {
				if ( q && p[ 1 ].toLowerCase().indexOf( q ) === -1 ) {
					return;
				}
				var b = h( 'button', { type: 'button', class: 'hlb-iconpick__item' + ( obj[ key ] === p[ 0 ] ? ' is-on' : '' ), title: p[ 1 ], 'aria-label': p[ 1 ] } );
				b.appendChild( p[ 0 ] ? iconSvg( p[ 0 ] ) : h( 'span', { text: '∅' } ) );
				b.addEventListener( 'click', function () {
					obj[ key ] = p[ 0 ];
					paintBtn();
					pop.hidden = true;
					onChange();
				} );
				grid.appendChild( b );
			} );
		}
		btn.addEventListener( 'click', function () {
			pop.hidden = ! pop.hidden;
			if ( ! pop.hidden ) {
				fill( '' );
				search.value = '';
				search.focus();
			}
		} );
		search.addEventListener( 'input', function () {
			fill( search.value );
		} );
		pop.appendChild( search );
		pop.appendChild( grid );
		paintBtn();
		wrap.appendChild( btn );
		wrap.appendChild( pop );
		return wrap;
	}

	function field( f, obj, onChange ) {
		var id = 'hlb-f-' + Math.random().toString( 36 ).slice( 2, 8 );
		var val = obj[ f.key ] === undefined ? f.default : obj[ f.key ];
		var input;
		var row = h( 'div', { class: 'hlb-field hlb-field--' + f.type, 'data-key': f.key } );
		var label = h( 'label', { for: id, class: 'hlb-label', text: f.label } );

		function set( v ) {
			obj[ f.key ] = v;
			onChange( f.key );
		}

		switch ( f.type ) {
			case 'checkbox':
				input = h( 'input', { type: 'checkbox', id: id } );
				input.checked = !! +val;
				input.addEventListener( 'change', function () {
					set( input.checked ? 1 : 0 );
				} );
				row.appendChild( h( 'label', { class: 'hlb-check', for: id }, input, h( 'span', { text: f.label } ) ) );
				break;
			case 'select':
				input = h( 'select', { id: id } );
				f.options.forEach( function ( o ) {
					var op = h( 'option', { value: o[ 0 ], text: o[ 1 ] } );
					if ( String( val ) === o[ 0 ] ) {
						op.selected = true;
					}
					input.appendChild( op );
				} );
				input.addEventListener( 'change', function () {
					set( input.value );
				} );
				row.appendChild( label );
				row.appendChild( input );
				break;
			case 'textarea':
			case 'rich':
				input = h( 'textarea', { id: id, rows: 4, placeholder: f.placeholder || '' } );
				input.value = val || '';
				input.addEventListener( 'input', function () {
					set( input.value );
				} );
				row.appendChild( label );
				row.appendChild( input );
				break;
			case 'number':
				input = h( 'input', { type: 'number', id: id, min: f.min, max: f.max } );
				input.value = val;
				input.addEventListener( 'input', function () {
					set( input.value === '' ? f.default : parseInt( input.value, 10 ) );
				} );
				row.appendChild( label );
				row.appendChild( input );
				break;
			case 'color':
				var cwrap = h( 'div', { class: 'hlb-color' } );
				input = h( 'input', { type: 'color', id: id } );
				input.value = val || '#000000';
				var clear = h( 'button', { type: 'button', class: 'button-link', text: 'Reset' } );
				var swatch = h( 'span', { class: 'hlb-color__state', text: val ? val : 'Preset default' } );
				input.addEventListener( 'input', function () {
					swatch.textContent = input.value;
					set( input.value );
				} );
				clear.addEventListener( 'click', function () {
					input.value = '#000000';
					swatch.textContent = 'Preset default';
					set( '' );
				} );
				cwrap.appendChild( input );
				cwrap.appendChild( swatch );
				cwrap.appendChild( clear );
				row.appendChild( label );
				row.appendChild( cwrap );
				break;
			case 'image':
				var iw = h( 'div', { class: 'hlb-image' } );
				function paint() {
					iw.innerHTML = '';
					var id2 = obj[ f.key ];
					if ( id2 && media[ id2 ] ) {
						iw.appendChild( h( 'img', { src: media[ id2 ], alt: '' } ) );
					}
					var pick = h( 'button', { type: 'button', class: 'button', text: id2 ? 'Change' : 'Choose image' } );
					pick.addEventListener( 'click', function () {
						pickImage( function ( newId ) {
							obj[ f.key ] = newId;
							paint();
							onChange( f.key );
						} );
					} );
					iw.appendChild( pick );
					if ( id2 ) {
						var rm = h( 'button', { type: 'button', class: 'button-link button-link-delete', text: 'Remove' } );
						rm.addEventListener( 'click', function () {
							obj[ f.key ] = 0;
							paint();
							onChange( f.key );
						} );
						iw.appendChild( rm );
					}
				}
				paint();
				row.appendChild( h( 'span', { class: 'hlb-label', text: f.label } ) );
				row.appendChild( iw );
				break;
			case 'icon':
				row.appendChild( h( 'span', { class: 'hlb-label', text: f.label } ) );
				row.appendChild( iconPicker( obj, f.key, function () {
					onChange( f.key );
				} ) );
				break;
			case 'datetime':
				input = h( 'input', { type: 'datetime-local', id: id } );
				input.value = val || '';
				input.addEventListener( 'change', function () {
					set( input.value );
				} );
				row.appendChild( label );
				row.appendChild( input );
				break;
			default: // text, url, password
				input = h( 'input', { type: f.type === 'password' ? 'password' : 'text', id: id, placeholder: f.placeholder || '', autocomplete: 'off', spellcheck: 'false' } );
				if ( f.type === 'url' ) {
					input.setAttribute( 'inputmode', 'url' );
				}
				input.value = val || '';
				input.addEventListener( 'input', function () {
					set( input.value );
				} );
				row.appendChild( label );
				row.appendChild( input );
		}
		if ( f.help ) {
			row.appendChild( h( 'p', { class: 'description', text: f.help } ) );
		}
		return row;
	}

	/** Render a list of fields with show_if handling. */
	function fieldGroup( fields, obj, onChange ) {
		var wrap = h( 'div', { class: 'hlb-fields' } );
		function applyVisibility() {
			fields.forEach( function ( f ) {
				if ( ! f.show_if ) {
					return;
				}
				var el = wrap.querySelector( '[data-key="' + f.key + '"]' );
				if ( el ) {
					var dep = obj[ f.show_if[ 0 ] ];
					if ( dep === undefined ) {
						// Saved before this setting existed: judge by the setting's default.
						fields.forEach( function ( d ) {
							if ( d.key === f.show_if[ 0 ] ) {
								dep = d.default;
							}
						} );
					}
					el.hidden = f.show_if[ 1 ].indexOf( String( dep ) ) === -1;
				}
			} );
		}
		fields.forEach( function ( f ) {
			wrap.appendChild( field( f, obj, function ( k ) {
				applyVisibility();
				onChange( k );
			} ) );
		} );
		applyVisibility();
		return wrap;
	}

	/* ------------------------------------------------------ dirty + preview */

	var previewTimer;
	var saveBtn;
	var statusEl;

	function markDirty() {
		state.dirty = true;
		if ( statusEl ) {
			statusEl.textContent = 'Unsaved changes';
			statusEl.className = 'hlb-status is-dirty';
		}
		clearTimeout( previewTimer );
		previewTimer = setTimeout( refreshPreview, 450 );
	}

	var frame;
	var previewSeq = 0;
	function refreshPreview() {
		if ( ! frame ) {
			return;
		}
		var seq = ++previewSeq;
		frame.parentNode.classList.add( 'is-loading' );
		api( 'preview', 'POST', { settings: S } )
			.then( function ( r ) {
				if ( seq !== previewSeq ) {
					return;
				}
				frame.srcdoc = r.html;
				frame.parentNode.classList.remove( 'is-loading' );
			} )
			.catch( function ( e ) {
				frame.parentNode.classList.remove( 'is-loading' );
				toast( 'Preview failed: ' + e.message, 'is-error' );
			} );
	}

	/**
	 * Copy server-sanitised values into the working copy without replacing the
	 * objects the open panels are editing. Swapping in a fresh object would leave
	 * every rendered field writing to an old copy, so edits made after a Save
	 * would never reach the preview or the next Save.
	 */
	function syncInPlace( target, src ) {
		if ( Array.isArray( src ) && Array.isArray( target ) ) {
			target.length = Math.min( target.length, src.length );
			src.forEach( function ( v, i ) {
				if ( v && 'object' === typeof v && target[ i ] && 'object' === typeof target[ i ] ) {
					syncInPlace( target[ i ], v );
				} else {
					target[ i ] = v;
				}
			} );
			return;
		}
		Object.keys( target ).forEach( function ( k ) {
			if ( ! Object.prototype.hasOwnProperty.call( src, k ) ) {
				delete target[ k ];
			}
		} );
		Object.keys( src ).forEach( function ( k ) {
			var v = src[ k ];
			if ( v && 'object' === typeof v && target[ k ] && 'object' === typeof target[ k ] && Array.isArray( v ) === Array.isArray( target[ k ] ) ) {
				syncInPlace( target[ k ], v );
			} else {
				target[ k ] = v;
			}
		} );
	}

	function save() {
		if ( state.saving ) {
			return;
		}
		state.saving = true;
		saveBtn.disabled = true;
		saveBtn.textContent = 'Saving…';
		api( 'settings', 'POST', { settings: S } )
			.then( function ( r ) {
				syncInPlace( S, r.settings );
				media = Object.assign( media, r.media || {} );
				D.pageUrl = r.pageUrl;
				state.dirty = false;
				statusEl.textContent = 'All changes saved';
				statusEl.className = 'hlb-status is-saved';
				toast( 'Saved' );
				renderHeaderLinks();
			} )
			.catch( function ( e ) {
				toast( 'Could not save: ' + e.message, 'is-error' );
			} )
			.then( function () {
				state.saving = false;
				saveBtn.disabled = false;
				saveBtn.textContent = 'Save changes';
			} );
	}

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( state.dirty ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );

	/* ---------------------------------------------------------------- tabs */

	var TABS = [
		[ 'content', 'Content' ],
		[ 'profile', 'Profile' ],
		[ 'socials', 'Social icons' ],
		[ 'design', 'Design' ],
		[ 'analytics', 'Stats' ],
		[ 'settings', 'Settings' ]
	];

	var panel;
	var tabNav;

	function setTab( t ) {
		state.tab = t;
		try {
			sessionStorage.setItem( 'lbbc_tab', t );
		} catch ( e ) {}
		Array.prototype.forEach.call( tabNav.children, function ( b ) {
			b.classList.toggle( 'is-active', b.getAttribute( 'data-tab' ) === t );
			b.setAttribute( 'aria-selected', b.getAttribute( 'data-tab' ) === t ? 'true' : 'false' );
		} );
		panel.innerHTML = '';
		( { content: tabContent, profile: tabProfile, socials: tabSocials, design: tabDesign, analytics: tabStats, settings: tabSettings }[ t ] )();
	}

	/* ------------------------------------------------------- Content tab */

	function blockSummary( b ) {
		var keys = [ 'title', 'heading', 'text', 'caption', 'url' ];
		for ( var i = 0; i < keys.length; i++ ) {
			if ( b[ keys[ i ] ] ) {
				return String( b[ keys[ i ] ] ).replace( /<[^>]+>/g, '' ).slice( 0, 60 );
			}
		}
		return types[ b.type ].label;
	}

	function tabContent() {
		var list = h( 'div', { class: 'hlb-blocks', role: 'list' } );
		var addWrap = h( 'div', { class: 'hlb-add' } );

		function renderList() {
			list.innerHTML = '';
			if ( ! S.blocks.length ) {
				list.appendChild( h( 'p', { class: 'hlb-empty', text: 'Nothing here yet. Add your first link below.' } ) );
			}
			S.blocks.forEach( function ( b, idx ) {
				list.appendChild( blockCard( b, idx ) );
			} );
			$( list ).sortable( {
				handle: '.hlb-card__drag',
				items: '> .hlb-card',
				placeholder: 'hlb-card hlb-card--ph',
				forcePlaceholderSize: true,
				tolerance: 'pointer',
				update: function () {
					var order = Array.prototype.map.call( list.children, function ( el ) {
						return el.getAttribute( 'data-id' );
					} );
					S.blocks.sort( function ( a, b ) {
						return order.indexOf( a.id ) - order.indexOf( b.id );
					} );
					markDirty();
				}
			} );
		}

		function addBlock( type ) {
			var b = Object.assign( { id: uid(), type: type, enabled: 1 }, defaults( types[ type ].fields ) );
			S.blocks.push( b );
			state.open[ b.id ] = true;
			markDirty();
			renderList();
			var el = list.querySelector( '[data-id="' + b.id + '"]' );
			if ( el ) {
				el.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				var first = el.querySelector( 'input[type="text"],input:not([type])' );
				if ( first ) {
					first.focus();
				}
			}
		}

		function blockCard( b, idx ) {
			var t = types[ b.type ];
			var card = h( 'div', { class: 'hlb-card' + ( b.enabled ? '' : ' is-off' ) + ( state.open[ b.id ] ? ' is-open' : '' ), 'data-id': b.id, role: 'listitem' } );
			var head = h( 'div', { class: 'hlb-card__head' } );
			var drag = h( 'span', { class: 'hlb-card__drag', title: 'Drag to reorder', 'aria-hidden': 'true', html: [
				'<svg width="14" height="20" viewBox="0 0 14 20" fill="currentColor">',
				'<circle cx="4" cy="4" r="1.6"/><circle cx="10" cy="4" r="1.6"/>',
				'<circle cx="4" cy="10" r="1.6"/><circle cx="10" cy="10" r="1.6"/>',
				'<circle cx="4" cy="16" r="1.6"/><circle cx="10" cy="16" r="1.6"/>',
				'</svg>'
			].join( '' ) } );
			var up = h( 'button', { type: 'button', class: 'hlb-iconbtn hlb-card__move', title: 'Move up', 'aria-label': 'Move up', text: '↑' } );
			var down = h( 'button', { type: 'button', class: 'hlb-iconbtn hlb-card__move', title: 'Move down', 'aria-label': 'Move down', text: '↓' } );
			var title = h( 'button', { type: 'button', class: 'hlb-card__title', 'aria-expanded': state.open[ b.id ] ? 'true' : 'false' } );
			title.appendChild( iconSvg( b.type === 'link' && b.icon ? b.icon : t.icon, 'hlb-card__ico' ) );
			var tt = h( 'span', { class: 'hlb-card__text' }, h( 'strong', { text: blockSummary( b ) } ), h( 'em', { text: t.label } ) );
			title.appendChild( tt );

			var tog = h( 'label', { class: 'hlb-switch', title: 'Show or hide on your page' } );
			var cb = h( 'input', { type: 'checkbox', 'aria-label': 'Visible' } );
			cb.checked = !! +b.enabled;
			cb.addEventListener( 'change', function () {
				b.enabled = cb.checked ? 1 : 0;
				card.classList.toggle( 'is-off', ! b.enabled );
				markDirty();
			} );
			tog.appendChild( cb );
			tog.appendChild( h( 'span', { class: 'hlb-switch__track' } ) );

			var dup = h( 'button', { type: 'button', class: 'hlb-iconbtn', title: 'Duplicate', 'aria-label': 'Duplicate', text: '⧉' } );
			var del = h( 'button', { type: 'button', class: 'hlb-iconbtn hlb-iconbtn--danger', title: 'Delete', 'aria-label': 'Delete', text: '✕' } );

			head.appendChild( drag );
			head.appendChild( title );
			head.appendChild( up );
			head.appendChild( down );
			head.appendChild( tog );
			head.appendChild( dup );
			head.appendChild( del );
			card.appendChild( head );

			var body = h( 'div', { class: 'hlb-card__body' } );
			var main = t.fields.filter( function ( f ) {
				return f.group !== 'schedule';
			} );
			var sched = t.fields.filter( function ( f ) {
				return f.group === 'schedule';
			} );
			function changed() {
				var s = card.querySelector( '.hlb-card__text strong' );
				if ( s ) {
					s.textContent = blockSummary( b );
				}
				markDirty();
			}
			body.appendChild( fieldGroup( main, b, changed ) );
			if ( sched.length ) {
				var det = h( 'details', { class: 'hlb-sched' }, h( 'summary', { text: 'Schedule (optional)' } ) );
				det.appendChild( fieldGroup( sched, b, changed ) );
				if ( b.schedule_from || b.schedule_to ) {
					det.open = true;
				}
				body.appendChild( det );
			}
			card.appendChild( body );

			title.addEventListener( 'click', function () {
				var o = ! card.classList.contains( 'is-open' );
				card.classList.toggle( 'is-open', o );
				state.open[ b.id ] = o;
				title.setAttribute( 'aria-expanded', o ? 'true' : 'false' );
			} );
			function move( d ) {
				var i = S.blocks.indexOf( b );
				var j = i + d;
				if ( j < 0 || j >= S.blocks.length ) {
					return;
				}
				S.blocks.splice( i, 1 );
				S.blocks.splice( j, 0, b );
				markDirty();
				renderList();
			}
			up.addEventListener( 'click', function () {
				move( -1 );
			} );
			down.addEventListener( 'click', function () {
				move( 1 );
			} );
			dup.addEventListener( 'click', function () {
				var c = JSON.parse( JSON.stringify( b ) );
				c.id = uid();
				S.blocks.splice( S.blocks.indexOf( b ) + 1, 0, c );
				markDirty();
				renderList();
			} );
			del.addEventListener( 'click', function () {
				if ( window.confirm( 'Delete this block?' ) ) {
					S.blocks.splice( S.blocks.indexOf( b ), 1 );
					markDirty();
					renderList();
				}
			} );
			return card;
		}

		addWrap.appendChild( h( 'h3', { text: 'Add to your page' } ) );
		var grid = h( 'div', { class: 'hlb-add__grid' } );
		Object.keys( types ).forEach( function ( k ) {
			var b = h( 'button', { type: 'button', class: 'hlb-add__btn' } );
			b.appendChild( iconSvg( types[ k ].icon ) );
			b.appendChild( h( 'span', {}, h( 'strong', { text: types[ k ].label } ), h( 'small', { text: types[ k ].desc } ) ) );
			b.addEventListener( 'click', function () {
				addBlock( k );
			} );
			grid.appendChild( b );
		} );
		addWrap.appendChild( grid );

		var quick = h( 'button', { type: 'button', class: 'button button-primary button-hero hlb-quick', text: '+ Add a link' } );
		quick.addEventListener( 'click', function () {
			addBlock( 'link' );
		} );
		panel.appendChild( quick );
		panel.appendChild( list );
		panel.appendChild( addWrap );
		renderList();
	}

	/* ------------------------------------------------------- Profile tab */

	function tabProfile() {
		var F = window.LBBC_ADMIN.schema;
		var fields = [
			{ key: 'avatar', type: 'image', label: 'Profile picture', default: 0 },
			{ key: 'name', type: 'text', label: 'Display name', default: '', placeholder: 'Leave blank to use your site name' },
			{ key: 'handle', type: 'text', label: 'Handle or tagline', default: '', placeholder: '@wiltshirewine' },
			{ key: 'bio', type: 'textarea', label: 'Bio', default: '', help: 'A line or two works best on mobile.' }
		];
		panel.appendChild( h( 'h2', { text: 'Profile' } ) );
		panel.appendChild( fieldGroup( fields, S.profile, markDirty ) );
	}

	/* ------------------------------------------------------- Socials tab */

	function tabSocials() {
		var nets = D.schema.networks;
		var netLabel = {};
		nets.forEach( function ( n ) {
			netLabel[ n[ 0 ] ] = n[ 1 ];
		} );

		panel.appendChild( h( 'h2', { text: 'Social icons' } ) );
		panel.appendChild( h( 'p', { class: 'description', text: 'Pick which networks appear, in what order. Paste a full URL (email addresses and phone numbers work too).' } ) );

		var opts = fieldGroup( [
			{ key: 'socials_pos', type: 'select', label: 'Position', default: 'top', options: [ [ 'top', 'Under my name' ], [ 'bottom', 'At the bottom' ], [ 'hidden', 'Hide them' ] ] },
			{ key: 'social_style', type: 'select', label: 'Style', default: 'plain', options: [ [ 'plain', 'Plain icons' ], [ 'circle', 'Filled circles' ], [ 'outline', 'Outlined circles' ] ] },
			{ key: 'social_labels', type: 'select', label: 'Show', default: '0', options: [ [ '0', 'Icon only' ], [ '1', 'Icon and name' ] ] }
		], S, markDirty );
		panel.appendChild( opts );

		var list = h( 'div', { class: 'hlb-soclist' } );
		function render() {
			list.innerHTML = '';
			S.socials.forEach( function ( so, i ) {
				var row = h( 'div', { class: 'hlb-soc' } );
				row.appendChild( h( 'span', { class: 'hlb-card__drag', html: '⠿' } ) );
				row.appendChild( iconSvg( so.network, 'hlb-soc__ico' ) );
				var sel = h( 'select', { 'aria-label': 'Network' } );
				nets.forEach( function ( n ) {
					var o = h( 'option', { value: n[ 0 ], text: n[ 1 ] } );
					if ( n[ 0 ] === so.network ) {
						o.selected = true;
					}
					sel.appendChild( o );
				} );
				sel.addEventListener( 'change', function () {
					so.network = sel.value;
					markDirty();
					render();
				} );
				var url = h( 'input', { type: 'text', value: so.url, placeholder: so.network === 'mail' ? 'you@example.com' : 'https://', 'aria-label': 'URL' } );
				url.addEventListener( 'input', function () {
					so.url = url.value;
					markDirty();
				} );
				var del = h( 'button', { type: 'button', class: 'hlb-iconbtn hlb-iconbtn--danger', 'aria-label': 'Remove', title: 'Remove', text: '✕' } );
				del.addEventListener( 'click', function () {
					S.socials.splice( i, 1 );
					markDirty();
					render();
				} );
				row.appendChild( sel );
				row.appendChild( url );
				row.appendChild( del );
				list.appendChild( row );
			} );
			$( list ).sortable( {
				handle: '.hlb-card__drag',
				items: '> .hlb-soc',
				tolerance: 'pointer',
				update: function () {
					var rows = Array.prototype.slice.call( list.children );
					var next = [];
					rows.forEach( function ( r ) {
						next.push( S.socials[ r.getAttribute( 'data-i' ) ] );
					} );
					S.socials = next;
					markDirty();
					render();
				}
			} );
			Array.prototype.forEach.call( list.children, function ( r, i ) {
				r.setAttribute( 'data-i', i );
			} );
		}
		render();
		panel.appendChild( list );

		var add = h( 'div', { class: 'hlb-soc-add' } );
		var sel = h( 'select', { 'aria-label': 'Add a network' } );
		sel.appendChild( h( 'option', { value: '', text: 'Add a network…' } ) );
		nets.forEach( function ( n ) {
			sel.appendChild( h( 'option', { value: n[ 0 ], text: n[ 1 ] } ) );
		} );
		sel.addEventListener( 'change', function () {
			if ( ! sel.value ) {
				return;
			}
			S.socials.push( { network: sel.value, url: '' } );
			sel.value = '';
			markDirty();
			render();
			var inputs = list.querySelectorAll( 'input[type="text"]' );
			if ( inputs.length ) {
				inputs[ inputs.length - 1 ].focus();
			}
		} );
		add.appendChild( sel );
		panel.appendChild( add );
	}

	/* -------------------------------------------------------- Design tab */

	function swatchEl( p ) {
		var b = h( 'button', { type: 'button', class: 'hlb-sw' + ( S.design.preset === p.id ? ' is-on' : '' ), 'aria-pressed': S.design.preset === p.id ? 'true' : 'false' } );
		var pv;
		if ( p.match ) {
			pv = h( 'span', { class: 'hlb-sw__pv hlb-sw__pv--match', html: [
				'<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" ',
				'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">',
				'<path d="M12 3a9 9 0 1 0 0 18 2 2 0 0 0 1.4-3.4 2 2 0 0 1 1.4-3.4H17a4 4 0 0 0 4-4C21 6.5 17 3 12 3Z"/>',
				'<circle cx="7.5" cy="11" r="1"/><circle cx="10.5" cy="7" r="1"/><circle cx="15.5" cy="7.5" r="1"/>',
				'</svg>'
			].join( '' ) } );
		} else {
			pv = h( 'span', { class: 'hlb-sw__pv', style: 'background:' + p.bg + ';color:' + p.text + ';font-family:' + p.font } );
			var radius = p.shape === 'pill' ? '999px' : p.shape === 'square' ? '2px' : '8px';
			var btnStyle = 'border-radius:' + radius + ';';
			if ( p.style === 'solid' ) {
				btnStyle += 'background:' + p.accent + ';border:1.5px solid ' + ( p.border || p.accent ) + ';';
			} else if ( p.style === 'outline' ) {
				btnStyle += 'border:1.5px solid ' + p.accent + ';';
			} else {
				btnStyle += 'background:' + p.accent + '33;border:1.5px solid ' + p.accent + '66;';
			}
			pv.appendChild( h( 'i', { class: 'hlb-sw__av' } ) );
			pv.appendChild( h( 'i', { class: 'hlb-sw__btn', style: btnStyle } ) );
			pv.appendChild( h( 'i', { class: 'hlb-sw__btn', style: btnStyle } ) );
		}
		b.appendChild( pv );
		b.appendChild( h( 'span', { class: 'hlb-sw__name', text: p.label } ) );
		b.addEventListener( 'click', function () {
			S.design.preset = p.id;
			markDirty();
			setTab( 'design' );
		} );
		return b;
	}

	function tabDesign() {
		panel.appendChild( h( 'h2', { text: 'Design' } ) );
		var cur = D.schema.presets.filter( function ( p ) {
			return p.id === S.design.preset;
		} )[ 0 ];
		panel.appendChild( h( 'p', { class: 'description', text:
			'Pick a starting point, then tweak anything below. "Match my theme" follows ' +
			( D.themeName || 'your theme' ) +
			( D.isBlockTheme
				? ' (colours and fonts come from its theme.json).'
				: ' (it uses your theme stylesheet and customiser colours).' )
		} ) );
		var grid = h( 'div', { class: 'hlb-swatches' } );
		D.schema.presets.forEach( function ( p ) {
			grid.appendChild( swatchEl( p ) );
		} );
		panel.appendChild( grid );

		var any = false;
		D.schema.design.forEach( function ( g ) {
			var box = h( 'details', { class: 'hlb-dgroup', open: g.group === 'Header' || g.group === 'Background' } );
			box.appendChild( h( 'summary', { text: g.group } ) );
			box.appendChild( fieldGroup( g.fields, S.design, markDirty ) );
			panel.appendChild( box );
			any = true;
		} );
		var reset = h( 'button', { type: 'button', class: 'button', text: 'Reset all overrides' } );
		reset.addEventListener( 'click', function () {
			var keep = S.design.preset;
			var d = {};
			D.schema.design.forEach( function ( g ) {
				g.fields.forEach( function ( f ) {
					d[ f.key ] = f.default;
				} );
			} );
			d.preset = keep;
			S.design = d;
			markDirty();
			setTab( 'design' );
		} );
		panel.appendChild( h( 'p', { class: 'hlb-reset' }, reset ) );
	}

	/* --------------------------------------------------------- Stats tab */

	function tabStats() {
		panel.appendChild( h( 'h2', { text: 'Stats' } ) );
		if ( ! +S.advanced.track ) {
			panel.appendChild( h( 'p', { class: 'hlb-note', text: 'Click and view counting is switched off. Turn it on under Settings.' } ) );
		}
		var box = h( 'div', { class: 'hlb-stats', text: 'Loading…' } );
		panel.appendChild( box );

		function draw( st ) {
			box.innerHTML = '';
			var tiles = h( 'div', { class: 'hlb-tiles' } );
			[ [ 'Views (30 days)', st.views30 ], [ 'Link clicks (30 days)', st.clicks30 ], [ 'Click rate', st.views30 ? Math.round( ( st.clicks30 / st.views30 ) * 100 ) + '%' : '–' ], [ 'Views (all time)', st.viewsAll ] ].forEach( function ( t ) {
				tiles.appendChild( h( 'div', { class: 'hlb-tile' }, h( 'strong', { text: String( t[ 1 ] ) } ), h( 'span', { text: t[ 0 ] } ) ) );
			} );
			box.appendChild( tiles );

			var days = Object.keys( st.days );
			var max = 1;
			days.forEach( function ( d ) {
				max = Math.max( max, st.days[ d ].v, st.days[ d ].c );
			} );
			var chart = h( 'div', { class: 'hlb-chart', role: 'img', 'aria-label': 'Daily views and clicks for the last 30 days' } );
			days.forEach( function ( d ) {
				var col = h( 'div', { class: 'hlb-chart__col', title: d + ': ' + st.days[ d ].v + ' views, ' + st.days[ d ].c + ' clicks' } );
				col.appendChild( h( 'i', { class: 'is-v', style: 'height:' + Math.max( 2, ( st.days[ d ].v / max ) * 100 ) + '%' } ) );
				col.appendChild( h( 'i', { class: 'is-c', style: 'height:' + Math.max( 2, ( st.days[ d ].c / max ) * 100 ) + '%' } ) );
				chart.appendChild( col );
			} );
			box.appendChild( chart );
			box.appendChild( h( 'p', { class: 'hlb-legend' }, h( 'span', { class: 'is-v' } ), ' Views ', h( 'span', { class: 'is-c' } ), ' Clicks' ) );

			var tbl = h( 'table', { class: 'widefat striped hlb-table' } );
			tbl.appendChild( h( 'thead', {}, h( 'tr', {}, h( 'th', { text: 'Link' } ), h( 'th', { text: 'Type' } ), h( 'th', { text: '30 days' } ), h( 'th', { text: 'All time' } ) ) ) );
			var tb = h( 'tbody' );
			if ( ! st.links.length ) {
				tb.appendChild( h( 'tr', {}, h( 'td', { colspan: 4, text: 'No clicks recorded yet.' } ) ) );
			}
			st.links.forEach( function ( l ) {
				tb.appendChild( h( 'tr', {}, h( 'td', { text: l.name } ), h( 'td', { text: l.type } ), h( 'td', { text: String( l.last30 ) } ), h( 'td', { text: String( l.total ) } ) ) );
			} );
			tbl.appendChild( tb );
			box.appendChild( tbl );

			var rs = h( 'button', { type: 'button', class: 'button-link button-link-delete', text: 'Reset all stats' } );
			rs.addEventListener( 'click', function () {
				if ( window.confirm( 'Reset all view and click counts?' ) ) {
					api( 'reset-stats', 'POST', {} ).then( draw );
				}
			} );
			box.appendChild( h( 'p', {}, rs ) );
			box.appendChild( h( 'p', { class: 'description', text: 'Counts are anonymous daily totals. No cookies, no IP addresses, and bots are ignored. Your own visits as an admin are not counted.' } ) );
		}
		api( 'stats' ).then( draw ).catch( function ( e ) {
			box.textContent = 'Could not load stats: ' + e.message;
		} );
	}

	/* ------------------------------------------------------ Settings tab */

	function tabSettings() {
		panel.appendChild( h( 'h2', { text: 'Settings' } ) );

		// Page.
		var pbox = h( 'div', { class: 'hlb-set' } );
		pbox.appendChild( h( 'h3', { text: 'Your link page' } ) );
		var sel = h( 'select', { id: 'hlb-page' } );
		sel.appendChild( h( 'option', { value: '0', text: '— none —' } ) );
		D.pages.forEach( function ( p ) {
			var o = h( 'option', { value: String( p.id ), text: p.title } );
			if ( +S.page_id === p.id ) {
				o.selected = true;
			}
			sel.appendChild( o );
		} );
		sel.addEventListener( 'change', function () {
			S.page_id = parseInt( sel.value, 10 );
			var f = D.pages.filter( function ( p ) {
				return p.id === S.page_id;
			} )[ 0 ];
			D.pageUrl = f ? f.url : '';
			markDirty();
			renderHeaderLinks();
		} );
		pbox.appendChild( h( 'label', { class: 'hlb-label', for: 'hlb-page', text: 'WordPress page that shows your links' } ) );
		pbox.appendChild( sel );
		var create = h( 'div', { class: 'hlb-create' } );
		var slug = h( 'input', { type: 'text', placeholder: 'links', value: 'links', 'aria-label': 'New page slug' } );
		var btn = h( 'button', { type: 'button', class: 'button', text: 'Create a new page' } );
		btn.addEventListener( 'click', function () {
			btn.disabled = true;
			api( 'create-page', 'POST', { slug: slug.value || 'links', title: 'Links' } )
				.then( function ( r ) {
					D.pages.push( { id: r.page.id, title: r.page.title, url: r.pageUrl } );
					S.page_id = r.page.id;
					D.pageUrl = r.pageUrl;
					toast( 'Page created' );
					renderHeaderLinks();
					setTab( 'settings' );
				} )
				.catch( function ( e ) {
					toast( e.message, 'is-error' );
					btn.disabled = false;
				} );
		} );
		create.appendChild( h( 'span', { class: 'hlb-slug', text: D.siteUrl } ) );
		create.appendChild( slug );
		create.appendChild( btn );
		pbox.appendChild( create );
		pbox.appendChild( h( 'p', { class: 'description', text: 'Tip: you can also put [lbbc_links] on any page or post.' } ) );
		panel.appendChild( pbox );

		panel.appendChild( fieldGroup( [
			{ key: 'layout', type: 'select', label: 'Page layout', default: 'standalone', options: [ [ 'standalone', 'Standalone: clean full-screen page (like Linktree)' ], [ 'theme', 'Inside my theme: keep the site header and footer' ] ] }
		], S, markDirty ) );

		// SEO.
		var seo = h( 'div', { class: 'hlb-set' } );
		seo.appendChild( h( 'h3', { text: 'Search and sharing' } ) );
		seo.appendChild( fieldGroup( [
			{ key: 'title', type: 'text', label: 'Page title', default: '', placeholder: 'Defaults to the page title' },
			{ key: 'description', type: 'text', label: 'Description', default: '', placeholder: 'Defaults to your bio' },
			{ key: 'image', type: 'image', label: 'Share image', default: 0, help: 'Shown when the link is shared. Defaults to your profile picture.' },
			{ key: 'noindex', type: 'checkbox', label: 'Ask search engines not to index this page', default: 0 }
		], S.seo, markDirty ) );
		panel.appendChild( seo );

		// Advanced.
		var adv = h( 'div', { class: 'hlb-set' } );
		adv.appendChild( h( 'h3', { text: 'Advanced' } ) );
		adv.appendChild( fieldGroup( [
			{ key: 'track', type: 'checkbox', label: 'Count views and clicks (anonymous, no cookies)', default: 1 },
			{ key: 'cache_minutes', type: 'number', label: 'Refresh feeds every (minutes)', default: 60, min: 5, max: 1440 },
			{ key: 'footer_text', type: 'text', label: 'Footer text', default: '' },
			{ key: 'credit', type: 'checkbox', label: 'Show a small "Made with Henge Linkcard" credit', default: 0 }
		], S.advanced, markDirty ) );
		var cc = h( 'button', { type: 'button', class: 'button', text: 'Refresh feeds now' } );
		cc.addEventListener( 'click', function () {
			api( 'clear-cache', 'POST', {} ).then( function () {
				toast( 'Feed cache cleared' );
				refreshPreview();
			} );
		} );
		adv.appendChild( h( 'p', {}, cc ) );
		panel.appendChild( adv );

		// Subscribers.
		var sub = h( 'div', { class: 'hlb-set' } );
		sub.appendChild( h( 'h3', { text: 'Email signups' } ) );
		sub.appendChild( h( 'p', { text: D.subscribers + ' address' + ( D.subscribers === 1 ? '' : 'es' ) + ' saved on this site.' } ) );
		if ( D.subscribers ) {
			sub.appendChild( h( 'p', {}, h( 'a', { class: 'button', href: D.exportUrl, text: 'Download CSV' } ) ) );
		}
		panel.appendChild( sub );
	}

	/* ------------------------------------------------------------- shell */

	var headerLinks;
	function renderHeaderLinks() {
		if ( ! headerLinks ) {
			return;
		}
		headerLinks.innerHTML = '';
		if ( D.pageUrl ) {
			headerLinks.appendChild( h( 'a', { class: 'button', href: D.pageUrl, target: '_blank', rel: 'noopener', text: 'View page ↗' } ) );
			var copy = h( 'button', { type: 'button', class: 'button', text: 'Copy link' } );
			copy.addEventListener( 'click', function () {
				var done = function () {
					toast( 'Link copied' );
				};
				if ( navigator.clipboard ) {
					navigator.clipboard.writeText( D.pageUrl ).then( done );
				} else {
					var ta = h( 'textarea' );
					ta.value = D.pageUrl;
					document.body.appendChild( ta );
					ta.select();
					document.execCommand( 'copy' );
					ta.remove();
					done();
				}
			} );
			headerLinks.appendChild( copy );
		}
	}

	function build() {
		root.innerHTML = '';
		var top = h( 'div', { class: 'hlb-top' } );
		top.appendChild( h( 'div', { class: 'hlb-top__brand' }, h( 'span', { class: 'dashicons dashicons-admin-links' } ), h( 'h2', { text: 'Linkcard' } ) ) );
		headerLinks = h( 'div', { class: 'hlb-top__links' } );
		statusEl = h( 'span', { class: 'hlb-status', text: 'All changes saved', role: 'status' } );
		saveBtn = h( 'button', { type: 'button', class: 'button button-primary', text: 'Save changes' } );
		saveBtn.addEventListener( 'click', save );
		top.appendChild( headerLinks );
		top.appendChild( statusEl );
		top.appendChild( saveBtn );
		root.appendChild( top );

		var main = h( 'div', { class: 'hlb-main' } );
		var left = h( 'div', { class: 'hlb-left' } );
		tabNav = h( 'div', { class: 'hlb-tabs', role: 'tablist' } );
		TABS.forEach( function ( t ) {
			var b = h( 'button', { type: 'button', role: 'tab', class: 'hlb-tab', 'data-tab': t[ 0 ], text: t[ 1 ] } );
			b.addEventListener( 'click', function () {
				setTab( t[ 0 ] );
			} );
			tabNav.appendChild( b );
		} );
		panel = h( 'div', { class: 'hlb-panel', role: 'tabpanel' } );
		left.appendChild( tabNav );
		left.appendChild( panel );

		var right = h( 'aside', { class: 'hlb-preview', 'aria-label': 'Live preview' } );
		var dev = h( 'div', { class: 'hlb-dev' } );
		[ [ 'phone', 'Phone' ], [ 'desktop', 'Desktop' ] ].forEach( function ( d ) {
			var b = h( 'button', { type: 'button', class: 'button' + ( state.device === d[ 0 ] ? ' is-on' : '' ), text: d[ 1 ] } );
			b.addEventListener( 'click', function () {
				state.device = d[ 0 ];
				Array.prototype.forEach.call( dev.children, function ( x ) {
					x.classList.toggle( 'is-on', x === b );
				} );
				right.setAttribute( 'data-device', d[ 0 ] );
				fit();
			} );
			dev.appendChild( b );
		} );
		var stage = h( 'div', { class: 'hlb-stage' } );
		var shell = h( 'div', { class: 'hlb-shell' } );
		frame = h( 'iframe', { title: 'Live preview of your link page', sandbox: 'allow-scripts', loading: 'eager' } );
		shell.appendChild( frame );
		stage.appendChild( shell );
		right.appendChild( dev );
		right.appendChild( stage );
		right.setAttribute( 'data-device', state.device );

		main.appendChild( left );
		main.appendChild( right );
		root.appendChild( main );

		function fit() {
			// Desktop preview is rendered at 1280px wide and scaled down to fit.
			if ( state.device === 'desktop' ) {
				var w = stage.clientWidth;
				var scale = Math.min( 1, w / 1280 );
				shell.style.width = '1280px';
				shell.style.height = Math.round( 760 ) + 'px';
				shell.style.transform = 'scale(' + scale + ')';
				stage.style.height = Math.round( 760 * scale ) + 'px';
			} else {
				shell.style.width = '';
				shell.style.height = '';
				shell.style.transform = '';
				stage.style.height = '';
			}
		}
		window.addEventListener( 'resize', fit );
		root._fit = fit;

		var start = 'content';
		try {
			start = sessionStorage.getItem( 'lbbc_tab' ) || 'content';
		} catch ( e ) {}
		if ( ! TABS.some( function ( t ) {
			return t[ 0 ] === start;
		} ) ) {
			start = 'content';
		}
		renderHeaderLinks();
		setTab( start );
		refreshPreview();
	}

	// Shared with the digital cards editor (cards-admin.js).
	window.LBBC_UI = { h: h, field: field, fieldGroup: fieldGroup, iconSvg: iconSvg, api: api, toast: toast, defaults: defaults, pickImage: pickImage, media: media, swatch: null };

	if ( root.getAttribute( 'data-mode' ) === 'cards' ) {
		return;
	}
	build();
}( window.jQuery ) );
