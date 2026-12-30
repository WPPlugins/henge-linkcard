/*
 * Henge Linkcard: front end. Click counting (no cookies, no personal data) and email signup.
 */
( function () {
	'use strict';

	var cfg = window.LBBC_FRONT || {};

	function send( id ) {
		if ( ! cfg.track || ! cfg.rest ) {
			return;
		}
		var url = cfg.rest + 'hit';
		var body = JSON.stringify( { id: id } );
		try {
			if ( navigator.sendBeacon && navigator.sendBeacon( url, new Blob( [ body ], { type: 'application/json' } ) ) ) {
				return;
			}
		} catch ( e ) {}
		try {
			fetch( url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true, credentials: 'omit' } );
		} catch ( e ) {}
	}

	// One view per browser session, so reloads do not inflate the numbers.
	var counted = false;
	try {
		counted = !! sessionStorage.getItem( 'lbbc_v' );
		if ( ! counted ) {
			sessionStorage.setItem( 'lbbc_v', '1' );
		}
	} catch ( e ) {}
	if ( ! counted ) {
		send( 'view' );
	}

	function onClick( e ) {
		var a = e.target.closest ? e.target.closest( 'a[data-hlb-id]' ) : null;
		if ( a ) {
			send( a.getAttribute( 'data-hlb-id' ) );
		}
	}
	document.addEventListener( 'click', onClick, { passive: true } );
	document.addEventListener( 'auxclick', onClick, { passive: true } );

	// Email signup forms.
	function bindForm( form ) {
		var msg = form.querySelector( '.hlb-form__msg' );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( form.classList.contains( 'is-busy' ) ) {
				return;
			}
			var email = form.querySelector( 'input[type="email"]' );
			var hp = form.querySelector( '.hlb-hp' );
			if ( ! email || ! email.value ) {
				return;
			}
			msg.className = 'hlb-form__msg';
			msg.textContent = '';
			form.classList.add( 'is-busy' );
			fetch( cfg.rest + 'subscribe', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				credentials: 'omit',
				body: JSON.stringify( { email: email.value, block: form.getAttribute( 'data-block' ), lbbc_website: hp ? hp.value : '' } )
			} )
				.then( function ( r ) {
					return r.json().then( function ( j ) {
						return { ok: r.ok, body: j };
					} );
				} )
				.then( function ( res ) {
					form.classList.remove( 'is-busy' );
					if ( res.ok ) {
						msg.textContent = msg.getAttribute( 'data-ok' ) || 'Thanks!';
						form.reset();
					} else {
						msg.className = 'hlb-form__msg is-error';
						msg.textContent = ( res.body && res.body.message ) || 'Something went wrong. Please try again.';
					}
				} )
				.catch( function () {
					form.classList.remove( 'is-busy' );
					msg.className = 'hlb-form__msg is-error';
					msg.textContent = 'Network error. Please try again.';
				} );
		} );
	}

	Array.prototype.forEach.call( document.querySelectorAll( 'form[data-hlb-news]' ), bindForm );
}() );
