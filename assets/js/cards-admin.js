/*
 * Henge Linkcard: digital business card editor.
 * Reuses the helpers exposed by admin.js (window.LBBC_UI).
 */
( function () {
	'use strict';

	var D = window.LBBC_ADMIN;
	var U = window.LBBC_UI;
	var root = document.getElementById( 'hlb-app' );
	if ( ! D || ! U || ! root || root.getAttribute( 'data-mode' ) !== 'cards' ) {
		return;
	}
	var h = U.h;
	var api = U.api;
	var toast = U.toast;

	var cards = JSON.parse( JSON.stringify( D.cards || [] ) );
	var urls = D.cardUrls || {};
	var media = U.media;
	Object.assign( media, D.cardMedia || {} );

	var state = { cur: 0, tab: 'details', dirty: false, saving: false, device: 'phone' };
	var nets = D.schema.networks;
	var phoneLabels = D.phoneLabels;
	var emailLabels = D.emailLabels;

	var statusEl, saveBtn, tabNav, panel, frame, picker, headerLinks, stage, shell, right;
	var previewTimer;
	var previewSeq = 0;

	/* -------------------------------------------------------------- helpers */

	function card() {
		return cards[ state.cur ];
	}

	function newCard() {
		var d = {};
		D.schema.design.forEach( function ( g ) {
			g.fields.forEach( function ( f ) {
				d[ f.key ] = f.default;
			} );
		} );
		d.preset = 'match';
		return {
			id: '',
			enabled: 1,
			slug: '',
			first_name: '',
			last_name: '',
			job_title: '',
			company: '',
			tagline: '',
			photo: 0,
			logo: 0,
			phones: [],
			emails: [],
			websites: [],
			street: '',
			city: '',
			region: '',
			postcode: '',
			country: '',
			birthday: '',
			note: '',
			socials: [],
			buttons: [],
			design: d,
			show_qr: 1,
			show_share: 1,
			show_details: 1,
			vcard_socials: 1,
			noindex: 1,
			save_label: '',
			footer: '',
			save_pos: 'bottom',
			buttons_pos: 'bottom',
			social_style: 'circle',
			social_labels: 0,
			qr_style: 'rounded',
			qr_color: 'auto',
			qr_custom: '',
			qr_logo: 'auto'
		};
	}

	function cardName( c ) {
		var n = ( ( c.first_name || '' ) + ' ' + ( c.last_name || '' ) ).trim();
		return n || c.company || 'Untitled card';
	}

	function markDirty() {
		state.dirty = true;
		statusEl.textContent = 'Unsaved changes';
		statusEl.className = 'hlb-status is-dirty';
		clearTimeout( previewTimer );
		previewTimer = setTimeout( refreshPreview, 450 );
	}

	function refreshPreview() {
		if ( ! frame || ! card() ) {
			return;
		}
		var seq = ++previewSeq;
		stage.classList.add( 'is-loading' );
		api( 'card-preview', 'POST', { card: card() } )
			.then( function ( r ) {
				if ( seq === previewSeq ) {
					frame.srcdoc = r.html;
					stage.classList.remove( 'is-loading' );
				}
			} )
			.catch( function ( e ) {
				stage.classList.remove( 'is-loading' );
				toast( 'Preview failed: ' + e.message, 'is-error' );
			} );
	}

	function save() {
		if ( state.saving ) {
			return;
		}
		var curId = card() ? card().id : '';
		var curIndex = state.cur;
		state.saving = true;
		saveBtn.disabled = true;
		saveBtn.textContent = 'Saving…';
		api( 'cards', 'POST', { cards: cards } )
			.then( function ( r ) {
				cards = r.cards;
				urls = r.urls || {};
				Object.assign( media, r.media || {} );
				var found = -1;
				cards.forEach( function ( c, i ) {
					if ( curId && c.id === curId ) {
						found = i;
					}
				} );
				state.cur = found > -1 ? found : Math.min( curIndex, cards.length - 1 );
				state.dirty = false;
				statusEl.textContent = 'All changes saved';
				statusEl.className = 'hlb-status is-saved';
				toast( 'Saved' );
				renderPicker();
				renderHeaderLinks();
				setTab( state.tab );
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

	function copyText( text, msg ) {
		var done = function () {
			toast( msg || 'Copied' );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done );
		} else {
			var ta = h( 'textarea' );
			ta.value = text;
			document.body.appendChild( ta );
			ta.select();
			try {
				document.execCommand( 'copy' );
			} catch ( e ) {}
			ta.remove();
			done();
		}
	}

	/* ------------------------------------------------------------- repeaters */

	/**
	 * Repeating rows. cols: [{key, type:'text'|'select', placeholder, options, width}]
	 */
	function repeater( obj, key, cols, addText, blank, onChange ) {
		var wrap = h( 'div', { class: 'hlbc-rep' } );
		var list = h( 'div', { class: 'hlbc-rep__list' } );
		function render() {
			list.innerHTML = '';
			obj[ key ].forEach( function ( row, i ) {
				var r = h( 'div', { class: 'hlbc-rep__row' } );
				cols.forEach( function ( c ) {
					var el;
					if ( c.type === 'select' ) {
						el = h( 'select', { 'aria-label': c.label } );
						c.options.forEach( function ( o ) {
							var op = h( 'option', { value: o[ 0 ], text: o[ 1 ] } );
							if ( String( row[ c.key ] ) === o[ 0 ] ) {
								op.selected = true;
							}
							el.appendChild( op );
						} );
						el.addEventListener( 'change', function () {
							row[ c.key ] = el.value;
							if ( c.exclusive && el.value === '1' ) {
								obj[ key ].forEach( function ( other ) {
									if ( other !== row ) {
										other[ c.key ] = '0';
									}
								} );
								render();
							}
							onChange();
						} );
					} else {
						el = h( 'input', { type: 'text', placeholder: c.placeholder || '', 'aria-label': c.label, autocomplete: 'off', spellcheck: 'false' } );
						if ( c.mode ) {
							el.setAttribute( 'inputmode', c.mode );
						}
						el.value = row[ c.key ] || '';
						el.addEventListener( 'input', function () {
							row[ c.key ] = el.value;
							onChange();
						} );
					}
					el.style.flex = c.flex || '1 1 140px';
					r.appendChild( el );
				} );
				var up = h( 'button', { type: 'button', class: 'button-link', title: 'Move up', 'aria-label': 'Move up', text: '↑' } );
				up.addEventListener( 'click', function () {
					if ( i > 0 ) {
						obj[ key ].splice( i - 1, 0, obj[ key ].splice( i, 1 )[ 0 ] );
						render();
						onChange();
					}
				} );
				var del = h( 'button', { type: 'button', class: 'button-link button-link-delete', title: 'Remove', 'aria-label': 'Remove', text: '✕' } );
				del.addEventListener( 'click', function () {
					obj[ key ].splice( i, 1 );
					render();
					onChange();
				} );
				r.appendChild( h( 'span', { class: 'hlbc-rep__ctl' }, up, del ) );
				list.appendChild( r );
			} );
		}
		var add = h( 'button', { type: 'button', class: 'button', text: addText } );
		add.addEventListener( 'click', function () {
			obj[ key ].push( JSON.parse( JSON.stringify( blank ) ) );
			render();
			onChange();
			var last = list.lastChild;
			if ( last ) {
				var f = last.querySelector( 'input' );
				if ( f ) {
					f.focus();
				}
			}
		} );
		render();
		wrap.appendChild( list );
		wrap.appendChild( add );
		return wrap;
	}

	function section( title, help, content ) {
		var s = h( 'div', { class: 'hlbc-sec' }, h( 'h3', { text: title } ) );
		if ( help ) {
			s.appendChild( h( 'p', { class: 'description', text: help } ) );
		}
		s.appendChild( content );
		return s;
	}

	function F( key, type, label, extra ) {
		return Object.assign( { key: key, type: type, label: label, default: type === 'image' ? 0 : '' }, extra || {} );
	}

	/* ------------------------------------------------------------------ tabs */

	var TABS = [
		[ 'details', 'Details' ],
		[ 'contact', 'Contact' ],
		[ 'links', 'Links' ],
		[ 'design', 'Design' ],
		[ 'share', 'Share' ],
		[ 'stats', 'Stats' ]
	];

	function setTab( t ) {
		state.tab = t;
		try {
			sessionStorage.setItem( 'hlbc_tab', t );
		} catch ( e ) {}
		Array.prototype.forEach.call( tabNav.children, function ( b ) {
			var on = b.getAttribute( 'data-tab' ) === t;
			b.classList.toggle( 'is-active', on );
			b.setAttribute( 'aria-selected', on ? 'true' : 'false' );
		} );
		panel.innerHTML = '';
		if ( ! card() ) {
			panel.appendChild( h( 'p', { class: 'description', text: 'No cards yet. Choose "New card" to create your first one.' } ) );
			return;
		}
		( { details: tabDetails, contact: tabContact, links: tabLinks, design: tabDesign, share: tabShare, stats: tabStats }[ t ] )();
	}

	function tabDetails() {
		var c = card();
		panel.appendChild( h( 'h2', { text: 'Who is this card for?' } ) );
		panel.appendChild( h( 'p', { class: 'description', text: 'The basics people see first. Only a name is needed, everything else is optional.' } ) );
		panel.appendChild( U.fieldGroup( [
			F( 'first_name', 'text', 'First name', { placeholder: 'Giles' } ),
			F( 'last_name', 'text', 'Last name' ),
			F( 'job_title', 'text', 'Job title', { placeholder: 'Founder' } ),
			F( 'company', 'text', 'Company', { placeholder: 'Wiltshire Wine' } ),
			F( 'tagline', 'textarea', 'Short bio or tagline' ),
			F( 'photo', 'image', 'Photo' ),
			F( 'logo', 'image', 'Company logo (optional)' )
		], c, function () {
			markDirty();
			renderPicker();
		} ) );
		panel.appendChild( h( 'h3', { text: 'Card address' } ) );
		var slug = U.fieldGroup( [
			F( 'slug', 'text', 'Web address ending', { placeholder: 'giles', help: 'Letters, numbers and dashes. Leave blank to use the name.' } )
		], c, function () {
			markDirty();
		} );
		panel.appendChild( slug );
		panel.appendChild( U.fieldGroup( [
			F( 'enabled', 'checkbox', 'Card is live (untick to take it offline)', { default: 1 } )
		], c, markDirty ) );
	}

	function tabContact() {
		var c = card();
		panel.appendChild( h( 'h2', { text: 'Contact details' } ) );
		panel.appendChild( h( 'p', { class: 'description', text: 'Everything here goes into the contact file people save to their phone or computer.' } ) );

		panel.appendChild( section( 'Phone numbers', 'Include the country code (for example +44) so WhatsApp and international calling work.', repeater( c, 'phones', [
			{ key: 'label', type: 'select', label: 'Type', options: phoneLabels, flex: '0 0 130px' },
			{ key: 'number', type: 'text', label: 'Number', placeholder: '+44 7700 900123', mode: 'tel' }
		], 'Add phone number', { label: 'mobile', number: '' }, markDirty ) ) );

		panel.appendChild( section( 'Email addresses', '', repeater( c, 'emails', [
			{ key: 'label', type: 'select', label: 'Type', options: emailLabels, flex: '0 0 130px' },
			{ key: 'address', type: 'text', label: 'Email', placeholder: 'hello@example.com', mode: 'email' }
		], 'Add email', { label: 'work', address: '' }, markDirty ) ) );

		panel.appendChild( section( 'Websites', '', repeater( c, 'websites', [
			{ key: 'label', type: 'text', label: 'Label', placeholder: 'Shop', flex: '0 0 130px' },
			{ key: 'url', type: 'text', label: 'URL', placeholder: 'example.com', mode: 'url' }
		], 'Add website', { label: '', url: '' }, markDirty ) ) );

		panel.appendChild( section( 'Address', 'Gives people a Directions button and puts you on the map in their contacts.', U.fieldGroup( [
			F( 'street', 'text', 'Street' ),
			F( 'city', 'text', 'Town or city' ),
			F( 'region', 'text', 'County or state' ),
			F( 'postcode', 'text', 'Postcode' ),
			F( 'country', 'text', 'Country' )
		], c, markDirty ) ) );

		panel.appendChild( section( 'Extras', '', U.fieldGroup( [
			F( 'birthday', 'text', 'Birthday (optional)', { placeholder: 'YYYY-MM-DD' } ),
			F( 'note', 'textarea', 'Note saved with the contact', { placeholder: 'Met at... / Opening hours / Anything useful' } )
		], c, markDirty ) ) );
	}

	function tabLinks() {
		var c = card();
		panel.appendChild( h( 'h2', { text: 'Social links and buttons' } ) );
		panel.appendChild( section( 'Social icons', 'Shown as a row of icons. Paste a full web address.', repeater( c, 'socials', [
			{ key: 'network', type: 'select', label: 'Network', options: nets, flex: '0 0 160px' },
			{ key: 'url', type: 'text', label: 'URL', placeholder: 'https://', mode: 'url' }
		], 'Add social link', { network: nets[ 0 ] ? nets[ 0 ][ 0 ] : 'instagram', url: '' }, markDirty ) ) );

		panel.appendChild( section( 'Buttons', 'Big buttons for things like "Book a tasting". Mark one as Featured and it appears on its own under the quick-action icons, above your contact details.', repeater( c, 'buttons', [
			{ key: 'title', type: 'text', label: 'Button text', placeholder: 'Book a tasting' },
			{ key: 'url', type: 'text', label: 'URL', placeholder: 'https://', mode: 'url' },
			{ key: 'cta', type: 'select', label: 'Where it shows', options: [ [ '0', 'In the list' ], [ '1', 'Featured (under the icons)' ] ], flex: '0 0 200px', exclusive: true }
		], 'Add button', { title: '', url: '', icon: '', cta: '0' }, markDirty ) ) );

		panel.appendChild( section( 'Layout', 'Where things sit on the card.', U.fieldGroup( [
			F( 'save_pos', 'select', 'Save contact button', { default: 'bottom', options: [ [ 'bottom', 'At the bottom' ], [ 'top', 'At the top' ] ] } ),
			F( 'buttons_pos', 'select', 'Your buttons', { default: 'bottom', options: [ [ 'bottom', 'Below the contact details' ], [ 'top', 'At the top' ] ] } ),
			F( 'social_style', 'select', 'Social icon style', { default: 'circle', options: [ [ 'circle', 'Filled circles' ], [ 'outline', 'Outlined circles' ], [ 'plain', 'Plain icons' ] ], help: 'Set the icon colour under Design > Social icons.' } ),
			F( 'social_labels', 'select', 'Social links show', { default: '0', options: [ [ '0', 'Icon only' ], [ '1', 'Icon and name' ] ] } )
		], c, markDirty ) ) );

		panel.appendChild( section( 'Options', '', U.fieldGroup( [
			F( 'show_details', 'checkbox', 'Show the full list of phone, email and address', { default: 1 } ),
			F( 'show_share', 'checkbox', 'Show a Share button', { default: 1 } ),
			F( 'show_qr', 'checkbox', 'Show a QR code button', { default: 1 } ),
			F( 'vcard_socials', 'checkbox', 'Include social links in the saved contact', { default: 1 } ),
			F( 'noindex', 'checkbox', 'Ask search engines not to list this card', { default: 1 } ),
			F( 'save_label', 'text', 'Custom label for the save button', { placeholder: 'Leave blank to adapt to each device' } ),
			F( 'footer', 'text', 'Footer text' )
		], c, markDirty ) ) );
	}

	function swatch( p, c ) {
		var on = c.design.preset === p.id;
		var b = h( 'button', { type: 'button', class: 'hlb-sw' + ( on ? ' is-on' : '' ), 'aria-pressed': on ? 'true' : 'false' } );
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
			var st = 'border-radius:' + radius + ';';
			if ( p.style === 'solid' ) {
				st += 'background:' + p.accent + ';border:1.5px solid ' + ( p.border || p.accent ) + ';';
			} else if ( p.style === 'outline' ) {
				st += 'border:1.5px solid ' + p.accent + ';';
			} else {
				st += 'background:' + p.accent + '33;border:1.5px solid ' + p.accent + '66;';
			}
			pv.appendChild( h( 'i', { class: 'hlb-sw__av' } ) );
			pv.appendChild( h( 'i', { class: 'hlb-sw__btn', style: st } ) );
			pv.appendChild( h( 'i', { class: 'hlb-sw__btn', style: st } ) );
		}
		b.appendChild( pv );
		b.appendChild( h( 'span', { class: 'hlb-sw__name', text: p.label } ) );
		b.addEventListener( 'click', function () {
			c.design.preset = p.id;
			markDirty();
			setTab( 'design' );
		} );
		return b;
	}

	function tabDesign() {
		var c = card();
		panel.appendChild( h( 'h2', { text: 'Design' } ) );
		panel.appendChild( h( 'p', { class: 'description', text: 'Cards share the same styles as your link page. "Match my theme" follows ' + ( D.themeName || 'your theme' ) + '.' } ) );
		var grid = h( 'div', { class: 'hlb-swatches' } );
		D.schema.presets.forEach( function ( p ) {
			grid.appendChild( swatch( p, c ) );
		} );
		panel.appendChild( grid );
		D.schema.design.forEach( function ( g ) {
			var box = h( 'details', { class: 'hlb-dgroup', open: g.group === 'Header' || g.group === 'Background' } );
			box.appendChild( h( 'summary', { text: g.group } ) );
			box.appendChild( U.fieldGroup( g.fields, c.design, markDirty ) );
			panel.appendChild( box );
		} );
	}

	/* ----------------------------------------------------------------- share */

	function qrSvg( text ) {
		if ( typeof window.qrcode !== 'function' ) {
			return null;
		}
		var q = window.qrcode( 0, 'M' );
		q.addData( text );
		q.make();
		return q;
	}

	function qrPng( q, size ) {
		var n = q.getModuleCount();
		var margin = 2;
		var cell = Math.max( 1, Math.floor( size / ( n + margin * 2 ) ) );
		var px = cell * ( n + margin * 2 );
		var cv = document.createElement( 'canvas' );
		cv.width = px;
		cv.height = px;
		var ctx = cv.getContext( '2d' );
		ctx.fillStyle = '#fff';
		ctx.fillRect( 0, 0, px, px );
		ctx.fillStyle = '#000';
		for ( var r = 0; r < n; r++ ) {
			for ( var col = 0; col < n; col++ ) {
				if ( q.isDark( r, col ) ) {
					ctx.fillRect( ( col + margin ) * cell, ( r + margin ) * cell, cell, cell );
				}
			}
		}
		return cv.toDataURL( 'image/png' );
	}

	function download( href, name ) {
		var a = h( 'a', { href: href, download: name } );
		document.body.appendChild( a );
		a.click();
		a.remove();
	}

	function urlRow( label, url, help ) {
		var inp = h( 'input', { type: 'text', readonly: true, class: 'hlbc-url__input' } );
		inp.value = url;
		inp.addEventListener( 'focus', function () {
			inp.select();
		} );
		var cp = h( 'button', { type: 'button', class: 'button', text: 'Copy' } );
		cp.addEventListener( 'click', function () {
			copyText( url, 'Link copied' );
		} );
		var box = h( 'div', { class: 'hlbc-url' }, h( 'strong', { text: label } ), h( 'div', { class: 'hlbc-url__line' }, inp, cp ) );
		if ( help ) {
			box.appendChild( h( 'p', { class: 'description', text: help } ) );
		}
		return box;
	}

	function tabShare() {
		var c = card();
		var u = urls[ c.slug ];
		panel.appendChild( h( 'h2', { text: 'Share your card' } ) );
		if ( ! u || state.dirty ) {
			panel.appendChild( h( 'p', { class: 'hlb-note', text: u ? 'You have unsaved changes. Save first so these links and QR codes are up to date.' : 'Save this card first and its links, QR code and NFC details will appear here.' } ) );
			if ( ! u ) {
				return;
			}
		}
		panel.appendChild( urlRow( 'Card link', u.page, 'The plain link, good for email signatures and messages.' ) );

		// QR.
		panel.appendChild( h( 'h3', { text: 'QR code' } ) );
		panel.appendChild( h( 'p', { class: 'description', text: 'Branded with your colours and logo. Scans are counted separately in your stats.' } ) );
		var qBox = h( 'div', { class: 'hlbc-qr' } );
		var qImg = h( 'div', { class: 'hlbc-qr__img', text: 'Drawing…' } );
		var side = h( 'div', { class: 'hlbc-qr__side' } );
		var cfg = Object.assign( {}, u.qrcfg || {} );
		var qrOpts = U.fieldGroup( [
			F( 'qr_style', 'select', 'Style', { default: 'rounded', options: [ [ 'rounded', 'Soft squares' ], [ 'dots', 'Dots' ], [ 'square', 'Classic squares' ] ] } ),
			F( 'qr_color', 'select', 'Colour', { default: 'auto', options: [ [ 'auto', 'Match my card colour' ], [ 'text', 'Match my text colour' ], [ 'dark', 'Black' ], [ 'custom', 'Pick a colour' ] ] } ),
			F( 'qr_custom', 'color', 'Custom colour', { default: '', show_if: [ 'qr_color', [ 'custom' ] ] } ),
			F( 'qr_logo', 'select', 'Centre picture', { default: 'auto', options: [ [ 'auto', 'Company logo, else my photo' ], [ 'logo', 'Company logo' ], [ 'photo', 'My photo' ], [ 'none', 'None' ] ] } )
		], c, function () {
			markDirty();
			qrNote.hidden = false;
		} );
		var qrNote = h( 'p', { class: 'hlb-note', text: 'Save to see the new colours and picture here.', hidden: true } );
		side.appendChild( qrOpts );
		side.appendChild( qrNote );
		var png = h( 'button', { type: 'button', class: 'button button-primary', text: 'Download PNG' } );
		var svgBtn = h( 'button', { type: 'button', class: 'button', text: 'Download SVG (for print)' } );
		side.appendChild( h( 'p', { class: 'hlbc-qr__btns' }, png, svgBtn ) );
		qBox.appendChild( qImg );
		qBox.appendChild( side );
		panel.appendChild( qBox );
		if ( window.LBBCQR ) {
			window.LBBCQR.svg( u.qr, cfg ).then( function ( m ) {
				qImg.innerHTML = m;
				svgBtn.addEventListener( 'click', function () {
					download( 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( m ), ( c.slug || 'card' ) + '-qr.svg' );
				} );
				png.addEventListener( 'click', function () {
					window.LBBCQR.png( u.qr, cfg, 1400 ).then( function ( d ) {
						download( d, ( c.slug || 'card' ) + '-qr.png' );
					} );
				} );
			} ).catch( function ( e ) {
				qImg.textContent = e.message;
			} );
		}

		// NFC.
		panel.appendChild( h( 'h3', { text: 'NFC tap card or tag' } ) );
		panel.appendChild( urlRow( 'Write this link to the tag', u.nfc, 'Scans from NFC are counted separately in your stats.' ) );
		var nfcBox = h( 'div', { class: 'hlbc-nfc' } );
		var supported = 'NDEFReader' in window && window.isSecureContext;
		if ( supported ) {
			var wr = h( 'button', { type: 'button', class: 'button button-primary', text: 'Write to an NFC tag now' } );
			var msg = h( 'p', { class: 'description', text: 'Tap Write, then hold a blank NFC tag against the back of your Android phone.' } );
			wr.addEventListener( 'click', function () {
				msg.textContent = 'Hold the tag to the back of your phone…';
				new window.NDEFReader().write( { records: [ { recordType: 'url', data: u.nfc } ] } )
					.then( function () {
						msg.textContent = 'Done. The tag is ready, tap it with any phone to test.';
						toast( 'Tag written' );
					} )
					.catch( function ( e ) {
						msg.textContent = 'Could not write the tag: ' + ( e && e.message ? e.message : e );
					} );
			} );
			nfcBox.appendChild( wr );
			nfcBox.appendChild( msg );
		} else {
			nfcBox.appendChild( h( 'p', { class: 'description', html: [
				'Writing a tag straight from this page only works in Chrome on an Android phone, over https. ',
				'Anywhere else, copy the link above and use a free NFC app such as <em>NFC Tools</em> ',
				'(iPhone or Android): choose <strong>Write</strong>, then <strong>URL / URI</strong>, ',
				'paste the link and hold the tag to your phone.'
			].join( '' ) } ) );
		}
		nfcBox.appendChild( h( 'p', { class: 'description', text: 'Tip: NTAG215 or NTAG216 stickers and cards work well and are cheap. Every modern iPhone and Android phone reads them without an app.' } ) );
		panel.appendChild( nfcBox );

		panel.appendChild( h( 'h3', { text: 'Sharing by tapping phones' } ) );
		panel.appendChild( h( 'div', { class: 'hlbc-tap', html: [
			'<p>Phones can only <em>read</em> NFC tags, a website cannot make your phone act like a tag. ',
			'So there is no way for a web page to send your card by tapping two phones together. ',
			'What does work, and what people do in practice:</p>',
			'<ul>',
			'<li><strong>Tap card or sticker.</strong> Write the NFC link above to a tag and stick it on the back of ',
			'your phone case (or carry a card). Anyone taps it with their phone and your card opens. ',
			'That is the tap you are after.</li>',
			'<li><strong>NameDrop (iPhone to iPhone).</strong> On iOS 17 and later, hold the tops of two iPhones ',
			'together to swap contact details from your own contact card. Built in, no plugin needed.</li>',
			'<li><strong>Show my QR in two taps.</strong> Open <em>' + u.show.replace( /^https?:\/\//, '' ) + '</em> ',
			'on your phone and use Add to Home Screen. The icon opens straight onto your QR code, ',
			'full screen, ready to scan.</li>',
			'<li><strong>Send the link.</strong> The Share button on your card uses the phone share sheet: ',
			'AirDrop, Quick Share, WhatsApp, text.</li>',
			'</ul>'
		].join( '' ) } ) );
		panel.appendChild( urlRow( 'Home screen shortcut link (opens the QR code)', u.show, 'Open this on your phone, then Share > Add to Home Screen (iPhone) or menu > Add to Home screen (Android).' ) );

		var vcf = urlRow( 'Direct contact file', u.vcf, 'Links straight to the .vcf file, handy if you want a "save my number" link in an email.' );
		panel.appendChild( vcf );
	}

	/* ----------------------------------------------------------------- stats */

	function tabStats() {
		var c = card();
		panel.appendChild( h( 'h2', { text: 'Stats' } ) );
		if ( ! c.id || ! urls[ c.slug ] ) {
			panel.appendChild( h( 'p', { class: 'hlb-note', text: 'Save the card to start collecting stats.' } ) );
			return;
		}
		var box = h( 'div', { class: 'hlb-stats', text: 'Loading…' } );
		panel.appendChild( box );
		api( 'card-stats?slug=' + encodeURIComponent( c.slug ) )
			.then( function ( st ) {
				box.innerHTML = '';
				var tiles = h( 'div', { class: 'hlb-tiles' } );
				[ [ 'Views (30 days)', st.views30 ], [ 'Contacts saved (30 days)', st.saves30 ], [ 'Views (all time)', st.views ], [ 'Contacts saved (all time)', st.saves ] ].forEach( function ( t ) {
					tiles.appendChild( h( 'div', { class: 'hlb-tile' }, h( 'strong', { text: String( t[ 1 ] ) } ), h( 'span', { text: t[ 0 ] } ) ) );
				} );
				box.appendChild( tiles );

				var days = Object.keys( st.days );
				var max = 1;
				days.forEach( function ( d ) {
					max = Math.max( max, st.days[ d ].v, st.days[ d ].s );
				} );
				var chart = h( 'div', { class: 'hlb-chart', role: 'img', 'aria-label': 'Daily views and saves for the last 30 days' } );
				days.forEach( function ( d ) {
					var col = h( 'div', { class: 'hlb-chart__col', title: d + ': ' + st.days[ d ].v + ' views, ' + st.days[ d ].s + ' saves' } );
					col.appendChild( h( 'i', { class: 'is-v', style: 'height:' + Math.max( 2, ( st.days[ d ].v / max ) * 100 ) + '%' } ) );
					col.appendChild( h( 'i', { class: 'is-c', style: 'height:' + Math.max( 2, ( st.days[ d ].s / max ) * 100 ) + '%' } ) );
					chart.appendChild( col );
				} );
				box.appendChild( chart );
				box.appendChild( h( 'p', { class: 'hlb-legend' }, h( 'span', { class: 'is-v' } ), ' Views ', h( 'span', { class: 'is-c' } ), ' Contacts saved' ) );

				var tbl = h( 'table', { class: 'widefat striped hlb-table' } );
				tbl.appendChild( h( 'thead', {}, h( 'tr', {}, h( 'th', { text: 'How they arrived' } ), h( 'th', { text: 'Views' } ) ) ) );
				var tb = h( 'tbody' );
				[ [ 'QR code', st.src.qr ], [ 'NFC tap', st.src.nfc ], [ 'Link', st.src.link ] ].forEach( function ( r ) {
					tb.appendChild( h( 'tr', {}, h( 'td', { text: r[ 0 ] } ), h( 'td', { text: String( r[ 1 ] ) } ) ) );
				} );
				tbl.appendChild( tb );
				box.appendChild( tbl );
				box.appendChild( h( 'p', { class: 'description', text: 'Counts are anonymous daily totals. No cookies, no IP addresses, bots ignored, and your own visits as an admin are not counted.' } ) );
			} )
			.catch( function ( e ) {
				box.textContent = 'Could not load stats: ' + e.message;
			} );
	}

	/* ----------------------------------------------------------- card picker */

	function renderPicker() {
		if ( ! picker ) {
			return;
		}
		picker.innerHTML = '';
		cards.forEach( function ( c, i ) {
			var o = h( 'option', { value: String( i ), text: cardName( c ) + ( +c.enabled ? '' : ' (offline)' ) } );
			if ( i === state.cur ) {
				o.selected = true;
			}
			picker.appendChild( o );
		} );
		picker.hidden = cards.length < 1;
	}

	function renderHeaderLinks() {
		headerLinks.innerHTML = '';
		var c = card();
		var u = c && urls[ c.slug ];
		if ( u ) {
			headerLinks.appendChild( h( 'a', { class: 'button', href: u.page, target: '_blank', rel: 'noopener', text: 'View card ↗' } ) );
		}
	}

	function selectCard( i ) {
		state.cur = i;
		renderPicker();
		renderHeaderLinks();
		setTab( state.tab );
		refreshPreview();
	}

	function fit() {
		if ( state.device === 'desktop' ) {
			var w = stage.clientWidth;
			var scale = Math.min( 1, w / 1280 );
			shell.style.width = '1280px';
			shell.style.height = '760px';
			shell.style.transform = 'scale(' + scale + ')';
			stage.style.height = Math.round( 760 * scale ) + 'px';
		} else {
			shell.style.width = '';
			shell.style.height = '';
			shell.style.transform = '';
			stage.style.height = '';
		}
	}

	/* ----------------------------------------------------------------- shell */

	function build() {
		root.innerHTML = '';
		var top = h( 'div', { class: 'hlb-top' } );
		top.appendChild( h( 'div', { class: 'hlb-top__brand' }, h( 'span', { class: 'dashicons dashicons-id-alt' } ), h( 'h2', { text: 'Digital cards' } ) ) );
		picker = h( 'select', { class: 'hlbc-picker', 'aria-label': 'Choose a card' } );
		picker.addEventListener( 'change', function () {
			selectCard( parseInt( picker.value, 10 ) );
		} );
		var add = h( 'button', { type: 'button', class: 'button', text: 'New card' } );
		add.addEventListener( 'click', function () {
			if ( cards.length >= ( D.maxCards || 50 ) ) {
				toast( 'Card limit reached', 'is-error' );
				return;
			}
			cards.push( newCard() );
			markDirty();
			selectCard( cards.length - 1 );
			setTab( 'details' );
		} );
		var dup = h( 'button', { type: 'button', class: 'button', text: 'Duplicate' } );
		dup.addEventListener( 'click', function () {
			if ( ! card() ) {
				return;
			}
			var c = JSON.parse( JSON.stringify( card() ) );
			c.id = '';
			c.slug = '';
			c.first_name = c.first_name ? c.first_name + ' (copy)' : '';
			cards.push( c );
			markDirty();
			selectCard( cards.length - 1 );
		} );
		var del = h( 'button', { type: 'button', class: 'button button-link-delete', text: 'Delete' } );
		del.addEventListener( 'click', function () {
			if ( ! card() || ! window.confirm( 'Delete "' + cardName( card() ) + '"? Anyone with its link or QR code will see a not found page.' ) ) {
				return;
			}
			cards.splice( state.cur, 1 );
			state.cur = Math.max( 0, state.cur - 1 );
			markDirty();
			selectCard( state.cur );
		} );
		headerLinks = h( 'div', { class: 'hlb-top__links' } );
		statusEl = h( 'span', { class: 'hlb-status', text: 'All changes saved', role: 'status' } );
		saveBtn = h( 'button', { type: 'button', class: 'button button-primary', text: 'Save changes' } );
		saveBtn.addEventListener( 'click', save );
		top.appendChild( picker );
		top.appendChild( add );
		top.appendChild( dup );
		top.appendChild( del );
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

		right = h( 'aside', { class: 'hlb-preview', 'aria-label': 'Live preview' } );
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
		stage = h( 'div', { class: 'hlb-stage' } );
		shell = h( 'div', { class: 'hlb-shell' } );
		frame = h( 'iframe', { title: 'Live preview of your digital card', sandbox: 'allow-scripts' } );
		shell.appendChild( frame );
		stage.appendChild( shell );
		right.appendChild( dev );
		right.appendChild( stage );
		right.setAttribute( 'data-device', state.device );
		main.appendChild( left );
		main.appendChild( right );
		root.appendChild( main );
		window.addEventListener( 'resize', fit );

		var start = 'details';
		try {
			start = sessionStorage.getItem( 'hlbc_tab' ) || 'details';
		} catch ( e ) {}
		if ( ! TABS.some( function ( t ) {
			return t[ 0 ] === start;
		} ) ) {
			start = 'details';
		}
		state.tab = start;
		renderPicker();
		renderHeaderLinks();
		setTab( start );
		refreshPreview();
	}

	build();
}() );
