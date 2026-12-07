/**
 * Announcement banner: remember a dismissed banner (per message) in this browser.
 */
( function () {
	var banner = document.getElementById( 'academica-alert' );
	if ( ! banner ) {
		return;
	}
	var key   = 'academicaAlertDismissed';
	var id    = banner.getAttribute( 'data-alert-id' );
	var close = banner.querySelector( '.academica-alert__close' );
	try {
		if ( close && localStorage.getItem( key ) === id ) {
			banner.hidden = true;
			return;
		}
	} catch ( e ) {}
	if ( close ) {
		close.addEventListener( 'click', function () {
			banner.hidden = true;
			try {
				localStorage.setItem( key, id );
			} catch ( e ) {}
		} );
	}
}() );
