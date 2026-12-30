/*
 * Henge Linkcard: digital card. Platform-aware save button, share, QR code, anonymous view counting.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-hlbc]' );
	if ( ! root ) {
		return;
	}

	var ua = navigator.userAgent || '';
	var platform = 'other';
	if ( /iPhone|iPod/.test( ua ) ) {
		platform = 'iphone';
	} else if ( /iPad/.test( ua ) || ( navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1 ) ) {
		platform = 'ipad';
	} else if ( /Android/.test( ua ) ) {
		platform = 'android';
	} else if ( /Windows/.test( ua ) ) {
		platform = 'windows';
	} else if ( /Mac/.test( ua ) ) {
		platform = 'mac';
	} else if ( /CrOS/.test( ua ) ) {
		platform = 'chromeos';
	} else if ( /Linux/.test( ua ) ) {
		platform = 'linux';
	}

	var TEXT = {
		iphone: [ 'Add to iPhone contacts', 'Tap “Add Contact” (or “Create New Contact”) when it appears.' ],
		ipad: [ 'Add to iPad contacts', 'Tap “Add Contact” (or “Create New Contact”) when it appears.' ],
		android: [ 'Add to phone contacts', 'Open the downloaded file and choose Contacts to save it.' ],
		windows: [ 'Add to Windows contacts', 'Open the downloaded .vcf file to add it to People or Outlook.' ],
		mac: [ 'Add to Mac contacts', 'Open the downloaded file to add it to the Contacts app.' ],
		chromeos: [ 'Download contact', 'Open the downloaded .vcf file in your contacts app.' ],
		linux: [ 'Download contact', 'Open the downloaded .vcf file in your contacts app.' ],
		other: [ 'Save contact', 'Open the downloaded .vcf file to add it to your contacts.' ]
	};

	var save = root.querySelector( '[data-hlbc-save]' );
	var label = root.querySelector( '[data-hlbc-label]' );
	var hint = root.querySelector( '[data-hlbc-hint]' );
	root.setAttribute( 'data-platform', platform );
	if ( save && label && ! save.hasAttribute( 'data-custom' ) ) {
		label.textContent = TEXT[ platform ][ 0 ];
	}
	if ( save && hint ) {
		save.addEventListener( 'click', function () {
			setTimeout( function () {
				hint.textContent = TEXT[ platform ][ 1 ];
				hint.hidden = false;
			}, 500 );
		} );
	}

	var toastEl = root.querySelector( '[data-hlbc-toast]' ) || document.querySelector( '[data-hlbc-toast]' );
	var toastT;
	function toast( msg ) {
		if ( ! toastEl ) {
			return;
		}
		toastEl.textContent = msg;
		toastEl.classList.add( 'is-show' );
		clearTimeout( toastT );
		toastT = setTimeout( function () {
			toastEl.classList.remove( 'is-show' );
		}, 2200 );
	}

	var pageUrl = root.getAttribute( 'data-url' ) || location.href.split( '?' )[ 0 ];
	var name = root.getAttribute( 'data-name' ) || document.title;

	// View counting (anonymous, once per session, tagged by how the card was opened).
	if ( root.getAttribute( 'data-track' ) === '1' ) {
		var slug = root.getAttribute( 'data-slug' );
		var key = 'hlbc_' + slug;
		var seen = false;
		try {
			seen = !! sessionStorage.getItem( key );
			sessionStorage.setItem( key, '1' );
		} catch ( e ) {}
		if ( ! seen ) {
			var src = '';
			try {
				src = new URLSearchParams( location.search ).get( 's' ) || '';
			} catch ( e ) {}
			var body = JSON.stringify( { slug: slug, kind: 'view', src: src } );
			var url = root.getAttribute( 'data-rest' ) + 'card-hit';
			try {
				if ( ! ( navigator.sendBeacon && navigator.sendBeacon( url, new Blob( [ body ], { type: 'application/json' } ) ) ) ) {
					fetch( url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true, credentials: 'omit' } );
				}
			} catch ( e ) {}
		}
	}

	// Share.
	var shareBtn = root.querySelector( '[data-hlbc-share]' );
	if ( shareBtn ) {
		shareBtn.addEventListener( 'click', function () {
			if ( navigator.share ) {
				navigator.share( { title: name, text: name, url: pageUrl } ).catch( function () {} );
			} else if ( navigator.clipboard ) {
				navigator.clipboard.writeText( pageUrl ).then( function () {
					toast( 'Link copied' );
				} );
			} else {
				toast( pageUrl );
			}
		} );
	}

	// QR code.
	var dlg = root.querySelector( '[data-hlbc-dialog]' );
	var qrBtn = root.querySelector( '[data-hlbc-qr]' );
	if ( dlg && qrBtn ) {
		var box = dlg.querySelector( '[data-hlbc-qrbox]' );
		var cfg = {};
		try {
			cfg = JSON.parse( root.getAttribute( 'data-qr' ) || '{}' );
		} catch ( e ) {}
		var qrUrl = pageUrl + ( pageUrl.indexOf( '?' ) > -1 ? '&' : '?' ) + 's=qr';
		function openQr() {
			if ( ! box.firstChild && window.qrcode ) {
				var plain = function () {
					var q = window.qrcode( 0, 'M' );
					q.addData( qrUrl );
					q.make();
					box.innerHTML = q.createSvgTag( { scalable: true, margin: 2 } );
				};
				if ( window.LBBCQR ) {
					window.LBBCQR.svg( qrUrl, cfg ).then( function ( m ) {
						box.innerHTML = m;
					} ).catch( plain );
				} else {
					plain();
				}
			}
			if ( dlg.showModal ) {
				if ( ! dlg.open ) {
					dlg.showModal();
				}
			} else {
				dlg.setAttribute( 'open', '' );
			}
		}
		qrBtn.addEventListener( 'click', openQr );
		// A home-screen shortcut can open the card straight onto its QR code.
		if ( /[?&]show=qr(&|$)/.test( window.location.search ) && root.getAttribute( 'data-preview' ) !== '1' ) {
			setTimeout( openQr, 250 );
		}
		dlg.querySelector( '[data-hlbc-close]' ).addEventListener( 'click', function () {
			if ( dlg.close ) {
				dlg.close();
			} else {
				dlg.removeAttribute( 'open' );
			}
		} );
		dlg.addEventListener( 'click', function ( e ) {
			if ( e.target === dlg && dlg.close ) {
				dlg.close();
			}
		} );
	}
}() );
