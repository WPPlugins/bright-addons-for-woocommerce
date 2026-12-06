/**
 * Back in stock alerts.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwStock || {};

	$( document ).on( 'found_variation', '.variations_form', function ( e, variation ) {
		var $form = $( '.bafw-stock-alert.is-variable' );
		if ( ! $form.length ) {
			return;
		}
		if ( variation && ! variation.is_in_stock ) {
			$form.find( 'input[name=variation]' ).val( variation.variation_id );
			$form.removeAttr( 'hidden' );
		} else {
			$form.attr( 'hidden', 'hidden' );
		}
	} );
	$( document ).on( 'reset_data hide_variation', '.variations_form', function () {
		$( '.bafw-stock-alert.is-variable' ).attr( 'hidden', 'hidden' );
	} );

	$( document ).on( 'submit', '.bafw-stock-alert', function ( e ) {
		e.preventDefault();
		var $f = $( this );
		var $msg = $f.find( '.bafw-stock-alert__msg' );
		var data = $f.serializeArray();
		data.push( { name: 'nonce', value: cfg.nonce } );
		$f.find( 'button' ).prop( 'disabled', true );
		$.post( cfg.endpoint, $.param( data ) )
			.done( function ( res ) {
				if ( res && res.success ) {
					$f.find( '.bafw-stock-alert__row, .bafw-stock-alert__consent' ).remove();
					$msg.removeClass( 'is-error' ).text( res.data.message ).removeAttr( 'hidden' );
				}
			} )
			.fail( function ( xhr ) {
				var m = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
				$msg.addClass( 'is-error' ).text( m || ( window.bafwData && window.bafwData.i18n.error ) ).removeAttr( 'hidden' );
				$f.find( 'button' ).prop( 'disabled', false );
			} );
	} );
} )( jQuery );
