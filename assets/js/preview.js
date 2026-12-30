/**
 * Admin live preview only: keep links and forms inert inside the preview frame.
 */
( function () {
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest ? e.target.closest( 'a' ) : null;
		if ( a ) {
			e.preventDefault();
		}
	} );
	document.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
	} );
}() );
