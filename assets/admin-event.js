/**
 * Event details meta box: "All-day event" disables the time fields.
 */
( function () {
	var box = document.getElementById( 'ask-all-day' );
	if ( ! box ) {
		return;
	}
	function toggle() {
		document.querySelectorAll( '#academica-event-details .ask-time-field input' ).forEach( function ( input ) {
			input.disabled = box.checked;
		} );
	}
	box.addEventListener( 'change', toggle );
	toggle();
}() );
