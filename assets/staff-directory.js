/**
 * Academica School Kit – staff directory search and department filter.
 * Vanilla JS, progressive enhancement: without JS every card is simply listed.
 */
( function () {
	'use strict';

	function normalise( text ) {
		text = String( text || '' ).toLowerCase();
		if ( text.normalize ) {
			text = text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
		}
		return text.replace( /\s+/g, ' ' ).trim();
	}

	function init( root ) {
		var tools = root.querySelector( '.ask-staff-tools' );
		if ( ! tools || root.getAttribute( 'data-ask-ready' ) ) {
			return;
		}
		root.setAttribute( 'data-ask-ready', '1' );
		tools.hidden = false;

		var input = root.querySelector( '.ask-staff-search__input' );
		var buttons = Array.prototype.slice.call( root.querySelectorAll( '.ask-staff-filter__btn' ) );
		var cards = Array.prototype.slice.call( root.querySelectorAll( '.ask-staff-card' ) );
		var groups = Array.prototype.slice.call( root.querySelectorAll( '.ask-staff-group' ) );
		var status = root.querySelector( '.ask-staff-status' );
		var empty = root.querySelector( '.ask-staff-empty' );
		var current = '';
		var timer = null;

		cards.forEach( function ( card ) {
			card.setAttribute( 'data-search', normalise( card.getAttribute( 'data-search' ) ) );
		} );

		function apply( announce ) {
			var query = input ? normalise( input.value ) : '';
			var terms = query ? query.split( ' ' ) : [];
			var visible = {};

			groups.forEach( function ( group ) {
				var groupSlug = group.getAttribute( 'data-department' );
				var groupVisible = 0;

				Array.prototype.forEach.call( group.querySelectorAll( '.ask-staff-card' ), function ( card ) {
					var haystack = card.getAttribute( 'data-search' );
					var matchesDept = ! current || current === groupSlug;
					var matchesText = terms.every( function ( term ) {
						return haystack.indexOf( term ) !== -1;
					} );
					var show = matchesDept && matchesText;
					card.hidden = ! show;
					if ( show ) {
						groupVisible++;
						visible[ card.getAttribute( 'data-id' ) ] = true;
					}
				} );

				group.hidden = groupVisible === 0;
			} );

			var count = Object.keys( visible ).length;
			if ( empty ) {
				empty.hidden = count > 0;
			}
			if ( announce && status ) {
				status.textContent = 1 === count
					? root.getAttribute( 'data-status-one' )
					: ( root.getAttribute( 'data-status-many' ) || '%d' ).replace( '%d', count );
			}
		}

		buttons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				current = button.getAttribute( 'data-department' ) || '';
				buttons.forEach( function ( b ) {
					b.setAttribute( 'aria-pressed', b === button ? 'true' : 'false' );
				} );
				apply( true );
			} );
		} );

		if ( input ) {
			input.addEventListener( 'input', function () {
				clearTimeout( timer );
				apply( false );
				// Announce the result count once typing pauses, to avoid chatty screen readers.
				timer = setTimeout( function () {
					apply( true );
				}, 600 );
			} );
			input.addEventListener( 'keydown', function ( event ) {
				if ( 'Escape' === event.key && input.value ) {
					input.value = '';
					apply( true );
				}
			} );
		}
	}

	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.ask-staff-directory' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
