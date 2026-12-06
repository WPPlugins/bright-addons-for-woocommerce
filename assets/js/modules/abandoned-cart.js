/**
 * Abandoned cart: save the email typed at the classic checkout.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwAc || {};
	var last = '';
	$( document.body ).on( 'change blur', '#billing_email', function () {
		var email = $.trim( $( this ).val() );
		if ( ! email || email === last || ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email ) ) {
			return;
		}
		last = email;
		$.post( cfg.endpoint, { email: email, first_name: $( '#billing_first_name' ).val() || '', nonce: cfg.nonce } );
	} );
} )( jQuery );
